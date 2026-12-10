<?php

namespace App\Services\Finance;

use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class FinanceLedgerService
{
    private const ALLOWED_RECEIPT_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function ensureOpeningBalanceCategory(): FinanceCategory
    {
        $category = FinanceCategory::firstOrCreate(
            ['code' => FinanceCategory::SALDO_AWAL_CODE],
            [
                'slug' => FinanceCategory::SALDO_AWAL_SLUG,
                'name' => 'Saldo Awal / Carry-Over',
                'type' => 'income',
                'description' => 'Saldo kas carry-over dari periode sebelumnya (menambah saldo akhir tanpa mendistorsi pemasukan operasional).',
                'is_system' => true,
                'is_active' => true,
            ]
        );

        if (! $category->is_active) {
            $category->update(['is_active' => true]);
        }

        return $category;
    }

    public function recordEntry(array $data, User $actor, ?UploadedFile $receipt = null): FinanceEntry
    {
        $type = (string) ($data['type'] ?? '');
        if (! in_array($type, ['income', 'expense'], true)) {
            throw ValidationException::withMessages([
                'type' => 'Tipe entri ledger baru hanya boleh income atau expense.',
            ]);
        }

        $amount = (int) ($data['amount'] ?? 0);
        if ($amount < 1) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal transaksi harus bilangan bulat Rupiah minimal 1.',
            ]);
        }

        $category = FinanceCategory::find($data['category_id'] ?? null);
        if (! $category || ! $category->is_active || $category->type !== $type) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori harus aktif dan sesuai dengan tipe transaksi.',
            ]);
        }

        $entryDate = Carbon::parse($data['entry_date']);
        $storedPath = $receipt ? $this->storeReceipt($receipt, $entryDate) : null;

        try {
            return DB::transaction(function () use ($type, $category, $amount, $entryDate, $data, $storedPath, $actor): FinanceEntry {
                $code = $this->generateNextCode($entryDate);

                return FinanceEntry::create([
                    'code' => $code,
                    'type' => $type,
                    'category_id' => $category->id,
                    'amount' => $amount,
                    'entry_date' => $entryDate->toDateString(),
                    'description' => trim((string) $data['description']),
                    'receipt_path' => $storedPath,
                    'reverses_entry_id' => null,
                    'created_by' => $actor->id,
                ])->load(['category', 'creator']);
            });
        } catch (Throwable $e) {
            if ($storedPath !== null) {
                Storage::disk(FinanceEntry::RECEIPT_DISK)->delete($storedPath);
            }

            throw $e;
        }
    }

    public function reverseEntry(FinanceEntry $entry, User $actor, string $reason, ?string $entryDate = null): FinanceEntry
    {
        return DB::transaction(function () use ($entry, $actor, $reason, $entryDate): FinanceEntry {
            $locked = FinanceEntry::with('category')
                ->whereKey($entry->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->type === 'reversal') {
                throw ValidationException::withMessages([
                    'entry' => 'Entri reversal tidak dapat di-void ulang.',
                ]);
            }

            if ($locked->reversedByEntry()->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'entry' => 'Entri ini sudah pernah di-void/reversal sebelumnya.',
                ]);
            }

            $linkedPayment = CashDuesPayment::where('finance_entry_id', $locked->id)
                ->where('status', 'paid')
                ->lockForUpdate()
                ->first();

            if ($linkedPayment) {
                $period = CashDuesPeriod::whereKey($linkedPayment->period_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($period->isClosed()) {
                    throw ValidationException::withMessages([
                        'entry' => 'Entri kas mingguan pada periode yang sudah ditutup tidak dapat di-void.',
                    ]);
                }
            }

            $reversalDate = $entryDate ? Carbon::parse($entryDate) : now();
            $code = $this->generateNextCode($reversalDate);

            $reversal = FinanceEntry::create([
                'code' => $code,
                'type' => 'reversal',
                'category_id' => $locked->category_id,
                'amount' => $locked->amount,
                'entry_date' => $reversalDate->toDateString(),
                'description' => Str::limit("Reversal {$locked->code}: ".trim($reason), 500, ''),
                'receipt_path' => null,
                'reverses_entry_id' => $locked->id,
                'created_by' => $actor->id,
            ]);

            if ($linkedPayment) {
                $linkedPayment->update([
                    'status' => 'reversed',
                    'reversal_entry_id' => $reversal->id,
                    'reversed_at' => now(),
                    'reversed_by' => $actor->id,
                ]);
            }

            return $reversal->load(['category', 'creator', 'reversesEntry']);
        });
    }

    public function currentBalance(): int
    {
        // Sum non-negative buckets separately in SQL to avoid MySQL BIGINT UNSIGNED subtraction underflow.
        $row = DB::table('finance_entries as e')
            ->leftJoin('finance_entries as rev', 'e.reverses_entry_id', '=', 'rev.id')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN e.type = 'income' THEN e.amount ELSE 0 END), 0) as gross_income,
                COALESCE(SUM(CASE WHEN e.type = 'reversal' AND rev.type = 'income' THEN e.amount ELSE 0 END), 0) as income_reversal,
                COALESCE(SUM(CASE WHEN e.type = 'expense' THEN e.amount ELSE 0 END), 0) as gross_expense,
                COALESCE(SUM(CASE WHEN e.type = 'reversal' AND rev.type = 'expense' THEN e.amount ELSE 0 END), 0) as expense_reversal
            ")
            ->first();

        $netIncome = (int) $row->gross_income - (int) $row->income_reversal;
        $netExpense = (int) $row->gross_expense - (int) $row->expense_reversal;

        return $netIncome - $netExpense;
    }

    public function generateNextCode(CarbonInterface $entryDate): string
    {
        $prefix = 'FIN-'.$entryDate->format('Ym').'-';

        $latestCode = FinanceEntry::query()
            ->where('code', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByRaw('LENGTH(code) DESC, code DESC')
            ->value('code');

        $nextSeq = $latestCode ? ((int) substr($latestCode, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    private function storeReceipt(UploadedFile $receipt, CarbonInterface $entryDate): string
    {
        $imageInfo = @getimagesize($receipt->getRealPath());
        $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? null) : null;

        if (! is_string($mime) || ! isset(self::ALLOWED_RECEIPT_MIME_EXTENSIONS[$mime])) {
            throw ValidationException::withMessages([
                'receipt' => 'Bukti nota harus berupa file gambar JPG, PNG, atau WEBP yang valid.',
            ]);
        }

        $extension = self::ALLOWED_RECEIPT_MIME_EXTENSIONS[$mime];
        $directory = 'finance-receipts/'.$entryDate->format('Y/m');
        $filename = Str::uuid()->toString().'.'.$extension;
        $relativePath = $directory.'/'.$filename;
        $disk = Storage::disk(FinanceEntry::RECEIPT_DISK);

        $path = $disk->putFileAs($directory, $receipt, $filename);

        if (! is_string($path)) {
            // Fallback for FUSE filesystems where Flysystem's default LOCK_EX fails on faked disks.
            $fullPath = $disk->path($relativePath);
            $dir = dirname($fullPath);
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }

            $bytes = file_get_contents($receipt->getRealPath());
            if ($bytes === false || @file_put_contents($fullPath, $bytes) === false) {
                throw ValidationException::withMessages([
                    'receipt' => 'Gagal menyimpan file bukti nota.',
                ]);
            }

            return $relativePath;
        }

        return $path;
    }
}
