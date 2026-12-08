<?php

namespace Tests\Feature;

use App\Models\FinanceCategory;
use App\Models\User;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\FinanceReportService;
use Database\Seeders\FinanceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageOneUiAndChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_uses_official_logo_and_required_fpk_auth_elements(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('images/logofpk.jpg', false)
            ->assertSee('Welcome Back')
            ->assertSee('NPM atau Email')
            ->assertSee('Remember Me')
            ->assertSee('Lupa Password?')
            ->assertSee('Hubungi Superadmin FPK untuk reset password')
            ->assertSee('Akun dikelola Superadmin FPK')
            ->assertDontSee('Login with Google')
            ->assertDontSee('Sign in with Google');
    }

    public function test_cashflow_chart_series_aggregates_income_expense_and_reversals_accurately(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $reportService = app(FinanceReportService::class);
        $emptySeries = $reportService->cashflowChartSeries();

        $this->assertFalse($emptySeries['weekly']['has_data']);
        $this->assertFalse($emptySeries['monthly']['has_data']);
        $this->assertCount(6, $emptySeries['weekly']['items']);
        $this->assertCount(6, $emptySeries['monthly']['items']);

        $bendahara = User::factory()->role('bendahara')->create();
        $ledger = app(FinanceLedgerService::class);

        $incomeCat = FinanceCategory::where('code', 'INC-DONASI')->firstOrFail();
        $expenseCat = FinanceCategory::where('code', 'EXP-KONSUMSI')->firstOrFail();
        $today = now()->toDateString();

        $income = $ledger->recordEntry([
            'type' => 'income',
            'category_id' => $incomeCat->id,
            'amount' => 300000,
            'entry_date' => $today,
            'description' => 'Donasi acara',
        ], $bendahara);

        $voidedIncome = $ledger->recordEntry([
            'type' => 'income',
            'category_id' => $incomeCat->id,
            'amount' => 50000,
            'entry_date' => $today,
            'description' => 'Input ganda',
        ], $bendahara);

        $ledger->reverseEntry($voidedIncome, $bendahara, 'Koreksi input ganda', $today);

        $ledger->recordEntry([
            'type' => 'expense',
            'category_id' => $expenseCat->id,
            'amount' => 120000,
            'entry_date' => $today,
            'description' => 'Konsumsi rapat',
        ], $bendahara);

        $series = $reportService->cashflowChartSeries();

        $this->assertTrue($series['weekly']['has_data']);
        $this->assertTrue($series['monthly']['has_data']);
        $this->assertSame(300000, $series['weekly']['total_income']);
        $this->assertSame(120000, $series['weekly']['total_expense']);
        $this->assertSame(300000, $series['monthly']['total_income']);
        $this->assertSame(120000, $series['monthly']['total_expense']);

        $latestWeek = end($series['weekly']['items']);
        $this->assertSame(300000, $latestWeek['income']);
        $this->assertSame(120000, $latestWeek['expense']);
        $this->assertSame(180000, $latestWeek['net']);
        $this->assertNotEmpty($income->code);
    }

    public function test_all_four_roles_render_logo_chart_and_ledger_on_dashboards(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $roles = [
            'superadmin' => 'admin.dashboard',
            'admin' => 'admin.dashboard',
            'bendahara' => 'attendance.dashboard',
            'viewer' => 'attendance.dashboard',
        ];

        foreach ($roles as $role => $routeName) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('images/logofpk.jpg', false)
                ->assertSee('fpk-ambient-canvas', false)
                ->assertSee('fpk-brand-frame', false)
                ->assertSee('Ikhtisar Keuangan')
                ->assertSee('Perbandingan Pemasukan vs Pengeluaran')
                ->assertSee('Mingguan')
                ->assertSee('Bulanan')
                ->assertSee('Mutasi Buku Besar Terbaru')
                ->assertSee('Scan QR Absensi')
                ->assertSee('Lainnya');
        }
    }

    public function test_transparency_and_ledger_pages_render_cashflow_chart_and_collapsible_filters(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $bendahara = User::factory()->role('bendahara')->create();

        $this->actingAs($bendahara)
            ->get(route('finance.transparency'))
            ->assertOk()
            ->assertSee('Perbandingan Pemasukan vs Pengeluaran')
            ->assertSee('Mingguan')
            ->assertSee('Bulanan')
            ->assertSee('Filter Mutasi Buku Besar')
            ->assertSee('Filter Matriks Kas');

        $this->actingAs($bendahara)
            ->get(route('finance.entries.index'))
            ->assertOk()
            ->assertSee('Perbandingan Pemasukan vs Pengeluaran')
            ->assertSee('Mingguan')
            ->assertSee('Bulanan')
            ->assertSee('Filter Mutasi Buku Besar');
    }
}
