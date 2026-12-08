<?php

namespace Tests\Feature\Finance;

use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\FpkMember;
use App\Models\User;
use App\Services\Finance\CashDuesService;
use App\Services\Finance\FinanceLedgerService;
use Database\Seeders\FinanceCategorySeeder;
use Database\Seeders\FpkMemberSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceBladeViewsTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function test_guest_is_redirected_to_login_from_all_finance_pages(): void
    {
        $routes = [
            route('finance.transparency'),
            route('finance.entries.index'),
            route('finance.categories.index'),
            route('finance.cash-dues.index'),
            route('finance.reports.index'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_transparency_page_renders_ledger_void_receipt_and_dues_matrix_for_all_four_roles(): void
    {
        $this->seed(FpkMemberSeeder::class);
        $this->seed(FinanceCategorySeeder::class);
        Storage::fake('local');

        $superadmin = User::factory()->role('superadmin')->create();
        $admin = User::factory()->role('admin')->create();
        $bendahara = User::factory()->role('bendahara')->create();
        $viewer = User::factory()->role('viewer')->create();

        $ledger = app(FinanceLedgerService::class);
        $dues = app(CashDuesService::class);

        $incomeCat = FinanceCategory::where('code', 'INC-DONASI')->firstOrFail();
        $expenseCat = FinanceCategory::where('code', 'EXP-KONSUMSI')->firstOrFail();

        $income = $ledger->recordEntry([
            'type' => 'income',
            'category_id' => $incomeCat->id,
            'amount' => 150000,
            'entry_date' => '2026-12-02',
            'description' => 'Donasi pembina kegiatan',
        ], $bendahara);

        $png = UploadedFile::fake()->createWithContent('nota-konsumsi.png', base64_decode(self::TINY_PNG_BASE64));
        $expense = $ledger->recordEntry([
            'type' => 'expense',
            'category_id' => $expenseCat->id,
            'amount' => 45000,
            'entry_date' => '2026-12-03',
            'description' => 'Beli konsumsi mentoring',
        ], $bendahara, $png);

        $voidTarget = $ledger->recordEntry([
            'type' => 'expense',
            'category_id' => $expenseCat->id,
            'amount' => 12000,
            'entry_date' => '2026-12-04',
            'description' => 'Input ganda konsumsi',
        ], $bendahara);

        $reversal = $ledger->reverseEntry($voidTarget, $bendahara, 'Salah catat nominal', '2026-12-04');

        $period = $dues->createPeriod([
            'name' => 'Kas Pekan 1 Desember 2026',
            'period_date' => '2026-12-06',
        ], $bendahara);

        $paidMember = FpkMember::where('generation', 3)->orderBy('name')->firstOrFail();
        $dues->markPaid($period, $paidMember, $bendahara, null, '2026-12-06');

        // Expected balance: 150000 - 45000 + 3000 = 108000
        foreach ([$superadmin, $admin, $bendahara, $viewer] as $user) {
            $this->actingAs($user)
                ->get(route('finance.transparency'))
                ->assertOk()
                ->assertViewIs('finance.transparency')
                ->assertSee('Rp 108.000')
                ->assertSee('+Rp 153.000')
                ->assertSee('-Rp 45.000')
                ->assertSee($income->code)
                ->assertSee($expense->code)
                ->assertSee($voidTarget->code)
                ->assertSee($reversal->code)
                ->assertSee('Dibatalkan (Void)')
                ->assertSee('Koreksi / Reversal')
                ->assertSee('Lihat Nota')
                ->assertSee(str_replace('/', '\/', route('finance.entries.receipt', $expense)), false)
                ->assertSee($period->name)
                ->assertSee($paidMember->name)
                ->assertSee('Lunas')
                ->assertSee('Belum');
        }

        // Verify generation & dues status filter on transparency matrix
        $this->actingAs($viewer)
            ->get(route('finance.transparency', ['generation' => 3, 'dues_status' => 'complete']))
            ->assertOk()
            ->assertSee($paidMember->name);
    }

    public function test_management_views_and_web_mutations_work_for_superadmin_and_bendahara_and_block_readonly_roles(): void
    {
        $this->seed(FpkMemberSeeder::class);
        $this->seed(FinanceCategorySeeder::class);
        Storage::fake('local');

        $superadmin = User::factory()->role('superadmin')->create();
        $bendahara = User::factory()->role('bendahara')->create();
        $admin = User::factory()->role('admin')->create();
        $viewer = User::factory()->role('viewer')->create();

        $incomeCat = FinanceCategory::where('code', 'INC-DONASI')->firstOrFail();
        $expenseCat = FinanceCategory::where('code', 'EXP-KONSUMSI')->firstOrFail();
        $member = FpkMember::where('generation', 3)->orderBy('name')->firstOrFail();

        // Bendahara creates an entry with PNG receipt via standard web form POST
        $png = UploadedFile::fake()->createWithContent('nota.png', base64_decode(self::TINY_PNG_BASE64));
        $this->actingAs($bendahara)
            ->post(route('finance.entries.store'), [
                'type' => 'income',
                'category_id' => $incomeCat->id,
                'amount' => 75000,
                'entry_date' => '2026-12-05',
                'description' => 'Sumbangan alumni FPK',
                'receipt' => $png,
            ])
            ->assertRedirect();

        $entry = FinanceEntry::latest('id')->firstOrFail();

        // Superadmin creates a cash dues period and marks member paid via web POST
        $this->actingAs($superadmin)
            ->post(route('finance.cash-dues.store'), [
                'name' => 'Kas Pekan 2 Desember 2026',
                'period_date' => '2026-12-13',
                'amount' => 3000,
            ])
            ->assertRedirect();

        $period = CashDuesPeriod::latest('id')->firstOrFail();

        $this->actingAs($superadmin)
            ->post(route('finance.cash-dues.pay', [$period, $member]))
            ->assertRedirect();

        // Superadmin & Bendahara see full management views and mutation controls
        foreach ([$superadmin, $bendahara] as $manager) {
            $this->actingAs($manager)
                ->get(route('finance.entries.index'))
                ->assertOk()
                ->assertViewIs('finance.entries.index')
                ->assertSee('Catat Transaksi Baru')
                ->assertSee(route('finance.entries.store'), false)
                ->assertSee('Void / Koreksi');

            $this->actingAs($manager)
                ->get(route('finance.entries.show', $entry))
                ->assertOk()
                ->assertViewIs('finance.entries.show')
                ->assertSee($entry->code)
                ->assertSee('Void / Koreksi Transaksi');

            $this->actingAs($manager)
                ->get(route('finance.categories.index'))
                ->assertOk()
                ->assertViewIs('finance.categories.index')
                ->assertSee('Tambah Kategori Baru')
                ->assertSee(route('finance.categories.store'), false);

            $this->actingAs($manager)
                ->get(route('finance.cash-dues.index'))
                ->assertOk()
                ->assertViewIs('finance.cash-dues.index')
                ->assertSee('Buat Periode Kas')
                ->assertSee($period->name);

            $this->actingAs($manager)
                ->get(route('finance.cash-dues.show', [
                    'period' => $period,
                    'generation' => 3,
                    'payment_status' => 'paid',
                ]))
                ->assertOk()
                ->assertViewIs('finance.cash-dues.show')
                ->assertSee($member->name)
                ->assertSee('Batalkan Lunas');

            $this->actingAs($manager)
                ->get(route('finance.reports.index', ['date_from' => '2026-12-01', 'date_to' => '2026-12-31']))
                ->assertOk()
                ->assertViewIs('finance.reports.index')
                ->assertSee('Export CSV LPJ')
                ->assertSee(route('finance.reports.export', ['date_from' => '2026-12-01', 'date_to' => '2026-12-31']));
        }

        // Admin & Viewer receive read-only HTML without mutation forms and get 403 on write endpoints
        foreach ([$admin, $viewer] as $readOnly) {
            $this->actingAs($readOnly)
                ->get(route('finance.entries.index'))
                ->assertOk()
                ->assertDontSee('Catat Transaksi Baru')
                ->assertDontSee('id="create-entry-panel"', false)
                ->assertDontSee('Simpan ke Buku Besar')
                ->assertDontSee('id="void-entry-dialog"', false)
                ->assertDontSee('Void / Koreksi');

            $this->actingAs($readOnly)
                ->get(route('finance.categories.index'))
                ->assertOk()
                ->assertDontSee('Tambah Kategori Baru')
                ->assertDontSee('id="create-category-panel"', false)
                ->assertDontSee('Simpan Kategori');

            $this->actingAs($readOnly)
                ->get(route('finance.cash-dues.show', $period))
                ->assertOk()
                ->assertDontSee('Tandai Lunas')
                ->assertDontSee('Batalkan Lunas');

            $this->actingAs($readOnly)
                ->post(route('finance.entries.store'), [
                    'type' => 'expense',
                    'category_id' => $expenseCat->id,
                    'amount' => 5000,
                    'entry_date' => '2026-12-06',
                    'description' => 'Tidak diizinkan',
                ])
                ->assertForbidden();

            $this->actingAs($readOnly)
                ->post(route('finance.entries.reverse', $entry), ['reason' => 'Tidak diizinkan'])
                ->assertForbidden();

            $this->actingAs($readOnly)
                ->post(route('finance.categories.store'), ['name' => 'Ditolak', 'type' => 'expense'])
                ->assertForbidden();

            $this->actingAs($readOnly)
                ->post(route('finance.cash-dues.store'), ['name' => 'Ditolak', 'period_date' => '2026-12-20'])
                ->assertForbidden();

            $this->actingAs($readOnly)
                ->post(route('finance.cash-dues.unpay', [$period, $member]))
                ->assertForbidden();
        }
    }

    public function test_dashboards_and_sidebar_integrate_finance_summary_card_and_role_navigation(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $superadmin = User::factory()->role('superadmin')->create();
        $admin = User::factory()->role('admin')->create();
        $bendahara = User::factory()->role('bendahara')->create();
        $viewer = User::factory()->role('viewer')->create();

        $incomeCat = FinanceCategory::where('code', 'INC-DONASI')->firstOrFail();
        app(FinanceLedgerService::class)->recordEntry([
            'type' => 'income',
            'category_id' => $incomeCat->id,
            'amount' => 225000,
            'entry_date' => '2026-12-06',
            'description' => 'Saldo awal dashboard',
        ], $bendahara);

        // Superadmin on admin.dashboard sees balance card + full finance sidebar links
        $this->actingAs($superadmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Saldo Kas FPK')
            ->assertSee('Rp 225.000')
            ->assertSee('Transparansi Kas')
            ->assertSee('Buku Besar Kas')
            ->assertSee('Kas Mingguan')
            ->assertSee('Kategori Kas');

        // Admin on admin.dashboard sees balance card + read-only finance links only
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Saldo Kas FPK')
            ->assertSee('Rp 225.000')
            ->assertSee('Transparansi Kas')
            ->assertSee('Laporan & LPJ Kas')
            ->assertDontSee('Kategori Kas')
            ->assertDontSee('Buku Besar Kas');

        // Bendahara on attendance.dashboard sees balance card + full finance sidebar links
        $this->actingAs($bendahara)
            ->get(route('attendance.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Saldo Kas FPK')
            ->assertSee('Rp 225.000')
            ->assertSee('Transparansi Kas')
            ->assertSee('Buku Besar Kas')
            ->assertSee('Kas Mingguan')
            ->assertSee('Kategori Kas');

        // Viewer on attendance.dashboard sees balance card + read-only finance links only
        $this->actingAs($viewer)
            ->get(route('attendance.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Saldo Kas FPK')
            ->assertSee('Rp 225.000')
            ->assertSee('Transparansi Kas')
            ->assertSee('Laporan & LPJ Kas')
            ->assertDontSee('Kategori Kas')
            ->assertDontSee('Buku Besar Kas');
    }
}
