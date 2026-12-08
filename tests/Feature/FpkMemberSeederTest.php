<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\CashDuesPayment;
use App\Models\CashDuesPeriod;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\FpkMember;
use App\Models\MentoringSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FpkMemberSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FpkMemberSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_exact_46_web_members_across_three_generations(): void
    {
        $this->seed(FpkMemberSeeder::class);
        $this->seed(FpkMemberSeeder::class);

        $this->assertSame(46, FpkMember::count());
        $this->assertSame(19, FpkMember::where('generation', 3)->count());
        $this->assertSame(15, FpkMember::where('generation', 2)->count());
        $this->assertSame(12, FpkMember::where('generation', 1)->count());
        $this->assertSame(19, FpkMember::active()->count());
        $this->assertSame(27, FpkMember::where('is_active', false)->count());

        $this->assertDatabaseHas('fpk_members', [
            'slug' => 'fpk-g3-m-jeffry-fadhil',
            'name' => 'M Jeffry Fadhil',
            'generation' => 3,
            'position' => 'Ketua',
            'division' => 'BPH Inti',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('fpk_members', [
            'slug' => 'fpk-g2-risky-firmansyah-manik',
            'name' => 'Risky Firmansyah Manik',
            'generation' => 2,
            'position' => 'Ketua',
            'division' => 'BPH Inti',
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('fpk_members', [
            'slug' => 'fpk-g1-muhammad-hiszat',
            'name' => 'Muhammad Hiszat',
            'generation' => 1,
            'position' => 'Wakil Ketua',
            'division' => 'BPH Inti',
            'is_active' => false,
        ]);
    }

    public function test_fpk_member_links_user_to_latest_generation_only_and_null_on_delete(): void
    {
        $user = User::factory()->role('bendahara')->create([
            'name' => 'Mutia Zahra Nasution',
        ]);

        $this->seed(FpkMemberSeeder::class);

        $gen3 = FpkMember::where('slug', 'fpk-g3-mutia-zahra-nasution')->firstOrFail();
        $gen2 = FpkMember::where('slug', 'fpk-g2-mutia-zahra-nasution')->firstOrFail();

        $this->assertSame($user->id, $gen3->user_id);
        $this->assertNull($gen2->user_id);
        $this->assertTrue($user->fpkMember->is($gen3));

        $user->delete();

        $this->assertNull($gen3->fresh()->user_id);
    }

    public function test_database_seeder_contains_only_four_base_roles_real_roster_and_zero_dummy_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertSame(1, User::where('role', 'superadmin')->count());
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(1, User::where('role', 'bendahara')->count());
        $this->assertSame(1, User::where('role', 'viewer')->count());

        $this->assertSame(46, FpkMember::count());
        $this->assertSame(19, FpkMember::active()->count());
        $this->assertSame(11, FinanceCategory::count());

        $this->assertSame(0, MentoringSession::count());
        $this->assertSame(0, Attendance::count());
        $this->assertSame(0, FinanceEntry::count());
        $this->assertSame(0, CashDuesPeriod::count());
        $this->assertSame(0, CashDuesPayment::count());
    }
}
