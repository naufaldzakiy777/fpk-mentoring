<?php

namespace Database\Seeders;

use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\FpkMember;
use App\Models\User;
use App\Services\Finance\CashDuesService;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\FpkMemberNameMapper;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FpkFinanceActual2026Seeder extends Seeder
{
    public const OPENING_BALANCE_DATE = '2026-07-01';

    public const OPENING_BALANCE_AMOUNT = 500000;

    public const OPENING_BALANCE_DESCRIPTION = 'Saldo Awal Kas FPK (Carry-Over Periode Sebelumnya)';

    /**
     * 16 weekly periods from Juli to Oktober 2026 (Pekan 1 - 4 per month, Rp 3.000).
     *
     * @return list<array{name: string, period_date: string, due_date: string, amount: int, notes: string}>
     */
    public static function periodDefinitions(): array
    {
        return [
            ['name' => 'Kas Juli 2026 - Pekan 1', 'period_date' => '2026-07-04', 'due_date' => '2026-07-07', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Juli 2026 Pekan 1'],
            ['name' => 'Kas Juli 2026 - Pekan 2', 'period_date' => '2026-07-11', 'due_date' => '2026-07-14', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Juli 2026 Pekan 2'],
            ['name' => 'Kas Juli 2026 - Pekan 3', 'period_date' => '2026-07-18', 'due_date' => '2026-07-21', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Juli 2026 Pekan 3'],
            ['name' => 'Kas Juli 2026 - Pekan 4', 'period_date' => '2026-07-25', 'due_date' => '2026-07-28', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Juli 2026 Pekan 4'],

            ['name' => 'Kas Agustus 2026 - Pekan 1', 'period_date' => '2026-08-01', 'due_date' => '2026-08-04', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Agustus 2026 Pekan 1'],
            ['name' => 'Kas Agustus 2026 - Pekan 2', 'period_date' => '2026-08-08', 'due_date' => '2026-08-11', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Agustus 2026 Pekan 2'],
            ['name' => 'Kas Agustus 2026 - Pekan 3', 'period_date' => '2026-08-15', 'due_date' => '2026-08-18', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Agustus 2026 Pekan 3'],
            ['name' => 'Kas Agustus 2026 - Pekan 4', 'period_date' => '2026-08-22', 'due_date' => '2026-08-25', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Agustus 2026 Pekan 4'],

            ['name' => 'Kas September 2026 - Pekan 1', 'period_date' => '2026-09-05', 'due_date' => '2026-09-08', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK September 2026 Pekan 1'],
            ['name' => 'Kas September 2026 - Pekan 2', 'period_date' => '2026-09-12', 'due_date' => '2026-09-15', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK September 2026 Pekan 2'],
            ['name' => 'Kas September 2026 - Pekan 3', 'period_date' => '2026-09-19', 'due_date' => '2026-09-22', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK September 2026 Pekan 3'],
            ['name' => 'Kas September 2026 - Pekan 4', 'period_date' => '2026-09-26', 'due_date' => '2026-09-29', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK September 2026 Pekan 4'],

            ['name' => 'Kas Oktober 2026 - Pekan 1', 'period_date' => '2026-10-03', 'due_date' => '2026-10-06', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Oktober 2026 Pekan 1'],
            ['name' => 'Kas Oktober 2026 - Pekan 2', 'period_date' => '2026-10-10', 'due_date' => '2026-10-13', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Oktober 2026 Pekan 2'],
            ['name' => 'Kas Oktober 2026 - Pekan 3', 'period_date' => '2026-10-17', 'due_date' => '2026-10-20', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Oktober 2026 Pekan 3'],
            ['name' => 'Kas Oktober 2026 - Pekan 4', 'period_date' => '2026-10-24', 'due_date' => '2026-10-27', 'amount' => 3000, 'notes' => 'Iuran kas mingguan FPK Oktober 2026 Pekan 4'],
        ];
    }

    /**
     * Exact 19 active members with recalculated paid week counts (total = 249 paid = Rp 747.000).
     * Uses source Excel names (including typos) resolved via FpkMemberNameMapper to canonical DB records.
     *
     * @return list<array{source_name: string, paid_weeks: int}>
     */
    public static function memberPaidWeekDefinitions(): array
    {
        return [
            // 11 members paid all 16 weeks (Jul-Okt) = 176
            ['source_name' => 'Audi', 'paid_weeks' => 16],
            ['source_name' => 'Dariah Juadah', 'paid_weeks' => 16],
            ['source_name' => 'Erly Putri Zefani', 'paid_weeks' => 16],
            ['source_name' => 'Mutia Zahra Nasution', 'paid_weeks' => 16],
            ['source_name' => 'Muhammad Fauzi', 'paid_weeks' => 16],
            ['source_name' => 'Muhammad Hafiz Syabani', 'paid_weeks' => 16],
            ['source_name' => 'Putri Cahaya', 'paid_weeks' => 16],
            ['source_name' => 'Rangga Aditya', 'paid_weeks' => 16],
            ['source_name' => 'Rahmat Sang Jaya Gulo', 'paid_weeks' => 16],
            ['source_name' => 'Syarifah Ade Mastura', 'paid_weeks' => 16],
            ['source_name' => 'Tegar Firmansyah', 'paid_weeks' => 16],

            // 4 members paid 12 weeks (Jul-Sep) = 48
            ['source_name' => 'Firly Aditya', 'paid_weeks' => 12],
            ['source_name' => 'Muhammad Ghifari', 'paid_weeks' => 12],
            ['source_name' => 'Muhammad Naufal Ozaki', 'paid_weeks' => 12],
            ['source_name' => 'Muhammad Airel Hasbi', 'paid_weeks' => 12],

            // 1 member paid 8 weeks (Jul-Agu) = 8
            ['source_name' => 'Muhammad Jefry Fadhil', 'paid_weeks' => 8],

            // 2 members paid 6 weeks (Jul + Agu Pekan 1-2) = 12
            ['source_name' => 'Irfan Fauzan', 'paid_weeks' => 6],
            ['source_name' => 'Suclyn Agustirta', 'paid_weeks' => 6],

            // 1 member paid 5 weeks (Jul + Agu Pekan 1) = 5
            ['source_name' => 'Bagus Prasetya Nasution', 'paid_weeks' => 5],
        ];
    }

    /**
     * Exact 21 actual expense items totaling Rp 428.000 (Jul 112k, Agu 87k, Sep 90k, Okt 139k).
     *
     * @return list<array{entry_date: string, category_code: string, amount: int, description: string}>
     */
    public static function expenseDefinitions(): array
    {
        return [
            // Juli 2026 = Rp 112.000 (6 items)
            ['entry_date' => '2026-07-04', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 30000, 'description' => 'Mentoring 1 (Juli 2026) - Gorengan'],
            ['entry_date' => '2026-07-04', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 12000, 'description' => 'Mentoring 1 (Juli 2026) - Minum Mentor'],
            ['entry_date' => '2026-07-04', 'category_code' => FinanceCategory::EXPENSE_OPERASIONAL_CODE, 'amount' => 17000, 'description' => 'Mentoring 1 (Juli 2026) - Link'],
            ['entry_date' => '2026-07-18', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 20000, 'description' => 'Mentoring 2 (Juli 2026) - Gorengan'],
            ['entry_date' => '2026-07-18', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 12000, 'description' => 'Mentoring 2 (Juli 2026) - Minum Mentor'],
            ['entry_date' => '2026-07-25', 'category_code' => FinanceCategory::EXPENSE_SOSIAL_CODE, 'amount' => 21000, 'description' => 'Sosial FPK (Juli 2026) - Menjenguk Tegar'],

            // Agustus 2026 = Rp 87.000 (5 items)
            ['entry_date' => '2026-08-15', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 25000, 'description' => 'Mentoring 1 (15 Agu 2026) - Gorengan'],
            ['entry_date' => '2026-08-15', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 12000, 'description' => 'Mentoring 1 (15 Agu 2026) - Minum Mentor'],
            ['entry_date' => '2026-08-15', 'category_code' => FinanceCategory::EXPENSE_OPERASIONAL_CODE, 'amount' => 18000, 'description' => 'Mentoring 1 (15 Agu 2026) - Link'],
            ['entry_date' => '2026-08-22', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 20000, 'description' => 'Mentoring 2 (22 Agu 2026) - Gorengan'],
            ['entry_date' => '2026-08-22', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 12000, 'description' => 'Mentoring 2 (22 Agu 2026) - Minum Mentor'],

            // September 2026 = Rp 90.000 (5 items)
            ['entry_date' => '2026-09-05', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 15000, 'description' => 'Mentoring 1 (5 Sep 2026) - Gorengan'],
            ['entry_date' => '2026-09-05', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 12000, 'description' => 'Mentoring 1 (5 Sep 2026) - Minum Mentor'],
            ['entry_date' => '2026-09-10', 'category_code' => FinanceCategory::EXPENSE_ATRIBUT_CODE, 'amount' => 41000, 'description' => 'Atribut FPK (10 Sep 2026) - Stiker'],
            ['entry_date' => '2026-09-19', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 10000, 'description' => 'Mentoring 2 (19 Sep 2026) - Gorengan'],
            ['entry_date' => '2026-09-19', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 12000, 'description' => 'Mentoring 2 (19 Sep 2026) - Minum Mentor'],

            // Oktober 2026 = Rp 139.000 (5 items)
            ['entry_date' => '2026-10-15', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 55000, 'description' => 'Mentoring 1 (15 Okt 2026) - Gorengan'],
            ['entry_date' => '2026-10-15', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 20000, 'description' => 'Mentoring 1 (15 Okt 2026) - Minum Mentor'],
            ['entry_date' => '2026-10-31', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 36000, 'description' => 'Mentoring 2 (31 Okt 2026) - Gorengan'],
            ['entry_date' => '2026-10-31', 'category_code' => FinanceCategory::EXPENSE_KONSUMSI_CODE, 'amount' => 10000, 'description' => 'Mentoring 2 (31 Okt 2026) - Minum Mentor'],
            ['entry_date' => '2026-10-31', 'category_code' => FinanceCategory::EXPENSE_OPERASIONAL_CODE, 'amount' => 18000, 'description' => 'Mentoring 2 (31 Okt 2026) - Link'],
        ];
    }

    public function run(): void
    {
        $this->sync();
    }

    /**
     * Execute full idempotent synchronization inside a database transaction.
     *
     * @return array<string, int>
     */
    public function sync(?User $actor = null): array
    {
        // Ensure canonical roster & standardized categories exist without creating duplicates.
        if (FpkMember::active()->count() < 19) {
            (new FpkMemberSeeder())->run();
        }
        (new FinanceCategorySeeder())->run();

        $resolvedActor = $actor
            ?? User::where('role', 'bendahara')->orderBy('id')->first()
            ?? User::where('role', 'superadmin')->orderBy('id')->first();

        if (! $resolvedActor) {
            (new DatabaseSeeder())->run();
            $resolvedActor = User::where('role', 'bendahara')->orderBy('id')->first()
                ?? User::where('role', 'superadmin')->orderBy('id')->firstOrFail();
        }

        $ledgerService = app(FinanceLedgerService::class);
        $cashDuesService = app(CashDuesService::class);
        $nameMapper = app(FpkMemberNameMapper::class);

        return DB::transaction(function () use ($resolvedActor, $ledgerService, $cashDuesService, $nameMapper): array {
            $activeMembers = FpkMember::query()->active()->get();
            $categoriesByCode = FinanceCategory::query()->get()->keyBy('code');

            $stats = [
                'members_mapped' => 0,
                'periods_created' => 0,
                'periods_existing' => 0,
                'payments_created' => 0,
                'payments_skipped' => 0,
                'opening_balance_created' => 0,
                'opening_balance_skipped' => 0,
                'expenses_created' => 0,
                'expenses_skipped' => 0,
            ];

            // 1. Opening Balance Carry-Over Rp 500.000 (2026-07-01)
            $saldoAwalCategory = $ledgerService->ensureOpeningBalanceCategory();
            $openingExists = FinanceEntry::query()
                ->where('type', 'income')
                ->where('category_id', $saldoAwalCategory->id)
                ->whereDate('entry_date', self::OPENING_BALANCE_DATE)
                ->where('amount', self::OPENING_BALANCE_AMOUNT)
                ->where('description', self::OPENING_BALANCE_DESCRIPTION)
                ->whereDoesntHave('reversedByEntry')
                ->exists();

            if ($openingExists) {
                $stats['opening_balance_skipped']++;
            } else {
                $ledgerService->recordEntry([
                    'type' => 'income',
                    'category_id' => $saldoAwalCategory->id,
                    'amount' => self::OPENING_BALANCE_AMOUNT,
                    'entry_date' => self::OPENING_BALANCE_DATE,
                    'description' => self::OPENING_BALANCE_DESCRIPTION,
                ], $resolvedActor);
                $stats['opening_balance_created']++;
            }

            // 2. Open 16 weekly periods (Juli - Oktober 2026, Pekan 1 - 4) @ Rp 3.000
            $periods = [];
            foreach (self::periodDefinitions() as $def) {
                $period = CashDuesPeriod::query()->where('name', $def['name'])->first();
                if ($period) {
                    $stats['periods_existing']++;
                } else {
                    $period = $cashDuesService->createPeriod($def, $resolvedActor);
                    $stats['periods_created']++;
                }
                $periods[] = $period;
            }

            // 3. Map all 19 members via FpkMemberNameMapper and sync exact 249 paid statuses
            $seenMemberIds = [];
            foreach (self::memberPaidWeekDefinitions() as $row) {
                $member = $nameMapper->resolve($row['source_name'], $activeMembers);
                if (! $member) {
                    throw new RuntimeException("Gagal memetakan anggota aktif FPK: {$row['source_name']}");
                }
                if (in_array($member->id, $seenMemberIds, true)) {
                    throw new RuntimeException("Duplikasi pemetaan anggota aktif FPK: {$member->name}");
                }
                $seenMemberIds[] = $member->id;
                $stats['members_mapped']++;

                for ($weekIdx = 0; $weekIdx < $row['paid_weeks']; $weekIdx++) {
                    $period = $periods[$weekIdx];

                    $alreadyPaid = CashDuesPayment::query()
                        ->where('period_id', $period->id)
                        ->where('fpk_member_id', $member->id)
                        ->where('status', 'paid')
                        ->exists();

                    if ($alreadyPaid) {
                        $stats['payments_skipped']++;
                        continue;
                    }

                    $cashDuesService->markPaid(
                        $period,
                        $member,
                        $resolvedActor,
                        'Sinkronisasi kas aktual FPK Jul-Okt 2026',
                        $period->period_date->toDateString()
                    );
                    $stats['payments_created']++;
                }
            }

            // 4. Record all 21 actual expenses (Rp 428.000) idempotently
            foreach (self::expenseDefinitions() as $expense) {
                $category = $categoriesByCode->get($expense['category_code']);
                if (! $category) {
                    throw new RuntimeException("Kategori pengeluaran tidak ditemukan: {$expense['category_code']}");
                }

                $expenseExists = FinanceEntry::query()
                    ->where('type', 'expense')
                    ->where('category_id', $category->id)
                    ->whereDate('entry_date', $expense['entry_date'])
                    ->where('amount', $expense['amount'])
                    ->where('description', $expense['description'])
                    ->whereDoesntHave('reversedByEntry')
                    ->exists();

                if ($expenseExists) {
                    $stats['expenses_skipped']++;
                    continue;
                }

                $ledgerService->recordEntry([
                    'type' => 'expense',
                    'category_id' => $category->id,
                    'amount' => $expense['amount'],
                    'entry_date' => $expense['entry_date'],
                    'description' => $expense['description'],
                ], $resolvedActor);
                $stats['expenses_created']++;
            }

            return $stats;
        });
    }
}
