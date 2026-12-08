<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\FpkMember;
use App\Models\MentoringSession;
use App\Models\User;
use Database\Seeders\FpkMemberSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAndAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_and_purged_routes_return_not_found(): void
    {
        $superadmin = User::factory()->role('superadmin')->create();

        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();

        $this->actingAs($superadmin)->get('/mentor/dashboard')->assertNotFound();
        $this->actingAs($superadmin)->get('/mentee/dashboard')->assertNotFound();
        $this->actingAs($superadmin)->get('/admin/programs')->assertNotFound();
        $this->actingAs($superadmin)->get('/admin/groups')->assertNotFound();
        $this->actingAs($superadmin)->get('/admin/members')->assertNotFound();
        $this->actingAs($superadmin)->get('/admin/registrations')->assertNotFound();
        $this->actingAs($superadmin)->get('/admin/users')->assertNotFound();
        $this->actingAs($superadmin)->post('/attendance/join', ['join_code' => 'ABC123'])->assertNotFound();
    }

    public function test_role_access_matrix_for_superadmin_and_admin_modules(): void
    {
        $superadmin = User::factory()->role('superadmin')->create();
        $admin = User::factory()->role('admin')->create();
        $bendahara = User::factory()->role('bendahara')->create();
        $viewer = User::factory()->role('viewer')->create();

        $this->actingAs($superadmin)->get(route('admin.fpk-members.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.fpk-members.index'))->assertForbidden();
        $this->actingAs($bendahara)->get(route('admin.fpk-members.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('admin.fpk-members.index'))->assertForbidden();

        foreach ([$superadmin, $admin] as $manager) {
            $this->actingAs($manager)->get(route('admin.dashboard'))->assertOk();
            $this->actingAs($manager)->get(route('admin.sessions.index'))->assertOk();
            $this->actingAs($manager)->get(route('admin.reports.index'))->assertOk();
        }

        foreach ([$bendahara, $viewer] as $nonManager) {
            $this->actingAs($nonManager)->get(route('admin.dashboard'))->assertForbidden();
            $this->actingAs($nonManager)->get(route('admin.sessions.index'))->assertForbidden();
            $this->actingAs($nonManager)->get(route('admin.reports.index'))->assertForbidden();
        }
    }

    public function test_superadmin_centrally_manages_fpk_members_divisions_accounts_roles_and_active_toggle(): void
    {
        $this->seed(FpkMemberSeeder::class);

        $superadmin = User::factory()->role('superadmin')->create();
        $admin = User::factory()->role('admin')->create();
        $member = FpkMember::where('slug', 'fpk-g3-suclyn-agus-tirta')->firstOrFail();

        $this->actingAs($admin)
            ->patchJson(route('admin.fpk-members.toggle', $member))
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->patchJson(route('admin.fpk-members.toggle', $member))
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertFalse($member->fresh()->is_active);

        $this->actingAs($superadmin)
            ->putJson(route('admin.fpk-members.update', $member), [
                'position' => 'Koordinator Development',
                'division' => 'Development',
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.division', 'Development')
            ->assertJsonPath('data.is_active', true);

        $this->actingAs($superadmin)
            ->putJson(route('admin.fpk-members.account.upsert', $member), [
                'npm' => '25441060',
                'email' => 'suclyn@fpk.id',
                'role' => 'bendahara',
                'password' => 'secret123',
            ])
            ->assertOk()
            ->assertJsonPath('data.user.role', 'bendahara');

        $linkedUser = $member->fresh('user')->user;
        $this->assertNotNull($linkedUser);
        $this->assertSame('bendahara', $linkedUser->role);

        $this->actingAs($superadmin)
            ->putJson(route('admin.fpk-members.users.update', $superadmin), [
                'npm' => $superadmin->npm,
                'name' => $superadmin->name,
                'email' => $superadmin->email,
                'role' => 'viewer',
            ])
            ->assertUnprocessable();

        $this->actingAs($superadmin)
            ->deleteJson(route('admin.fpk-members.users.destroy', $superadmin))
            ->assertUnprocessable();
    }

    public function test_standalone_session_qr_svg_pin_permission_manual_edit_close_and_recap_across_all_four_roles(): void
    {
        $superadmin = User::factory()->role('superadmin')->create();
        $admin = User::factory()->role('admin')->create();
        $bendahara = User::factory()->role('bendahara')->create();
        $viewer = User::factory()->role('viewer')->create();

        $this->actingAs($admin)
            ->post(route('admin.sessions.open'), [
                'meeting_number' => 1,
                'title' => 'Koordinasi & Mentoring Rutin FPK',
                'late_after_minutes' => 15,
            ])
            ->assertRedirect();

        $session = MentoringSession::firstOrFail();

        $this->actingAs($admin)->get(route('admin.sessions.show', $session))->assertOk();
        $this->actingAs($admin)->getJson(route('admin.sessions.token', $session))
            ->assertOk()
            ->assertJsonPath('pin', $session->pin_code);

        $qrResponse = $this->actingAs($admin)->get(route('admin.sessions.qr', $session));
        $qrResponse->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', (string) $qrResponse->getContent());

        $this->actingAs($superadmin)
            ->post(route('attendance.scan.checkin'), [
                'session_id' => $session->id,
                'token' => $session->freshToken(),
            ])
            ->assertRedirect(route('attendance.dashboard'));

        $this->actingAs($admin)
            ->post(route('attendance.scan.checkin'), [
                'session_id' => $session->id,
                'pin' => $session->pin_code,
            ])
            ->assertRedirect(route('attendance.dashboard'));

        $this->actingAs($bendahara)
            ->post(route('attendance.permission', $session), [
                'note' => 'Rapat koordinasi kas',
            ])
            ->assertRedirect();

        $bendaharaAtt = Attendance::where('session_id', $session->id)
            ->where('user_id', $bendahara->id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.sessions.attendance.decide', [$session, $bendaharaAtt]), [
                'decision' => 'approve',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->put(route('admin.sessions.member.attendance', [$session, $viewer]), [
                'status' => 'terlambat',
                'note' => 'Datang terlambat',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.sessions.close', $session), [
                'summary' => 'Pembahasan alur absensi mandiri tanpa kelompok.',
            ])
            ->assertRedirect(route('admin.sessions.summary', $session));

        $this->assertDatabaseHas('attendances', ['session_id' => $session->id, 'user_id' => $superadmin->id, 'status' => 'hadir']);
        $this->assertDatabaseHas('attendances', ['session_id' => $session->id, 'user_id' => $admin->id, 'status' => 'hadir']);
        $this->assertDatabaseHas('attendances', ['session_id' => $session->id, 'user_id' => $bendahara->id, 'status' => 'izin']);
        $this->assertDatabaseHas('attendances', ['session_id' => $session->id, 'user_id' => $viewer->id, 'status' => 'terlambat']);

        foreach ([$superadmin, $admin, $bendahara, $viewer] as $user) {
            $this->actingAs($user)->get(route('attendance.dashboard'))->assertOk();
            $this->actingAs($user)->get(route('attendance.scan'))->assertOk();
            $this->actingAs($user)->get(route('attendance.history'))->assertOk();
            $this->actingAs($user)->get(route('attendance.recap'))->assertOk();
            $this->actingAs($user)->get(route('attendance.sessions.summary', $session))->assertOk();
        }
    }
}
