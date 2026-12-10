<?php

namespace Tests\Feature\Finance;

use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\User;
use Database\Seeders\FinanceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceAuthorizationAndCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_initial_categories_idempotently(): void
    {
        $this->seed(FinanceCategorySeeder::class);
        $this->seed(FinanceCategorySeeder::class);

        $this->assertSame(15, FinanceCategory::count());
        $this->assertSame(6, FinanceCategory::where('type', 'income')->count());
        $this->assertSame(9, FinanceCategory::where('type', 'expense')->count());

        $this->assertDatabaseHas('finance_categories', [
            'code' => FinanceCategory::KAS_MINGGUAN_CODE,
            'slug' => FinanceCategory::KAS_MINGGUAN_SLUG,
            'type' => 'income',
            'is_system' => true,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('finance_categories', [
            'code' => FinanceCategory::SALDO_AWAL_CODE,
            'slug' => FinanceCategory::SALDO_AWAL_SLUG,
            'type' => 'income',
            'is_system' => true,
            'is_active' => true,
        ]);
    }

    public function test_role_access_matrix_for_finance_categories(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $superadmin = User::factory()->role('superadmin')->create();
        $bendahara = User::factory()->role('bendahara')->create();
        $admin = User::factory()->role('admin')->create();
        $viewer = User::factory()->role('viewer')->create();
        $category = FinanceCategory::where('code', 'EXP-KONSUMSI')->firstOrFail();

        $this->get(route('finance.categories.index'))->assertRedirect(route('login'));

        foreach ([$superadmin, $bendahara, $admin, $viewer] as $user) {
            $this->actingAs($user)
                ->getJson(route('finance.categories.index'))
                ->assertOk()
                ->assertJsonStructure(['categories']);
        }

        foreach ([$admin, $viewer] as $readOnlyUser) {
            $this->actingAs($readOnlyUser)
                ->postJson(route('finance.categories.store'), [
                    'name' => 'Kategori Ditolak',
                    'type' => 'expense',
                ])
                ->assertForbidden();

            $this->actingAs($readOnlyUser)
                ->putJson(route('finance.categories.update', $category), [
                    'name' => 'Edit Ditolak',
                    'type' => 'expense',
                ])
                ->assertForbidden();

            $this->actingAs($readOnlyUser)
                ->patchJson(route('finance.categories.toggle', $category))
                ->assertForbidden();

            $this->actingAs($readOnlyUser)
                ->deleteJson(route('finance.categories.destroy', $category))
                ->assertForbidden();
        }

        foreach ([$superadmin, $bendahara] as $index => $manager) {
            $createResponse = $this->actingAs($manager)
                ->postJson(route('finance.categories.store'), [
                    'name' => 'Sewa Proyektor '.$index,
                    'type' => 'expense',
                    'description' => 'Sewa proyektor kegiatan mentoring.',
                ])
                ->assertCreated()
                ->assertJsonPath('data.type', 'expense');

            $createdId = $createResponse->json('data.id');

            $this->actingAs($manager)
                ->putJson(route('finance.categories.update', $createdId), [
                    'name' => 'Sewa LCD '.$index,
                    'type' => 'expense',
                    'description' => 'Diperbarui.',
                ])
                ->assertOk()
                ->assertJsonPath('data.name', 'Sewa LCD '.$index);

            $this->actingAs($manager)
                ->patchJson(route('finance.categories.toggle', $createdId))
                ->assertOk()
                ->assertJsonPath('data.is_active', false);

            $this->actingAs($manager)
                ->deleteJson(route('finance.categories.destroy', $createdId))
                ->assertOk();

            $this->assertDatabaseMissing('finance_categories', ['id' => $createdId]);
        }
    }

    public function test_category_integrity_protects_system_and_referenced_categories(): void
    {
        $this->seed(FinanceCategorySeeder::class);

        $bendahara = User::factory()->role('bendahara')->create();
        $systemCategory = FinanceCategory::where('code', FinanceCategory::KAS_MINGGUAN_CODE)->firstOrFail();
        $expenseCategory = FinanceCategory::where('code', 'EXP-KONSUMSI')->firstOrFail();

        $this->actingAs($bendahara)
            ->postJson(route('finance.categories.store'), [
                'name' => 'Konsumsi Mentoring',
                'type' => 'expense',
            ])
            ->assertUnprocessable();

        $this->actingAs($bendahara)
            ->putJson(route('finance.categories.update', $systemCategory), [
                'name' => 'Kas Mingguan Wajib',
                'type' => 'expense',
            ])
            ->assertUnprocessable();

        $this->actingAs($bendahara)
            ->patchJson(route('finance.categories.toggle', $systemCategory))
            ->assertUnprocessable();

        $this->actingAs($bendahara)
            ->deleteJson(route('finance.categories.destroy', $systemCategory))
            ->assertUnprocessable();

        FinanceEntry::create([
            'code' => 'FIN-202612-001',
            'type' => 'expense',
            'category_id' => $expenseCategory->id,
            'amount' => 25000,
            'entry_date' => '2026-12-06',
            'description' => 'Beli air mineral rapat BPH',
            'created_by' => $bendahara->id,
        ]);

        $this->actingAs($bendahara)
            ->putJson(route('finance.categories.update', $expenseCategory), [
                'name' => 'Konsumsi Kegiatan',
                'type' => 'income',
            ])
            ->assertUnprocessable();

        $this->actingAs($bendahara)
            ->deleteJson(route('finance.categories.destroy', $expenseCategory))
            ->assertUnprocessable();
    }
}
