<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\RbacCatalog;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class Phase8DynamicRbacMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_super_admin_can_create_custom_role_assign_to_user_and_enforce_granular_permissions(): void
    {
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();

        $this->actingAs($superAdmin)
            ->post('/admin/roles', [
                'label_ar' => 'مسؤول تسويق و Pixels',
                'description_ar' => 'إدارة البيكسلز والتحليلات فقط',
                'hierarchy_level' => 55,
                'permissions' => ['dashboard.view', 'marketing.manage'],
            ])
            ->assertRedirect();

        $customRole = Role::query()->where('label_ar', 'مسؤول تسويق و Pixels')->firstOrFail();
        $this->assertFalse((bool) $customRole->is_system);
        $this->assertSame(55, (int) $customRole->hierarchy_level);
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'marketing.manage'],
            $customRole->permissions()->pluck('name')->all()
        );

        // Create a team member with the newly created custom role
        $this->actingAs($superAdmin)
            ->post('/admin/users', [
                'name' => 'أ. نورهان — تسويق',
                'email' => 'marketer@melkrealestate.eg',
                'password' => 'Marketer2027!',
                'role' => $customRole->name,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $marketer = User::query()->where('email', 'marketer@melkrealestate.eg')->firstOrFail();
        $this->assertTrue($marketer->hasRole($customRole->name));

        // Marketer CAN access Dashboard & Marketing Hub (including config update)
        $this->actingAs($marketer)->get('/admin')->assertOk();
        $this->actingAs($marketer)->get('/admin/marketing')->assertOk();

        // Marketer is STRICTLY BLOCKED from Settings, Emails, Portal, Users, and Leads
        $this->actingAs($marketer)->get('/admin/settings')->assertForbidden();
        $this->actingAs($marketer)->get('/admin/emails')->assertForbidden();
        $this->actingAs($marketer)->get('/admin/users')->assertForbidden();
        $this->actingAs($marketer)->get('/admin/portal/unions')->assertForbidden();
        $this->actingAs($marketer)->get('/admin/leads')->assertForbidden();

        $this->assertTrue(AuditLog::query()->where('action', 'role.created')->exists());
    }

    public function test_deploy_seeder_preserves_super_admin_role_customizations_custom_roles_and_changed_admin_email(): void
    {
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();
        $salesManagerRole = Role::query()->where('name', 'sales_manager')->firstOrFail();

        // 1) Super Admin customizes system role `sales_manager` (removes portal.manage, adds marketing.manage, renames)
        $this->actingAs($superAdmin)
            ->put("/admin/roles/{$salesManagerRole->id}", [
                'label_ar' => 'مدير مبيعات وتطوير',
                'description_ar' => 'صلاحيات مخصصة من المدير العام',
                'hierarchy_level' => 75,
                'permissions' => ['dashboard.view', 'leads.view', 'leads.manage', 'marketing.manage'],
            ])
            ->assertRedirect();

        // 2) Super Admin creates a custom role
        $this->actingAs($superAdmin)
            ->post('/admin/roles', [
                'label_ar' => 'مراجع مالي',
                'description_ar' => 'متابعة بوابة الملاك فقط',
                'hierarchy_level' => 60,
                'permissions' => ['dashboard.view', 'portal.manage'],
            ])
            ->assertRedirect();

        // 3) Super Admin changes their own email away from default
        $superAdmin->forceFill(['email' => 'ceo@melk.eg'])->save();

        // 4) SIMULATE deploy.sh running RolesAndPermissionsSeeder again!
        $this->seed(RolesAndPermissionsSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Verify `sales_manager` customizations were 100% PRESERVED!
        $salesManagerRole->refresh();
        $this->assertSame('مدير مبيعات وتطوير', $salesManagerRole->label_ar);
        $this->assertSame(75, (int) $salesManagerRole->hierarchy_level);
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'leads.view', 'leads.manage', 'marketing.manage'],
            $salesManagerRole->permissions()->pluck('name')->all()
        );

        // Verify custom role was 100% PRESERVED!
        $auditorRole = Role::query()->where('label_ar', 'مراجع مالي')->first();
        $this->assertNotNull($auditorRole);
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'portal.manage'],
            $auditorRole->permissions()->pluck('name')->all()
        );

        // Verify old default admin@melkrealestate.eg was NOT resurrected!
        $this->assertFalse(User::query()->where('email', 'admin@melkrealestate.eg')->exists());
        $this->assertTrue(User::query()->where('email', 'ceo@melk.eg')->where('is_super_admin', true)->exists());

        // Verify super_admin still holds all catalog permissions
        $superRole = Role::query()->where('name', 'super_admin')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            RbacCatalog::allPermissionNames(),
            $superRole->permissions()->pluck('name')->all()
        );
    }

    public function test_super_admin_role_is_immutable_and_system_or_in_use_roles_cannot_be_deleted(): void
    {
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();
        $superRole = Role::query()->where('name', 'super_admin')->firstOrFail();
        $salesManagerRole = Role::query()->where('name', 'sales_manager')->firstOrFail();

        // Nobody can modify or delete `super_admin` role
        $this->actingAs($superAdmin)
            ->put("/admin/roles/{$superRole->id}", [
                'label_ar' => 'Hacked Super',
                'hierarchy_level' => 50,
                'permissions' => ['dashboard.view'],
            ])
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->delete("/admin/roles/{$superRole->id}")
            ->assertForbidden();

        // System role `sales_manager` cannot be deleted
        $this->actingAs($superAdmin)
            ->delete("/admin/roles/{$salesManagerRole->id}")
            ->assertSessionHasErrors('role');
        $this->assertNotNull(Role::query()->find($salesManagerRole->id));

        // Custom role with an assigned user cannot be deleted until user is moved
        $customRole = Role::query()->create([
            'name' => 'temp_auditor',
            'guard_name' => 'web',
            'label_ar' => 'مراجع مؤقت',
            'hierarchy_level' => 40,
            'is_system' => false,
        ]);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($customRole);

        $this->actingAs($superAdmin)
            ->delete("/admin/roles/{$customRole->id}")
            ->assertSessionHasErrors('role');
        $this->assertNotNull(Role::query()->find($customRole->id));

        // Once user is moved, custom role deletes cleanly
        $user->syncRoles(['sales_agent']);
        $this->actingAs($superAdmin)
            ->delete("/admin/roles/{$customRole->id}")
            ->assertRedirect();
        $this->assertNull(Role::query()->find($customRole->id));
    }

    public function test_per_user_direct_permission_grant_and_delegated_anti_escalation(): void
    {
        $superAdmin = User::query()->where('is_super_admin', true)->firstOrFail();
        $agent = User::query()->where('email', 'sales.agent@melkrealestate.eg')->firstOrFail();

        // Grant `emails.manage` directly to this single sales agent
        $this->actingAs($superAdmin)
            ->put("/admin/users/{$agent->id}", [
                'name' => $agent->name,
                'email' => $agent->email,
                'role' => 'sales_agent',
                'is_active' => '1',
                'sync_direct_permissions' => '1',
                'direct_permissions' => ['emails.manage'],
            ])
            ->assertRedirect();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($agent->fresh())->get('/admin/emails')->assertOk();
        $this->actingAs($agent->fresh())->get('/admin/settings')->assertForbidden();

        // Delegated manager with `users.manage` at level 70 (WITHOUT `audit.view`) CANNOT escalate permissions or level
        $delegatedRole = Role::query()->create([
            'name' => 'hr_delegated',
            'guard_name' => 'web',
            'label_ar' => 'منسق فريق',
            'hierarchy_level' => 65,
            'is_system' => false,
        ]);
        $delegatedRole->syncPermissions(['dashboard.view', 'users.manage']);
        $delegatedUser = User::factory()->create(['is_active' => true]);
        $delegatedUser->assignRole($delegatedRole);

        // Cannot create role at level >= 65
        $this->actingAs($delegatedUser)
            ->post('/admin/roles', [
                'label_ar' => 'دور مصعد',
                'hierarchy_level' => 70,
                'permissions' => ['dashboard.view'],
            ])
            ->assertSessionHasErrors('hierarchy_level');

        // Cannot grant permission (`audit.view`) that actor does not hold
        $this->actingAs($delegatedUser)
            ->post('/admin/roles', [
                'label_ar' => 'دور سرقة صلاحيات',
                'hierarchy_level' => 40,
                'permissions' => ['dashboard.view', 'audit.view'],
            ])
            ->assertSessionHasErrors('permissions.1');
    }
}
