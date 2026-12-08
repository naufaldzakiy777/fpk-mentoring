<?php

namespace Tests\Feature\Finance;

use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FinanceEntry;
use App\Models\FpkMember;
use App\Models\MentoringSession;
use App\Models\User;
use App\Services\Finance\FinanceLedgerService;
use Database\Seeders\FinanceCategorySeeder;
use Database\Seeders\FpkMemberSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashDuesChecklistTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_cash_dues_operates_independently_of_mentoring_sessions_with_default_3000(): void
    {
        $this->seed(FpkMemberSeeder::class);
        $this->seed(FinanceCategorySeeder::class);

        $bendahara = User::factory()->role('bendahara')->create();
        $admin = User::factory()->role('admin')->create();
        $viewer = User::factory()->role('viewer')->create();

        $this->assertSame(0, MentoringSession::count());
        $this->assertSame(46, FpkMember::count());
        $this->assertSame(19, FpkMember::active()->count());

        $createRes = $this->actingAs($bendahara)
            ->postJson(route('finance.cash-dues.store'), [
                'name' => 'Kas Minggu Ke-1 Desember 2026',
                'period_date' => '2026-12-06',
                'due_date' => '2026-12-13',
                'notes' => 'Kas wajib mingguan FPK.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 3000)
            ->assertJsonPath('data.status', 'open');

        $periodId = $createRes->json('data.id');

        foreach ([$admin, $viewer] as $readOnly) {
            $this->actingAs($readOnly)
                ->getJson(route('finance.cash-dues.index'))
                ->assertOk()
                ->assertJsonCount(1, 'periods.data');

            $this->actingAs($readOnly)
                ->getJson(route('finance.cash-dues.show', $periodId))
                ->assertOk()
                ->assertJsonCount(19, 'checklist')
                ->assertJsonPath('summary.expected_total', 19 * 3000);

            $this->actingAs($readOnly)
                ->postJson(route('finance.cash-dues.store'), [
                    'name' => 'Ditolak',
                    'period_date' => '2026-12-13',
                ])
                ->assertForbidden();
        }
    }

    public function test_check_uncheck_and_recheck_atomically_create_income_and_reversal_ledger_entries(): void
    {
        $this->seed(FpkMemberSeeder::class);
        $this->seed(FinanceCategorySeeder::class);

        $bendahara = User::factory()->role('bendahara')->create();
        $viewer = User::factory()->role('viewer')->create();
        $memberA = FpkMember::where('slug', 'fpk-g3-mutia-zahra-nasution')->firstOrFail();
        $memberB = FpkMember::where('slug', 'fpk-g3-m-jeffry-fadhil')->firstOrFail();

        $periodId = $this->actingAs($bendahara)
            ->postJson(route('finance.cash-dues.store'), [
                'name' => 'Kas Minggu Ke-2 Desember 2026',
                'period_date' => '2026-12-13',
            ])
            ->assertCreated()
            ->json('data.id');

        $period = CashDuesPeriod::findOrFail($periodId);

        // Read-only cannot mark paid
        $this->actingAs($viewer)
            ->postJson(route('finance.cash-dues.pay', [$period, $memberA]))
            ->assertForbidden();

        // Check member A paid -> creates income 3000
        $payA = $this->actingAs($bendahara)
            ->postJson(route('finance.cash-dues.pay', [$period, $memberA]), [
                'paid_date' => '2026-12-13',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.amount', 3000);

        $firstIncomeId = $payA->json('data.finance_entry_id');
        $this->assertDatabaseHas('finance_entries', [
            'id' => $firstIncomeId,
            'type' => 'income',
            'amount' => 3000,
        ]);
        $this->assertSame(3000, app(FinanceLedgerService::class)->currentBalance());

        // Duplicate pay rejected without creating extra ledger entry
        $this->actingAs($bendahara)
            ->postJson(route('finance.cash-dues.pay', [$period, $memberA]))
            ->assertUnprocessable();
        $this->assertSame(1, FinanceEntry::count());

        // Toggle member B paid via PATCH endpoint
        $this->actingAs($bendahara)
            ->patchJson(route('finance.cash-dues.toggle', [$period, $memberB]), [
                'is_paid' => true,
                'paid_date' => '2026-12-13',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');
        $this->assertSame(6000, app(FinanceLedgerService::class)->currentBalance());

        // Uncheck member A -> creates reversal linked to firstIncomeId, balance drops to 3000
        $unpayA = $this->actingAs($bendahara)
            ->postJson(route('finance.cash-dues.unpay', [$period, $memberA]), [
                'reason' => 'Salah centang anggota',
                'entry_date' => '2026-12-13',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'reversed');

        $reversalId = $unpayA->json('data.reversal_entry_id');
        $this->assertDatabaseHas('finance_entries', [
            'id' => $reversalId,
            'type' => 'reversal',
            'amount' => 3000,
            'reverses_entry_id' => $firstIncomeId,
        ]);
        $this->assertSame(3000, app(FinanceLedgerService::class)->currentBalance());

        // Double unpay rejected
        $this->actingAs($bendahara)
            ->postJson(route('finance.cash-dues.unpay', [$period, $memberA]))
            ->assertUnprocessable();

        // Re-check member A -> creates brand new income entry while preserving old audit trail
        $repayA = $this->actingAs($bendahara)
            ->postJson(route('finance.cash-dues.pay', [$period, $memberA]), [
                'paid_date' => '2026-12-14',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'paid');

        $this->assertNotSame($firstIncomeId, $repayA->json('data.finance_entry_id'));
        $this->assertSame(6000, app(FinanceLedgerService::class)->currentBalance());
        $this->assertSame(4, FinanceEntry::count());
        $this->assertSame(2, CashDuesPayment::where('period_id', $period->id)->where('status', 'paid')->count());
    }

    public function test_closed_period_blocks_mutations_and_reopen_restores_management(): void
    {
        $this->seed(FpkMemberSeeder::class);
        $this->seed(FinanceCategorySeeder::class);

        $superadmin = User::factory()->role('superadmin')->create();
        $member = FpkMember::where('slug', 'fpk-g3-muhammad-naufal-dzakiy')->firstOrFail();

        $period = CashDuesPeriod::findOrFail(
            $this->actingAs($superadmin)
                ->postJson(route('finance.cash-dues.store'), [
                    'name' => 'Kas Minggu Ke-3 Desember 2026',
                    'period_date' => '2026-12-20',
                ])
                ->assertCreated()
                ->json('data.id')
        );

        $payRes = $this->actingAs($superadmin)
            ->postJson(route('finance.cash-dues.pay', [$period, $member]))
            ->assertCreated();

        $entryId = $payRes->json('data.finance_entry_id');

        // Cannot change nominal once paid payments exist
        $this->actingAs($superadmin)
            ->putJson(route('finance.cash-dues.update', $period), [
                'name' => 'Kas Minggu Ke-3 Desember 2026',
                'period_date' => '2026-12-20',
                'amount' => 5000,
            ])
            ->assertUnprocessable();

        // Close period
        $this->actingAs($superadmin)
            ->postJson(route('finance.cash-dues.close', $period))
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        // Closed period blocks unpay and direct ledger reversal of its entry
        $this->actingAs($superadmin)
            ->postJson(route('finance.cash-dues.unpay', [$period, $member]))
            ->assertUnprocessable();

        $this->actingAs($superadmin)
            ->postJson(route('finance.entries.reverse', $entryId), [
                'reason' => 'Coba void saat periode closed',
            ])
            ->assertUnprocessable();

        // Reopen allows unpay again
        $this->actingAs($superadmin)
            ->postJson(route('finance.cash-dues.reopen', $period))
            ->assertOk()
            ->assertJsonPath('data.status', 'open');

        $this->actingAs($superadmin)
            ->postJson(route('finance.cash-dues.unpay', [$period, $member]))
            ->assertOk()
            ->assertJsonPath('data.status', 'reversed');

        $this->assertSame(0, app(FinanceLedgerService::class)->currentBalance());
    }

    public function test_inactive_members_stay_in_directory_without_being_billed_or_payable_when_toggled(): void
    {
        $this->seed(FpkMemberSeeder::class);
        $this->seed(FinanceCategorySeeder::class);

        $superadmin = User::factory()->role('superadmin')->create();
        $bendahara = User::factory()->role('bendahara')->create();

        $archivedMember = FpkMember::where('slug', 'fpk-g1-risky-firmansyah-manik')->firstOrFail();
        $activeMember = FpkMember::where('slug', 'fpk-g3-rangga-aditya')->firstOrFail();

        $period = CashDuesPeriod::findOrFail(
            $this->actingAs($bendahara)
                ->postJson(route('finance.cash-dues.store'), [
                    'name' => 'Kas Minggu Ke-4 Desember 2026',
                    'period_date' => '2026-12-27',
                ])
                ->assertCreated()
                ->json('data.id')
        );

        $this->actingAs($bendahara)
            ->postJson(route('finance.cash-dues.pay', [$period, $archivedMember]))
            ->assertUnprocessable();

        $this->actingAs($superadmin)
            ->patchJson(route('admin.fpk-members.toggle', $activeMember))
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertSame(46, FpkMember::count());
        $this->assertSame(18, FpkMember::active()->count());

        $this->actingAs($bendahara)
            ->getJson(route('finance.cash-dues.index'))
            ->assertOk()
            ->assertJsonPath('active_members_count', 18);

        $this->actingAs($bendahara)
            ->getJson(route('finance.cash-dues.show', $period))
            ->assertOk()
            ->assertJsonCount(18, 'checklist')
            ->assertJsonPath('summary.total_members', 18)
            ->assertJsonPath('summary.expected_total', 18 * 3000);

        $this->actingAs($bendahara)
            ->getJson(route('finance.transparency'))
            ->assertOk()
            ->assertJsonPath('matrix_count', 18);

        $this->actingAs($bendahara)
            ->postJson(route('finance.cash-dues.pay', [$period, $activeMember]))
            ->assertUnprocessable();

        $this->actingAs($bendahara)
            ->patchJson(route('finance.cash-dues.toggle', [$period, $activeMember]), [
                'is_paid' => true,
            ])
            ->assertUnprocessable();

        $this->assertSame(0, FinanceEntry::count());
    }
}
