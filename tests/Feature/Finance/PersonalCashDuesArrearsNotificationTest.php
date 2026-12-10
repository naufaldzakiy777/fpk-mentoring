<?php

namespace Tests\Feature\Finance;

use App\Models\CashDuesPeriod;
use App\Models\FpkMember;
use App\Models\User;
use App\Services\Finance\CashDuesService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FpkFinanceActual2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalCashDuesArrearsNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_personal_arrears_notification_shows_only_for_logged_in_user_with_arrears_without_leaking_others(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(FpkFinanceActual2026Seeder::class);

        $naufalUser = User::where('email', 'superadmin@fpk.id')->firstOrFail(); // 12 paid, 4 unpaid = Rp 12.000
        $jeffryUser = User::where('email', 'admin@fpk.id')->firstOrFail(); // 8 paid, 8 unpaid = Rp 24.000
        $mutiaUser = User::where('email', 'bendahara@fpk.id')->firstOrFail(); // 16 paid, 0 unpaid
        $tegarUser = User::where('email', 'viewer@fpk.id')->firstOrFail(); // 16 paid, 0 unpaid
        $unlinkedUser = User::factory()->role('viewer')->create(['name' => 'Tamu Tanpa Roster']);

        $cashDues = app(CashDuesService::class);

        // Service unit checks
        $naufalArrears = $cashDues->getPersonalArrearsForUser($naufalUser);
        $this->assertTrue($naufalArrears['has_arrears']);
        $this->assertSame(4, $naufalArrears['unpaid_weeks_count']);
        $this->assertSame(12000, $naufalArrears['total_arrears_amount']);
        $this->assertCount(4, $naufalArrears['unpaid_periods']);
        $this->assertSame('Kas Oktober 2026 - Pekan 1', $naufalArrears['unpaid_periods'][0]['name']);

        $jeffryArrears = $cashDues->getPersonalArrearsForUser($jeffryUser);
        $this->assertTrue($jeffryArrears['has_arrears']);
        $this->assertSame(8, $jeffryArrears['unpaid_weeks_count']);
        $this->assertSame(24000, $jeffryArrears['total_arrears_amount']);
        $this->assertCount(8, $jeffryArrears['unpaid_periods']);

        $this->assertFalse($cashDues->getPersonalArrearsForUser($mutiaUser)['has_arrears']);
        $this->assertFalse($cashDues->getPersonalArrearsForUser($tegarUser)['has_arrears']);
        $this->assertFalse($cashDues->getPersonalArrearsForUser($unlinkedUser)['has_arrears']);

        // View Composer check: Naufal's shared view data & banner show ONLY his 4 unpaid weeks (Rp 12.000), zero leakage of Jeffry's arrears
        $naufalResponse = $this->actingAs($naufalUser)
            ->get(route('finance.transparency'))
            ->assertOk()
            ->assertViewHas('personalCashDuesArrears', function (array $data) use ($naufalUser): bool {
                return $data['has_arrears'] === true
                    && $data['unpaid_weeks_count'] === 4
                    && $data['total_arrears_amount'] === 12000
                    && $data['member_name'] === $naufalUser->name
                    && count($data['unpaid_periods']) === 4;
            });

        $html = $naufalResponse->getContent();
        $this->assertMatchesRegularExpression('/<section[^>]*data-personal-arrears-banner.*?<\/section>/s', $html);
        preg_match('/<section[^>]*data-personal-arrears-banner.*?<\/section>/s', $html, $bannerMatch);
        $bannerHtml = $bannerMatch[0] ?? '';

        $this->assertStringContainsString('4 pekan', $bannerHtml);
        $this->assertStringContainsString('Rp 12.000', $bannerHtml);
        $this->assertStringContainsString('Kas Oktober 2026 - Pekan 1', $bannerHtml);
        $this->assertStringContainsString('Kas Oktober 2026 - Pekan 4', $bannerHtml);
        $this->assertStringNotContainsString('8 pekan', $bannerHtml);
        $this->assertStringNotContainsString('Rp 24.000', $bannerHtml);
        $this->assertStringNotContainsString('Kas September 2026', $bannerHtml);
        $this->assertStringNotContainsString('M Jeffry Fadhil', $bannerHtml);

        // Fully paid user (Tegar) does NOT see the arrears banner at all
        $this->actingAs($tegarUser)
            ->get(route('finance.transparency'))
            ->assertOk()
            ->assertDontSee('data-personal-arrears-banner', false);

        // Fully paid user (Mutia) does NOT see the arrears banner
        $this->actingAs($mutiaUser)
            ->get(route('finance.transparency'))
            ->assertOk()
            ->assertDontSee('data-personal-arrears-banner', false);

        // Unlinked user does NOT see the arrears banner
        $this->actingAs($unlinkedUser)
            ->get(route('finance.transparency'))
            ->assertOk()
            ->assertDontSee('data-personal-arrears-banner', false);
    }

    public function test_personal_arrears_notification_disappears_automatically_once_all_periods_are_paid(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(FpkFinanceActual2026Seeder::class);

        $naufalUser = User::where('email', 'superadmin@fpk.id')->firstOrFail();
        $bendahara = User::where('email', 'bendahara@fpk.id')->firstOrFail();
        $naufalMember = FpkMember::where('user_id', $naufalUser->id)->firstOrFail();
        $cashDues = app(CashDuesService::class);

        // Before paying remaining periods -> banner visible
        $this->actingAs($naufalUser)
            ->get(route('finance.transparency'))
            ->assertOk()
            ->assertSee('data-personal-arrears-banner', false)
            ->assertSee('Rp 12.000');

        // Pay all 4 remaining unpaid periods for Naufal
        $arrearsBefore = $cashDues->getPersonalArrearsForUser($naufalUser);
        foreach ($arrearsBefore['unpaid_periods'] as $periodItem) {
            $period = CashDuesPeriod::findOrFail($periodItem['id']);
            $cashDues->markPaid($period, $naufalMember, $bendahara, 'Pelunasan tunggakan', $period->period_date->toDateString());
        }

        // Immediately zero arrears
        $arrearsAfter = $cashDues->getPersonalArrearsForUser($naufalUser);
        $this->assertFalse($arrearsAfter['has_arrears']);
        $this->assertSame(0, $arrearsAfter['unpaid_weeks_count']);
        $this->assertSame(0, $arrearsAfter['total_arrears_amount']);
        $this->assertSame([], $arrearsAfter['unpaid_periods']);

        // Banner completely gone on next request
        $this->actingAs($naufalUser)
            ->get(route('finance.transparency'))
            ->assertOk()
            ->assertDontSee('data-personal-arrears-banner', false);
    }
}
