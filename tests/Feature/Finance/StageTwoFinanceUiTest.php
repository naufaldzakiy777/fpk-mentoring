<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FpkFinanceActual2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageTwoFinanceUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_bell_popover_and_dashboard_banner_show_only_for_user_with_arrears(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(FpkFinanceActual2026Seeder::class);

        $naufal = User::where('email', 'superadmin@fpk.id')->firstOrFail(); // 4 unpaid = Rp 12.000
        $mutia = User::where('email', 'bendahara@fpk.id')->firstOrFail(); // 0 unpaid
        $tegar = User::where('email', 'viewer@fpk.id')->firstOrFail(); // 0 unpaid

        $this->actingAs($naufal)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-personal-arrears-bell', false)
            ->assertSee('data-personal-arrears-popover', false)
            ->assertSee('data-personal-arrears-banner', false)
            ->assertSee('Rp 12.000')
            ->assertSee('Kas Oktober 2026 - Pekan 1');

        $this->actingAs($mutia)
            ->get(route('attendance.dashboard'))
            ->assertOk()
            ->assertDontSee('data-personal-arrears-bell', false)
            ->assertDontSee('data-personal-arrears-popover', false)
            ->assertDontSee('data-personal-arrears-banner', false);

        $this->actingAs($tegar)
            ->get(route('attendance.dashboard'))
            ->assertOk()
            ->assertDontSee('data-personal-arrears-bell', false)
            ->assertDontSee('data-personal-arrears-banner', false);
    }

    public function test_dashboards_and_finance_pages_show_reconciled_balance_and_transparent_carry_over_breakdown(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(FpkFinanceActual2026Seeder::class);

        $superadmin = User::where('email', 'superadmin@fpk.id')->firstOrFail();
        $bendahara = User::where('email', 'bendahara@fpk.id')->firstOrFail();

        foreach ([
            [$superadmin, 'admin.dashboard'],
            [$bendahara, 'attendance.dashboard'],
            [$bendahara, 'finance.transparency'],
            [$bendahara, 'finance.entries.index'],
        ] as [$user, $routeName]) {
            $this->actingAs($user)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('Saldo Kas Akhir')
                ->assertSee('Rp 819.000')
                ->assertSee('Saldo Awal (Carry-Over)')
                ->assertSee('Rp 500.000')
                ->assertSee('Rp 747.000')
                ->assertSee('Rp 428.000');
        }
    }

    public function test_monthly_grouped_matrix_renders_on_transparency_and_cash_dues_management_pages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(FpkFinanceActual2026Seeder::class);

        $bendahara = User::where('email', 'bendahara@fpk.id')->firstOrFail();

        foreach (['finance.transparency', 'finance.cash-dues.index'] as $routeName) {
            $this->actingAs($bendahara)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('Juli 2026')
                ->assertSee('Agustus 2026')
                ->assertSee('September 2026')
                ->assertSee('Oktober 2026')
                ->assertSee('Tunggakan')
                ->assertSee('Filter Matriks Kas');
        }
    }

    public function test_import_xlsx_glass_modal_is_restricted_to_bendahara_and_superadmin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superadmin = User::where('email', 'superadmin@fpk.id')->firstOrFail();
        $bendahara = User::where('email', 'bendahara@fpk.id')->firstOrFail();
        $admin = User::where('email', 'admin@fpk.id')->firstOrFail();
        $viewer = User::where('email', 'viewer@fpk.id')->firstOrFail();

        foreach ([$superadmin, $bendahara] as $manager) {
            foreach (['finance.entries.index', 'finance.cash-dues.index'] as $routeName) {
                $this->actingAs($manager)
                    ->get(route($routeName))
                    ->assertOk()
                    ->assertSee('data-open-import-xlsx', false)
                    ->assertSee('data-import-xlsx-modal', false)
                    ->assertSee('Import Excel (.xlsx)');
            }
        }

        foreach ([$admin, $viewer] as $nonManager) {
            foreach (['finance.entries.index', 'finance.cash-dues.index'] as $routeName) {
                $this->actingAs($nonManager)
                    ->get(route($routeName))
                    ->assertOk()
                    ->assertDontSee('data-open-import-xlsx', false)
                    ->assertDontSee('data-import-xlsx-modal', false);
            }
        }
    }
}
