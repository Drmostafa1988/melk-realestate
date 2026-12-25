<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\MemberPayment;
use App\Models\PortalMember;
use App\Models\ProjectIssue;
use App\Models\ProjectIssueComment;
use App\Models\ProjectLedgerEntry;
use App\Models\ProjectMembership;
use App\Models\ProjectUnion;
use App\Models\ProjectUnionDocument;
use App\Services\AdminNotificationService;
use App\Services\AuditLogService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DashboardController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly AdminNotificationService $notifications,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        /** @var PortalMember $member */
        $member = Auth::guard('member')->user();

        $memberships = $member->activeMemberships()
            ->whereHas('union', static fn ($q) => $q->where('is_active', true))
            ->with([
                'union.project:id,title,code,slug,city,district,cover_image,cover_webp,completion_percentage,map_link_url',
                'payments.stage:id,title_ar,title_en',
            ])
            ->get();

        $requestedUnionId = (int) $request->query('union', 0);
        /** @var ProjectMembership|null $activeMembership */
        $activeMembership = $requestedUnionId > 0
            ? ($memberships->firstWhere('project_union_id', $requestedUnionId) ?? $memberships->first())
            : $memberships->first();

        $activeUnion = null;
        $unionRoster = collect();

        if ($activeMembership !== null) {
            $activeUnion = ProjectUnion::query()
                ->with([
                    'project',
                    'stages.media',
                    'ledgerEntries.stage:id,title_ar,title_en',
                    'issues.authorUser:id,name',
                    'issues.authorMember:id,name',
                    'issues.comments.user:id,name',
                    'issues.comments.member:id,name',
                    'documents',
                ])
                ->find($activeMembership->project_union_id);

            // Privacy-safe co-owners roster (strictly name + unit + join date ONLY — zero phone/email/payment leaks!)
            if ($activeUnion !== null) {
                $unionRoster = ProjectMembership::query()
                    ->where('project_union_id', $activeUnion->id)
                    ->whereIn('status', ['active', 'completed'])
                    ->with('member:id,name')
                    ->get(['id', 'project_union_id', 'portal_member_id', 'unit_label', 'floor_label', 'joined_at', 'status']);
            }
        }

        $allowedTabs = ['overview', 'bank', 'stages', 'issues', 'union'];
        $activeTab = in_array($request->query('tab'), $allowedTabs, true)
            ? (string) $request->query('tab')
            : 'overview';

        return view('portal.dashboard', [
            'member' => $member,
            'memberships' => $memberships,
            'activeMembership' => $activeMembership,
            'activeUnion' => $activeUnion,
            'unionRoster' => $unionRoster,
            'activeTab' => $activeTab,
            'siteSettings' => $this->settings->all(),
        ]);
    }

    public function storeIssue(Request $request, ProjectUnion $union): RedirectResponse
    {
        /** @var PortalMember $member */
        $member = Auth::guard('member')->user();
        $this->assertUnionAccess($member, $union);

        $data = $request->validate([
            'title_ar' => ['required', 'string', 'min:4', 'max:200'],
            'description_ar' => ['required', 'string', 'min:8', 'max:3000'],
            'proposed_solution_ar' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(['engineering', 'financial', 'legal', 'procurement', 'general'])],
        ]);

        $issue = $union->issues()->create([
            'created_by_member_id' => $member->id,
            'title_ar' => trim($data['title_ar']),
            'description_ar' => trim($data['description_ar']),
            'proposed_solution_ar' => ! empty($data['proposed_solution_ar']) ? trim($data['proposed_solution_ar']) : null,
            'category' => $data['category'],
            'priority' => 'normal',
            'status' => 'discussing',
        ]);

        $this->notifications->notifyUnionBoardActivity($issue, $member, false);

        return redirect()
            ->route('portal.dashboard', ['union' => $union->id, 'tab' => 'issues'])
            ->with('portal_success', app()->getLocale() === 'en'
                ? 'Your topic has been published to the Owners Union board and MELK management has been notified.'
                : 'تم نشر موضوعك ومقترحك في جروب اتحاد الملاك وإخطار إدارة مِلك فوراً.');
    }

    public function storeComment(Request $request, ProjectUnion $union, ProjectIssue $issue): RedirectResponse
    {
        /** @var PortalMember $member */
        $member = Auth::guard('member')->user();
        $this->assertUnionAccess($member, $union);
        abort_if($issue->project_union_id !== $union->id, 404);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        ProjectIssueComment::query()->create([
            'project_issue_id' => $issue->id,
            'portal_member_id' => $member->id,
            'body' => trim($data['body']),
            'is_official_decision' => false,
        ]);

        $this->notifications->notifyUnionBoardActivity($issue, $member, true);

        return redirect()
            ->route('portal.dashboard', ['union' => $union->id, 'tab' => 'issues'])
            ->with('portal_success', app()->getLocale() === 'en'
                ? 'Your reply has been posted to the union discussion.'
                : 'تمت إضافة مشاركتك إلى مناقشة اتحاد الملاك بنجاح.');
    }

    public function downloadPaymentReceipt(MemberPayment $payment): StreamedResponse
    {
        /** @var PortalMember $member */
        $member = Auth::guard('member')->user();
        $membership = $payment->membership()->with('union')->first();

        // Strict IDOR & Lifecycle guard: active/completed membership in an active union owned by this exact member ONLY!
        abort_if(
            ! $membership
            || $membership->portal_member_id !== $member->id
            || $membership->status === 'suspended'
            || ! $membership->union?->is_active,
            403
        );
        abort_if(empty($payment->receipt_path) || ! Storage::disk('local')->exists($payment->receipt_path), 404);

        return Storage::disk('local')->download($payment->receipt_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadLedgerAttachment(ProjectUnion $union, ProjectLedgerEntry $entry): StreamedResponse
    {
        /** @var PortalMember $member */
        $member = Auth::guard('member')->user();
        $this->assertUnionAccess($member, $union);

        abort_if($entry->project_union_id !== $union->id || empty($entry->attachment_path), 404);
        abort_unless(Storage::disk('local')->exists($entry->attachment_path), 404);

        return Storage::disk('local')->download($entry->attachment_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadDocument(ProjectUnion $union, ProjectUnionDocument $document): StreamedResponse
    {
        /** @var PortalMember $member */
        $member = Auth::guard('member')->user();
        $this->assertUnionAccess($member, $union);

        abort_if($document->project_union_id !== $union->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var PortalMember $member */
        $member = Auth::guard('member')->user();
        $isEn = app()->getLocale() === 'en';

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
        ], [
            'password.min' => $isEn ? 'New password must be at least 8 characters.' : 'كلمة المرور الجديدة يجب ألا تقل عن 8 أحرف.',
            'password.confirmed' => $isEn ? 'Password confirmation does not match.' : 'تأكيد كلمة المرور غير متطابق.',
        ]);

        if (! Hash::check($data['current_password'], $member->password)) {
            return back()->withErrors([
                'current_password' => $isEn ? 'Current password is incorrect.' : 'كلمة المرور الحالية غير صحيحة.',
            ]);
        }

        $member->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        $this->notifications->notifyPortalMemberPasswordChanged($member, $request->ip());
        $this->audit->record('portal.member.password_changed_self', $member, null, ['ip' => $request->ip()]);

        return back()->with('portal_success', $isEn
            ? 'Your password has been updated securely.'
            : 'تم تحديث كلمة المرور الخاصة بك بأمان.');
    }

    private function assertUnionAccess(PortalMember $member, ProjectUnion $union): void
    {
        abort_unless($union->is_active, 403);

        $allowed = $member->activeMemberships()
            ->where('project_union_id', $union->id)
            ->exists();

        abort_unless($allowed, 403);
    }
}
