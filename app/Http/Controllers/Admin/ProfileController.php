<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

final class ProfileController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $roleLabels = [
            'super_admin' => 'المدير العام (Super Admin)',
            'sales_manager' => 'مدير المبيعات',
            'content_editor' => 'محرر محتوى ومشاريع',
            'sales_agent' => 'مسؤول مبيعات',
        ];
        $roleKey = $user->getRoleNames()->first() ?? 'admin';

        return view('admin.profile.edit', [
            'user' => $user,
            'roleLabel' => $roleLabels[$roleKey] ?? $roleKey,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $incomingEmail = mb_strtolower(trim((string) $request->input('email', '')));
        $emailChanged = $incomingEmail !== mb_strtolower((string) $user->email);

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ];

        // Require current password verification whenever changing login email (anti-session-hijack guard)
        if ($emailChanged) {
            $rules['current_password_for_email'] = ['required', 'current_password:web'];
        }

        $data = $request->validate($rules, [
            'name.required' => 'يرجى إدخال الاسم بالكامل.',
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
            'email.unique' => 'هذا البريد الإلكتروني مستخدم بالفعل لحساب آخر.',
            'current_password_for_email.required' => 'لتغيير البريد الإلكتروني (اسم المستخدم)، يرجى تأكيد كلمة المرور الحالية أولاً.',
            'current_password_for_email.current_password' => 'كلمة المرور الحالية غير صحيحة.',
        ]);

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ];

        $user->forceFill([
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'phone' => ($data['phone'] ?? null) !== null && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
        ]);

        if ($emailChanged) {
            $user->setRememberToken(Str::random(60));
        }

        $user->save();

        if ($emailChanged) {
            $this->revokeOtherSessions($user->id, $request->session()->getId());
            $request->session()->regenerate();
        }

        $this->audit->record(
            'admin.profile.updated',
            $user,
            $oldValues,
            [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_changed' => $emailChanged,
            ],
            $user
        );

        return back()->with('success', $emailChanged
            ? 'تم تحديث البريد الإلكتروني وبيانات حسابك بنجاح. استخدم البريد الجديد في تسجيل الدخول القادم.'
            : 'تم تحديث بيانات حسابك الشخصي بنجاح.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => 'يرجى إدخال كلمة المرور الحالية.',
            'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'password.required' => 'يرجى إدخال كلمة المرور الجديدة.',
            'password.confirmed' => 'تأكيد كلمة المرور الجديدة غير متطابق.',
            'password.min' => 'يجب أن تكون كلمة المرور 8 أحرف على الأقل وتحتوي على حروف وأرقام.',
        ]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => Str::random(60),
        ])->save();

        // Keep current session alive with rotated ID while kicking out any other active sessions
        $currentSessionId = $request->session()->getId();
        $this->revokeOtherSessions($user->id, $currentSessionId);
        $request->session()->regenerate();

        $this->audit->record('admin.profile.password_changed', $user, null, ['self_service' => true], $user);

        return back()->with('success', 'تم تغيير كلمة المرور بنجاح وتأمين جلسات الدخول.');
    }

    private function revokeOtherSessions(int $userId, string $currentSessionId): void
    {
        try {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')
                    ->where('user_id', $userId)
                    ->where('id', '!=', $currentSessionId)
                    ->delete();
            }
        } catch (\Throwable) {
            // Non-blocking fallback when session driver is file/array
        }
    }
}
