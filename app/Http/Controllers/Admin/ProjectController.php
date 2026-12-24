<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\UnitAvailability;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\ProjectUnit;
use App\Models\ProjectUpdate;
use App\Models\SeoRedirect;
use App\Services\AuditLogService;
use App\Services\EmbedUrlService;
use App\Services\MediaOptimizationService;
use App\Services\SeoMetaService;
use App\Services\SitemapService;
use App\Support\SlugHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ProjectController extends Controller
{
    public function __construct(
        private readonly MediaOptimizationService $media,
        private readonly EmbedUrlService $embeds,
        private readonly SeoMetaService $seoMeta,
        private readonly SitemapService $sitemap,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $type = $request->query('type');
        $status = $request->query('status');
        $featured = $request->query('is_featured');
        $sort = (string) $request->query('sort', 'default');
        $search = trim((string) $request->query('q', ''));

        $query = Project::query()
            ->when(in_array($type, ['current', 'completed'], true), static fn ($q) => $q->where('type', $type))
            ->when(ProjectStatus::tryFrom((string) $status) !== null, static fn ($q) => $q->where('status', $status))
            ->when(in_array($featured, ['1', '0'], true), static fn ($q) => $q->where('is_featured', $featured === '1'))
            ->when($search !== '', static function ($q) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $q->where(static function ($inner) use ($like): void {
                    $inner->where('title', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhere('city', 'like', $like);
                });
            })
            ->withCount(['units', 'media', 'leads']);

        match ($sort) {
            'progress' => $query->orderByDesc('completion_percentage')->orderByDesc('id'),
            'leads' => $query->orderByDesc('leads_count')->orderByDesc('id'),
            'latest' => $query->latest('id'),
            default => $query->ordered(),
        };

        $projects = $query->paginate(15)->withQueryString();

        return view('admin.projects.index', [
            'projects' => $projects,
            'activeType' => $type,
            'filters' => $request->only(['type', 'status', 'is_featured', 'sort', 'q']),
        ]);
    }

    public function create(): View
    {
        return view('admin.projects.form', [
            'project' => new Project([
                'type' => ProjectType::Current,
                'status' => ProjectStatus::Draft,
                'completion_percentage' => 0,
                'is_featured' => true,
                'robots_index' => true,
                'robots_follow' => true,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->validateProject($request);

        if ($request->hasFile('cover_image_file')) {
            $stored = $this->media->storeImage($request->file('cover_image_file'), 'projects/covers');
            $payload['cover_image'] = $stored['original'];
            $payload['cover_webp'] = $stored['webp'];
        }

        if ($request->hasFile('og_image_file')) {
            $storedOg = $this->media->storeImage($request->file('og_image_file'), 'seo/projects', 1200);
            $payload['og_image'] = $storedOg['webp'] ?: $storedOg['original'];
        }

        if ($request->hasFile('brochure_file')) {
            $payload['brochure_path'] = $this->media->storePdfBrochure($request->file('brochure_file'));
        }

        $project = Project::query()->create($payload);
        $this->sitemap->flush();
        $this->audit->record('project.created', $project, null, ['slug' => $project->slug, 'status' => $project->status->value]);

        return redirect()->route('admin.projects.edit', $project->id)
            ->with('success', 'تم إنشاء المشروع بنجاح! يمكنك الآن إضافة الصور والمخططات والوحدات.');
    }

    public function edit(Project $project): View
    {
        $project->load(['gallery', 'floorPlans', 'units', 'updates']);

        return view('admin.projects.form', ['project' => $project]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $oldSlug = $project->slug;
        $oldStatus = $project->status->value;
        $wasPublished = $project->status === ProjectStatus::Published;

        $payload = $this->validateProject($request, $project);

        if ($request->hasFile('cover_image_file')) {
            $this->media->deleteIfLocal($project->cover_image, $project->cover_webp);
            $stored = $this->media->storeImage($request->file('cover_image_file'), 'projects/covers');
            $payload['cover_image'] = $stored['original'];
            $payload['cover_webp'] = $stored['webp'];
        }

        if ($request->boolean('remove_og_image')) {
            $this->media->deleteIfLocal($project->og_image);
            $payload['og_image'] = null;
        } elseif ($request->hasFile('og_image_file')) {
            $this->media->deleteIfLocal($project->og_image);
            $storedOg = $this->media->storeImage($request->file('og_image_file'), 'seo/projects', 1200);
            $payload['og_image'] = $storedOg['webp'] ?: $storedOg['original'];
        }

        if ($request->hasFile('brochure_file')) {
            $this->media->deleteIfLocal($project->brochure_path);
            $payload['brochure_path'] = $this->media->storePdfBrochure($request->file('brochure_file'));
        }

        $project->update($payload);
        $this->sitemap->flush();

        if ($wasPublished && $oldSlug !== '' && $oldSlug !== $project->slug && $request->boolean('create_redirect_on_slug_change', true)) {
            $this->registerSlugRedirect('/projects/'.$oldSlug, '/projects/'.$project->slug, 'تحويل تلقائي بعد تغيير رابط المشروع');
            $this->registerSlugRedirect('/en/projects/'.$oldSlug, '/en/projects/'.$project->slug, 'Auto 301 redirect after EN project slug change');
        }

        $this->audit->record('project.updated', $project, ['status' => $oldStatus, 'slug' => $oldSlug], ['status' => $project->status->value, 'slug' => $project->slug, 'completion_percentage' => $project->completion_percentage]);

        return back()->with('success', 'تم حفظ تعديلات المشروع وإعدادات SEO بنجاح.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->audit->record('project.deleted', $project, ['slug' => $project->slug]);
        $project->delete();
        $this->sitemap->flush();

        return redirect()->route('admin.projects.index')->with('success', 'تم حذف المشروع بنجاح.');
    }

    public function storeMedia(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'collection' => ['required', Rule::in(['gallery', 'floor_plan'])],
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'caption_ar' => ['nullable', 'string', 'max:200'],
            'caption_en' => ['nullable', 'string', 'max:200'],
        ]);

        $stored = $this->media->storeImage($request->file('image'), 'projects/'.$data['collection']);

        ProjectMedia::query()->create([
            'project_id' => $project->id,
            'collection' => $data['collection'],
            'file_path' => $stored['original'],
            'webp_path' => $stored['webp'],
            'caption' => ['ar' => (string) ($data['caption_ar'] ?? ''), 'en' => (string) ($data['caption_en'] ?? '')],
            'alt_text' => ['ar' => (string) ($data['caption_ar'] ?? ''), 'en' => (string) ($data['caption_en'] ?? '')],
            'sort_order' => (int) ($project->media()->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', 'تم رفع الصورة وتحويلها لـ WebP بنجاح.');
    }

    public function destroyMedia(Project $project, ProjectMedia $media): RedirectResponse
    {
        abort_if($media->project_id !== $project->id, 404);
        $this->media->deleteIfLocal($media->file_path, $media->webp_path);
        $media->delete();

        return back()->with('success', 'تم حذف الصورة بنجاح.');
    }

    public function storeUnit(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'label_ar' => ['required', 'string', 'max:150'],
            'label_en' => ['nullable', 'string', 'max:150'],
            'floor_type_ar' => ['nullable', 'string', 'max:120'],
            'floor_type_en' => ['nullable', 'string', 'max:120'],
            'area_sqm' => ['nullable', 'integer', 'min:30', 'max:2000'],
            'garden_area_sqm' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'rooms_count' => ['nullable', 'integer', 'min:1', 'max:15'],
            'bathrooms_count' => ['nullable', 'integer', 'min:1', 'max:15'],
            'specs_ar' => ['nullable', 'string', 'max:500'],
            'specs_en' => ['nullable', 'string', 'max:500'],
            'availability_status' => ['required', Rule::enum(UnitAvailability::class)],
        ]);

        ProjectUnit::query()->create([
            'project_id' => $project->id,
            'label' => ['ar' => $data['label_ar'], 'en' => (string) (! empty($data['label_en']) ? $data['label_en'] : $data['label_ar'])],
            'floor_type' => ['ar' => (string) ($data['floor_type_ar'] ?? ''), 'en' => (string) ($data['floor_type_en'] ?? '')],
            'area_sqm' => $data['area_sqm'] ?? null,
            'garden_area_sqm' => $data['garden_area_sqm'] ?? null,
            'rooms_count' => $data['rooms_count'] ?? null,
            'bathrooms_count' => $data['bathrooms_count'] ?? null,
            'specs_summary' => ['ar' => (string) ($data['specs_ar'] ?? ''), 'en' => (string) ($data['specs_en'] ?? '')],
            'availability_status' => $data['availability_status'],
            'sort_order' => (int) ($project->units()->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', 'تمت إضافة نموذج الوحدة بنجاح.');
    }

    public function destroyUnit(Project $project, ProjectUnit $unit): RedirectResponse
    {
        abort_if($unit->project_id !== $project->id, 404);
        $unit->delete();

        return back()->with('success', 'تم حذف الوحدة بنجاح.');
    }

    public function storeUpdate(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:180'],
            'title_en' => ['nullable', 'string', 'max:180'],
            'description_ar' => ['nullable', 'string', 'max:1000'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'progress_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'milestone_date' => ['nullable', 'date'],
        ]);

        ProjectUpdate::query()->create([
            'project_id' => $project->id,
            'title' => ['ar' => $data['title_ar'], 'en' => (string) (! empty($data['title_en']) ? $data['title_en'] : $data['title_ar'])],
            'description' => ['ar' => (string) ($data['description_ar'] ?? ''), 'en' => (string) ($data['description_en'] ?? '')],
            'progress_percentage' => (int) $data['progress_percentage'],
            'milestone_date' => $data['milestone_date'] ?? now()->toDateString(),
            'sort_order' => (int) ($project->updates()->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', 'تمت إضافة تحديث مرحلة الإنجاز بنجاح.');
    }

    public function destroyUpdate(Project $project, ProjectUpdate $update): RedirectResponse
    {
        abort_if($update->project_id !== $project->id, 404);
        $update->delete();

        return back()->with('success', 'تم حذف التحديث بنجاح.');
    }

    /** @return array<string, mixed> */
    private function validateProject(Request $request, ?Project $project = null): array
    {
        $rawSlug = trim((string) $request->input('slug', ''));
        if ($rawSlug !== '') {
            $request->merge(['slug' => SlugHelper::slugify($rawSlug)]);
        }

        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:180'],
            'title_en' => ['nullable', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:160', 'regex:'.SlugHelper::REGEX, Rule::unique('projects', 'slug')->ignore($project?->id)],
            'code' => ['nullable', 'string', 'max:40'],
            'type' => ['required', Rule::enum(ProjectType::class)],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'subtitle_ar' => ['nullable', 'string', 'max:500'],
            'subtitle_en' => ['nullable', 'string', 'max:500'],
            'initiative_badge_ar' => ['nullable', 'string', 'max:120'],
            'initiative_badge_en' => ['nullable', 'string', 'max:120'],
            'city_ar' => ['nullable', 'string', 'max:120'],
            'city_en' => ['nullable', 'string', 'max:120'],
            'district_ar' => ['nullable', 'string', 'max:120'],
            'district_en' => ['nullable', 'string', 'max:120'],
            'address_ar' => ['nullable', 'string', 'max:250'],
            'address_en' => ['nullable', 'string', 'max:250'],
            'building_summary_ar' => ['nullable', 'string', 'max:3000'],
            'building_summary_en' => ['nullable', 'string', 'max:3000'],
            'apartments_summary_ar' => ['nullable', 'string', 'max:3000'],
            'apartments_summary_en' => ['nullable', 'string', 'max:3000'],
            'current_stage_title_ar' => ['nullable', 'string', 'max:200'],
            'current_stage_title_en' => ['nullable', 'string', 'max:200'],
            'current_stage_description_ar' => ['nullable', 'string', 'max:2000'],
            'current_stage_description_en' => ['nullable', 'string', 'max:2000'],
            'completion_period_ar' => ['nullable', 'string', 'max:80'],
            'completion_period_en' => ['nullable', 'string', 'max:80'],
            'completion_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'expected_delivery_date' => ['nullable', 'date'],
            'starting_area_sqm' => ['nullable', 'integer', 'min:20', 'max:2000'],
            'max_area_sqm' => ['nullable', 'integer', 'min:20', 'max:2000'],
            'total_units' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'available_units' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'youtube_url' => ['nullable', 'url:http,https', 'max:255'],
            'map_embed_url' => ['nullable', 'string', 'max:1500'],
            'map_link_url' => ['nullable', 'url:http,https', 'max:500'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'cover_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'og_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'brochure_file' => ['nullable', 'file', 'mimes:pdf', 'max:15360'],
            'meta_title_ar' => ['nullable', 'string', 'max:180'],
            'meta_title_en' => ['nullable', 'string', 'max:180'],
            'meta_description_ar' => ['nullable', 'string', 'max:320'],
            'meta_description_en' => ['nullable', 'string', 'max:320'],
            'meta_keywords_ar' => ['nullable', 'string', 'max:400'],
            'meta_keywords_en' => ['nullable', 'string', 'max:400'],
            'og_title_ar' => ['nullable', 'string', 'max:180'],
            'og_title_en' => ['nullable', 'string', 'max:180'],
            'og_description_ar' => ['nullable', 'string', 'max:320'],
            'og_description_en' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url:http,https', 'max:500'],
            'custom_json_ld' => ['nullable', 'string', 'max:15000'],
        ]);

        // Strict host allowlist check on embeds
        $cleanVideo = ! empty($data['youtube_url']) ? $this->embeds->videoEmbedUrl($data['youtube_url']) : null;
        if (! empty($data['youtube_url']) && $cleanVideo === null) {
            throw ValidationException::withMessages(['youtube_url' => 'رابط الفيديو يجب أن يكون من YouTube أو Vimeo فقط.']);
        }

        $cleanMap = ! empty($data['map_embed_url']) ? $this->embeds->googleMapEmbedUrl($data['map_embed_url']) : null;
        if (! empty($data['map_embed_url']) && $cleanMap === null) {
            throw ValidationException::withMessages(['map_embed_url' => 'رابط تضمين الخريطة يجب أن يكون من Google Maps HTTPS فقط.']);
        }

        if (! $this->seoMeta->isValidJsonLd($data['custom_json_ld'] ?? null)) {
            throw ValidationException::withMessages(['custom_json_ld' => 'كود JSON-LD المخصص غير صالح — يرجى التأكد من صحة صيغة JSON.']);
        }

        $slug = ! empty($data['slug'])
            ? $data['slug']
            : ($project?->slug ?: SlugHelper::uniqueFor(
                Project::class,
                null,
                $data['title_en'] ?? null,
                $data['title_ar'],
                'melk-project',
                $project?->id
            ));

        return [
            'slug' => $slug,
            'code' => $data['code'] ?? null,
            'type' => $data['type'],
            'status' => $data['status'],
            'title' => ['ar' => $data['title_ar'], 'en' => (string) (! empty($data['title_en']) ? $data['title_en'] : $data['title_ar'])],
            'subtitle' => ['ar' => (string) ($data['subtitle_ar'] ?? ''), 'en' => (string) ($data['subtitle_en'] ?? '')],
            'initiative_badge' => ['ar' => (string) ($data['initiative_badge_ar'] ?? ''), 'en' => (string) ($data['initiative_badge_en'] ?? '')],
            'city' => ['ar' => (string) ($data['city_ar'] ?? ''), 'en' => (string) ($data['city_en'] ?? '')],
            'district' => ['ar' => (string) ($data['district_ar'] ?? ''), 'en' => (string) ($data['district_en'] ?? '')],
            'address' => ['ar' => (string) ($data['address_ar'] ?? ''), 'en' => (string) ($data['address_en'] ?? '')],
            'building_summary' => ['ar' => (string) ($data['building_summary_ar'] ?? ''), 'en' => (string) ($data['building_summary_en'] ?? '')],
            'apartments_summary' => ['ar' => (string) ($data['apartments_summary_ar'] ?? ''), 'en' => (string) ($data['apartments_summary_en'] ?? '')],
            'current_stage_title' => ['ar' => (string) ($data['current_stage_title_ar'] ?? ''), 'en' => (string) ($data['current_stage_title_en'] ?? '')],
            'current_stage_description' => ['ar' => (string) ($data['current_stage_description_ar'] ?? ''), 'en' => (string) ($data['current_stage_description_en'] ?? '')],
            'completion_period_label' => ['ar' => (string) ($data['completion_period_ar'] ?? ''), 'en' => (string) ($data['completion_period_en'] ?? '')],
            'completion_percentage' => (int) $data['completion_percentage'],
            'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
            'starting_area_sqm' => $data['starting_area_sqm'] ?? null,
            'max_area_sqm' => $data['max_area_sqm'] ?? null,
            'total_units' => $data['total_units'] ?? null,
            'available_units' => $data['available_units'] ?? null,
            'youtube_url' => $data['youtube_url'] ?? null,
            'map_embed_url' => $cleanMap,
            'map_link_url' => $data['map_link_url'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'published_at' => $data['status'] === ProjectStatus::Published->value ? ($project?->published_at ?? now()) : null,
            'meta_title' => ['ar' => (string) ($data['meta_title_ar'] ?? ''), 'en' => (string) ($data['meta_title_en'] ?? '')],
            'meta_description' => ['ar' => (string) ($data['meta_description_ar'] ?? ''), 'en' => (string) ($data['meta_description_en'] ?? '')],
            'meta_keywords' => ['ar' => (string) ($data['meta_keywords_ar'] ?? ''), 'en' => (string) ($data['meta_keywords_en'] ?? '')],
            'og_title' => ['ar' => (string) ($data['og_title_ar'] ?? ''), 'en' => (string) ($data['og_title_en'] ?? '')],
            'og_description' => ['ar' => (string) ($data['og_description_ar'] ?? ''), 'en' => (string) ($data['og_description_en'] ?? '')],
            'robots_index' => $request->has('robots_index') ? $request->boolean('robots_index') : ($project?->exists ? false : true),
            'robots_follow' => $request->has('robots_follow') ? $request->boolean('robots_follow') : ($project?->exists ? false : true),
            'canonical_url' => ! empty($data['canonical_url']) ? trim((string) $data['canonical_url']) : null,
            'custom_json_ld' => ! empty($data['custom_json_ld']) ? trim((string) $data['custom_json_ld']) : null,
        ];
    }

    private function registerSlugRedirect(string $sourcePath, string $destPath, string $note): void
    {
        $normalized = SeoRedirect::normalizeUrl($sourcePath);
        if (SeoRedirect::wouldCreateLoop($normalized, $destPath)) {
            return;
        }

        SeoRedirect::query()->updateOrCreate(
            ['source_url_normalized' => $normalized],
            [
                'source_url' => $sourcePath,
                'destination_url' => $destPath,
                'redirect_type' => '301',
                'is_active' => true,
                'notes' => $note,
            ]
        );
    }
}
