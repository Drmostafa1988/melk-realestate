<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Controllers\Admin\LeadController;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\PortalMember;
use App\Models\Project;
use App\Models\User;
use App\Support\LocalizedUrl;
use Illuminate\Mail\Message;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class MelkMailerService
{
    public function __construct(
        private readonly DynamicMailConfigService $mailConfig,
        private readonly EmailTemplateService $templates,
        private readonly AdminNotificationService $notifications,
    ) {}

    public function sendTestEmail(string $toEmail, User $actor): EmailLog
    {
        $cfg = $this->mailConfig->getConfig();
        $cleanTo = $this->cleanEmail($toEmail);

        $html = view('emails.melk-branded', [
            'locale' => 'ar',
            'isRtl' => true,
            'subject' => 'اختبار اتصال البريد الإلكتروني — مِلك',
            'preheader' => 'رسالة اختبار من مركز البريد الديناميكي في لوحة إدارة مِلك.',
            'bodyHtml' => '<p style="margin:0 0 14px 0;line-height:1.85;color:#1D4230;font-size:15px;">مرحباً <strong>'.e($actor->name).'</strong>،</p>'
                .'<p style="margin:0 0 14px 0;line-height:1.85;color:#1D4230;font-size:15px;">تم إرسال هذه الرسالة التجريبية بنجاح من <strong>مركز البريد الديناميكي</strong> في لوحة إدارة <strong>مِلك</strong> دون الحاجة لتعديل ملف <code style="background:#F6F6EE;padding:2px 6px;border-radius:6px;">.env</code>.</p>'
                .'<p style="margin:0 0 14px 0;line-height:1.85;color:#1D4230;font-size:14px;">• <strong>المحرك المستخدم:</strong> '.e((string) ($cfg['driver'] ?? 'log')).'<br>• <strong>الخادم:</strong> '.e((string) (($cfg['host'] ?? '') !== '' ? $cfg['host'].':'.$cfg['port'] : 'محلي (Log)')).'<br>• <strong>توقيت الاختبار:</strong> '.e(now()->format('Y-m-d H:i:s')).'</p>',
            'ctaLabel' => 'العودة إلى مركز البريد',
            'ctaUrl' => route('admin.emails.index'),
            'brandName' => 'مِلك للتطوير والتملك العقاري',
            'brandTagline' => 'نشارك. نبني. نملك.',
            'contactPhone' => '',
            'contactEmail' => (string) ($cfg['from_address'] ?? ''),
            'contactAddress' => '',
            'whatsappUrl' => '',
            'siteUrl' => url('/'),
        ])->render();

        return $this->dispatchRaw([
            'template_key' => 'system_test',
            'sent_by' => $actor->id,
            'recipient_email' => $cleanTo,
            'recipient_name' => $actor->name,
            'subject' => 'اختبار اتصال البريد الإلكتروني — لوحة إدارة مِلك',
            'body_html' => $html,
            'locale' => 'ar',
            'trigger_type' => 'test',
            'bypass_master_switch' => true,
        ]);
    }

    public function notifyAdminsOfNewLead(Lead $lead): void
    {
        if (! Schema::hasTable('email_templates') || ! Schema::hasTable('email_logs')) {
            return;
        }

        $template = $this->templates->findByKey('admin_new_lead');
        if (! $template || ! $template->is_active) {
            return;
        }

        $cfg = $this->mailConfig->getConfig();
        $recipients = (array) ($cfg['admin_recipients'] ?? []);
        if ($recipients === []) {
            return;
        }

        $vars = $this->variablesForLead($lead, 'ar');
        $rendered = $this->templates->render($template, $vars, 'ar');
        $cc = (array) ($cfg['cc_recipients'] ?? []);

        foreach ($recipients as $idx => $recipientEmail) {
            $this->dispatchRaw([
                'template_key' => $template->key,
                'lead_id' => $lead->id,
                'project_id' => $lead->project_id,
                'recipient_email' => (string) $recipientEmail,
                'recipient_name' => 'إدارة مِلك',
                'cc_emails' => $idx === 0 ? $cc : [],
                'subject' => $rendered['subject'],
                'body_html' => $rendered['html'],
                'locale' => 'ar',
                'trigger_type' => 'automated',
            ]);
        }
    }

    public function sendLeadWelcomeEmail(Lead $lead): ?EmailLog
    {
        if (empty($lead->email) || ! Schema::hasTable('email_templates') || ! Schema::hasTable('email_logs')) {
            return null;
        }

        $template = $this->templates->findByKey('client_lead_welcome');
        if (! $template || ! $template->is_active) {
            return null;
        }

        $locale = $lead->locale === 'en' ? 'en' : 'ar';
        $vars = $this->variablesForLead($lead, $locale);
        $rendered = $this->templates->render($template, $vars, $locale);

        return $this->dispatchRaw([
            'template_key' => $template->key,
            'lead_id' => $lead->id,
            'project_id' => $lead->project_id,
            'recipient_email' => $lead->email,
            'recipient_name' => $lead->full_name,
            'subject' => $rendered['subject'],
            'body_html' => $rendered['html'],
            'locale' => $locale,
            'trigger_type' => 'automated',
        ]);
    }

    public function notifyAgentLeadAssigned(Lead $lead, User $assignee, ?User $actor = null): ?EmailLog
    {
        if (! $assignee->is_active || empty($assignee->email) || ! Schema::hasTable('email_templates')) {
            return null;
        }

        $cfg = $this->mailConfig->getConfig();
        if (empty($cfg['notify_assigned_agent'])) {
            return null;
        }

        $template = $this->templates->findByKey('agent_lead_assigned');
        if (! $template || ! $template->is_active) {
            return null;
        }

        $vars = array_merge($this->variablesForLead($lead, 'ar'), [
            'agent_name' => $assignee->name,
            'assigned_by' => $actor?->name ?? 'الإدارة',
        ]);

        $rendered = $this->templates->render($template, $vars, 'ar');

        return $this->dispatchRaw([
            'template_key' => $template->key,
            'lead_id' => $lead->id,
            'project_id' => $lead->project_id,
            'sent_by' => $actor?->id,
            'recipient_email' => $assignee->email,
            'recipient_name' => $assignee->name,
            'subject' => $rendered['subject'],
            'body_html' => $rendered['html'],
            'locale' => 'ar',
            'trigger_type' => 'automated',
        ]);
    }

    public function sendTeamWelcomeEmail(User $newUser, string $plainPassword, string $roleLabel, ?User $actor = null): ?EmailLog
    {
        if (empty($newUser->email) || ! Schema::hasTable('email_templates')) {
            return null;
        }

        $template = $this->templates->findByKey('team_user_welcome');
        if (! $template || ! $template->is_active) {
            return null;
        }

        $rendered = $this->templates->render($template, [
            'user_name' => $newUser->name,
            'user_email' => $newUser->email,
            'user_role' => $roleLabel,
            'temp_password' => $plainPassword,
            'admin_login_url' => route('admin.login'),
        ], 'ar');

        return $this->dispatchRaw([
            'template_key' => $template->key,
            'sent_by' => $actor?->id,
            'recipient_email' => $newUser->email,
            'recipient_name' => $newUser->name,
            'subject' => $rendered['subject'],
            'body_html' => $rendered['html'],
            'locale' => 'ar',
            'trigger_type' => 'automated',
            // Never persist plaintext passwords inside email_logs.body_html or meta_json
            'redact_body_in_log' => true,
            'meta_json' => ['user_id' => $newUser->id, 'role' => $roleLabel],
        ]);
    }

    /** Send Co-Owner Portal credentials securely (plaintext password redacted from email_logs). */
    public function sendOwnerPortalCredentials(
        PortalMember $member,
        string $plainPassword,
        string $unionName = 'اتحاد ملاك مِلك',
        ?User $actor = null
    ): ?EmailLog {
        if (empty($member->email) || ! Schema::hasTable('email_templates') || ! Schema::hasTable('email_logs')) {
            return null;
        }

        $template = $this->templates->findByKey('owner_portal_welcome');
        if (! $template || ! $template->is_active) {
            return null;
        }

        $locale = $member->preferred_locale === 'en' ? 'en' : 'ar';
        $loginIdentifier = $member->email ?: $member->phone;
        $portalUrl = \Illuminate\Support\Facades\Route::has('portal.login') ? route('portal.login') : url('/portal/login');

        $rendered = $this->templates->render($template, [
            'member_name' => $member->name,
            'union_name' => $unionName,
            'login_identifier' => $loginIdentifier,
            'temp_password' => $plainPassword,
            'portal_login_url' => $portalUrl,
        ], $locale);

        return $this->dispatchRaw([
            'template_key' => $template->key,
            'sent_by' => $actor?->id,
            'lead_id' => $member->lead_id,
            'recipient_email' => $member->email,
            'recipient_name' => $member->name,
            'subject' => $rendered['subject'],
            'body_html' => $rendered['html'],
            'locale' => $locale,
            'trigger_type' => 'manual',
            'redact_body_in_log' => true,
            'meta_json' => ['portal_member_id' => $member->id, 'union_name' => $unionName],
        ]);
    }

    /**
     * Send a manual CRM email directly to a lead (optionally with a project's PDF brochure attached).
     *
     * @param  array<string, mixed>  $payload
     */
    public function sendManualLeadEmail(Lead $lead, array $payload, User $actor): EmailLog
    {
        $locale = ($payload['locale'] ?? $lead->locale ?? 'ar') === 'en' ? 'en' : 'ar';
        $project = ! empty($payload['project_id'])
            ? Project::query()->find((int) $payload['project_id'])
            : $lead->project;

        $templateKey = (string) ($payload['template_key'] ?? 'manual_followup');
        $template = $this->templates->findByKey($templateKey)
            ?? $this->templates->findByKey('manual_followup');

        $vars = $this->variablesForLead($lead, $locale, $project);
        $vars['custom_note'] = trim((string) ($payload['custom_note'] ?? ''));

        $overrideSubject = isset($payload['subject']) && trim((string) $payload['subject']) !== ''
            ? (string) $payload['subject']
            : null;
        $overrideBody = isset($payload['body']) && trim((string) $payload['body']) !== ''
            ? (string) $payload['body']
            : null;

        $ctaUrl = null;
        if ($project !== null && $templateKey === 'manual_project_brochure') {
            $ctaUrl = $project->hasBrochure()
                ? route('public.projects.brochure', $project)
                : LocalizedUrl::forLocale($locale, '/projects/'.$project->slug);
        }

        $rendered = $template
            ? $this->templates->render($template, $vars, $locale, $overrideSubject, $overrideBody, null, $ctaUrl)
            : [
                'subject' => $overrideSubject ?: 'رسالة من فريق مِلك',
                'html' => '<p>'.nl2br(e((string) ($overrideBody ?? ''))).'</p>',
            ];

        $attachmentPath = null;
        $attachmentName = null;
        if (! empty($payload['attach_brochure']) && $project !== null && $project->hasBrochure()) {
            $candidate = (string) $project->brochure_path;
            if ($this->isSafePublicFile($candidate)) {
                $attachmentPath = $candidate;
                $attachmentName = ($project->code ? $project->code.'-' : '').$project->slug.'-brochure.pdf';
            }
        }

        $log = $this->dispatchRaw([
            'template_key' => $template?->key ?? 'manual_custom',
            'lead_id' => $lead->id,
            'project_id' => $project?->id,
            'sent_by' => $actor->id,
            'recipient_email' => (string) $lead->email,
            'recipient_name' => $lead->full_name,
            'subject' => $rendered['subject'],
            'body_html' => $rendered['html'],
            'locale' => $locale,
            'trigger_type' => 'manual',
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);

        // Log inside Lead Activity Timeline for complete CRM visibility
        $statusWord = $log->status === 'sent' ? 'تم إرسال بريد إلكتروني' : 'محاولة إرسال بريد إلكتروني (فشلت)';
        $attachNote = $attachmentName ? " (مع مرفق البروشور: {$attachmentName})" : '';

        LeadActivity::query()->create([
            'lead_id' => $lead->id,
            'user_id' => $actor->id,
            'type' => 'email',
            'body' => "{$statusWord} إلى {$lead->email} — العنوان: {$log->subject}{$attachNote}",
            'meta_json' => [
                'email_log_id' => $log->id,
                'status' => $log->status,
                'template_key' => $log->template_key,
                'project_id' => $project?->id,
            ],
        ]);

        if ($log->status === 'sent' && $lead->contacted_at === null) {
            $lead->update(['contacted_at' => now()]);
        }

        return $log;
    }

    /**
     * Send a targeted manual campaign to a capped batch of leads who provided an email.
     *
     * @param  Collection<int, Lead>  $leads
     * @return array{sent: int, failed: int, skipped: int}
     */
    public function sendTargetedCampaign(
        EmailTemplate $template,
        Collection $leads,
        ?Project $project,
        string $customNote,
        bool $attachBrochure,
        User $actor,
    ): array {
        $stats = ['sent' => 0, 'failed' => 0, 'skipped' => 0];

        $attachmentPath = null;
        $attachmentName = null;
        if ($attachBrochure && $project !== null && $project->hasBrochure() && $this->isSafePublicFile((string) $project->brochure_path)) {
            $attachmentPath = (string) $project->brochure_path;
            $attachmentName = ($project->code ? $project->code.'-' : '').$project->slug.'-brochure.pdf';
        }

        foreach ($leads as $lead) {
            if (empty($lead->email)) {
                $stats['skipped']++;
                continue;
            }

            $locale = $lead->locale === 'en' ? 'en' : 'ar';
            $vars = $this->variablesForLead($lead, $locale, $project);
            $vars['custom_note'] = trim($customNote);
            $rendered = $this->templates->render($template, $vars, $locale);

            $log = $this->dispatchRaw([
                'template_key' => $template->key,
                'lead_id' => $lead->id,
                'project_id' => $project?->id ?? $lead->project_id,
                'sent_by' => $actor->id,
                'recipient_email' => $lead->email,
                'recipient_name' => $lead->full_name,
                'subject' => $rendered['subject'],
                'body_html' => $rendered['html'],
                'locale' => $locale,
                'trigger_type' => 'campaign',
                'attachment_path' => $attachmentPath,
                'attachment_name' => $attachmentName,
            ]);

            if ($log->status === 'sent') {
                $stats['sent']++;
            } elseif ($log->status === 'failed') {
                $stats['failed']++;
            } else {
                $stats['skipped']++;
            }
        }

        return $stats;
    }

    public function retryLog(EmailLog $failedLog, User $actor): EmailLog
    {
        if (empty($failedLog->body_html) || str_contains((string) $failedLog->body_html, '[REDACTED_CREDENTIALS]')) {
            return EmailLog::query()->create([
                'template_key' => $failedLog->template_key,
                'sent_by' => $actor->id,
                'recipient_email' => $failedLog->recipient_email,
                'recipient_name' => $failedLog->recipient_name,
                'subject' => $failedLog->subject,
                'locale' => $failedLog->locale ?: 'ar',
                'trigger_type' => $failedLog->trigger_type ?: 'manual',
                'status' => 'skipped',
                'error_message' => 'لا يمكن إعادة إرسال رسائل بيانات الدخول المبدئية أمنياً؛ يرجى إعادة تعيين كلمة المرور من إدارة الفريق.',
            ]);
        }

        return $this->dispatchRaw([
            'template_key' => $failedLog->template_key,
            'lead_id' => $failedLog->lead_id,
            'project_id' => $failedLog->project_id,
            'sent_by' => $actor->id,
            'recipient_email' => $failedLog->recipient_email,
            'recipient_name' => $failedLog->recipient_name,
            'cc_emails' => (array) ($failedLog->cc_emails ?? []),
            'subject' => $failedLog->subject,
            'body_html' => (string) ($failedLog->body_html ?? ''),
            'locale' => $failedLog->locale ?: 'ar',
            'trigger_type' => $failedLog->trigger_type ?: 'manual',
            'attachment_path' => $failedLog->attachment_path,
            'attachment_name' => $failedLog->attachment_name,
            'meta_json' => ['retry_of_log_id' => $failedLog->id],
        ]);
    }

    /**
     * Build safe interpolation variables for any Lead + optional Project.
     *
     * @return array<string, string>
     */
    public function variablesForLead(Lead $lead, string $locale = 'ar', ?Project $overrideProject = null): array
    {
        $isEn = $locale === 'en';
        $project = $overrideProject ?? $lead->project;
        $projectTitle = $project
            ? $project->getTranslation('title', $locale)
            : ($isEn ? 'General Co-Ownership Inquiry' : 'استفسار عام عن مشاريع مِلك');

        $projectUrl = $project
            ? LocalizedUrl::forLocale($locale, '/projects/'.$project->slug)
            : LocalizedUrl::forLocale($locale, '/projects');

        $brochureUrl = ($project && $project->hasBrochure())
            ? route('public.projects.brochure', $project)
            : $projectUrl;

        $sourceLabel = LeadController::sourceLabels()[$lead->source_page] ?? $lead->source_page;

        return [
            'client_name' => $lead->full_name,
            'client_phone' => $lead->phone,
            'client_email' => (string) ($lead->email ?: ($isEn ? 'Not provided' : 'غير مسجّل')),
            'preferred_city' => (string) ($lead->preferred_city ?: ($isEn ? 'Not specified' : 'غير محددة')),
            'budget_tier' => (string) ($lead->budget_tier ?: ($isEn ? 'Not specified' : 'غير محددة')),
            'calculator_budget' => $lead->calculator_budget_egp
                ? number_format($lead->calculator_budget_egp).($isEn ? ' EGP' : ' ج.م')
                : ($isEn ? 'Not calculated' : 'لم تُستخدم الحاسبة'),
            'saving_amount' => $lead->calculator_estimated_saving_egp
                ? number_format($lead->calculator_estimated_saving_egp).($isEn ? ' EGP' : ' ج.م')
                : ($isEn ? 'Up to 55%' : 'حتى 55% من سعر السوق'),
            'property_type' => $lead->property_type?->label($locale) ?? ($isEn ? 'Unspecified' : 'غير محدد'),
            'target_timeline' => $lead->target_timeline?->label($locale) ?? ($isEn ? 'Unspecified' : 'غير محدد'),
            'source_page' => $sourceLabel,
            'lead_message' => (string) ($lead->message ?: ($isEn ? 'No additional message.' : 'لا توجد ملاحظات إضافية.')),
            'project_name' => $projectTitle,
            'project_code' => (string) ($project?->code ?? '—'),
            'project_url' => $projectUrl,
            'brochure_url' => $brochureUrl,
            'lead_admin_url' => route('admin.leads.show', $lead),
            'custom_note' => '',
        ];
    }

    /**
     * Core fail-safe email dispatcher. Never throws uncaught exceptions upstream.
     *
     * @param  array<string, mixed>  $params
     */
    private function dispatchRaw(array $params): EmailLog
    {
        $cfg = $this->mailConfig->getConfig();
        $recipientEmail = $this->cleanEmail((string) ($params['recipient_email'] ?? ''));
        $subject = $this->stripCrlf((string) ($params['subject'] ?? 'مِلك للتملك العقاري'));
        $html = (string) ($params['body_html'] ?? '');
        $ccEmails = $this->mailConfig->parseEmailList((array) ($params['cc_emails'] ?? []));
        $bypassMaster = ! empty($params['bypass_master_switch']);

        $redactBody = ! empty($params['redact_body_in_log']);

        $logAttrs = [
            'template_key' => $params['template_key'] ?? null,
            'lead_id' => $params['lead_id'] ?? null,
            'project_id' => $params['project_id'] ?? null,
            'sent_by' => $params['sent_by'] ?? null,
            'recipient_email' => $recipientEmail,
            'recipient_name' => isset($params['recipient_name']) ? mb_substr((string) $params['recipient_name'], 0, 150) : null,
            'cc_emails' => $ccEmails !== [] ? $ccEmails : null,
            'subject' => mb_substr($subject, 0, 250),
            'body_html' => $redactBody ? '[REDACTED_CREDENTIALS]' : $html,
            'locale' => (string) ($params['locale'] ?? 'ar'),
            'trigger_type' => (string) ($params['trigger_type'] ?? 'automated'),
            'attachment_path' => $params['attachment_path'] ?? null,
            'attachment_name' => $params['attachment_name'] ?? null,
            'meta_json' => $params['meta_json'] ?? null,
        ];

        if ($recipientEmail === '' || filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) === false) {
            return EmailLog::query()->create(array_merge($logAttrs, [
                'status' => 'skipped',
                'error_message' => 'عنوان البريد الإلكتروني للمستلم غير صالح.',
            ]));
        }

        if (! $bypassMaster && empty($cfg['master_enabled'])) {
            return EmailLog::query()->create(array_merge($logAttrs, [
                'status' => 'skipped',
                'mailer_used' => (string) ($cfg['driver'] ?? 'log'),
                'error_message' => 'الإرسال البريدي موقوف مؤقتاً من المفتاح الرئيسي في مركز البريد.',
            ]));
        }

        $mailerName = $this->mailConfig->applyRuntimeConfig();
        $replyTo = $this->cleanEmail((string) ($cfg['reply_to_address'] ?? ''));

        try {
            Mail::mailer($mailerName)->html($html, function (Message $message) use (
                $recipientEmail,
                $logAttrs,
                $ccEmails,
                $subject,
                $replyTo
            ): void {
                $message->to($recipientEmail, $logAttrs['recipient_name'] ?: null)
                    ->subject($subject);

                if ($ccEmails !== []) {
                    $message->cc($ccEmails);
                }

                if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL) !== false) {
                    $message->replyTo($replyTo);
                }

                if (! empty($logAttrs['attachment_path']) && $this->isSafePublicFile((string) $logAttrs['attachment_path'])) {
                    $fullPath = Storage::disk('public')->path((string) $logAttrs['attachment_path']);
                    $message->attach($fullPath, [
                        'as' => $logAttrs['attachment_name'] ?: basename($fullPath),
                        'mime' => 'application/pdf',
                    ]);
                }
            });

            return EmailLog::query()->create(array_merge($logAttrs, [
                'status' => 'sent',
                'mailer_used' => $mailerName,
                'sent_at' => now(),
            ]));
        } catch (Throwable $e) {
            $log = EmailLog::query()->create(array_merge($logAttrs, [
                'status' => 'failed',
                'mailer_used' => $mailerName,
                'error_message' => mb_substr($e->getMessage(), 0, 1500),
            ]));

            // Surface SMTP failures to Super Admin via live bell notification
            if ($log->trigger_type !== 'test') {
                $this->notifications->notifyEmailFailed($log);
            }

            return $log;
        }
    }

    private function isSafePublicFile(string $relativePath): bool
    {
        if ($relativePath === '' || str_contains($relativePath, '..') || str_starts_with($relativePath, '/')) {
            return false;
        }

        return Storage::disk('public')->exists($relativePath);
    }

    private function cleanEmail(string $email): string
    {
        return mb_strtolower(trim(str_replace(["\r", "\n", "\0"], '', $email)));
    }

    private function stripCrlf(string $value): string
    {
        return trim(str_replace(["\r", "\n", "\0"], ' ', $value));
    }
}
