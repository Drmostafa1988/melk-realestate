<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PortalMember;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class Phase7AccountGovernanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_super_admin_can_block_owner_with_comment_enforce_immediate_lockout_and_reactivate(): void
    {
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();

        $member = PortalMember::query()->create([
            'name' => 'أ. طارق محمود',
            'email' => 'tarek.owner@example.com',
            'phone' => '01055667788',
            'phone_normalized' => '201055667788',
            'password' => 'Owner@2026!Init',
            'is_active' => true,
            'remember_token' => 'old-owner-token',
        ]);

        // Block owner with internal comment
        $secretInternalReason = 'تأخر في سداد قسط المرحلة الثالثة لمدة 45 يوماً';
        $this->actingAs($superAdmin)
            ->patch("/admin/portal/members/{$member->id}/toggle-status", [
                'is_active' => '0',
                'deactivation_reason' => $secretInternalReason,
            ])
            ->assertRedirect();

        $member->refresh();
        $this->assertFalse($member->is_active);
        $this->assertSame($secretInternalReason, $member->deactivation_reason);
        $this->assertNotNull($member->deactivated_at);
        $this->assertSame($superAdmin->id, $member->deactivated_by);
        $this->assertNotSame('old-owner-token', $member->remember_token);

        // Admin index displays the block comment cleanly
        $this->actingAs($superAdmin)
            ->get('/admin/portal/members?status=inactive')
            ->assertOk()
            ->assertSee($secretInternalReason);

        // Already-logged-in owner is kicked out immediately by EnsureMemberIsActive
        $this->actingAs($member, 'member')
            ->get('/portal')
            ->assertRedirect('/portal/login');

        // Blocked owner cannot log in AND internal admin comment is NEVER leaked publicly
        $loginRes = $this->post('/portal/login', [
            'identifier' => 'tarek.owner@example.com',
            'password' => 'Owner@2026!Init',
        ]);
        $loginRes->assertSessionHasErrors('identifier');
        $this->assertStringNotContainsString($secretInternalReason, (string) session('errors')->first('identifier'));

        // Reactivate owner cleanly clears deactivation state
        $this->actingAs($superAdmin)
            ->patch("/admin/portal/members/{$member->id}/toggle-status", [
                'is_active' => '1',
            ])
            ->assertRedirect();

        $member->refresh();
        $this->assertTrue($member->is_active);
        $this->assertNull($member->deactivation_reason);
        $this->assertNull($member->deactivated_at);
        $this->assertNull($member->deactivated_by);

        $this->assertTrue(AuditLog::query()->where('action', 'portal.member.deactivated')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'portal.member.activated')->exists());
    }

    public function test_super_admin_can_directly_edit_owner_username_email_phone_and_password(): void
    {
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();

        $member = PortalMember::query()->create([
            'name' => 'م. وليد حسن',
            'email' => 'waleed.old@example.com',
            'phone' => '01033445566',
            'phone_normalized' => '201033445566',
            'password' => 'OldPass@2026',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)
            ->put("/admin/portal/members/{$member->id}", [
                'name' => 'م. وليد حسن المعدل',
                'email' => 'waleed.new@example.com',
                'phone' => '01077889900',
                'preferred_locale' => 'ar',
                'is_active' => '1',
                'password' => 'NewOwner#2027',
                'must_change_password' => '0',
                'send_credentials_email' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('portal_credentials_flash');

        $member->refresh();
        $this->assertSame('waleed.new@example.com', $member->email);
        $this->assertSame('201077889900', $member->phone_normalized);
        $this->assertTrue(Hash::check('NewOwner#2027', $member->password));

        // Verify login works with the NEW email and NEW password
        $this->post('/portal/login', [
            'identifier' => 'waleed.new@example.com',
            'password' => 'NewOwner#2027',
        ])->assertRedirect('/portal');
    }

    public function test_rbac_blocks_sales_agent_from_toggling_owner_status(): void
    {
        $agent = User::query()->where('email', 'sales.agent@melkrealestate.eg')->firstOrFail();
        $member = PortalMember::query()->create([
            'name' => 'مالك محمي',
            'email' => 'protected.owner@example.com',
            'phone' => '01099001122',
            'phone_normalized' => '201099001122',
            'password' => 'Pass@2026!',
            'is_active' => true,
        ]);

        $this->actingAs($agent)
            ->patch("/admin/portal/members/{$member->id}/toggle-status", [
                'is_active' => '0',
                'deactivation_reason' => 'محاولة غير مصرح بها',
            ])
            ->assertForbidden();

        $this->assertTrue($member->fresh()->is_active);
    }

    public function test_super_admin_can_edit_team_user_email_password_and_toggle_active_status(): void
    {
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();
        $agent = User::query()->where('email', 'sales.agent@melkrealestate.eg')->firstOrFail();
        $agent->forceFill(['remember_token' => 'old-agent-token'])->save();

        // Update agent's email (username), password, and role
        $this->actingAs($superAdmin)
            ->put("/admin/users/{$agent->id}", [
                'name' => 'أ. سلمى طارق — محدث',
                'email' => 'salma.new@melkrealestate.eg',
                'phone' => '01199887766',
                'role' => 'sales_manager',
                'is_active' => '1',
                'password' => 'NewAgent2027!',
            ])
            ->assertRedirect();

        $agent->refresh();
        $this->assertSame('salma.new@melkrealestate.eg', $agent->email);
        $this->assertTrue(Hash::check('NewAgent2027!', $agent->password));
        $this->assertTrue($agent->hasRole('sales_manager'));
        $this->assertNotSame('old-agent-token', $agent->remember_token);

        // Toggle agent to inactive
        $this->actingAs($superAdmin)
            ->patch("/admin/users/{$agent->id}/toggle-status", [
                'is_active' => '0',
            ])
            ->assertRedirect();

        $agent->refresh();
        $this->assertFalse($agent->is_active);

        // Deactivated user cannot access admin dashboard
        $this->actingAs($agent)->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_super_admin_can_safely_change_own_email_and_password_with_current_password_guard(): void
    {
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/admin/profile')
            ->assertOk()
            ->assertSee('إعدادات حسابي والأمان');

        // 1) Changing email WITHOUT current password is rejected
        $this->actingAs($superAdmin)
            ->put('/admin/profile', [
                'name' => $superAdmin->name,
                'email' => 'ceo.new@melkrealestate.eg',
                'phone' => '01000000001',
            ])
            ->assertSessionHasErrors('current_password_for_email');
        $this->assertSame('admin@melkrealestate.eg', $superAdmin->fresh()->email);

        // 2) Changing email WITH wrong current password is rejected
        $this->actingAs($superAdmin)
            ->put('/admin/profile', [
                'name' => $superAdmin->name,
                'email' => 'ceo.new@melkrealestate.eg',
                'current_password_for_email' => 'WrongPassword123',
            ])
            ->assertSessionHasErrors('current_password_for_email');

        // 3) Changing email WITH correct current password succeeds
        $this->actingAs($superAdmin)
            ->put('/admin/profile', [
                'name' => 'المدير العام — مِلك (محدث)',
                'email' => 'ceo.new@melkrealestate.eg',
                'phone' => '01000000009',
                'current_password_for_email' => 'Melk@2026!Secure',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $superAdmin->refresh();
        $this->assertSame('ceo.new@melkrealestate.eg', $superAdmin->email);

        // 4) Changing password with wrong current password is rejected
        $this->actingAs($superAdmin)
            ->put('/admin/profile/password', [
                'current_password' => 'WrongPass999',
                'password' => 'SuperNew2027!',
                'password_confirmation' => 'SuperNew2027!',
            ])
            ->assertSessionHasErrors('current_password');

        // 5) Changing password with correct current password succeeds
        $this->actingAs($superAdmin)
            ->put('/admin/profile/password', [
                'current_password' => 'Melk@2026!Secure',
                'password' => 'SuperNew2027!',
                'password_confirmation' => 'SuperNew2027!',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $superAdmin->refresh();
        $this->assertTrue(Hash::check('SuperNew2027!', $superAdmin->password));
        $this->assertTrue(AuditLog::query()->where('action', 'admin.profile.password_changed')->exists());

        // 6) Primary super_admin STILL cannot be deactivated or deleted via /admin/users
        $this->actingAs($superAdmin)
            ->patch("/admin/users/{$superAdmin->id}/toggle-status", ['is_active' => '0'])
            ->assertForbidden();
        $this->actingAs($superAdmin)
            ->delete("/admin/users/{$superAdmin->id}")
            ->assertForbidden();

        // 7) Logout and verify login works with NEW email and NEW password
        $this->actingAs($superAdmin)->post('/admin/logout')->assertRedirect('/admin/login');
        $this->post('/admin/login', [
            'email' => 'ceo.new@melkrealestate.eg',
            'password' => 'SuperNew2027!',
        ])->assertRedirect('/admin');
    }

    public function test_anti_escalation_blocks_sales_manager_from_touching_super_admin_account(): void
    {
        $manager = User::query()->where('email', 'sales.manager@melkrealestate.eg')->firstOrFail();
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();

        $this->actingAs($manager)
            ->put("/admin/users/{$superAdmin->id}", [
                'name' => 'Hacked',
                'email' => 'hacked@example.com',
                'role' => 'sales_agent',
                'is_active' => '0',
            ])
            ->assertForbidden();

        $this->actingAs($manager)
            ->patch("/admin/users/{$superAdmin->id}/toggle-status", ['is_active' => '0'])
            ->assertForbidden();

        $this->assertTrue($superAdmin->fresh()->is_active);
        $this->assertSame('admin@melkrealestate.eg', $superAdmin->fresh()->email);
    }

    public function test_owner_self_password_change_triggers_scoped_admin_notification_and_audit_log(): void
    {
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();
        $agent = User::query()->where('email', 'sales.agent@melkrealestate.eg')->firstOrFail();

        $member = PortalMember::query()->create([
            'name' => 'م. سامح كامل',
            'email' => 'sameh.owner@example.com',
            'phone' => '01012349876',
            'phone_normalized' => '201012349876',
            'password' => 'TempPass@2026',
            'must_change_password' => true,
            'is_active' => true,
        ]);

        $newSecret = 'OwnerPrivate#2027';
        $this->actingAs($member, 'member')
            ->patch('/portal/password', [
                'current_password' => 'TempPass@2026',
                'password' => $newSecret,
                'password_confirmation' => $newSecret,
            ])
            ->assertRedirect();

        $member->refresh();
        $this->assertFalse($member->must_change_password);
        $this->assertTrue(Hash::check($newSecret, $member->password));

        // Super Admin receives the live alert (without leaking the plaintext password!)
        $notif = \App\Models\AdminNotification::query()
            ->where('user_id', $superAdmin->id)
            ->where('type', 'portal_password_changed')
            ->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('سامح كامل', $notif->title);
        $this->assertStringNotContainsString($newSecret, $notif->body);

        // Sales Agent (no portal.manage) does NOT receive this alert
        $this->assertFalse(
            \App\Models\AdminNotification::query()
                ->where('user_id', $agent->id)
                ->where('type', 'portal_password_changed')
                ->exists()
        );

        // Immutable AuditLog recorded without plaintext password
        $audit = AuditLog::query()->where('action', 'portal.member.password_changed_self')->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString($newSecret, json_encode($audit->new_values));
    }
}
