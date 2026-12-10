<?php

namespace Tests\Feature\Finance;

use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\FpkMember;
use App\Models\User;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\FinanceReportService;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FinanceCategorySeeder;
use Database\Seeders\FpkFinanceActual2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FpkActualFinanceReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_carry_over_opening_balance_increases_final_balance_without_distorting_operational_chart(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $bendahara = User::factory()->role('bendahara')->create();
        $ledger = app(FinanceLedgerService::class);
        $report = app(FinanceReportService::class);

        $saldoAwalCat = FinanceCategory::where('code', FinanceCategory::SALDO_AWAL_CODE)->firstOrFail();
        $kasCat = FinanceCategory::where('code', FinanceCategory::KAS_MINGGUAN_CODE)->firstOrFail();
        $konsumsiCat = FinanceCategory::where('code', FinanceCategory::EXPENSE_KONSUMSI_CODE)->firstOrFail();

        $this->assertTrue($saldoAwalCat->is_system);
        $this->assertSame('income', $saldoAwalCat->type);

        $this->assertDatabaseHas('finance_categories', ['code' => 'EXP-KONSUMSI', 'name' => 'Konsumsi Mentoring']);
        $this->assertDatabaseHas('finance_categories', ['code' => 'EXP-OPERASIONAL', 'name' => 'Link / Operasional']);
        $this->assertDatabaseHas('finance_categories', ['code' => 'EXP-SOSIAL', 'name' => 'Sosial / Menjenguk']);
        $this->assertDatabaseHas('finance_categories', ['code' => 'EXP-ATRIBUT', 'name' => 'Atribut / Stiker']);

        $now = CarbonImmutable::now();
        $monthKey = $now->format('Y-m');
        $today = $now->toDateString();

        $ledger->recordEntry([
            'type' => 'income',
            'category_id' => $saldoAwalCat->id,
            'amount' => 500000,
            'entry_date' => $today,
            'description' => 'Saldo Awal Kas Carry-Over',
        ], $bendahara);

        $ledger->recordEntry([
            'type' => 'income',
            'category_id' => $kasCat->id,
            'amount' => 57000,
            'entry_date' => $today,
            'description' => 'Kas mingguan operasional',
        ], $bendahara);

        $ledger->recordEntry([
            'type' => 'expense',
            'category_id' => $konsumsiCat->id,
            'amount' => 30000,
            'entry_date' => $today,
            'description' => 'Mentoring 1 - Gorengan',
        ], $bendahara);

        // Final ledger balance includes carry-over: 500,000 + 57,000 - 30,000 = 527,000
        $this->assertSame(527000, $ledger->currentBalance());

        // Summary separates carry-over into opening/carry_over while keeping operational net_income clean
        $summary = $report->calculateSummary([]);
        $this->assertSame(527000, $summary['current_balance']);
        $this->assertSame(500000, $summary['carry_over_balance']);
        $this->assertSame(500000, $summary['opening_balance']);
        $this->assertSame(57000, $summary['net_income']);
        $this->assertSame(30000, $summary['net_expense']);
        $this->assertSame(27000, $summary['net_change']);
        $this->assertSame(527000, $summary['closing_balance']);

        // Operational cashflow chart must exclude carry-over (57,000, NOT 557,000)
        $series = $report->cashflowChartSeries(6, 6);
        $monthlyPoint = collect($series['monthly']['items'])->firstWhere('key', $monthKey);
        $this->assertNotNull($monthlyPoint);
        $this->assertSame(57000, $monthlyPoint['income']);
        $this->assertSame(30000, $monthlyPoint['expense']);
        $this->assertSame(57000, $series['monthly']['total_income']);
        $this->assertSame(57000, $series['weekly']['total_income']);
    }

    public function test_actual_2026_seeder_and_artisan_command_reconcile_exact_numbers_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->seed(FpkFinanceActual2026Seeder::class);
        // Re-run seeder AND artisan command to prove full idempotency
        $this->seed(FpkFinanceActual2026Seeder::class);
        $this->artisan('finance:sync-fpk-kas')->assertSuccessful();

        // No duplicate members or users created
        $this->assertSame(46, FpkMember::count());
        $this->assertSame(19, FpkMember::active()->count());
        $this->assertSame(4, User::count());

        // 16 weekly periods Jul-Oct 2026 @ Rp 3.000
        $this->assertSame(16, CashDuesPeriod::count());
        $this->assertSame(16, CashDuesPeriod::where('amount', 3000)->count());

        // Exact 249 paid statuses = Rp 747.000
        $this->assertSame(249, CashDuesPayment::where('status', 'paid')->count());
        $this->assertSame(747000, (int) CashDuesPayment::where('status', 'paid')->sum('amount'));

        // Verify typo-mapped member Muhammad Naufal Dzakiy has exactly 12 paid weeks (Jul-Sep)
        $naufal = FpkMember::where('slug', 'fpk-g3-muhammad-naufal-dzakiy')->firstOrFail();
        $this->assertSame(12, CashDuesPayment::where('fpk_member_id', $naufal->id)->where('status', 'paid')->count());

        // Verify Bagus Prasetya Nasution has 5 paid weeks, Jeffry 8, Irfan & Suclyn 6, Mutia 16
        $bagus = FpkMember::where('slug', 'fpk-g3-bagus-prasetya-nasution')->firstOrFail();
        $jeffry = FpkMember::where('slug', 'fpk-g3-m-jeffry-fadhil')->firstOrFail();
        $irfan = FpkMember::where('slug', 'fpk-g3-irfan-fauzan')->firstOrFail();
        $suclyn = FpkMember::where('slug', 'fpk-g3-suclyn-agus-tirta')->firstOrFail();
        $mutia = FpkMember::where('slug', 'fpk-g3-mutia-zahra-nasution')->firstOrFail();

        $this->assertSame(5, CashDuesPayment::where('fpk_member_id', $bagus->id)->where('status', 'paid')->count());
        $this->assertSame(8, CashDuesPayment::where('fpk_member_id', $jeffry->id)->where('status', 'paid')->count());
        $this->assertSame(6, CashDuesPayment::where('fpk_member_id', $irfan->id)->where('status', 'paid')->count());
        $this->assertSame(6, CashDuesPayment::where('fpk_member_id', $suclyn->id)->where('status', 'paid')->count());
        $this->assertSame(16, CashDuesPayment::where('fpk_member_id', $mutia->id)->where('status', 'paid')->count());

        // Saldo Awal Rp 500.000 dated 2026-07-01
        $saldoAwalCat = FinanceCategory::where('code', FinanceCategory::SALDO_AWAL_CODE)->firstOrFail();
        $saldoAwalEntries = FinanceEntry::where('category_id', $saldoAwalCat->id)->get();
        $this->assertCount(1, $saldoAwalEntries);
        $this->assertSame(500000, $saldoAwalEntries->first()->amount);
        $this->assertSame('2026-07-01', $saldoAwalEntries->first()->entry_date->format('Y-m-d'));

        // 21 actual expenses = Rp 428.000 (Jul 112k, Agu 87k, Sep 90k, Okt 139k)
        $this->assertSame(21, FinanceEntry::where('type', 'expense')->count());
        $this->assertSame(428000, (int) FinanceEntry::where('type', 'expense')->sum('amount'));

        $julExp = (int) FinanceEntry::where('type', 'expense')->whereBetween('entry_date', ['2026-07-01', '2026-07-31'])->sum('amount');
        $aguExp = (int) FinanceEntry::where('type', 'expense')->whereBetween('entry_date', ['2026-08-01', '2026-08-31'])->sum('amount');
        $sepExp = (int) FinanceEntry::where('type', 'expense')->whereBetween('entry_date', ['2026-09-01', '2026-09-30'])->sum('amount');
        $oktExp = (int) FinanceEntry::where('type', 'expense')->whereBetween('entry_date', ['2026-10-01', '2026-10-31'])->sum('amount');
        $this->assertSame(112000, $julExp);
        $this->assertSame(87000, $aguExp);
        $this->assertSame(90000, $sepExp);
        $this->assertSame(139000, $oktExp);

        // Total ledger entries = 1 saldo awal + 249 cash dues + 21 expenses = 271
        $this->assertSame(271, FinanceEntry::count());

        // Ledger & Report exact reconciliation: 500,000 + 747,000 - 428,000 = 819,000
        $ledger = app(FinanceLedgerService::class);
        $report = app(FinanceReportService::class);
        $summary = $report->calculateSummary([]);

        $this->assertSame(819000, $ledger->currentBalance());
        $this->assertSame(819000, $summary['current_balance']);
        $this->assertSame(500000, $summary['carry_over_balance']);
        $this->assertSame(500000, $summary['opening_balance']);
        $this->assertSame(747000, $summary['net_income']);
        $this->assertSame(428000, $summary['net_expense']);
        $this->assertSame(319000, $summary['net_change']);
        $this->assertSame(819000, $summary['closing_balance']);
    }
}
