<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MelkMailerService;
use App\Services\RbacCatalog;
use App\Services\RoleHierarchyGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class UserController extends Controller
{
    public function __construct(
        private readonly RoleHierarchyGuard $hierarchy,
        private readonly AuditLogService $audit,
        private readonly MelkMailerService $mailer,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $actor */
        $actor = $request->user();
        $search = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));
        $status = $request->query('status');

        $roleLabels = RbacCatalog::roleLabels();

        $users = User::query()
            ->with(['roles', 'permissions'])
            ->when($search !== '', static function ($q) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $q->where(static function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            })
            ->when(array_key_exists($role, $roleLabels), static fn ($q) => $q->role($role))
            ->when(in_array($status, ['active', 'inactive'], true), static fn ($q) => $q->where('is_active', $status === 'active'))
            ->orderByDesc('is_super_admin')
            ->orderBy('name')
            ->get();

        $counts = [
            'all' => User::query()->count(),
            'active' => User::query()->where('is_active', true)->count(),
            'inactive' => User::query()->where('is_active', false)->count(),
        ];

        $hasLevelCol = Schema::hasTable('roles') && Schema::hasColumn('roles', 'hierarchy_level');
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->with('permissions:id,name')
            ->withCount('users')
            ->when($hasLevelCol, static fn ($q) => $q->orderByDesc('hierarchy_level'))
            ->orderBy('id')
            ->get();

        $activeTab = $request->query('tab') === 'roles' ? 'roles' : 'users';
        $selectedRoleId = (int) $request->query('role_id', 0);

        return view('admin.users.index', [
            'users' => $users,
            'roles' => $roles,
            'permissionGroups' => RbacCatalog::permissionGroups(),
            'allPermissionNames' => RbacCatalog::allPermissionNames(),
            'grantablePermissions' => $this->hierarchy->grantablePermissionsFor($actor),
            'assignableRoles' => $this->hierarchy->assignableRolesFor($actor),
            'roleLabels' => $roleLabels,
            'counts' => $counts,
            'activeTab' => $activeTab,
            'selectedRoleId' => $selectedRoleId,
            'actorMaxRoleLevel' => $actor->isSuperAdmin() ? 90 : max(10, $this->hierarchy->levelOf($actor) - 1),
            'filters' => $request->only(['q', 'role', 'status']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('create', User::class);

        $assignable = $this->hierarchy->assignableRolesFor($actor);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'role' => ['required', 'string', Rule::in($assignable)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newUser = User::query()->create([
            'name' => $data['name'],
            'email' => mb_strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $newUser->syncRoles([$data['role']]);
        $this->audit->record('user.created', $newUser, null, ['email' => $newUser->email, 'role' => $data['role']], $actor);

        if ($request->boolean('send_welcome_email')) {
            $roleLabels = RbacCatalog::roleLabels();
            $this->mailer->sendTeamWelcomeEmail(
                $newUser,
                (string) $data['password'],
                $roleLabels[$data['role']] ?? $data['role'],
                $actor
            );
        }

        return back()->with('success', 'تم إنشاء حساب عضو الفريق بنجاح.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('update', $user);

        $assignable = $this->hierarchy->assignableRolesFor($actor);
        $grantable = $this->hierarchy->grantablePermissionsFor($actor);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in($assignable)],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
            'sync_direct_permissions' => ['nullable', 'boolean'],
            'direct_permissions' => ['nullable', 'array'],
            'direct_permissions.*' => ['string', Rule::in($grantable)],
        ], [
            'name.required' => 'يرجى إدخال اسم العضو.',
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
            'email.unique' => 'هذا البريد الإلكتروني مستخدم بالفعل لحساب آخر.',
            'password.min' => 'يجب أن تكون كلمة المرور 8 أحرف على الأقل وتحتوي على حروف وأرقام.',
            'direct_permissions.*.in' => 'لا يمكنك منح صلاحية إضافية غير متاحة لحسابك.',
        ]);

        $oldRole = $user->getRoleNames()->first();
        $oldEmail = $user->email;
        $willBeActive = $request->boolean('is_active', true);
        $newEmail = mb_strtolower(trim($data['email']));
        $passwordChanged = ! empty($data['password']);
        $emailChanged = $newEmail !== mb_strtolower((string) $oldEmail);

        $updatePayload = [
            'name' => trim($data['name']),
            'email' => $newEmail,
            'phone' => ($data['phone'] ?? null) !== null && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
            'is_active' => $willBeActive,
        ];

        if ($passwordChanged) {
            $updatePayload['password'] = Hash::make($data['password']);
        }

        $user->fill($updatePayload);
        if (! $willBeActive || $passwordChanged || $emailChanged) {
            $user->setRememberToken(Str::random(60));
        }
        $user->save();
        $user->syncRoles([$data['role']]);

        if ($request->boolean('sync_direct_permissions')) {
            $directPerms = array_values(array_unique($data['direct_permissions'] ?? []));
            $user->syncPermissions($directPerms);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        if (! $willBeActive || $passwordChanged || $emailChanged) {
            $this->revokeUserSessions($user->id);
        }

        $this->audit->record(
            'user.updated',
            $user,
            ['role' => $oldRole, 'email' => $oldEmail],
            [
                'role' => $data['role'],
                'email' => $newEmail,
                'is_active' => $willBeActive,
                'password_changed' => $passwordChanged,
                'direct_permissions' => $request->boolean('sync_direct_permissions')
                    ? array_values(array_unique($data['direct_permissions'] ?? []))
                    : null,
            ],
            $actor
        );

        return back()->with('success', 'تم تحديث بيانات العضو وكلمة المرور والصلاحيات بنجاح.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorize('update', $user);

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $activate = (bool) $data['is_active'];

        $user->forceFill([
            'is_active' => $activate,
            'remember_token' => $activate ? $user->remember_token : Str::random(60),
        ])->save();

        if (! $activate) {
            $this->revokeUserSessions($user->id);
        }

        $this->audit->record(
            $activate ? 'user.activated' : 'user.deactivated',
            $user,
            null,
            ['is_active' => $activate],
            $actor
        );

        return back()->with('success', $activate
            ? "تم تفعيل حساب ({$user->name}) بنجاح."
            : "تم إيقاف حساب ({$user->name}) وإنهاء جلساته النشطة فوراً.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $this->revokeUserSessions($user->id);
        $this->audit->record('user.deleted', $user, ['email' => $user->email]);
        $user->delete();

        return back()->with('success', 'تم حذف الحساب بنجاح.');
    }

    private function revokeUserSessions(int $userId): void
    {
        try {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $userId)->delete();
            }
        } catch (\Throwable) {
            // Non-blocking fallback when session driver is file/array
        }
    }
}
