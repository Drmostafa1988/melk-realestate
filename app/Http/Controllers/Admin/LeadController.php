<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\LeadPriority;
use App\Enums\LeadStatus;
use App\Enums\PropertyType;
use App\Enums\TargetTimeline;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Project;
use App\Models\ProjectUnion;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\AuditLogService;
use App\Services\EmailTemplateService;
use App\Services\MelkMailerService;
use App\Services\MetaCapiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LeadController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly MelkMailerService $mailer,
        private readonly EmailTemplateService $templates,
        private readonly AdminNotificationService $notifications,
        private readonly MetaCapiService $capi,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $baseQuery = $this->scopedQuery($user, $request);

        $statusCounts = Lead::query()
            ->when(! ($user->isSuperAdmin() || $user->can('leads.view')), static fn (Builder $q) => $q->where('assigned_to', $user->id))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $leads = $baseQuery
            ->with(['project:id,title,code', 'assignee:id,name'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.leads.index', [
            'leads' => $leads,
            'statusCounts' => $statusCounts,
            'projects' => Project::query()->ordered()->get(['id', 'title', 'code']),
            'agents' => User::query()->active()->orderBy('name')->get(['id', 'name']),
            'sourceLabels' => self::sourceLabels(),
            'budgetTiers' => [
                'أقل من 1 مليون',
                '1-1.5 مليون',
                '1.5-2 مليون',
                '2-3 مليون',
                'أكثر من 3 مليون',
            ],
            'filters' => $request->only([
                'status', 'priority', 'project_id', 'assigned_to',
                'source_page', 'budget_tier', 'property_type', 'target_timeline',
                'date_from', 'date_to', 'utm_source', 'has_calculator', 'q',
            ]),
        ]);
    }

    public function show(Lead $lead): View
    {
        $this->authorize('view', $lead);
        $lead->load(['project', 'assignee', 'activities.user', 'emailLogs.sender', 'portalMember.memberships.union']);

        $manualTemplates = $this->templates->allTemplates()
            ->where('category', 'manual')
            ->values();

        return view('admin.leads.show', [
            'lead' => $lead,
            'agents' => User::query()->active()->orderBy('name')->get(['id', 'name']),
            'projects' => Project::query()->published()->ordered()->get(['id', 'title', 'code', 'slug', 'brochure_path']),
            'unions' => ProjectUnion::query()->with('project:id,title,code')->where('is_active', true)->orderByDesc('id')->get(),
            'manualTemplates' => $manualTemplates,
        ]);
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorize('update', $lead);

        /** @var User $actor */
        $actor = $request->user();
        $canReassign = $actor->isSuperAdmin() || $actor->can('leads.manage');

        $data = $request->validate([
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'status' => ['required', Rule::enum(LeadStatus::class)],
            'priority' => ['required', Rule::enum(LeadPriority::class)],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'next_followup_at' => ['nullable', 'date'],
        ], [
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح للعميل.',
        ]);

        $oldStatus = $lead->status->value;
        $oldAssignee = $lead->assigned_to;
        $oldEmail = $lead->email;

        $updatePayload = [
            'status' => $data['status'],
            'priority' => $data['priority'],
            'next_followup_at' => $data['next_followup_at'] ?? null,
        ];

        if ($request->exists('email')) {
            $cleanEmail = isset($data['email']) && trim((string) $data['email']) !== ''
                ? mb_strtolower(trim((string) $data['email']))
                : null;
            $updatePayload['email'] = $cleanEmail;
        }

        if ($canReassign && array_key_exists('assigned_to', $data)) {
            $updatePayload['assigned_to'] = $data['assigned_to'];
        }

        if ($data['status'] !== LeadStatus::New->value && $lead->contacted_at === null) {
            $updatePayload['contacted_at'] = now();
        }

        $lead->update($updatePayload);

        if ($oldStatus !== $data['status']) {
            $newLabel = LeadStatus::from($data['status'])->label();
            LeadActivity::query()->create([
                'lead_id' => $lead->id,
                'user_id' => $actor->id,
                'type' => 'status_change',
                'body' => "تم تغيير حالة العميل إلى: {$newLabel}",
                'meta_json' => ['from' => $oldStatus, 'to' => $data['status']],
            ]);

            if ($data['status'] === LeadStatus::Qualified->value) {
                $this->capi->sendLeadEvent($lead, 'QualifiedLead');
            } elseif ($data['status'] === LeadStatus::JoinedUnion->value) {
                $this->capi->sendLeadEvent($lead, 'JoinedUnion');
            }
        }

        if (array_key_exists('email', $updatePayload) && $oldEmail !== $updatePayload['email'] && ! empty($updatePayload['email'])) {
            LeadActivity::query()->create([
                'lead_id' => $lead->id,
                'user_id' => $actor->id,
                'type' => 'note',
                'body' => "تم تحديث البريد الإلكتروني للعميل إلى: {$updatePayload['email']}",
            ]);
        }

        // Notify newly assigned sales agent via both Live Notification Bell & Automated Email
        if ($canReassign && array_key_exists('assigned_to', $updatePayload) && $updatePayload['assigned_to'] && (int) $updatePayload['assigned_to'] !== (int) $oldAssignee) {
            $assignee = User::query()->active()->find((int) $updatePayload['assigned_to']);
            if ($assignee !== null) {
                $lead->loadMissing('project');
                LeadActivity::query()->create([
                    'lead_id' => $lead->id,
                    'user_id' => $actor->id,
                    'type' => 'assignment',
                    'body' => "تم إسناد العميل إلى: {$assignee->name}",
                    'meta_json' => ['assigned_to' => $assignee->id],
                ]);
                $this->notifications->notifyLeadAssigned($lead, $assignee, $actor);
                $this->mailer->notifyAgentLeadAssigned($lead, $assignee, $actor);
            }
        }

        $this->audit->record('lead.updated', $lead, [
            'status' => $oldStatus,
            'assigned_to' => $oldAssignee,
            'email' => $oldEmail,
        ], $updatePayload, $actor);

        return back()->with('success', 'تم تحديث بيانات العميل بنجاح.');
    }

    public function sendEmail(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorize('update', $lead);

        $data = $request->validate([
            'recipient_email' => ['nullable', 'email:rfc', 'max:150'],
            'template_key' => ['required', 'string', 'max:80'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'locale' => ['required', Rule::in(['ar', 'en'])],
            'subject' => ['nullable', 'string', 'max:220'],
            'custom_note' => ['nullable', 'string', 'max:3000'],
            'attach_brochure' => ['nullable', 'boolean'],
        ], [
            'recipient_email.email' => 'يرجى إدخال بريد إلكتروني صحيح للعميل.',
        ]);

        // If user entered/updated the lead's email right inside the composer, save it on the lead profile first
        $enteredEmail = isset($data['recipient_email']) && trim((string) $data['recipient_email']) !== ''
            ? mb_strtolower(trim((string) $data['recipient_email']))
            : null;

        if ($enteredEmail !== null && $lead->email !== $enteredEmail) {
            $lead->update(['email' => $enteredEmail]);
        }

        if (empty($lead->email)) {
            return back()->withErrors([
                'recipient_email' => 'لا يوجد بريد إلكتروني مسجّل لهذا العميل بعد. أضف البريد الإلكتروني أولاً ثم أعد المحاولة.',
            ]);
        }

        /** @var User $actor */
        $actor = $request->user();
        $log = $this->mailer->sendManualLeadEmail($lead, [
            'template_key' => $data['template_key'],
            'project_id' => $data['project_id'] ?? null,
            'locale' => $data['locale'],
            'subject' => $data['subject'] ?? null,
            'custom_note' => $data['custom_note'] ?? '',
            'attach_brochure' => $request->boolean('attach_brochure'),
        ], $actor);

        $this->audit->record('lead.email_sent', $lead, null, [
            'email_log_id' => $log->id,
            'status' => $log->status,
            'template_key' => $log->template_key,
            'recipient' => $log->recipient_email,
        ], $actor);

        if ($log->status === 'sent') {
            return back()->with('success', "تم إرسال البريد الإلكتروني إلى {$lead->email} وتسجيله في سجل المتابعة بنجاح.");
        }

        if ($log->status === 'skipped') {
            return back()->withErrors(['email_send' => $log->error_message ?: 'تم تخطي الإرسال لأن الإرسال البريدي متوقف من مركز البريد.']);
        }

        return back()->withErrors(['email_send' => 'تعذّر إرسال البريد عبر الخادم: '.($log->error_message ?: 'خطأ غير معروف')]);
    }

    public function storeNote(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorize('update', $lead);

        $data = $request->validate([
            'type' => ['required', Rule::in(['note', 'call', 'whatsapp'])],
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        LeadActivity::query()->create([
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id,
            'type' => $data['type'],
            'body' => trim($data['body']),
        ]);

        return back()->with('success', 'تمت إضافة الملاحظة إلى سجل المتابعة.');
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $this->authorize('delete', $lead);

        $this->audit->record('lead.deleted', $lead, ['full_name' => $lead->full_name, 'phone' => $lead->phone]);
        $lead->delete();

        return redirect()->route('admin.leads.index')->with('success', 'تم أرشفة العميل بنجاح.');
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('export', Lead::class);

        /** @var User $actor */
        $actor = $request->user();
        $query = $this->scopedQuery($actor, $request)->with(['project:id,title,code', 'assignee:id,name'])->latest('id');

        $this->audit->record('lead.exported', null, null, ['filters' => $request->only(['status', 'project_id'])], $actor);

        $filename = 'melk-leads-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            // UTF-8 BOM for clean Arabic Excel opening
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID', 'الاسم', 'رقم الموبايل', 'البريد الإلكتروني', 'المنطقة المفضلة', 'شريحة الميزانية',
                'ميزانية الحاسبة', 'التوفير المتوقع', 'نوع السكن', 'التوقيت',
                'المشروع', 'الحالة', 'الأولوية', 'المصدر', 'حملة UTM', 'المسؤول', 'تاريخ التسجيل',
            ]);

            $query->chunk(200, function ($rows) use ($out): void {
                foreach ($rows as $lead) {
                    fputcsv($out, array_map([$this, 'sanitizeCsvCell'], [
                        (string) $lead->id,
                        $lead->full_name,
                        $lead->phone,
                        (string) ($lead->email ?? ''),
                        (string) ($lead->preferred_city ?? ''),
                        (string) ($lead->budget_tier ?? ''),
                        (string) ($lead->calculator_budget_egp ?? ''),
                        (string) ($lead->calculator_estimated_saving_egp ?? ''),
                        $lead->property_type?->label('ar') ?? '',
                        $lead->target_timeline?->label('ar') ?? '',
                        $lead->project ? $lead->project->getTranslation('title', 'ar') : '',
                        $lead->status->label(),
                        $lead->priority->label(),
                        $lead->source_page,
                        (string) ($lead->utm_campaign ?? ''),
                        (string) ($lead->assignee?->name ?? ''),
                        $lead->created_at?->format('Y-m-d H:i') ?? '',
                    ]));
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function scopedQuery(User $user, Request $request): Builder
    {
        $query = Lead::query();

        if (! ($user->isSuperAdmin() || $user->can('leads.view'))) {
            $query->where('assigned_to', $user->id);
        }

        if ($request->filled('status') && LeadStatus::tryFrom((string) $request->query('status')) !== null) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('priority') && LeadPriority::tryFrom((string) $request->query('priority')) !== null) {
            $query->where('priority', $request->query('priority'));
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', (int) $request->query('project_id'));
        }

        if ($request->filled('assigned_to') && ($user->isSuperAdmin() || $user->can('leads.view'))) {
            $query->where('assigned_to', (int) $request->query('assigned_to'));
        }

        if ($request->filled('source_page') && array_key_exists((string) $request->query('source_page'), self::sourceLabels())) {
            $query->where('source_page', (string) $request->query('source_page'));
        }

        if ($request->filled('budget_tier')) {
            $query->where('budget_tier', trim((string) $request->query('budget_tier')));
        }

        if ($request->filled('property_type') && PropertyType::tryFrom((string) $request->query('property_type')) !== null) {
            $query->where('property_type', (string) $request->query('property_type'));
        }

        if ($request->filled('target_timeline') && TargetTimeline::tryFrom((string) $request->query('target_timeline')) !== null) {
            $query->where('target_timeline', (string) $request->query('target_timeline'));
        }

        if ($request->filled('date_from') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date_from')) === 1) {
            $query->whereDate('created_at', '>=', (string) $request->query('date_from'));
        }

        if ($request->filled('date_to') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date_to')) === 1) {
            $query->whereDate('created_at', '<=', (string) $request->query('date_to'));
        }

        if ($request->filled('utm_source')) {
            $utmLike = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim((string) $request->query('utm_source'))).'%';
            $query->where(static function (Builder $q) use ($utmLike): void {
                $q->where('utm_source', 'like', $utmLike)
                    ->orWhere('utm_campaign', 'like', $utmLike);
            });
        }

        if ($request->boolean('has_calculator')) {
            $query->whereNotNull('calculator_budget_egp');
        }

        if ($request->filled('q')) {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim((string) $request->query('q'))).'%';
            $query->where(static function (Builder $q) use ($like): void {
                $q->where('full_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('phone_normalized', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('preferred_city', 'like', $like)
                    ->orWhere('message', 'like', $like)
                    ->orWhere('utm_campaign', 'like', $like);
            });
        }

        return $query;
    }

    /** @return array<string, string> */
    public static function sourceLabels(): array
    {
        return [
            'landing_form' => 'سكشن خلينا نعرفك',
            'hero' => 'الفورم السريعة (Hero)',
            'calculator' => 'حاسبة التوفير',
            'project_page' => 'صفحة تفاصيل مشروع',
            'popup' => 'النافذة المنبثقة (Popup)',
            'transparency_section' => 'سكشن الشفافية وبوابة الملاك',
            'transparency_popup' => 'نافذة الشفافية الترحيبية',
            'contact' => 'صفحة تواصل معنا',
        ];
    }

    /** Neutralize CSV / Excel formula injection (=, +, -, @, tab, CR). */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
