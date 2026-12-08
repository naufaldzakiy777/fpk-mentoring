<?php

namespace App\Services\Finance;

use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FpkMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashDuesService
{
    public function __construct(private readonly FinanceLedgerService $ledgerService) {}

    public function ensureKasMingguanCategory(): FinanceCategory
    {
        $category = FinanceCategory::firstOrCreate(
            ['code' => FinanceCategory::KAS_MINGGUAN_CODE],
            [
                'slug' => FinanceCategory::KAS_MINGGUAN_SLUG,
                'name' => 'Kas Mingguan Wajib',
                'type' => 'income',
                'description' => 'Iuran kas wajib mingguan anggota FPK Rp 3.000.',
                'is_system' => true,
                'is_active' => true,
            ]
        );

        if (! $category->is_active) {
            $category->update(['is_active' => true]);
        }

        return $category;
    }

    public function createPeriod(array $data, User $actor): CashDuesPeriod
    {
        return CashDuesPeriod::create([
            'name' => trim((string) $data['name']),
            'period_date' => $data['period_date'],
            'due_date' => $data['due_date'] ?? null,
            'amount' => (int) ($data['amount'] ?? CashDuesPeriod::DEFAULT_AMOUNT),
            'status' => 'open',
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            'created_by' => $actor->id,
        ]);
    }

    public function updatePeriod(CashDuesPeriod $period, array $data): CashDuesPeriod
    {
        return DB::transaction(function () use ($period, $data): CashDuesPeriod {
            $locked = CashDuesPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($locked->isClosed()) {
                throw ValidationException::withMessages([
                    'period' => 'Periode kas yang sudah ditutup tidak dapat diubah.',
                ]);
            }

            $newAmount = array_key_exists('amount', $data) ? (int) $data['amount'] : (int) $locked->amount;
            if ($newAmount !== (int) $locked->amount && $locked->paidPayments()->exists()) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal tidak dapat diubah karena sudah ada pembayaran lunas pada periode ini.',
                ]);
            }

            $locked->update([
                'name' => trim((string) $data['name']),
                'period_date' => $data['period_date'],
                'due_date' => $data['due_date'] ?? null,
                'amount' => $newAmount,
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            ]);

            return $locked->fresh();
        });
    }

    public function closePeriod(CashDuesPeriod $period, User $actor): CashDuesPeriod
    {
        return DB::transaction(function () use ($period, $actor): CashDuesPeriod {
            $locked = CashDuesPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($locked->isClosed()) {
                throw ValidationException::withMessages([
                    'period' => 'Periode kas ini sudah ditutup.',
                ]);
            }

            $locked->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => $actor->id,
            ]);

            return $locked->fresh();
        });
    }

    public function reopenPeriod(CashDuesPeriod $period): CashDuesPeriod
    {
        return DB::transaction(function () use ($period): CashDuesPeriod {
            $locked = CashDuesPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($locked->isOpen()) {
                throw ValidationException::withMessages([
                    'period' => 'Periode kas ini sudah dalam status open.',
                ]);
            }

            $locked->update([
                'status' => 'open',
                'closed_at' => null,
                'closed_by' => null,
            ]);

            return $locked->fresh();
        });
    }

    public function markPaid(
        CashDuesPeriod $period,
        FpkMember $member,
        User $actor,
        ?string $notes = null,
        ?string $paidDate = null
    ): CashDuesPayment {
        return DB::transaction(function () use ($period, $member, $actor, $notes, $paidDate): CashDuesPayment {
            $lockedPeriod = CashDuesPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($lockedPeriod->isClosed()) {
                throw ValidationException::withMessages([
                    'period' => 'Periode kas sudah ditutup; tidak dapat menandai pembayaran lunas.',
                ]);
            }

            $lockedMember = FpkMember::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if (! $lockedMember->is_active) {
                throw ValidationException::withMessages([
                    'fpk_member_id' => 'Anggota berstatus nonaktif tidak ditagih pada kas mingguan.',
                ]);
            }

            $existing = CashDuesPayment::where('period_id', $lockedPeriod->id)
                ->where('fpk_member_id', $lockedMember->id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->isPaid()) {
                throw ValidationException::withMessages([
                    'fpk_member_id' => 'Anggota ini sudah berstatus lunas pada periode kas tersebut.',
                ]);
            }

            $category = $this->ensureKasMingguanCategory();

            $entry = $this->ledgerService->recordEntry([
                'type' => 'income',
                'category_id' => $category->id,
                'amount' => $lockedPeriod->amount,
                'entry_date' => $paidDate ?? now()->toDateString(),
                'description' => "Kas mingguan ({$lockedPeriod->name}) - {$member->name}",
            ], $actor);

            if ($existing) {
                $existing->update([
                    'status' => 'paid',
                    'amount' => $lockedPeriod->amount,
                    'finance_entry_id' => $entry->id,
                    'reversal_entry_id' => null,
                    'paid_at' => now(),
                    'recorded_by' => $actor->id,
                    'reversed_at' => null,
                    'reversed_by' => null,
                    'notes' => $notes !== null ? trim($notes) : null,
                ]);

                $payment = $existing;
            } else {
                $payment = CashDuesPayment::create([
                    'period_id' => $lockedPeriod->id,
                    'fpk_member_id' => $member->id,
                    'status' => 'paid',
                    'amount' => $lockedPeriod->amount,
                    'finance_entry_id' => $entry->id,
                    'reversal_entry_id' => null,
                    'paid_at' => now(),
                    'recorded_by' => $actor->id,
                    'reversed_at' => null,
                    'reversed_by' => null,
                    'notes' => $notes !== null ? trim($notes) : null,
                ]);
            }

            return $payment->fresh(['fpkMember', 'financeEntry', 'recorder:id,name']);
        });
    }

    public function unmarkPaid(
        CashDuesPeriod $period,
        FpkMember $member,
        User $actor,
        ?string $reason = null,
        ?string $reversalDate = null
    ): CashDuesPayment {
        return DB::transaction(function () use ($period, $member, $actor, $reason, $reversalDate): CashDuesPayment {
            $lockedPeriod = CashDuesPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($lockedPeriod->isClosed()) {
                throw ValidationException::withMessages([
                    'period' => 'Periode kas sudah ditutup; tidak dapat membatalkan pembayaran.',
                ]);
            }

            $payment = CashDuesPayment::with('financeEntry')
                ->where('period_id', $lockedPeriod->id)
                ->where('fpk_member_id', $member->id)
                ->lockForUpdate()
                ->first();

            if (! $payment || ! $payment->isPaid()) {
                throw ValidationException::withMessages([
                    'fpk_member_id' => 'Anggota belum berstatus lunas pada periode kas ini.',
                ]);
            }

            $reversalReason = $reason && trim($reason) !== ''
                ? trim($reason)
                : "Batal centang kas mingguan ({$lockedPeriod->name}) - {$member->name}";

            $this->ledgerService->reverseEntry(
                $payment->financeEntry,
                $actor,
                $reversalReason,
                $reversalDate
            );

            return $payment->fresh(['fpkMember', 'financeEntry', 'reversalEntry', 'reverser:id,name']);
        });
    }
}
