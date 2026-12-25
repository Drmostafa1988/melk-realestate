<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\MemberPayment;
use App\Models\PortalMember;
use App\Models\ProjectMembership;
use App\Models\ProjectUnion;
use App\Services\AuditLogService;
use App\Services\MelkMailerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PortalMemberController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly MelkMailerService $mailer,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $members = PortalMember::query()
            ->with(['memberships.union.project:id,title,code', 'lead:id,full_name', 'deactivator:id,name'])
            ->when($q !== '', static function ($query) use ($q): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $query->where(static function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('phone_normalized', 'like', $like)
                        ->orWhere('deactivation_reason', 'like', $like);
                });
            })
            ->when($status === 'active', static fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', static fn ($query) => $query->where('is_active', false))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => PortalMember::query()->count(),
            'active' => PortalMember::query()->where('is_active', true)->count(),
            'inactive' => PortalMember::query()->where('is_active', false)->count(),
        ];

        $unions = ProjectUnion::query()
            ->with('project:id,title,code')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get();

        return view('admin.portal.members.index', [
            'members' => $members,
            'unions' => $unions,
            'counts' => $counts,
            'filters' => ['q' => $q, 'status' => $status],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['nullable', 'email:rfc', 'max:160', 'unique:portal_members,email'],
            'phone' => ['required', 'string', 'min:8', 'max:35'],
            'national_id_masked' => ['nullable', 'string', 'max:30'],
            'preferred_locale' => ['nullable', Rule::in(['ar', 'en'])],
            'password' => ['nullable', 'string', 'min:8', 'max:64'],
            'project_union_id' => ['nullable', 'integer', 'exists:project_unions,id'],
            'unit_label' => ['nullable', 'required_with:project_union_id', 'string', 'max:120'],
            'floor_label' => ['nullable', 'string', 'max:60'],
            'area_sqm' => ['nullable', 'integer', 'min:30', 'max:2000'],
            'total_share_egp' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'joined_at' => ['nullable', 'date'],
            'send_welcome_email' => ['nullable', 'boolean'],
        ]);

        $normalized = PortalMember::normalizePhone($data['phone']);
        if (strlen($normalized) < 8) {
            return back()->withErrors(['phone' => 'رقم الموبايل غير صحيح.'])->withInput();
        }
        if (PortalMember::withTrashed()->where('phone_normalized', $normalized)->exists()) {
            return back()->withErrors(['phone' => 'يوجد حساب مالك مسجل بالفعل بنفس رقم الموبايل.'])->withInput();
        }

        $plainPassword = ! empty($data['password'])
            ? (string) $data['password']
            : 'Melk-'.Str::upper(Str::random(4)).random_int(100, 999);

        $union = ! empty($data['project_union_id'])
            ? ProjectUnion::query()->find((int) $data['project_union_id'])
            : null;

        $member = DB::transaction(function () use ($data, $normalized, $plainPassword, $union, $request): PortalMember {
            $member = PortalMember::query()->create([
                'lead_id' => $data['lead_id'] ?? null,
                'name' => trim($data['name']),
                'email' => ! empty($data['email']) ? mb_strtolower(trim($data['email'])) : null,
                'phone' => trim($data['phone']),
                'phone_normalized' => $normalized,
                'national_id_masked' => $data['national_id_masked'] ?? null,
                'preferred_locale' => $data['preferred_locale'] ?? 'ar',
                'password' => $plainPassword,
                'must_change_password' => true,
                'is_active' => true,
                'created_by' => $request->user()?->id,
            ]);

            if ($union !== null) {
                ProjectMembership::query()->create([
                    'project_union_id' => $union->id,
                    'portal_member_id' => $member->id,
                    'unit_label' => (string) $data['unit_label'],
                    'floor_label' => ($data['floor_label'] ?? null) ?: null,
                    'area_sqm' => isset($data['area_sqm']) ? (int) $data['area_sqm'] : null,
                    'total_share_egp' => (int) ($data['total_share_egp'] ?? 0),
                    'joined_at' => $data['joined_at'] ?? now()->toDateString(),
                    'status' => 'active',
                ]);
            }

            if (! empty($data['lead_id'])) {
                $lead = Lead::query()->find((int) $data['lead_id']);
                if ($lead !== null) {
                    $lead->update(['status' => LeadStatus::JoinedUnion->value]);
                    LeadActivity::query()->create([
                        'lead_id' => $lead->id,
                        'user_id' => $request->user()?->id,
                        'type' => 'status_change',
                        'body' => 'تم ترقية العميل وإنشاء حسابه الرسمي في بوابة الملاك ('.($union?->union_name_ar ?? 'اتحاد ملاك مِلك').').',
                    ]);
                }
            }

            return $member;
        });

        $emailStatus = 'skipped';
        if ($request->boolean('send_welcome_email', true) && ! empty($member->email)) {
            $log = $this->mailer->sendOwnerPortalCredentials(
                $member,
                $plainPassword,
                $union?->union_name_ar ?? 'اتحاد ملاك مِلك',
                $request->user()
            );
            $emailStatus = $log?->status ?? 'skipped';
        }

        $this->audit->record('portal.member.created', $member, ['union_id' => $union?->id]);

        $redirect = $request->boolean('from_lead_page') && ! empty($data['lead_id'])
            ? redirect()->route('admin.leads.show', (int) $data['lead_id'])
            : redirect()->route('admin.portal.members.index');

        return $redirect
            ->with('success', 'تم إنشاء حساب المالك في بوابة الشفافية بنجاح.')
            ->with('portal_credentials_flash', $this->buildCredentialsFlash($member, $plainPassword, $union?->union_name_ar ?? 'مِلك', $emailStatus));
    }

    public function update(Request $request, PortalMember $member): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['nullable', 'email:rfc', 'max:160', Rule::unique('portal_members', 'email')->ignore($member->id)],
            'phone' => ['required', 'string', 'min:8', 'max:35'],
            'national_id_masked' => ['nullable', 'string', 'max:30'],
            'preferred_locale' => ['required', Rule::in(['ar', 'en'])],
            'is_active' => ['nullable', 'boolean'],
            'deactivation_reason' => ['nullable', 'string', 'max:1000'],
            'password' => ['nullable', 'string', 'min:8', 'max:64'],
            'must_change_password' => ['nullable', 'boolean'],
            'send_credentials_email' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'يرجى إدخال اسم المالك بالكامل.',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
            'email.unique' => 'البريد الإلكتروني مستخدم بالفعل لحساب مالك آخر.',
            'phone.required' => 'يرجى إدخال رقم الموبايل.',
            'password.min' => 'يجب أن تكون كلمة المرور 8 أحرف على الأقل.',
        ]);

        $normalized = PortalMember::normalizePhone($data['phone']);
        if (strlen($normalized) < 8) {
            return back()->withErrors(['phone' => 'رقم الموبايل غير صحيح.']);
        }
        if (PortalMember::withTrashed()->where('phone_normalized', $normalized)->where('id', '!=', $member->id)->exists()) {
            return back()->withErrors(['phone' => 'رقم الموبايل مستخدم لحساب مالك آخر.']);
        }

        $wasActive = (bool) $member->is_active;
        $willBeActive = $request->boolean('is_active');
        $newPlainPassword = isset($data['password']) && trim((string) $data['password']) !== ''
            ? (string) $data['password']
            : null;
        $reason = isset($data['deactivation_reason']) && trim((string) $data['deactivation_reason']) !== ''
            ? trim((string) $data['deactivation_reason'])
            : null;

        $payload = [
            'name' => trim($data['name']),
            'email' => ! empty($data['email']) ? mb_strtolower(trim($data['email'])) : null,
            'phone' => trim($data['phone']),
            'phone_normalized' => $normalized,
            'national_id_masked' => ($data['national_id_masked'] ?? null) ?: null,
            'preferred_locale' => $data['preferred_locale'],
            'is_active' => $willBeActive,
        ];

        if (! $willBeActive) {
            $payload['deactivation_reason'] = $reason ?? $member->deactivation_reason;
            if ($wasActive || $member->deactivated_at === null) {
                $payload['deactivated_at'] = now();
                $payload['deactivated_by'] = $request->user()?->id;
            }
        } else {
            $payload['deactivation_reason'] = null;
            $payload['deactivated_at'] = null;
            $payload['deactivated_by'] = null;
        }

        if ($newPlainPassword !== null) {
            $payload['password'] = $newPlainPassword;
            $payload['must_change_password'] = $request->boolean('must_change_password', false);
        }

        $member->fill($payload);
        if (! $willBeActive || $newPlainPassword !== null) {
            $member->setRememberToken(Str::random(60));
        }
        $member->save();

        $this->audit->record('portal.member.updated', $member, null, [
            'is_active' => $willBeActive,
            'password_changed' => $newPlainPassword !== null,
            'deactivation_reason' => $member->deactivation_reason,
        ]);

        $redirect = back()->with('success', $newPlainPassword !== null
            ? 'تم تحديث بيانات حساب المالك وتغيير كلمة المرور بنجاح.'
            : 'تم تحديث بيانات حساب المالك بنجاح.');

        if ($newPlainPassword !== null) {
            $unionName = $member->activeMemberships()->with('union')->first()?->union?->union_name_ar ?? 'اتحاد ملاك مِلك';
            $emailStatus = 'skipped';
            if ($request->boolean('send_credentials_email') && ! empty($member->email)) {
                $log = $this->mailer->sendOwnerPortalCredentials($member, $newPlainPassword, $unionName, $request->user());
                $emailStatus = $log?->status ?? 'skipped';
            }

            $redirect->with('portal_credentials_flash', $this->buildCredentialsFlash($member, $newPlainPassword, $unionName, $emailStatus));
        }

        return $redirect;
    }

    public function toggleStatus(Request $request, PortalMember $member): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
            'deactivation_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $activate = (bool) $data['is_active'];
        $reason = isset($data['deactivation_reason']) && trim((string) $data['deactivation_reason']) !== ''
            ? trim((string) $data['deactivation_reason'])
            : null;

        if ($activate) {
            $member->forceFill([
                'is_active' => true,
                'deactivation_reason' => null,
                'deactivated_at' => null,
                'deactivated_by' => null,
            ])->save();

            $this->audit->record('portal.member.activated', $member);

            return back()->with('success', "تم تفعيل حساب المالك ({$member->name}) بنجاح ويمكنه الدخول إلى البوابة الآن.");
        }

        $member->forceFill([
            'is_active' => false,
            'deactivation_reason' => $reason,
            'deactivated_at' => now(),
            'deactivated_by' => $request->user()?->id,
            'remember_token' => Str::random(60),
        ])->save();

        $this->audit->record('portal.member.deactivated', $member, null, [
            'deactivation_reason' => $reason,
        ]);

        return back()->with('success', "تم إيقاف وحظر حساب المالك ({$member->name}) بنجاح ومنعه من دخول البوابة.");
    }

    public function resetPassword(Request $request, PortalMember $member): RedirectResponse
    {
        $plainPassword = 'Melk-'.Str::upper(Str::random(4)).random_int(100, 999);
        $member->forceFill([
            'password' => $plainPassword,
            'must_change_password' => true,
            'remember_token' => Str::random(60),
        ])->save();

        $unionName = $member->activeMemberships()->with('union')->first()?->union?->union_name_ar ?? 'اتحاد ملاك مِلك';
        $emailStatus = 'skipped';
        if ($request->boolean('send_email', true) && ! empty($member->email)) {
            $log = $this->mailer->sendOwnerPortalCredentials($member, $plainPassword, $unionName, $request->user());
            $emailStatus = $log?->status ?? 'skipped';
        }

        $this->audit->record('portal.member.password_reset', $member);

        return back()
            ->with('success', 'تم إصدار كلمة مرور مؤقتة جديدة للمالك بنجاح.')
            ->with('portal_credentials_flash', $this->buildCredentialsFlash($member, $plainPassword, $unionName, $emailStatus));
    }

    public function destroy(PortalMember $member): RedirectResponse
    {
        $member->forceFill([
            'is_active' => false,
            'remember_token' => Str::random(60),
        ])->save();
        $member->delete();
        $this->audit->record('portal.member.deleted', $member);

        return back()->with('success', 'تم أرشفة وإيقاف حساب المالك بنجاح.');
    }

    // ==================== UNION MEMBERSHIPS & PERSONAL PAYMENTS ====================

    public function storeMembership(Request $request, ProjectUnion $union): RedirectResponse
    {
        $data = $request->validate([
            'portal_member_id' => ['required', 'integer', 'exists:portal_members,id'],
            'unit_label' => ['required', 'string', 'max:120'],
            'floor_label' => ['nullable', 'string', 'max:60'],
            'area_sqm' => ['nullable', 'integer', 'min:30', 'max:2000'],
            'total_share_egp' => ['required', 'integer', 'min:0', 'max:500000000'],
            'joined_at' => ['nullable', 'date'],
            'next_payment_due_date' => ['nullable', 'date'],
            'next_payment_amount_egp' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $membership = ProjectMembership::query()->create([
            'project_union_id' => $union->id,
            'portal_member_id' => (int) $data['portal_member_id'],
            'unit_label' => trim($data['unit_label']),
            'floor_label' => ($data['floor_label'] ?? null) ?: null,
            'area_sqm' => isset($data['area_sqm']) ? (int) $data['area_sqm'] : null,
            'total_share_egp' => (int) $data['total_share_egp'],
            'joined_at' => $data['joined_at'] ?? now()->toDateString(),
            'next_payment_due_date' => $data['next_payment_due_date'] ?? null,
            'next_payment_amount_egp' => isset($data['next_payment_amount_egp']) ? (int) $data['next_payment_amount_egp'] : null,
            'status' => 'active',
            'notes' => ($data['notes'] ?? null) ?: null,
        ]);

        $this->audit->record('portal.membership.created', $membership);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'members'])
            ->with('success', 'تمت إضافة المالك إلى جروب اتحاد المشروع بنجاح.');
    }

    public function updateMembership(Request $request, ProjectUnion $union, ProjectMembership $membership): RedirectResponse
    {
        abort_if($membership->project_union_id !== $union->id, 404);

        $data = $request->validate([
            'unit_label' => ['required', 'string', 'max:120'],
            'floor_label' => ['nullable', 'string', 'max:60'],
            'area_sqm' => ['nullable', 'integer', 'min:30', 'max:2000'],
            'total_share_egp' => ['required', 'integer', 'min:0', 'max:500000000'],
            'next_payment_due_date' => ['nullable', 'date'],
            'next_payment_amount_egp' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'status' => ['required', Rule::in(['active', 'completed', 'suspended'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $membership->update($data);
        $this->audit->record('portal.membership.updated', $membership);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'members'])
            ->with('success', 'تم تحديث بيانات عضوية وحصة المالك بنجاح.');
    }

    public function destroyMembership(ProjectUnion $union, ProjectMembership $membership): RedirectResponse
    {
        abort_if($membership->project_union_id !== $union->id, 404);

        foreach ($membership->payments as $p) {
            if ($p->receipt_path && Storage::disk('local')->exists($p->receipt_path)) {
                Storage::disk('local')->delete($p->receipt_path);
            }
        }
        $membership->delete();
        $this->audit->record('portal.membership.deleted', $union, ['membership_id' => $membership->id]);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'members'])
            ->with('success', 'تم إزالة العضوية من الجروب.');
    }

    public function storePayment(Request $request, ProjectUnion $union, ProjectMembership $membership): RedirectResponse
    {
        abort_if($membership->project_union_id !== $union->id, 404);

        $data = $request->validate([
            'project_stage_id' => ['nullable', 'integer', Rule::exists('project_stages', 'id')->where('project_union_id', $union->id)],
            'title_ar' => ['required', 'string', 'max:180'],
            'title_en' => ['nullable', 'string', 'max:180'],
            'amount_egp' => ['required', 'integer', 'min:1', 'max:500000000'],
            'paid_at' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(['bank_transfer', 'cheque', 'cash', 'instapay'])],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'status' => ['required', Rule::in(['confirmed', 'pending', 'rejected'])],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:8192'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            if ((strtolower($file->getClientOriginalExtension()) === 'pdf' || $file->getMimeType() === 'application/pdf') && ! $this->hasPdfMagicBytes($file->getRealPath())) {
                return back()->withErrors(['receipt' => 'ملف إيصال الـ PDF غير صالح.'])->withInput();
            }
            $receiptPath = $file->store('private_portal/receipts/'.$membership->id, 'local');
        }

        $payment = $membership->payments()->create([
            'project_stage_id' => $data['project_stage_id'] ?? null,
            'title_ar' => trim($data['title_ar']),
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'amount_egp' => (int) $data['amount_egp'],
            'paid_at' => $data['paid_at'],
            'payment_method' => $data['payment_method'],
            'reference_no' => ($data['reference_no'] ?? null) ?: null,
            'receipt_path' => $receiptPath,
            'status' => $data['status'],
            'notes' => ($data['notes'] ?? null) ?: null,
            'recorded_by' => $request->user()?->id,
        ]);

        $this->audit->record('portal.payment.created', $payment, ['amount_egp' => $payment->amount_egp]);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'members'])
            ->with('success', 'تم تسجيل دفعة المالك وإضافتها لكشف حسابه الفوري بنجاح.');
    }

    public function downloadPaymentReceipt(ProjectUnion $union, MemberPayment $payment): StreamedResponse
    {
        $membership = $payment->membership;
        abort_if(! $membership || $membership->project_union_id !== $union->id || empty($payment->receipt_path), 404);
        abort_unless(Storage::disk('local')->exists($payment->receipt_path), 404);

        return Storage::disk('local')->download($payment->receipt_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroyPayment(ProjectUnion $union, MemberPayment $payment): RedirectResponse
    {
        $membership = $payment->membership;
        abort_if(! $membership || $membership->project_union_id !== $union->id, 404);

        if ($payment->receipt_path && Storage::disk('local')->exists($payment->receipt_path)) {
            Storage::disk('local')->delete($payment->receipt_path);
        }
        $payment->delete();

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'members'])
            ->with('success', 'تم حذف سجل الدفعة.');
    }

    /** @return array<string, string> */
    private function buildCredentialsFlash(PortalMember $member, string $plainPassword, string $unionName, string $emailStatus): array
    {
        $portalUrl = \Illuminate\Support\Facades\Route::has('portal.login') ? route('portal.login') : url('/portal/login');
        $loginId = $member->email ?: $member->phone;

        $waMessage = "مرحباً أستاذ {$member->name}، ألف مبروك انضمامك الرسمي في ({$unionName}) ضمن منظومة مِلك للتملك العقاري بسعر التكلفة!\n\n"
            ."تم تفعيل حسابك الخاص في «بوابة ملاك مِلك للشفافية المباشرة» لمتابعة دفعاتك، والحساب البنكي للمشروع، ومراحل البناء بالصور والفيديو لحظة بلحظة:\n\n"
            ."🔗 رابط بوابة الملاك: {$portalUrl}\n"
            ."👤 الإيميل / الموبايل: {$loginId}\n"
            ."🔑 كلمة المرور المؤقتة: {$plainPassword}\n\n"
            ."(ننصح بتغيير كلمة المرور فور تسجيل الدخول الأول).";

        return [
            'member_name' => $member->name,
            'login_id' => $loginId,
            'phone' => $member->phone,
            'email' => (string) ($member->email ?? ''),
            'password' => $plainPassword,
            'portal_url' => $portalUrl,
            'whatsapp_url' => 'https://wa.me/'.$member->whatsappNumber().'?text='.rawurlencode($waMessage),
            'copy_text' => $waMessage,
            'email_status' => $emailStatus,
        ];
    }

    private function hasPdfMagicBytes(string|false $path): bool
    {
        if (! is_string($path) || ! is_readable($path)) {
            return false;
        }
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }
        $head = fread($handle, 5);
        fclose($handle);

        return $head === '%PDF-';
    }
}
