<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\DynamicMailConfigService;
use App\Services\EmailTemplateService;
use App\Services\MelkMailerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class EmailHubController extends Controller
{
    public function __construct(
        private readonly DynamicMailConfigService $mailConfig,
        private readonly EmailTemplateService $templates,
        private readonly MelkMailerService $mailer,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $allTemplates = $this->templates->allTemplates();
        $activeTab = in_array((string) $request->query('tab', 'config'), ['config', 'templates', 'campaign', 'logs'], true)
            ? (string) $request->query('tab', 'config')
            : 'config';

        $selectedTemplateKey = (string) $request->query('template', $allTemplates->first()?->key ?? '');
        $selectedTemplate = $allTemplates->firstWhere('key', $selectedTemplateKey) ?? $allTemplates->first();

        $logStatus = (string) $request->query('log_status', '');
        $logTrigger = (string) $request->query('log_trigger', '');
        $logSearch = trim((string) $request->query('log_q', ''));

        $logs = EmailLog::query()
            ->with(['lead:id,full_name', 'project:id,title,code', 'sender:id,name'])
            ->when(in_array($logStatus, ['sent', 'failed', 'skipped'], true), static fn ($q) => $q->where('status', $logStatus))
            ->when(in_array($logTrigger, ['automated', 'manual', 'test', 'campaign'], true), static fn ($q) => $q->where('trigger_type', $logTrigger))
            ->when($logSearch !== '', static function ($q) use ($logSearch): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $logSearch).'%';
                $q->where(static function ($inner) use ($like): void {
                    $inner->where('recipient_email', 'like', $like)
                        ->orWhere('recipient_name', 'like', $like)
                        ->orWhere('subject', 'like', $like);
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'sent_total' => EmailLog::query()->where('status', 'sent')->count(),
            'failed_total' => EmailLog::query()->where('status', 'failed')->count(),
            'sent_today' => EmailLog::query()->where('status', 'sent')->whereDate('created_at', today())->count(),
            'leads_with_email' => Lead::query()->whereNotNull('email')->where('email', '!=', '')->count(),
            'active_templates' => $allTemplates->where('is_active', true)->count(),
            'total_templates' => $allTemplates->count(),
        ];

        return view('admin.emails.index', [
            'activeTab' => $activeTab,
            'mailConfig' => $this->mailConfig->getConfig(),
            'hasPassword' => $this->mailConfig->hasPassword(),
            'hasApiKey' => $this->mailConfig->hasApiKey(),
            'presets' => $this->mailConfig->presets(),
            'templates' => $allTemplates,
            'selectedTemplate' => $selectedTemplate,
            'projects' => Project::query()->published()->ordered()->get(['id', 'title', 'code', 'brochure_path']),
            'logs' => $logs,
            'stats' => $stats,
            'logFilters' => [
                'log_status' => $logStatus,
                'log_trigger' => $logTrigger,
                'log_q' => $logSearch,
            ],
        ]);
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'master_enabled' => ['nullable', 'boolean'],
            'driver' => ['required', Rule::in(['smtp', 'log', 'sendmail', 'resend', 'postmark'])],
            'host' => ['nullable', 'string', 'max:200'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['required', Rule::in(['tls', 'ssl', 'none'])],
            'username' => ['nullable', 'string', 'max:200'],
            'password' => ['nullable', 'string', 'max:250'],
            'clear_password' => ['nullable', 'boolean'],
            'api_key' => ['nullable', 'string', 'max:300'],
            'clear_api_key' => ['nullable', 'boolean'],
            'from_name' => ['required', 'string', 'max:120'],
            'from_address' => ['required', 'email:rfc', 'max:150'],
            'reply_to_address' => ['nullable', 'email:rfc', 'max:150'],
            'admin_recipients_text' => ['nullable', 'string', 'max:1000'],
            'cc_recipients_text' => ['nullable', 'string', 'max:1000'],
            'notify_assigned_agent' => ['nullable', 'boolean'],
            'timeout' => ['nullable', 'integer', 'min:5', 'max:60'],
        ], [
            'from_name.required' => 'يرجى كتابة اسم المُرسل الذي يظهر للعملاء.',
            'from_address.required' => 'يرجى إدخال البريد الإلكتروني للمُرسل.',
            'from_address.email' => 'يرجى إدخال بريد إلكتروني صحيح للمُرسل.',
        ]);

        if ($data['driver'] === 'smtp' && trim((string) ($data['host'] ?? '')) === '') {
            return back()->withErrors(['host' => 'عند اختيار محرك SMTP يجب إدخال عنوان الخادم (SMTP Host).'])->withInput();
        }

        $this->mailConfig->saveConfig([
            'master_enabled' => $request->boolean('master_enabled'),
            'driver' => $data['driver'],
            'host' => $data['host'] ?? '',
            'port' => $data['port'] ?? 587,
            'encryption' => $data['encryption'],
            'username' => $data['username'] ?? '',
            'password' => $data['password'] ?? '',
            'clear_password' => $request->boolean('clear_password'),
            'api_key' => $data['api_key'] ?? '',
            'clear_api_key' => $request->boolean('clear_api_key'),
            'from_name' => $data['from_name'],
            'from_address' => $data['from_address'],
            'reply_to_address' => $data['reply_to_address'] ?? '',
            'admin_recipients' => (string) ($data['admin_recipients_text'] ?? ''),
            'cc_recipients' => (string) ($data['cc_recipients_text'] ?? ''),
            'notify_assigned_agent' => $request->boolean('notify_assigned_agent'),
            'timeout' => $data['timeout'] ?? 15,
        ]);

        // Never audit plaintext password/api_key
        $this->audit->record('mail.config_updated', null, null, [
            'driver' => $data['driver'],
            'host' => $data['host'] ?? '',
            'port' => $data['port'] ?? 587,
            'master_enabled' => $request->boolean('master_enabled'),
        ], $request->user());

        return redirect()
            ->route('admin.emails.index', ['tab' => 'config'])
            ->with('success', 'تم حفظ إعدادات خادم البريد الإلكتروني وتشفير بيانات الدخول بنجاح (بدون تعديل ملف .env).');
    }

    public function sendTest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email:rfc', 'max:150'],
        ], [
            'test_email.required' => 'يرجى إدخال البريد الإلكتروني المستهدف لاختبار الاتصال.',
            'test_email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $log = $this->mailer->sendTestEmail($data['test_email'], $actor);

        $this->audit->record('mail.test_sent', null, null, [
            'recipient' => $log->recipient_email,
            'status' => $log->status,
            'mailer' => $log->mailer_used,
        ], $actor);

        if ($log->status === 'sent') {
            $modeNote = $log->mailer_used === 'log'
                ? ' (وضع التجربة المحلي Log Mode — تم تسجيل الرسالة بنجاح في سجل البريد)'
                : " عبر ({$log->mailer_used})";

            return redirect()
                ->route('admin.emails.index', ['tab' => 'config'])
                ->with('success', "نجح اختبار الاتصال! تم إرسال الرسالة التجريبية إلى {$log->recipient_email}{$modeNote}.");
        }

        return redirect()
            ->route('admin.emails.index', ['tab' => 'config'])
            ->withErrors(['test_email' => 'فشل اختبار الاتصال بالخادم: '.($log->error_message ?: 'تأكد من بيانات Host / Port / Password')]);
    }

    public function updateTemplate(Request $request, EmailTemplate $template): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['nullable', 'boolean'],
            'subject_ar' => ['required', 'string', 'max:220'],
            'subject_en' => ['nullable', 'string', 'max:220'],
            'preheader_ar' => ['nullable', 'string', 'max:250'],
            'preheader_en' => ['nullable', 'string', 'max:250'],
            'body_ar' => ['required', 'string', 'max:8000'],
            'body_en' => ['nullable', 'string', 'max:8000'],
            'cta_label_ar' => ['nullable', 'string', 'max:100'],
            'cta_label_en' => ['nullable', 'string', 'max:100'],
            'cta_url_placeholder' => ['nullable', 'string', 'max:200'],
        ], [
            'subject_ar.required' => 'عنوان الرسالة (عربي) مطلوب.',
            'body_ar.required' => 'محتوى الرسالة (عربي) مطلوب.',
        ]);

        $template->update([
            'is_active' => $request->boolean('is_active'),
            'subject_ar' => trim($data['subject_ar']),
            'subject_en' => isset($data['subject_en']) ? trim((string) $data['subject_en']) : null,
            'preheader_ar' => isset($data['preheader_ar']) ? trim((string) $data['preheader_ar']) : null,
            'preheader_en' => isset($data['preheader_en']) ? trim((string) $data['preheader_en']) : null,
            'body_ar' => trim($data['body_ar']),
            'body_en' => isset($data['body_en']) ? trim((string) $data['body_en']) : null,
            'cta_label_ar' => isset($data['cta_label_ar']) ? trim((string) $data['cta_label_ar']) : null,
            'cta_label_en' => isset($data['cta_label_en']) ? trim((string) $data['cta_label_en']) : null,
            'cta_url_placeholder' => isset($data['cta_url_placeholder']) ? trim((string) $data['cta_url_placeholder']) : null,
        ]);

        $this->audit->record('mail.template_updated', $template, null, [
            'key' => $template->key,
            'is_active' => $template->is_active,
        ], $request->user());

        return redirect()
            ->route('admin.emails.index', ['tab' => 'templates', 'template' => $template->key])
            ->with('success', "تم حفظ تعديلات قالب «{$template->name_ar}» بنجاح.");
    }

    public function resetTemplate(Request $request, EmailTemplate $template): RedirectResponse
    {
        $this->templates->resetToDefault($template);
        $this->audit->record('mail.template_reset', $template, null, ['key' => $template->key], $request->user());

        return redirect()
            ->route('admin.emails.index', ['tab' => 'templates', 'template' => $template->key])
            ->with('success', "تمت استعادة النص الافتراضي لقالب «{$template->name_ar}».");
    }

    public function previewTemplate(Request $request, EmailTemplate $template): JsonResponse
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(['ar', 'en'])],
            'subject' => ['nullable', 'string', 'max:220'],
            'body' => ['nullable', 'string', 'max:8000'],
            'cta_label' => ['nullable', 'string', 'max:100'],
            'cta_url' => ['nullable', 'string', 'max:200'],
        ]);

        $sampleVars = $this->templates->sampleVariables($data['locale']);
        $rendered = $this->templates->render(
            $template,
            $sampleVars,
            $data['locale'],
            $data['subject'] ?? null,
            $data['body'] ?? null,
            $data['cta_label'] ?? null,
            $data['cta_url'] ?? null,
        );

        return response()->json([
            'subject' => $rendered['subject'],
            'html' => $rendered['html'],
        ]);
    }

    public function sendCampaign(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'template_id' => ['required', 'integer', 'exists:email_templates,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'filter_status' => ['nullable', Rule::enum(LeadStatus::class)],
            'filter_project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'custom_note' => ['nullable', 'string', 'max:3000'],
            'attach_brochure' => ['nullable', 'boolean'],
        ]);

        /** @var EmailTemplate $template */
        $template = EmailTemplate::query()->findOrFail((int) $data['template_id']);
        $project = ! empty($data['project_id']) ? Project::query()->published()->find((int) $data['project_id']) : null;

        // Safety cap: max 50 recipients per synchronous batch to protect SMTP reputation & request timeout
        $leads = Lead::query()
            ->with('project')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->when(! empty($data['filter_status']), static fn ($q) => $q->where('status', $data['filter_status']))
            ->when(! empty($data['filter_project_id']), static fn ($q) => $q->where('project_id', (int) $data['filter_project_id']))
            ->latest('id')
            ->limit(50)
            ->get();

        if ($leads->isEmpty()) {
            return redirect()
                ->route('admin.emails.index', ['tab' => 'campaign'])
                ->withErrors(['campaign' => 'لا يوجد عملاء لديهم بريد إلكتروني مسجّل ضمن معايير التصفية المختارة.']);
        }

        /** @var User $actor */
        $actor = $request->user();
        $stats = $this->mailer->sendTargetedCampaign(
            $template,
            $leads,
            $project,
            (string) ($data['custom_note'] ?? ''),
            $request->boolean('attach_brochure'),
            $actor
        );

        $this->audit->record('mail.campaign_sent', null, null, [
            'template_key' => $template->key,
            'project_id' => $project?->id,
            'stats' => $stats,
        ], $actor);

        return redirect()
            ->route('admin.emails.index', ['tab' => 'logs'])
            ->with('success', "اكتمل إرسال الحملة المستهدفة: نجح {$stats['sent']} • فشل {$stats['failed']} • تم تخطي {$stats['skipped']}.");
    }

    public function retryLog(Request $request, EmailLog $log): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $newLog = $this->mailer->retryLog($log, $actor);

        $this->audit->record('mail.log_retried', $newLog, null, [
            'original_log_id' => $log->id,
            'status' => $newLog->status,
        ], $actor);

        if ($newLog->status === 'sent') {
            return redirect()
                ->route('admin.emails.index', ['tab' => 'logs'])
                ->with('success', "تمت إعادة إرسال الرسالة إلى {$newLog->recipient_email} بنجاح.");
        }

        return redirect()
            ->route('admin.emails.index', ['tab' => 'logs'])
            ->withErrors(['retry' => 'فشلت إعادة الإرسال: '.($newLog->error_message ?: 'خطأ غير معروف')]);
    }
}
