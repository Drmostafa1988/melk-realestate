<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MelkMailerService;
use App\Services\RoleHierarchyGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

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

        $roleLabels = [
            'super_admin' => 'المدير العام (Super Admin)',
            'sales_manager' => 'مدير المبيعات',
            'content_editor' => 'محرر محتوى ومشاريع',
            'sales_agent' => 'مسؤول مبيعات',
        ];

        $users = User::query()
            ->with('roles')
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

        return view('admin.users.index', [
            'users' => $users,
            'assignableRoles' => $this->hierarchy->assignableRolesFor($actor),
            'roleLabels' => $roleLabels,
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
            $roleLabels = [
                'super_admin' => 'المدير العام (Super Admin)',
                'sales_manager' => 'مدير المبيعات',
                'content_editor' => 'محرر محتوى ومشاريع',
                'sales_agent' => 'مسؤول مبيعات',
            ];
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

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in($assignable)],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
        ]);

        $oldRole = $user->getRoleNames()->first();
        $updatePayload = [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! empty($data['password'])) {
            $updatePayload['password'] = Hash::make($data['password']);
        }

        $user->update($updatePayload);
        $user->syncRoles([$data['role']]);

        $this->audit->record('user.updated', $user, ['role' => $oldRole], ['role' => $data['role'], 'is_active' => $updatePayload['is_active']], $actor);

        return back()->with('success', 'تم تحديث بيانات العضو وصلاحياته بنجاح.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $this->audit->record('user.deleted', $user, ['email' => $user->email]);
        $user->delete();

        return back()->with('success', 'تم حذف الحساب بنجاح.');
    }
}
