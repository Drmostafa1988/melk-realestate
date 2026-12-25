<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Services\RbacCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Deploy-safe, non-destructive RBAC Seeder.
 *
 * CRITICAL GUARANTEE:
 * - Always creates any newly added permissions from RbacCatalog.
 * - Always keeps `super_admin` synced with 100% of catalog permissions.
 * - NEVER overwrites permissions, labels, descriptions, or hierarchy levels of existing
 *   roles customized by the Super Admin in the dashboard (only applies default permissions
 *   when a role is created for the very first time!).
 * - NEVER touches or deletes custom roles created by the Super Admin.
 */
final class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = RbacCatalog::allPermissionNames();
        foreach ($allPermissions as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $hasMetaColumns = Schema::hasTable('roles') && Schema::hasColumn('roles', 'label_ar');

        foreach (RbacCatalog::systemRoleDefaults() as $roleName => $meta) {
            $attributes = ['name' => $roleName, 'guard_name' => 'web'];
            $createValues = $hasMetaColumns ? [
                'label_ar' => $meta['label_ar'],
                'description_ar' => $meta['description_ar'],
                'hierarchy_level' => $meta['hierarchy_level'],
                'is_system' => true,
            ] : [];

            $role = Role::query()->firstOrCreate($attributes, $createValues);

            if ($roleName === 'super_admin') {
                // Super Admin always holds every system permission (including newly released modules)
                if ($hasMetaColumns) {
                    $dirty = false;
                    if (empty($role->label_ar)) {
                        $role->label_ar = $meta['label_ar'];
                        $dirty = true;
                    }
                    if (empty($role->description_ar)) {
                        $role->description_ar = $meta['description_ar'];
                        $dirty = true;
                    }
                    if ((int) $role->hierarchy_level !== 100 || ! $role->is_system) {
                        $role->hierarchy_level = 100;
                        $role->is_system = true;
                        $dirty = true;
                    }
                    if ($dirty) {
                        $role->save();
                    }
                }
                $role->syncPermissions($allPermissions);
            } else {
                // Non-super-admin system roles: backfill empty metadata ONLY on first-time schema upgrade, NEVER overwrite Super Admin edits!
                if ($hasMetaColumns) {
                    $dirty = false;
                    $isFirstMetadataBackfill = empty($role->label_ar);
                    if ($isFirstMetadataBackfill) {
                        $role->label_ar = $meta['label_ar'];
                        $role->hierarchy_level = $meta['hierarchy_level'];
                        $dirty = true;
                    }
                    if (empty($role->description_ar)) {
                        $role->description_ar = $meta['description_ar'];
                        $dirty = true;
                    }
                    if (! $role->is_system) {
                        $role->is_system = true;
                        $dirty = true;
                    }
                    if ($dirty) {
                        $role->save();
                    }
                }

                // ONLY apply default permissions when the role is newly created (protects all live dashboard edits!)
                if ($role->wasRecentlyCreated) {
                    $role->syncPermissions($meta['permissions']);
                }
            }
        }

        // Seed primary Super Admin & demo team accounts strictly idempotently (never overwrites changed emails/passwords)
        $hasAnyPrimarySuperAdmin = User::withTrashed()->where('is_super_admin', true)->exists();
        if (! $hasAnyPrimarySuperAdmin) {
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
        }

        // Demo Sales Manager & Sales Agent accounts (strictly idempotent; only seeded if not yet present)
        if (User::withTrashed()->count() <= 1) {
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

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
