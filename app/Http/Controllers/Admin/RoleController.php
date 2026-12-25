<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\RbacCatalog;
use App\Services\RoleHierarchyGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class RoleController extends Controller
{
    public function __construct(
        private readonly RoleHierarchyGuard $hierarchy,
        private readonly AuditLogService $audit,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('create', User::class);

        $grantable = $this->hierarchy->grantablePermissionsFor($actor);
        $maxLevel = $actor->isSuperAdmin() ? 90 : max(10, $this->hierarchy->levelOf($actor) - 1);

        $data = $request->validate([
            'label_ar' => ['required', 'string', 'min:2', 'max:120'],
            'description_ar' => ['nullable', 'string', 'max:255'],
            'hierarchy_level' => ['required', 'integer', 'min:10', 'max:'.$maxLevel],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($grantable)],
        ], [
            'label_ar.required' => 'يرجى إدخال اسم الدور الوظيفي بالعربية.',
            'hierarchy_level.max' => 'لا يمكن إنشاء دور بمستوى صلاحية يساوي أو يفوق مستواك الحالي.',
            'permissions.*.in' => 'لا يمكنك منح صلاحية غير متاحة لحسابك الحالي.',
        ]);

        $slugBase = Str::slug((string) $data['label_ar'], '_');
        if ($slugBase === '' || in_array($slugBase, ['super_admin', 'admin', 'root'], true)) {
            $slugBase = 'role_'.strtolower(Str::random(6));
        }
        $roleName = $slugBase;
        $counter = 2;
        while (Role::query()->where('name', $roleName)->where('guard_name', 'web')->exists()) {
            $roleName = $slugBase.'_'.$counter++;
        }

        $selectedPermissions = array_values(array_unique($data['permissions'] ?? []));
        $this->ensurePermissionsExist($selectedPermissions);

        $role = Role::query()->create([
            'name' => $roleName,
            'guard_name' => 'web',
            'label_ar' => trim((string) $data['label_ar']),
            'description_ar' => isset($data['description_ar']) && trim((string) $data['description_ar']) !== ''
                ? trim((string) $data['description_ar'])
                : null,
            'hierarchy_level' => (int) $data['hierarchy_level'],
            'is_system' => false,
        ]);

        $role->syncPermissions($selectedPermissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->hierarchy->forgetCache();

        $this->audit->record('role.created', $role, null, [
            'name' => $role->name,
            'label_ar' => $role->label_ar,
            'hierarchy_level' => $role->hierarchy_level,
            'permissions' => $selectedPermissions,
        ], $actor);

        return redirect()
            ->route('admin.users.index', ['tab' => 'roles', 'role_id' => $role->id])
            ->with('success', "تم إنشاء الدور الوظيفي ({$role->label_ar}) وتطبيق مصفوفة الصلاحيات بنجاح.");
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('create', User::class);

        abort_unless($this->hierarchy->canManageRole($actor, $role), 403, 'لا يمكن تعديل هذا الدور المحمي.');

        $grantable = $this->hierarchy->grantablePermissionsFor($actor);
        $maxLevel = $actor->isSuperAdmin() ? 90 : max(10, $this->hierarchy->levelOf($actor) - 1);

        $data = $request->validate([
            'label_ar' => ['required', 'string', 'min:2', 'max:120'],
            'description_ar' => ['nullable', 'string', 'max:255'],
            'hierarchy_level' => ['required', 'integer', 'min:10', 'max:'.$maxLevel],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($grantable)],
        ], [
            'label_ar.required' => 'يرجى إدخال اسم الدور الوظيفي بالعربية.',
            'hierarchy_level.max' => 'لا يمكن رفع مستوى الدور ليساوي أو يفوق مستواك الحالي.',
            'permissions.*.in' => 'لا يمكنك منح صلاحية غير متاحة لحسابك الحالي.',
        ]);

        $oldPermissions = $role->permissions()->pluck('name')->sort()->values()->all();
        $newPermissions = array_values(array_unique($data['permissions'] ?? []));
        $this->ensurePermissionsExist($newPermissions);

        $role->forceFill([
            'label_ar' => trim((string) $data['label_ar']),
            'description_ar' => isset($data['description_ar']) && trim((string) $data['description_ar']) !== ''
                ? trim((string) $data['description_ar'])
                : null,
            'hierarchy_level' => (int) $data['hierarchy_level'],
        ])->save();

        $role->syncPermissions($newPermissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->hierarchy->forgetCache();

        $this->audit->record('role.updated', $role, [
            'permissions' => $oldPermissions,
        ], [
            'label_ar' => $role->label_ar,
            'hierarchy_level' => $role->hierarchy_level,
            'permissions' => $newPermissions,
        ], $actor);

        return redirect()
            ->route('admin.users.index', ['tab' => 'roles', 'role_id' => $role->id])
            ->with('success', "تم تحديث صلاحيات وإعدادات دور ({$role->label_ar}) بنجاح، وستظل محفوظة دائماً مع أي تحديثات.");
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('create', User::class);

        abort_unless($this->hierarchy->canManageRole($actor, $role), 403, 'لا يمكن حذف هذا الدور المحمي.');

        $isCoreSystem = (bool) $role->is_system || array_key_exists($role->name, RbacCatalog::systemRoleDefaults());
        if ($isCoreSystem) {
            return redirect()
                ->route('admin.users.index', ['tab' => 'roles', 'role_id' => $role->id])
                ->withErrors(['role' => 'الأدوار الأساسية للنظام لا يمكن حذفها، ولكن يمكنك تخصيص صلاحياتها بحرية.']);
        }

        $assignedUsersCount = $role->users()->count();
        if ($assignedUsersCount > 0) {
            return redirect()
                ->route('admin.users.index', ['tab' => 'roles', 'role_id' => $role->id])
                ->withErrors(['role' => "لا يمكن حذف هذا الدور لوجود ({$assignedUsersCount}) مستخدم مرتبط به حالياً. انقل المستخدمين لدور آخر أولاً."]);
        }

        $label = $role->label_ar ?: $role->name;
        $this->audit->record('role.deleted', $role, ['name' => $role->name, 'label_ar' => $label], null, $actor);

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->hierarchy->forgetCache();

        return redirect()
            ->route('admin.users.index', ['tab' => 'roles'])
            ->with('success', "تم حذف الدور المخصص ({$label}) بنجاح.");
    }

    /** @param array<int, string> $permissions */
    private function ensurePermissionsExist(array $permissions): void
    {
        $valid = RbacCatalog::allPermissionNames();
        foreach ($permissions as $perm) {
            if (in_array($perm, $valid, true)) {
                Permission::query()->firstOrCreate([
                    'name' => $perm,
                    'guard_name' => 'web',
                ]);
            }
        }
    }
}
