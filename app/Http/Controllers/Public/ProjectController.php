<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\AdminNotificationService;
use App\Services\EmbedUrlService;
use App\Services\SeoMetaService;
use App\Services\SettingsService;
use App\Support\LocalizedUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProjectController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly EmbedUrlService $embeds,
        private readonly SeoMetaService $seoMeta,
        private readonly AdminNotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $activeTab = $request->query('type') === ProjectType::Completed->value
            ? ProjectType::Completed->value
            : ProjectType::Current->value;

        $currentProjects = Project::query()
            ->published()
            ->current()
            ->with(['units'])
            ->ordered()
            ->get();

        $completedProjects = Project::query()
            ->published()
            ->completed()
            ->ordered()
            ->get();

        $locale = app()->getLocale();
        $seoMeta = $this->seoMeta->forStaticPage('projects', $locale, [
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $locale === 'ar' ? 'مشاريع مِلك' : 'MELK Projects',
                'url' => url()->current(),
            ],
            $this->seoMeta->breadcrumbSchema([
                ['name' => $locale === 'ar' ? 'الرئيسية' : 'Home', 'url' => LocalizedUrl::forLocale($locale, '/')],
                ['name' => $locale === 'ar' ? 'المشاريع' : 'Projects', 'url' => url()->current()],
            ]),
        ]);

        return view('public.projects.index', [
            'siteSettings' => $this->settings->all(),
            'activeTab' => $activeTab,
            'currentProjects' => $currentProjects,
            'completedProjects' => $completedProjects,
            'seoMeta' => $seoMeta,
        ]);
    }

    public function show(Project $project): View
    {
        if ($project->status !== ProjectStatus::Published || ($project->published_at !== null && $project->published_at->isFuture())) {
            abort(404);
        }

        $project->load(['gallery', 'floorPlans', 'units', 'updates']);

        $relatedProjects = Project::query()
            ->published()
            ->where('type', $project->type->value)
            ->whereKeyNot($project->id)
            ->ordered()
            ->take(3)
            ->get();

        $locale = app()->getLocale();
        $seoMeta = $this->seoMeta->forProject($project, $locale);

        return view('public.projects.show', [
            'siteSettings' => $this->settings->all(),
            'project' => $project,
            'videoEmbedUrl' => $this->embeds->videoEmbedUrl($project->youtube_url),
            'mapEmbedUrl' => $this->embeds->googleMapEmbedUrl($project->map_embed_url),
            'relatedProjects' => $relatedProjects,
            'seoMeta' => $seoMeta,
        ]);
    }

    public function downloadBrochure(Request $request, Project $project): StreamedResponse
    {
        if ($project->status !== ProjectStatus::Published || ! $project->hasBrochure()) {
            abort(404);
        }

        $project->increment('brochure_downloads_count');
        $project->refresh();
        $this->notifications->notifyBrochureDownloaded($project, $request->ip());

        $downloadName = ($project->code ? $project->code.'-' : '').$project->slug.'-brochure.pdf';

        return Storage::disk('public')->download(
            (string) $project->brochure_path,
            $downloadName,
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
