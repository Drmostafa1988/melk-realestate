<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LeadPriority;
use App\Enums\LeadStatus;
use App\Http\Controllers\Admin\LeadController;
use App\Models\AdminNotification;
use App\Models\EmailLog;
use App\Models\Lead;
use App\Models\PortalMember;
use App\Models\Project;
use App\Models\ProjectIssue;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class AdminNotificationService
{
    public function notifyNewLead(Lead $lead): void
    {
        if (! Schema::hasTable('admin_notifications')) {
            return;
        }

        $recipients = $this->usersWithLeadVisibility();
        if ($recipients->isEmpty()) {
            return;
        }

        $isHot = $lead->priority === LeadPriority::Hot;
        $sourceLabel = LeadController::sourceLabels()[$lead->source_page] ?? $lead->source_page;
        $projectPart = $lead->project ? ' — '.$lead->project->getTranslation('title', 'ar') : '';
        $savingPart = $lead->calculator_estimated_saving_egp
            ? ' (توفير مقدّر: '.number_format($lead->calculator_estimated_saving_egp).' ج.م)'
            : '';

        $title = $isHot
            ? "عميل ساخن جديد: {$lead->full_name}"
            : "عميل جديد من الموقع: {$lead->full_name}";

        $body = "المصدر: {$sourceLabel}{$projectPart}{$savingPart}";
        $url = route('admin.leads.show', $lead);

        foreach ($recipients as $user) {
            $this->createFor($user, [
                'type' => $isHot ? 'lead_hot' : 'lead_created',
                'severity' => $isHot ? 'warning' : 'success',
                'title' => $title,
                'body' => $body,
                'action_url' => $url,
                'action_label' => 'فتح ملف العميل',
                'entity_type' => 'lead',
                'entity_id' => $lead->id,
                'meta_json' => [
                    'source_page' => $lead->source_page,
                    'priority' => $lead->priority->value,
                    'has_email' => ! empty($lead->email),
                ],
            ]);
        }
    }

    public function notifyDuplicateLeadActivity(Lead $lead, string $sourcePage): void
    {
        if (! Schema::hasTable('admin_notifications')) {
            return;
        }

        // Throttle duplicate-interest bell alerts to at most once per 30 minutes per lead (zero notification flooding)
        $throttleKey = 'melk:notif:lead_dup:'.$lead->id;
        if (! Cache::add($throttleKey, true, 1800)) {
            return;
        }

        $recipients = $this->usersWithLeadVisibility();
        if ($lead->assigned_to && $lead->assignee && $lead->assignee->is_active) {
            $recipients = $recipients->push($lead->assignee)->unique('id');
        }

        $sourceLabel = LeadController::sourceLabels()[$sourcePage] ?? $sourcePage;
        $url = route('admin.leads.show', $lead);

        foreach ($recipients as $user) {
            $this->createFor($user, [
                'type' => 'lead_duplicate',
                'severity' => 'info',
                'title' => "إعادة اهتمام من عميل سابق: {$lead->full_name}",
                'body' => "سجّل العميل مجدداً عبر ({$sourceLabel}) — مؤشر اهتمام قوي ينصح بالمتابعة الفورية.",
                'action_url' => $url,
                'action_label' => 'مراجعة الملف',
                'entity_type' => 'lead',
                'entity_id' => $lead->id,
                'meta_json' => ['source_page' => $sourcePage],
            ]);
        }
    }

    public function notifyLeadAssigned(Lead $lead, User $assignee, ?User $actor = null): void
    {
        if (! Schema::hasTable('admin_notifications') || ! $assignee->is_active) {
            return;
        }

        if ($actor !== null && $actor->id === $assignee->id) {
            return;
        }

        $actorName = $actor?->name ?? 'الإدارة';
        $projectTitle = $lead->project ? ' — '.$lead->project->getTranslation('title', 'ar') : '';

        $this->createFor($assignee, [
            'type' => 'lead_assigned',
            'severity' => 'info',
            'title' => "تم إسناد عميل جديد إليك: {$lead->full_name}",
            'body' => "أسند {$actorName} هذا العميل لمتابعتك{$projectTitle}.",
            'action_url' => route('admin.leads.show', $lead),
            'action_label' => 'بدء المتابعة',
            'entity_type' => 'lead',
            'entity_id' => $lead->id,
            'meta_json' => ['assigned_by_id' => $actor?->id],
        ]);
    }

    public function notifyBrochureDownloaded(Project $project, ?string $ipAddress = null): void
    {
        if (! Schema::hasTable('admin_notifications')) {
            return;
        }

        // Throttle per visitor IP + project (10 minutes) so repeated clicks don't spam the bell
        $throttleKey = 'melk:notif:brochure:'.$project->id.':'.md5((string) ($ipAddress ?? 'unknown'));
        if (! Cache::add($throttleKey, true, 600)) {
            return;
        }

        $recipients = $this->usersWithLeadVisibility();
        $projectTitle = $project->getTranslation('title', 'ar');
        $total = (int) $project->brochure_downloads_count;

        foreach ($recipients as $user) {
            $this->createFor($user, [
                'type' => 'brochure_downloaded',
                'severity' => 'info',
                'title' => "تحميل بروشور مشروع: {$projectTitle}",
                'body' => "قام زائر بتحميل ملف البروشور PDF للمشروع (إجمالي التحميلات الآن: {$total}).",
                'action_url' => route('admin.projects.edit', $project),
                'action_label' => 'عرض المشروع',
                'entity_type' => 'project',
                'entity_id' => $project->id,
                'meta_json' => ['downloads_count' => $total],
            ]);
        }
    }

    public function notifyEmailFailed(EmailLog $log): void
    {
        if (! Schema::hasTable('admin_notifications')) {
            return;
        }

        // Throttle repeated SMTP failure alerts for 5 minutes to avoid flooding
        $throttleKey = 'melk:notif:email_fail:'.md5((string) $log->mailer_used.'|'.mb_substr((string) $log->error_message, 0, 80));
        if (! Cache::add($throttleKey, true, 300)) {
            return;
        }

        $superAdmins = $this->superAdmins();
        $shortErr = mb_substr((string) ($log->error_message ?? 'خطأ في الاتصال بخادم البريد'), 0, 160);

        foreach ($superAdmins as $admin) {
            $this->createFor($admin, [
                'type' => 'email_failed',
                'severity' => 'danger',
                'title' => 'تنبيه: فشل إرسال بريد إلكتروني عبر SMTP',
                'body' => "تعذّر الإرسال إلى {$log->recipient_email} — السبب: {$shortErr}",
                'action_url' => route('admin.emails.index', ['tab' => 'logs']),
                'action_label' => 'فحص سجل البريد',
                'entity_type' => 'email_log',
                'entity_id' => $log->id,
                'meta_json' => ['mailer' => $log->mailer_used],
            ]);
        }
    }

    public function notifyUnionBoardActivity(ProjectIssue $issue, PortalMember $member, bool $isComment = false): void
    {
        if (! Schema::hasTable('admin_notifications')) {
            return;
        }

        $union = $issue->union;
        $unionName = $union?->union_name_ar ?? 'اتحاد ملاك';
        $recipients = User::query()
            ->active()
            ->get()
            ->filter(static fn (User $u): bool => $u->isSuperAdmin() || $u->can('portal.manage'));

        $actionUrl = \Illuminate\Support\Facades\Route::has('admin.portal.unions.show') && $union
            ? route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'issues'])
            : route('admin.dashboard');

        foreach ($recipients as $admin) {
            $this->createFor($admin, [
                'type' => $isComment ? 'portal_issue_comment' : 'portal_issue_created',
                'severity' => $isComment ? 'info' : 'warning',
                'title' => $isComment
                    ? "مشاركة جديدة في جروب {$unionName}"
                    : "موضوع/مشكلة جديدة من المالك {$member->name}",
                'body' => $isComment
                    ? "علّق المالك {$member->name} على موضوع: «{$issue->title_ar}»."
                    : "أضاف المالك {$member->name} في جروب {$unionName}: «{$issue->title_ar}».",
                'action_url' => $actionUrl,
                'action_label' => 'فتح جروب المشروع',
                'entity_type' => 'project_issue',
                'entity_id' => $issue->id,
                'meta_json' => ['union_id' => $union?->id, 'member_id' => $member->id],
            ]);
        }
    }

    public function notifyPortalMemberPasswordChanged(PortalMember $member, ?string $ipAddress = null): void
    {
        if (! Schema::hasTable('admin_notifications')) {
            return;
        }

        $recipients = User::query()
            ->active()
            ->get()
            ->filter(static fn (User $u): bool => $u->isSuperAdmin() || $u->can('portal.manage'));

        $actionUrl = \Illuminate\Support\Facades\Route::has('admin.portal.members.index')
            ? route('admin.portal.members.index', ['q' => $member->phone])
            : route('admin.dashboard');

        $loginId = $member->email ?: $member->phone;

        foreach ($recipients as $admin) {
            $this->createFor($admin, [
                'type' => 'portal_password_changed',
                'severity' => 'info',
                'title' => "تحديث كلمة مرور المالك: {$member->name}",
                'body' => "قام المالك ({$member->name} — {$loginId}) بتحديث كلمة المرور الخاصة بحسابه من داخل بوابة الملاك بنجاح.",
                'action_url' => $actionUrl,
                'action_label' => 'عرض حساب المالك',
                'entity_type' => 'portal_member',
                'entity_id' => $member->id,
                'meta_json' => ['member_id' => $member->id, 'ip' => $ipAddress],
            ]);
        }
    }

    public function recordFailedLoginAttempt(string $email, ?string $ipAddress): void
    {
        if (! Schema::hasTable('admin_notifications')) {
            return;
        }

        $counterKey = 'melk:login_fails:'.md5(mb_strtolower(trim($email)).'|'.(string) $ipAddress);
        $attempts = (int) Cache::get($counterKey, 0) + 1;
        Cache::put($counterKey, $attempts, 600);

        if ($attempts < 4) {
            return;
        }

        $alertThrottleKey = 'melk:notif:bruteforce:'.md5((string) $ipAddress);
        if (! Cache::add($alertThrottleKey, true, 900)) {
            return;
        }

        foreach ($this->superAdmins() as $admin) {
            $this->createFor($admin, [
                'type' => 'security_login_alert',
                'severity' => 'danger',
                'title' => 'تنبيه أمني: محاولات دخول فاشلة متكررة',
                'body' => "تم رصد {$attempts} محاولات دخول فاشلة للبريد ({$email}) من العنوان ({$ipAddress}).",
                'action_url' => route('admin.audit-logs.index'),
                'action_label' => 'مراجعة سجل النشاط',
                'entity_type' => 'security',
                'entity_id' => null,
                'meta_json' => ['email' => $email, 'ip' => $ipAddress, 'attempts' => $attempts],
            ]);
        }
    }

    /**
     * Lightweight cached check (max once per 60 seconds per user) to surface due CRM follow-ups.
     */
    public function syncDueFollowupsFor(User $user): void
    {
        if (! Schema::hasTable('admin_notifications')) {
            return;
        }

        $cacheKey = 'melk:notif:followup_sync:'.$user->id;
        if (! Cache::add($cacheKey, true, 60)) {
            return;
        }

        $canViewAll = $user->isSuperAdmin() || $user->can('leads.view');
        if (! $canViewAll && ! $user->can('leads.view_own')) {
            return;
        }

        $dueLeads = Lead::query()
            ->whereNotNull('next_followup_at')
            ->where('next_followup_at', '<=', now())
            ->where('next_followup_at', '>=', now()->subDays(7))
            ->whereNotIn('status', [LeadStatus::JoinedUnion->value, LeadStatus::Unqualified->value, LeadStatus::Lost->value])
            ->where(static function ($q) use ($user, $canViewAll): void {
                $q->where('assigned_to', $user->id);
                if ($canViewAll) {
                    $q->orWhereNull('assigned_to');
                }
            })
            ->limit(10)
            ->get(['id', 'full_name', 'phone', 'next_followup_at']);

        foreach ($dueLeads as $lead) {
            $dueIso = $lead->next_followup_at?->format('Y-m-d H:i') ?? '';
            $dedupKey = 'melk:notif:followup_sent:'.$user->id.':'.$lead->id.':'.md5($dueIso);

            if (! Cache::add($dedupKey, true, 86400)) {
                continue;
            }

            $alreadyExists = AdminNotification::query()
                ->where('user_id', $user->id)
                ->where('type', 'followup_due')
                ->where('entity_type', 'lead')
                ->where('entity_id', $lead->id)
                ->where('created_at', '>=', now()->subHours(12))
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            $this->createFor($user, [
                'type' => 'followup_due',
                'severity' => 'warning',
                'title' => "تذكير موعد متابعة: {$lead->full_name}",
                'body' => "حان موعد المتابعة المحدد ({$dueIso}) — رقم العميل: {$lead->phone}.",
                'action_url' => route('admin.leads.show', $lead),
                'action_label' => 'فتح ملف العميل',
                'entity_type' => 'lead',
                'entity_id' => $lead->id,
                'meta_json' => ['due_at' => $dueIso],
            ]);
        }
    }

    /** @return Collection<int, User> */
    private function usersWithLeadVisibility(): Collection
    {
        return User::query()
            ->active()
            ->with(['roles.permissions', 'permissions'])
            ->get()
            ->filter(static fn (User $u): bool => $u->isSuperAdmin() || $u->can('leads.view'))
            ->values();
    }

    /** @return Collection<int, User> */
    private function superAdmins(): Collection
    {
        return User::query()
            ->active()
            ->with('roles')
            ->get()
            ->filter(static fn (User $u): bool => $u->isSuperAdmin())
            ->values();
    }

    /** @param array<string, mixed> $attributes */
    private function createFor(User $user, array $attributes): void
    {
        AdminNotification::query()->create(array_merge($attributes, [
            'user_id' => $user->id,
            'title' => mb_substr((string) $attributes['title'], 0, 180),
            'body' => mb_substr((string) $attributes['body'], 0, 400),
        ]));
    }
}
