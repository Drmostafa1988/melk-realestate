<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalMember;
use App\Models\Project;
use App\Models\ProjectIssue;
use App\Models\ProjectIssueComment;
use App\Models\ProjectLedgerEntry;
use App\Models\ProjectStage;
use App\Models\ProjectStageMedia;
use App\Models\ProjectUnion;
use App\Models\ProjectUnionDocument;
use App\Services\AuditLogService;
use App\Services\EmbedUrlService;
use App\Services\MediaOptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PortalUnionController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly MediaOptimizationService $media,
        private readonly EmbedUrlService $embeds,
    ) {}

    public function index(): View
    {
        $unions = ProjectUnion::query()
            ->with(['project:id,title,code,slug,city,completion_percentage', 'ledgerEntries', 'stages'])
            ->withCount(['activeMemberships', 'issues as open_issues_count' => static fn ($q) => $q->whereIn('status', ['open', 'discussing'])])
            ->latest('id')
            ->get();

        $existingProjectIds = $unions->pluck('project_id')->all();
        $availableProjects = Project::query()
            ->whereNotIn('id', $existingProjectIds)
            ->ordered()
            ->get(['id', 'title', 'code']);

        $stats = [
            'unions_count' => $unions->count(),
            'members_count' => PortalMember::query()->active()->count(),
            'total_pool_egp' => $unions->sum(static fn (ProjectUnion $u): int => $u->effectivePoolEgp()),
            'total_disbursed_egp' => $unions->sum(static fn (ProjectUnion $u): int => $u->totalDisbursedEgp()),
            'open_issues_count' => $unions->sum('open_issues_count'),
        ];

        return view('admin.portal.unions.index', [
            'unions' => $unions,
            'availableProjects' => $availableProjects,
            'stats' => $stats,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id', 'unique:project_unions,project_id'],
            'union_name_ar' => ['required', 'string', 'max:180'],
            'union_name_en' => ['nullable', 'string', 'max:180'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_account_masked' => ['nullable', 'string', 'max:80'],
            'auditor_name' => ['nullable', 'string', 'max:150'],
            'supervision_fee_percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'withdrawal_penalty_percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'total_pool_egp' => ['required', 'integer', 'min:0', 'max:5000000000'],
            'target_members_count' => ['required', 'integer', 'min:2', 'max:500'],
            'whatsapp_group_url' => ['nullable', 'url:http,https', 'max:300'],
            'site_location_url' => ['nullable', 'url:http,https', 'max:400'],
            'governance_notes_ar' => ['nullable', 'string', 'max:2000'],
            'governance_notes_en' => ['nullable', 'string', 'max:2000'],
            'seed_default_stages' => ['nullable', 'boolean'],
        ]);

        $union = DB::transaction(function () use ($data, $request): ProjectUnion {
            $union = ProjectUnion::query()->create([
                'project_id' => (int) $data['project_id'],
                'union_name_ar' => $data['union_name_ar'],
                'union_name_en' => ($data['union_name_en'] ?? null) ?: null,
                'bank_name' => ($data['bank_name'] ?? null) ?: null,
                'bank_account_masked' => ($data['bank_account_masked'] ?? null) ?: null,
                'auditor_name' => ($data['auditor_name'] ?? null) ?: null,
                'supervision_fee_percent' => (float) ($data['supervision_fee_percent'] ?? 10.0),
                'withdrawal_penalty_percent' => (float) ($data['withdrawal_penalty_percent'] ?? 20.0),
                'total_pool_egp' => (int) $data['total_pool_egp'],
                'target_members_count' => (int) $data['target_members_count'],
                'whatsapp_group_url' => ($data['whatsapp_group_url'] ?? null) ?: null,
                'site_location_url' => ($data['site_location_url'] ?? null) ?: null,
                'governance_notes_ar' => ($data['governance_notes_ar'] ?? null) ?: null,
                'governance_notes_en' => ($data['governance_notes_en'] ?? null) ?: null,
                'is_active' => true,
            ]);

            if ($request->boolean('seed_default_stages', true)) {
                $defaults = [
                    ['ar' => 'شراء الأرض وتسجيل الملكية باسم الشركاء', 'en' => 'Land Acquisition & Co-Ownership Deed', 'sort' => 1],
                    ['ar' => 'التراخيص الهندسية والموافقات الرسمية', 'en' => 'Engineering Permits & Approvals', 'sort' => 2],
                    ['ar' => 'أعمال الحفر والجسات والأساسات', 'en' => 'Excavation & Structural Foundations', 'sort' => 3],
                    ['ar' => 'الهيكل الخرساني والأدوار المتكررة', 'en' => 'Reinforced Concrete & Floor Slabs', 'sort' => 4],
                    ['ar' => 'المباني والواجهات والمرافق والتسليم', 'en' => 'Masonry, Facade, Utilities & Handover', 'sort' => 5],
                ];
                foreach ($defaults as $st) {
                    $union->stages()->create([
                        'title_ar' => $st['ar'],
                        'title_en' => $st['en'],
                        'status' => 'upcoming',
                        'completion_percent' => 0,
                        'sort_order' => $st['sort'],
                    ]);
                }
            }

            return $union;
        });

        $this->audit->record('portal.union.created', $union);

        return redirect()
            ->route('admin.portal.unions.show', $union)
            ->with('success', 'تم تأسيس جروب اتحاد الملاك والحساب البنكي المستقل للمشروع بنجاح.');
    }

    public function show(Request $request, ProjectUnion $union): View
    {
        $allowedTabs = ['overview', 'members', 'ledger', 'stages', 'issues', 'documents'];
        $activeTab = in_array($request->query('tab'), $allowedTabs, true)
            ? (string) $request->query('tab')
            : 'members';

        $union->load([
            'project',
            'memberships.member',
            'memberships.payments.stage',
            'stages.media',
            'ledgerEntries.stage',
            'ledgerEntries.recorder:id,name',
            'issues.authorUser:id,name',
            'issues.authorMember:id,name',
            'issues.comments.user:id,name',
            'issues.comments.member:id,name',
            'documents.uploader:id,name',
        ]);

        $allMembers = PortalMember::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email']);

        return view('admin.portal.unions.show', [
            'union' => $union,
            'activeTab' => $activeTab,
            'allMembers' => $allMembers,
        ]);
    }

    public function update(Request $request, ProjectUnion $union): RedirectResponse
    {
        $data = $request->validate([
            'union_name_ar' => ['required', 'string', 'max:180'],
            'union_name_en' => ['nullable', 'string', 'max:180'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_account_masked' => ['nullable', 'string', 'max:80'],
            'auditor_name' => ['nullable', 'string', 'max:150'],
            'supervision_fee_percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'withdrawal_penalty_percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'total_pool_egp' => ['required', 'integer', 'min:0', 'max:5000000000'],
            'target_members_count' => ['required', 'integer', 'min:2', 'max:500'],
            'whatsapp_group_url' => ['nullable', 'url:http,https', 'max:300'],
            'site_location_url' => ['nullable', 'url:http,https', 'max:400'],
            'governance_notes_ar' => ['nullable', 'string', 'max:2000'],
            'governance_notes_en' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $union->update([
            'union_name_ar' => $data['union_name_ar'],
            'union_name_en' => ($data['union_name_en'] ?? null) ?: null,
            'bank_name' => ($data['bank_name'] ?? null) ?: null,
            'bank_account_masked' => ($data['bank_account_masked'] ?? null) ?: null,
            'auditor_name' => ($data['auditor_name'] ?? null) ?: null,
            'supervision_fee_percent' => (float) ($data['supervision_fee_percent'] ?? 10.0),
            'withdrawal_penalty_percent' => (float) ($data['withdrawal_penalty_percent'] ?? 20.0),
            'total_pool_egp' => (int) $data['total_pool_egp'],
            'target_members_count' => (int) $data['target_members_count'],
            'whatsapp_group_url' => ($data['whatsapp_group_url'] ?? null) ?: null,
            'site_location_url' => ($data['site_location_url'] ?? null) ?: null,
            'governance_notes_ar' => ($data['governance_notes_ar'] ?? null) ?: null,
            'governance_notes_en' => ($data['governance_notes_en'] ?? null) ?: null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->record('portal.union.updated', $union);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'overview'])
            ->with('success', 'تم تحديث بيانات اتحاد الملاك والحساب البنكي بنجاح.');
    }

    // ==================== STAGES & MEDIA ====================

    public function storeStage(Request $request, ProjectUnion $union): RedirectResponse
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:160'],
            'title_en' => ['nullable', 'string', 'max:160'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['upcoming', 'in_progress', 'completed'])],
            'completion_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'planned_cost_egp' => ['nullable', 'integer', 'min:0', 'max:5000000000'],
            'actual_cost_egp' => ['nullable', 'integer', 'min:0', 'max:5000000000'],
            'started_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
            'video_url' => ['nullable', 'url:http,https', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        if (! empty($data['video_url']) && $this->embeds->videoEmbedUrl($data['video_url']) === null) {
            return back()->withErrors(['video_url' => 'رابط الفيديو يجب أن يكون من YouTube أو Vimeo فقط.'])->withInput();
        }

        $stage = $union->stages()->create([
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'description_ar' => ($data['description_ar'] ?? null) ?: null,
            'description_en' => ($data['description_en'] ?? null) ?: null,
            'status' => $data['status'],
            'completion_percent' => $data['status'] === 'completed' ? 100 : (int) $data['completion_percent'],
            'planned_cost_egp' => (int) ($data['planned_cost_egp'] ?? 0),
            'actual_cost_egp' => (int) ($data['actual_cost_egp'] ?? 0),
            'started_at' => $data['started_at'] ?? null,
            'completed_at' => $data['completed_at'] ?? null,
            'video_url' => ($data['video_url'] ?? null) ?: null,
            'sort_order' => (int) ($data['sort_order'] ?? ($union->stages()->count() + 1)),
        ]);

        $this->audit->record('portal.stage.created', $stage);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'stages'])
            ->with('success', 'تمت إضافة مرحلة التنفيذ بنجاح.');
    }

    public function updateStage(Request $request, ProjectUnion $union, ProjectStage $stage): RedirectResponse
    {
        abort_if($stage->project_union_id !== $union->id, 404);

        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:160'],
            'title_en' => ['nullable', 'string', 'max:160'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['upcoming', 'in_progress', 'completed'])],
            'completion_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'planned_cost_egp' => ['nullable', 'integer', 'min:0', 'max:5000000000'],
            'actual_cost_egp' => ['nullable', 'integer', 'min:0', 'max:5000000000'],
            'started_at' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
            'video_url' => ['nullable', 'url:http,https', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        if (! empty($data['video_url']) && $this->embeds->videoEmbedUrl($data['video_url']) === null) {
            return back()->withErrors(['video_url' => 'رابط الفيديو يجب أن يكون من YouTube أو Vimeo فقط.'])->withInput();
        }

        $stage->update([
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'description_ar' => ($data['description_ar'] ?? null) ?: null,
            'description_en' => ($data['description_en'] ?? null) ?: null,
            'status' => $data['status'],
            'completion_percent' => $data['status'] === 'completed' ? 100 : (int) $data['completion_percent'],
            'planned_cost_egp' => (int) ($data['planned_cost_egp'] ?? 0),
            'actual_cost_egp' => (int) ($data['actual_cost_egp'] ?? 0),
            'started_at' => $data['started_at'] ?? null,
            'completed_at' => $data['completed_at'] ?? null,
            'video_url' => ($data['video_url'] ?? null) ?: null,
            'sort_order' => (int) ($data['sort_order'] ?? $stage->sort_order),
        ]);

        $this->audit->record('portal.stage.updated', $stage);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'stages'])
            ->with('success', 'تم تحديث مرحلة التنفيذ بنجاح.');
    }

    public function destroyStage(ProjectUnion $union, ProjectStage $stage): RedirectResponse
    {
        abort_if($stage->project_union_id !== $union->id, 404);

        foreach ($stage->media as $m) {
            $this->media->deleteIfLocal($m->path);
            $this->media->deleteIfLocal($m->webp_path);
        }

        $stage->delete();
        $this->audit->record('portal.stage.deleted', $union, ['stage_id' => $stage->id]);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'stages'])
            ->with('success', 'تم حذف المرحلة بنجاح.');
    }

    public function storeStageMedia(Request $request, ProjectUnion $union, ProjectStage $stage): RedirectResponse
    {
        abort_if($stage->project_union_id !== $union->id, 404);

        $data = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'caption_ar' => ['nullable', 'string', 'max:200'],
            'caption_en' => ['nullable', 'string', 'max:200'],
        ]);

        foreach ($request->file('photos', []) as $file) {
            $stored = $this->media->storeImage($file, 'portal-stages/'.$union->id, 1400);
            $stage->media()->create([
                'path' => $stored['original'],
                'webp_path' => $stored['webp'],
                'caption_ar' => $data['caption_ar'] ?? null,
                'caption_en' => $data['caption_en'] ?? null,
                'sort_order' => $stage->media()->count() + 1,
            ]);
        }

        $this->audit->record('portal.stage_media.uploaded', $stage);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'stages'])
            ->with('success', 'تم رفع صور الموقع للمرحلة بنجاح.');
    }

    public function destroyStageMedia(ProjectUnion $union, ProjectStage $stage, ProjectStageMedia $media): RedirectResponse
    {
        abort_if($stage->project_union_id !== $union->id || $media->project_stage_id !== $stage->id, 404);

        $this->media->deleteIfLocal($media->path);
        $this->media->deleteIfLocal($media->webp_path);
        $media->delete();

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'stages'])
            ->with('success', 'تم حذف الصورة بنجاح.');
    }

    // ==================== BANK LEDGER ====================

    public function storeLedgerEntry(Request $request, ProjectUnion $union): RedirectResponse
    {
        $data = $request->validate([
            'project_stage_id' => ['nullable', 'integer', Rule::exists('project_stages', 'id')->where('project_union_id', $union->id)],
            'entry_type' => ['required', Rule::in(['disbursement', 'deposit', 'fee'])],
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'vendor_or_party' => ['nullable', 'string', 'max:160'],
            'amount_egp' => ['required', 'integer', 'min:1', 'max:5000000000'],
            'entry_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'approved_by_auditor' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:8192'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            if ((strtolower($file->getClientOriginalExtension()) === 'pdf' || $file->getMimeType() === 'application/pdf') && ! $this->hasPdfMagicBytes($file->getRealPath())) {
                return back()->withErrors(['attachment' => 'ملف الـ PDF غير صالح.'])->withInput();
            }
            $attachmentPath = $file->store('private_portal/ledger/'.$union->id, 'local');
        }

        $entry = $union->ledgerEntries()->create([
            'project_stage_id' => $data['project_stage_id'] ?? null,
            'entry_type' => $data['entry_type'],
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'vendor_or_party' => ($data['vendor_or_party'] ?? null) ?: null,
            'amount_egp' => (int) $data['amount_egp'],
            'entry_date' => $data['entry_date'],
            'reference_no' => ($data['reference_no'] ?? null) ?: null,
            'approved_by_auditor' => $request->boolean('approved_by_auditor', true),
            'attachment_path' => $attachmentPath,
            'notes' => ($data['notes'] ?? null) ?: null,
            'recorded_by' => $request->user()?->id,
        ]);

        $this->audit->record('portal.ledger.created', $entry, ['amount_egp' => $entry->amount_egp]);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'ledger'])
            ->with('success', 'تم تسجيل الحركة المالية في دفتر الحساب البنكي للمشروع بنجاح.');
    }

    public function downloadLedgerAttachment(ProjectUnion $union, ProjectLedgerEntry $entry): StreamedResponse
    {
        abort_if($entry->project_union_id !== $union->id || empty($entry->attachment_path), 404);
        abort_unless(Storage::disk('local')->exists($entry->attachment_path), 404);

        return Storage::disk('local')->download($entry->attachment_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroyLedgerEntry(ProjectUnion $union, ProjectLedgerEntry $entry): RedirectResponse
    {
        abort_if($entry->project_union_id !== $union->id, 404);

        if ($entry->attachment_path && Storage::disk('local')->exists($entry->attachment_path)) {
            Storage::disk('local')->delete($entry->attachment_path);
        }

        $entry->delete();
        $this->audit->record('portal.ledger.deleted', $union, ['entry_id' => $entry->id]);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'ledger'])
            ->with('success', 'تم حذف الحركة المالية من الدفتر.');
    }

    // ==================== ISSUES & SOLUTIONS BOARD ====================

    public function storeIssue(Request $request, ProjectUnion $union): RedirectResponse
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'description_ar' => ['required', 'string', 'max:3000'],
            'description_en' => ['nullable', 'string', 'max:3000'],
            'proposed_solution_ar' => ['nullable', 'string', 'max:3000'],
            'proposed_solution_en' => ['nullable', 'string', 'max:3000'],
            'category' => ['required', Rule::in(['engineering', 'financial', 'legal', 'procurement', 'general'])],
            'priority' => ['required', Rule::in(['normal', 'important', 'urgent'])],
            'status' => ['required', Rule::in(['open', 'discussing', 'agreed', 'resolved'])],
        ]);

        $issue = $union->issues()->create([
            'created_by_user_id' => $request->user()?->id,
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'description_ar' => $data['description_ar'],
            'description_en' => ($data['description_en'] ?? null) ?: null,
            'proposed_solution_ar' => ($data['proposed_solution_ar'] ?? null) ?: null,
            'proposed_solution_en' => ($data['proposed_solution_en'] ?? null) ?: null,
            'category' => $data['category'],
            'priority' => $data['priority'],
            'status' => $data['status'],
            'resolved_at' => $data['status'] === 'resolved' ? now() : null,
        ]);

        $this->audit->record('portal.issue.created', $issue);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'issues'])
            ->with('success', 'تم نشر الموضوع في لوحة المشاكل والحلول لجروب المشروع.');
    }

    public function updateIssue(Request $request, ProjectUnion $union, ProjectIssue $issue): RedirectResponse
    {
        abort_if($issue->project_union_id !== $union->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'discussing', 'agreed', 'resolved'])],
            'proposed_solution_ar' => ['nullable', 'string', 'max:3000'],
            'proposed_solution_en' => ['nullable', 'string', 'max:3000'],
            'priority' => ['required', Rule::in(['normal', 'important', 'urgent'])],
        ]);

        $issue->update([
            'status' => $data['status'],
            'priority' => $data['priority'],
            'proposed_solution_ar' => ($data['proposed_solution_ar'] ?? null) ?: $issue->proposed_solution_ar,
            'proposed_solution_en' => ($data['proposed_solution_en'] ?? null) ?: $issue->proposed_solution_en,
            'resolved_at' => $data['status'] === 'resolved' ? ($issue->resolved_at ?? now()) : null,
        ]);

        $this->audit->record('portal.issue.updated', $issue);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'issues'])
            ->with('success', 'تم تحديث حالة الموضوع والحل المقترح.');
    }

    public function storeIssueComment(Request $request, ProjectUnion $union, ProjectIssue $issue): RedirectResponse
    {
        abort_if($issue->project_union_id !== $union->id, 404);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
            'is_official_decision' => ['nullable', 'boolean'],
        ]);

        ProjectIssueComment::query()->create([
            'project_issue_id' => $issue->id,
            'user_id' => $request->user()?->id,
            'body' => trim($data['body']),
            'is_official_decision' => $request->boolean('is_official_decision'),
        ]);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'issues'])
            ->with('success', 'تم إضافة رد الإدارة بنجاح.');
    }

    public function destroyIssue(ProjectUnion $union, ProjectIssue $issue): RedirectResponse
    {
        abort_if($issue->project_union_id !== $union->id, 404);
        $issue->delete();
        $this->audit->record('portal.issue.deleted', $union, ['issue_id' => $issue->id]);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'issues'])
            ->with('success', 'تم حذف الموضوع.');
    }

    // ==================== UNION DOCUMENTS ====================

    public function storeDocument(Request $request, ProjectUnion $union): RedirectResponse
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:180'],
            'title_en' => ['nullable', 'string', 'max:180'],
            'category' => ['required', Rule::in(['contract', 'permit', 'financial_report', 'engineering', 'bylaws'])],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $file = $request->file('document_file');
        if (strtolower($file->getClientOriginalExtension()) === 'pdf' && ! $this->hasPdfMagicBytes($file->getRealPath())) {
            return back()->withErrors(['document_file' => 'ملف الـ PDF غير صالح.'])->withInput();
        }

        $path = $file->store('private_portal/documents/'.$union->id, 'local');
        $doc = $union->documents()->create([
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: null,
            'category' => $data['category'],
            'file_path' => $path,
            'file_size_kb' => (int) max(1, round(($file->getSize() ?: 1024) / 1024)),
            'uploaded_by' => $request->user()?->id,
        ]);

        $this->audit->record('portal.document.uploaded', $doc);

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'documents'])
            ->with('success', 'تم رفع المستند في الأرشيف المحمي لاتحاد الملاك بنجاح.');
    }

    public function downloadDocument(ProjectUnion $union, ProjectUnionDocument $document): StreamedResponse
    {
        abort_if($document->project_union_id !== $union->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroyDocument(ProjectUnion $union, ProjectUnionDocument $document): RedirectResponse
    {
        abort_if($document->project_union_id !== $union->id, 404);

        if (Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }
        $document->delete();

        return redirect()
            ->route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'documents'])
            ->with('success', 'تم حذف المستند.');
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
