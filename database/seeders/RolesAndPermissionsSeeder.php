<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            'leads.view',
            'leads.view_own',
            'leads.manage',
            'leads.delete',
            'leads.export',
            'projects.manage',
            'portal.manage',
            'calculator.manage',
            'testimonials.manage',
            'faqs.manage',
            'blog.manage',
            'content.manage',
            'settings.manage',
            'users.manage',
            'audit.view',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions($permissions);

        $salesManager = Role::query()->firstOrCreate(['name' => 'sales_manager', 'guard_name' => 'web']);
        $salesManager->syncPermissions([
            'dashboard.view',
            'leads.view',
            'leads.view_own',
            'leads.manage',
            'leads.export',
            'projects.manage',
            'portal.manage',
        ]);

        $salesAgent = Role::query()->firstOrCreate(['name' => 'sales_agent', 'guard_name' => 'web']);
        $salesAgent->syncPermissions([
            'dashboard.view',
            'leads.view_own',
        ]);

        $contentEditor = Role::query()->firstOrCreate(['name' => 'content_editor', 'guard_name' => 'web']);
        $contentEditor->syncPermissions([
            'dashboard.view',
            'projects.manage',
            'testimonials.manage',
            'faqs.manage',
            'blog.manage',
            'content.manage',
        ]);

        $adminEmail = env('MELK_ADMIN_EMAIL', 'admin@melkrealestate.eg');
        $adminPassword = env('MELK_ADMIN_PASSWORD', 'Melk@2026!Secure');

        $admin = User::query()->firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'الإدارة العامة — مِلك',
                'phone' => '01000000000',
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ]
        );

        if (! $admin->is_super_admin) {
            $admin->is_super_admin = true;
            $admin->is_active = true;
            $admin->save();
        }

        if (! $admin->hasRole('super_admin')) {
            $admin->assignRole('super_admin');
        }

        // Demo Sales Manager & Sales Agent accounts (idempotent) for full RBAC testing
        $salesManagerUser = User::query()->firstOrCreate(
            ['email' => 'sales.manager@melkrealestate.eg'],
            [
                'name' => 'أ. كريم نبيل — مدير المبيعات',
                'phone' => '01022334455',
                'password' => Hash::make('Melk@2026!Sales'),
                'is_active' => true,
            ]
        );
        if (! $salesManagerUser->hasRole('sales_manager')) {
            $salesManagerUser->assignRole('sales_manager');
        }

        $salesAgentUser = User::query()->firstOrCreate(
            ['email' => 'sales.agent@melkrealestate.eg'],
            [
                'name' => 'أ. سلمى طارق — مستشار عقاري',
                'phone' => '01144556677',
                'password' => Hash::make('Melk@2026!Agent'),
                'is_active' => true,
            ]
        );
        if (! $salesAgentUser->hasRole('sales_agent')) {
            $salesAgentUser->assignRole('sales_agent');
        }
    }
}
