<?php

namespace Tests\Feature\Finance;

use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\User;
use App\Services\Finance\FinanceLedgerService;
use Database\Seeders\FinanceCategorySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class FinanceLedgerImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function test_records_income_and_expense_with_monthly_code_sequence_and_ledger_balance(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $bendahara = User::factory()->role('bendahara')->create();
        $viewer = User::factory()->role('viewer')->create();
        $incomeCat = FinanceCategory::where('code', 'INC-DONASI')->firstOrFail();
        $expenseCat = FinanceCategory::where('code', 'EXP-KONSUMSI')->firstOrFail();

        $r1 = $this->actingAs($bendahara)
            ->postJson(route('finance.entries.store'), [
                'type' => 'income',
                'category_id' => $incomeCat->id,
                'amount' => 150000,
                'entry_date' => '2026-12-05',
                'description' => 'Donasi pembina FPK',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'FIN-202612-001');

        $r2 = $this->actingAs($bendahara)
            ->postJson(route('finance.entries.store'), [
                'type' => 'expense',
                'category_id' => $expenseCat->id,
                'amount' => 45000,
                'entry_date' => '2026-12-06',
                'description' => 'Konsumsi rapat mentoring',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'FIN-202612-002');

        $this->actingAs($bendahara)
            ->postJson(route('finance.entries.store'), [
                'type' => 'income',
                'category_id' => $incomeCat->id,
                'amount' => 50000,
                'entry_date' => '2027-01-03',
                'description' => 'Donasi awal tahun',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'FIN-202701-001');

        $this->actingAs($viewer)
            ->getJson(route('finance.entries.index'))
            ->assertOk()
            ->assertJsonPath('balance', 155000);

        $this->actingAs($viewer)
            ->getJson(route('finance.entries.show', $r1->json('data.id')))
            ->assertOk()
            ->assertJsonPath('data.code', 'FIN-202612-001');

        $this->assertSame(155000, app(FinanceLedgerService::class)->currentBalance());
        $this->assertNotNull($r2->json('data.id'));
    }

    public function test_rejects_invalid_amounts_category_mismatch_and_malicious_receipt_uploads(): void
    {
        $this->seed(FinanceCategorySeeder::class);
        Storage::fake('local');

        $bendahara = User::factory()->role('bendahara')->create();
        $admin = User::factory()->role('admin')->create();
        $incomeCat = FinanceCategory::where('code', 'INC-DONASI')->firstOrFail();
        $expenseCat = FinanceCategory::where('code', 'EXP-KONSUMSI')->firstOrFail();

        $this->actingAs($admin)
            ->postJson(route('finance.entries.store'), [
                'type' => 'income',
                'category_id' => $incomeCat->id,
                'amount' => 10000,
                'entry_date' => '2026-12-06',
                'description' => 'Admin tidak boleh input',
            ])
            ->assertForbidden();

        // Category type mismatch
        $this->actingAs($bendahara)
            ->postJson(route('finance.entries.store'), [
                'type' => 'income',
                'category_id' => $expenseCat->id,
                'amount' => 10000,
                'entry_date' => '2026-12-06',
                'description' => 'Mismatch kategori',
            ])
            ->assertUnprocessable();

        // Direct reversal creation forbidden
        $this->actingAs($bendahara)
            ->postJson(route('finance.entries.store'), [
                'type' => 'reversal',
                'category_id' => $incomeCat->id,
                'amount' => 10000,
                'entry_date' => '2026-12-06',
                'description' => 'Reversal langsung',
            ])
            ->assertUnprocessable();

        // Decimal or zero nominal rejected
        $this->actingAs($bendahara)
            ->postJson(route('finance.entries.store'), [
                'type' => 'income',
                'category_id' => $incomeCat->id,
                'amount' => '3000.50',
                'entry_date' => '2026-12-06',
                'description' => 'Nominal desimal',
            ])
            ->assertUnprocessable();

        // SVG XSS upload rejected
        $svgFile = UploadedFile::fake()->createWithContent('evil.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>');
        $this->actingAs($bendahara)
            ->postJson(route('finance.entries.store'), [
                'type' => 'expense',
                'category_id' => $expenseCat->id,
                'amount' => 12000,
                'entry_date' => '2026-12-06',
                'description' => 'Upload SVG berbahaya',
                'receipt' => $svgFile,
            ])
            ->assertUnprocessable();

        // PHP polyglot disguised as jpg rejected
        $phpFake = UploadedFile::fake()->createWithContent('nota.jpg', '<?php echo "pwned"; ?>');
        $this->actingAs($bendahara)
            ->postJson(route('finance.entries.store'), [
                'type' => 'expense',
                'category_id' => $expenseCat->id,
                'amount' => 12000,
                'entry_date' => '2026-12-06',
                'description' => 'Upload PHP palsu',
                'receipt' => $phpFake,
            ])
            ->assertUnprocessable();

        // Valid PNG receipt stored privately and downloadable by authenticated viewer
        $validPng = UploadedFile::fake()->createWithContent('nota-beli.png', base64_decode(self::TINY_PNG_BASE64));
        $stored = $this->actingAs($bendahara)
            ->postJson(route('finance.entries.store'), [
                'type' => 'expense',
                'category_id' => $expenseCat->id,
                'amount' => 25000,
                'entry_date' => '2026-12-06',
                'description' => 'Nota beli spanduk',
                'receipt' => $validPng,
            ])
            ->assertCreated();

        $entry = FinanceEntry::findOrFail($stored->json('data.id'));
        $this->assertNotNull($entry->receipt_path);
        Storage::disk('local')->assertExists($entry->receipt_path);

        $viewer = User::factory()->role('viewer')->create();
        $this->actingAs($viewer)
            ->get(route('finance.entries.receipt', $entry))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_ledger_is_strictly_immutable_and_supports_single_atomic_reversal(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $superadmin = User::factory()->role('superadmin')->create();
        $viewer = User::factory()->role('viewer')->create();
        $incomeCat = FinanceCategory::where('code', 'INC-DONASI')->firstOrFail();
        $expenseCat = FinanceCategory::where('code', 'EXP-KONSUMSI')->firstOrFail();

        $incomeId = $this->actingAs($superadmin)
            ->postJson(route('finance.entries.store'), [
                'type' => 'income',
                'category_id' => $incomeCat->id,
                'amount' => 100000,
                'entry_date' => '2026-12-06',
                'description' => 'Donasi awal',
            ])
            ->assertCreated()
            ->json('data.id');

        $expenseId = $this->actingAs($superadmin)
            ->postJson(route('finance.entries.store'), [
                'type' => 'expense',
                'category_id' => $expenseCat->id,
                'amount' => 30000,
                'entry_date' => '2026-12-06',
                'description' => 'Pengeluaran salah input',
            ])
            ->assertCreated()
            ->json('data.id');

        $incomeEntry = FinanceEntry::findOrFail($incomeId);
        $expenseEntry = FinanceEntry::findOrFail($expenseId);

        // HTTP edit and delete routes do not exist
        $this->actingAs($superadmin)->putJson("/finance/entries/{$incomeEntry->id}", ['amount' => 1])->assertStatus(405);
        $this->actingAs($superadmin)->deleteJson("/finance/entries/{$incomeEntry->id}")->assertStatus(405);

        // Eloquent layer rejects update and delete
        try {
            $incomeEntry->update(['amount' => 999]);
            $this->fail('Expected LogicException when updating FinanceEntry.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('immutable', strtolower($e->getMessage()));
        }

        try {
            $incomeEntry->delete();
            $this->fail('Expected LogicException when deleting FinanceEntry.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('deleted', strtolower($e->getMessage()));
        }

        // Database trigger layer rejects raw SQL update and delete
        try {
            DB::table('finance_entries')->where('id', $incomeEntry->id)->update(['amount' => 999]);
            $this->fail('Expected QueryException from DB immutability trigger on UPDATE.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('immutable', strtolower($e->getMessage()));
        }

        try {
            DB::table('finance_entries')->where('id', $incomeEntry->id)->delete();
            $this->fail('Expected QueryException from DB immutability trigger on DELETE.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('immutable', strtolower($e->getMessage()));
        }

        // Read-only role cannot reverse
        $this->actingAs($viewer)
            ->postJson(route('finance.entries.reverse', $expenseEntry), [
                'reason' => 'Viewer mencoba void',
            ])
            ->assertForbidden();

        // Reverse expense restores balance from 70000 back to 100000
        $revExpenseId = $this->actingAs($superadmin)
            ->postJson(route('finance.entries.reverse', $expenseEntry), [
                'reason' => 'Nominal pengeluaran keliru',
                'entry_date' => '2026-12-06',
            ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'reversal')
            ->assertJsonPath('data.reverses_entry_id', $expenseEntry->id)
            ->assertJsonPath('data.amount', 30000)
            ->json('data.id');

        $this->assertSame(100000, app(FinanceLedgerService::class)->currentBalance());

        // Double reversal blocked
        $this->actingAs($superadmin)
            ->postJson(route('finance.entries.reverse', $expenseEntry), [
                'reason' => 'Coba void dua kali',
            ])
            ->assertUnprocessable();

        // Reversing a reversal blocked
        $this->actingAs($superadmin)
            ->postJson(route('finance.entries.reverse', $revExpenseId), [
                'reason' => 'Coba void entri reversal',
            ])
            ->assertUnprocessable();

        // Reverse income brings balance to 0
        $this->actingAs($superadmin)
            ->postJson(route('finance.entries.reverse', $incomeEntry), [
                'reason' => 'Batal donasi',
                'entry_date' => '2026-12-06',
            ])
            ->assertCreated()
            ->assertJsonPath('data.reverses_entry_id', $incomeEntry->id);

        $this->assertSame(0, app(FinanceLedgerService::class)->currentBalance());
        $this->assertSame(4, FinanceEntry::count());
    }
}
