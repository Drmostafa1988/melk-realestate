<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\MediaOptimizationService;
use App\Services\PageContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ContentController extends Controller
{
    public function __construct(
        private readonly PageContentService $content,
        private readonly MediaOptimizationService $media,
        private readonly AuditLogService $audit,
    ) {}

    public function edit(Request $request): View
    {
        $allowedTabs = ['hero_video', 'story_comparison', 'calc_how', 'sections_trust', 'engagement_footer', 'inner_pages', 'transparency'];
        $activeTab = in_array($request->query('tab'), $allowedTabs, true)
            ? (string) $request->query('tab')
            : 'hero_video';

        return view('admin.content.edit', [
            'content' => $this->content->all(),
            'limits' => $this->content->limits(),
            'activeTab' => $activeTab,
        ]);
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        $limits = $this->content->limits();

        $partial = match ($group) {
            'hero_video' => $this->validateHeroVideo($request, $limits),
            'story_comparison' => $this->validateStoryComparison($request, $limits),
            'calc_how' => $this->validateCalcHow($request, $limits),
            'sections_trust' => $this->validateSectionsTrust($request, $limits),
            'engagement_footer' => $this->validateEngagementFooter($request, $limits),
            'inner_pages' => $this->validateInnerPages($request, $limits),
            'transparency' => $this->validateTransparency($request, $limits),
            default => abort(404),
        };

        $this->content->mergeAndSave($partial);
        $this->audit->record("content.updated.{$group}");

        return redirect()
            ->route('admin.content.edit', ['tab' => $group])
            ->with('success', 'تم حفظ نصوص ومحتوى القسم وتحديث الموقع فوراً بنجاح.');
    }

    /**
     * @param  array<string, array{ar: int, en: int}>  $limits
     * @return array<string, mixed>
     */
    private function validateHeroVideo(Request $request, array $limits): array
    {
        $v = $request->validate([
            'hero_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'hero_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'hero_title_ar' => ['required', 'string', 'max:'.$limits['hero_title']['ar']],
            'hero_title_en' => ['required', 'string', 'max:'.$limits['hero_title']['en']],
            'hero_description_ar' => ['required', 'string', 'max:'.$limits['description']['ar']],
            'hero_description_en' => ['required', 'string', 'max:'.$limits['description']['en']],
            'hero_cta_primary_ar' => ['required', 'string', 'max:'.$limits['button']['ar']],
            'hero_cta_primary_en' => ['required', 'string', 'max:'.$limits['button']['en']],
            'hero_cta_secondary_ar' => ['required', 'string', 'max:'.$limits['button']['ar']],
            'hero_cta_secondary_en' => ['required', 'string', 'max:'.$limits['button']['en']],
            'hero_card_badge_ar' => ['required', 'string', 'max:'.$limits['badge']['ar']],
            'hero_card_badge_en' => ['required', 'string', 'max:'.$limits['badge']['en']],
            'hero_card_trad_label_ar' => ['required', 'string', 'max:40'],
            'hero_card_trad_label_en' => ['required', 'string', 'max:45'],
            'hero_card_trad_sub_ar' => ['required', 'string', 'max:45'],
            'hero_card_trad_sub_en' => ['required', 'string', 'max:50'],
            'hero_card_melk_sub_ar' => ['required', 'string', 'max:45'],
            'hero_card_melk_sub_en' => ['required', 'string', 'max:50'],
            'hero_quick_title_ar' => ['required', 'string', 'max:70'],
            'hero_quick_title_en' => ['required', 'string', 'max:80'],
            'hero_quick_badge_ar' => ['required', 'string', 'max:25'],
            'hero_quick_badge_en' => ['required', 'string', 'max:25'],
            'hero_quick_button_ar' => ['required', 'string', 'max:32'],
            'hero_quick_button_en' => ['required', 'string', 'max:36'],
            'hero_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'video_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'video_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'video_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'video_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'video_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'video_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],
            'video_button_ar' => ['required', 'string', 'max:'.$limits['button']['ar']],
            'video_button_en' => ['required', 'string', 'max:'.$limits['button']['en']],
        ], $this->arabicLimitMessages());

        $currentHeroImg = (string) data_get($this->content->all(), 'hero.image_path', 'seed-demo/hero/hero-residence.webp');
        if ($request->hasFile('hero_image_file')) {
            if (! str_starts_with($currentHeroImg, 'seed-demo/')) {
                $this->media->deleteIfLocal($currentHeroImg);
            }
            $stored = $this->media->storeImage($request->file('hero_image_file'), 'hero', 1400);
            $currentHeroImg = $stored['webp'] ?: $stored['original'];
        }

        return [
            'hero' => [
                'eyebrow' => ['ar' => $v['hero_eyebrow_ar'], 'en' => $v['hero_eyebrow_en']],
                'title' => ['ar' => $v['hero_title_ar'], 'en' => $v['hero_title_en']],
                'description' => ['ar' => $v['hero_description_ar'], 'en' => $v['hero_description_en']],
                'cta_primary' => ['ar' => $v['hero_cta_primary_ar'], 'en' => $v['hero_cta_primary_en']],
                'cta_secondary' => ['ar' => $v['hero_cta_secondary_ar'], 'en' => $v['hero_cta_secondary_en']],
                'card_badge' => ['ar' => $v['hero_card_badge_ar'], 'en' => $v['hero_card_badge_en']],
                'card_trad_label' => ['ar' => $v['hero_card_trad_label_ar'], 'en' => $v['hero_card_trad_label_en']],
                'card_trad_sub' => ['ar' => $v['hero_card_trad_sub_ar'], 'en' => $v['hero_card_trad_sub_en']],
                'card_melk_sub' => ['ar' => $v['hero_card_melk_sub_ar'], 'en' => $v['hero_card_melk_sub_en']],
                'quick_form_title' => ['ar' => $v['hero_quick_title_ar'], 'en' => $v['hero_quick_title_en']],
                'quick_form_badge' => ['ar' => $v['hero_quick_badge_ar'], 'en' => $v['hero_quick_badge_en']],
                'quick_form_button' => ['ar' => $v['hero_quick_button_ar'], 'en' => $v['hero_quick_button_en']],
                'image_path' => $currentHeroImg,
            ],
            'video' => [
                'eyebrow' => ['ar' => $v['video_eyebrow_ar'], 'en' => $v['video_eyebrow_en']],
                'title' => ['ar' => $v['video_title_ar'], 'en' => $v['video_title_en']],
                'subtitle' => ['ar' => $v['video_subtitle_ar'], 'en' => $v['video_subtitle_en']],
                'button_label' => ['ar' => $v['video_button_ar'], 'en' => $v['video_button_en']],
            ],
        ];
    }

    /**
     * @param  array<string, array{ar: int, en: int}>  $limits
     * @return array<string, mixed>
     */
    private function validateStoryComparison(Request $request, array $limits): array
    {
        $v = $request->validate([
            'problem_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'problem_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'problem_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'problem_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'problem_description_ar' => ['required', 'string', 'max:'.$limits['description']['ar']],
            'problem_description_en' => ['required', 'string', 'max:'.$limits['description']['en']],
            'problem_price_ar' => ['required', 'string', 'max:40'],
            'problem_price_en' => ['required', 'string', 'max:40'],
            'problem_price_note_ar' => ['required', 'string', 'max:70'],
            'problem_price_note_en' => ['required', 'string', 'max:80'],
            'problem_closing_ar' => ['required', 'string', 'max:'.$limits['closing']['ar']],
            'problem_closing_en' => ['required', 'string', 'max:'.$limits['closing']['en']],
            'problem_grid_caption_ar' => ['required', 'string', 'max:70'],
            'problem_grid_caption_en' => ['required', 'string', 'max:80'],
            'problem_tiles' => ['required', 'array', 'size:9'],
            'problem_tiles.*.ar' => ['required', 'string', 'max:35'],
            'problem_tiles.*.en' => ['required', 'string', 'max:40'],

            'flow_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'flow_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'flow_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'flow_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'flow_description_ar' => ['required', 'string', 'max:'.$limits['description']['ar']],
            'flow_description_en' => ['required', 'string', 'max:'.$limits['description']['en']],
            'flow_closing_ar' => ['required', 'string', 'max:'.$limits['closing']['ar']],
            'flow_closing_en' => ['required', 'string', 'max:'.$limits['closing']['en']],
            'flow_steps' => ['required', 'array', 'min:2', 'max:12'],
            'flow_steps.*.ar' => ['required', 'string', 'max:25'],
            'flow_steps.*.en' => ['required', 'string', 'max:30'],

            'comp_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'comp_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'comp_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'comp_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'comp_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'comp_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],
            'comp_melk_badge_ar' => ['required', 'string', 'max:35'],
            'comp_melk_badge_en' => ['required', 'string', 'max:40'],
            'comp_trad_title_ar' => ['required', 'string', 'max:45'],
            'comp_trad_title_en' => ['required', 'string', 'max:50'],
            'comp_trad_badge_ar' => ['required', 'string', 'max:35'],
            'comp_trad_badge_en' => ['required', 'string', 'max:40'],
            'comp_rows' => ['required', 'array', 'min:3', 'max:8'],
            'comp_rows.*.melk_ar' => ['required', 'string', 'max:'.$limits['short_item']['ar']],
            'comp_rows.*.melk_en' => ['required', 'string', 'max:'.$limits['short_item']['en']],
            'comp_rows.*.trad_ar' => ['required', 'string', 'max:'.$limits['short_item']['ar']],
            'comp_rows.*.trad_en' => ['required', 'string', 'max:'.$limits['short_item']['en']],
        ], $this->arabicLimitMessages());

        return [
            'problem' => [
                'eyebrow' => ['ar' => $v['problem_eyebrow_ar'], 'en' => $v['problem_eyebrow_en']],
                'title' => ['ar' => $v['problem_title_ar'], 'en' => $v['problem_title_en']],
                'description' => ['ar' => $v['problem_description_ar'], 'en' => $v['problem_description_en']],
                'price_display' => ['ar' => $v['problem_price_ar'], 'en' => $v['problem_price_en']],
                'price_note' => ['ar' => $v['problem_price_note_ar'], 'en' => $v['problem_price_note_en']],
                'closing' => ['ar' => $v['problem_closing_ar'], 'en' => $v['problem_closing_en']],
                'grid_caption' => ['ar' => $v['problem_grid_caption_ar'], 'en' => $v['problem_grid_caption_en']],
                'tiles' => array_values($v['problem_tiles']),
            ],
            'flow' => [
                'eyebrow' => ['ar' => $v['flow_eyebrow_ar'], 'en' => $v['flow_eyebrow_en']],
                'title' => ['ar' => $v['flow_title_ar'], 'en' => $v['flow_title_en']],
                'description' => ['ar' => $v['flow_description_ar'], 'en' => $v['flow_description_en']],
                'closing' => ['ar' => $v['flow_closing_ar'], 'en' => $v['flow_closing_en']],
                'steps' => array_values($v['flow_steps']),
            ],
            'comparison' => [
                'eyebrow' => ['ar' => $v['comp_eyebrow_ar'], 'en' => $v['comp_eyebrow_en']],
                'title' => ['ar' => $v['comp_title_ar'], 'en' => $v['comp_title_en']],
                'subtitle' => ['ar' => $v['comp_subtitle_ar'], 'en' => $v['comp_subtitle_en']],
                'melk_badge' => ['ar' => $v['comp_melk_badge_ar'], 'en' => $v['comp_melk_badge_en']],
                'trad_title' => ['ar' => $v['comp_trad_title_ar'], 'en' => $v['comp_trad_title_en']],
                'trad_badge' => ['ar' => $v['comp_trad_badge_ar'], 'en' => $v['comp_trad_badge_en']],
                'rows' => array_values($v['comp_rows']),
            ],
        ];
    }

    /**
     * @param  array<string, array{ar: int, en: int}>  $limits
     * @return array<string, mixed>
     */
    private function validateCalcHow(Request $request, array $limits): array
    {
        $v = $request->validate([
            'calc_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'calc_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'calc_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'calc_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'calc_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'calc_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],
            'calc_slider_title_ar' => ['required', 'string', 'max:65'],
            'calc_slider_title_en' => ['required', 'string', 'max:75'],
            'calc_slider_sub_ar' => ['required', 'string', 'max:130'],
            'calc_slider_sub_en' => ['required', 'string', 'max:150'],
            'calc_cta_ar' => ['required', 'string', 'max:'.$limits['button']['ar']],
            'calc_cta_en' => ['required', 'string', 'max:'.$limits['button']['en']],

            'pillars_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'pillars_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'pillars_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'pillars_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'pillars_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'pillars_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],
            'pillars_closing_ar' => ['required', 'string', 'max:'.$limits['closing']['ar']],
            'pillars_closing_en' => ['required', 'string', 'max:'.$limits['closing']['en']],
            'pillars_items' => ['required', 'array', 'size:8'],
            'pillars_items.*.ar' => ['required', 'string', 'max:50'],
            'pillars_items.*.en' => ['required', 'string', 'max:55'],

            'how_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'how_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'how_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'how_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'how_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'how_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],
            'how_steps' => ['required', 'array', 'size:8'],
            'how_steps.*.ar_t' => ['required', 'string', 'max:'.$limits['step_title']['ar']],
            'how_steps.*.ar_d' => ['required', 'string', 'max:'.$limits['step_desc']['ar']],
            'how_steps.*.en_t' => ['required', 'string', 'max:'.$limits['step_title']['en']],
            'how_steps.*.en_d' => ['required', 'string', 'max:'.$limits['step_desc']['en']],
        ], $this->arabicLimitMessages());

        return [
            'calculator_copy' => [
                'eyebrow' => ['ar' => $v['calc_eyebrow_ar'], 'en' => $v['calc_eyebrow_en']],
                'title' => ['ar' => $v['calc_title_ar'], 'en' => $v['calc_title_en']],
                'subtitle' => ['ar' => $v['calc_subtitle_ar'], 'en' => $v['calc_subtitle_en']],
                'slider_title' => ['ar' => $v['calc_slider_title_ar'], 'en' => $v['calc_slider_title_en']],
                'slider_subtitle' => ['ar' => $v['calc_slider_sub_ar'], 'en' => $v['calc_slider_sub_en']],
                'cta_button' => ['ar' => $v['calc_cta_ar'], 'en' => $v['calc_cta_en']],
            ],
            'pillars' => [
                'eyebrow' => ['ar' => $v['pillars_eyebrow_ar'], 'en' => $v['pillars_eyebrow_en']],
                'title' => ['ar' => $v['pillars_title_ar'], 'en' => $v['pillars_title_en']],
                'subtitle' => ['ar' => $v['pillars_subtitle_ar'], 'en' => $v['pillars_subtitle_en']],
                'closing' => ['ar' => $v['pillars_closing_ar'], 'en' => $v['pillars_closing_en']],
                'items' => array_values($v['pillars_items']),
            ],
            'how' => [
                'eyebrow' => ['ar' => $v['how_eyebrow_ar'], 'en' => $v['how_eyebrow_en']],
                'title' => ['ar' => $v['how_title_ar'], 'en' => $v['how_title_en']],
                'subtitle' => ['ar' => $v['how_subtitle_ar'], 'en' => $v['how_subtitle_en']],
                'steps' => array_values($v['how_steps']),
            ],
        ];
    }

    /**
     * @param  array<string, array{ar: int, en: int}>  $limits
     * @return array<string, mixed>
     */
    private function validateSectionsTrust(Request $request, array $limits): array
    {
        $v = $request->validate([
            'proj_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'proj_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'proj_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'proj_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'proj_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'proj_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],
            'proj_cta_ar' => ['required', 'string', 'max:'.$limits['button']['ar']],
            'proj_cta_en' => ['required', 'string', 'max:'.$limits['button']['en']],

            'models_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'models_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'models_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'models_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'models_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'models_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],

            'f100_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'f100_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'f100_title_ar' => ['required', 'string', 'max:50'],
            'f100_title_en' => ['required', 'string', 'max:55'],
            'f100_subtitle_ar' => ['required', 'string', 'max:70'],
            'f100_subtitle_en' => ['required', 'string', 'max:80'],
            'f100_desc_ar' => ['required', 'string', 'max:'.$limits['description']['ar']],
            'f100_desc_en' => ['required', 'string', 'max:'.$limits['description']['en']],
            'f100_disclaimer_ar' => ['required', 'string', 'max:170'],
            'f100_disclaimer_en' => ['required', 'string', 'max:190'],
            'f100_perks' => ['required', 'array', 'min:3', 'max:6'],
            'f100_perks.*.ar' => ['required', 'string', 'max:80'],
            'f100_perks.*.en' => ['required', 'string', 'max:90'],
            'f100_perks.*.desc_ar' => ['nullable', 'string', 'max:220'],
            'f100_perks.*.desc_en' => ['nullable', 'string', 'max:240'],

            'gov_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'gov_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'gov_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'gov_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'gov_desc_ar' => ['required', 'string', 'max:'.$limits['description']['ar']],
            'gov_desc_en' => ['required', 'string', 'max:'.$limits['description']['en']],
            'gov_guarantees' => ['required', 'array', 'size:3'],
            'gov_guarantees.*.ar' => ['required', 'string', 'max:35'],
            'gov_guarantees.*.en' => ['required', 'string', 'max:40'],
            'gov_nodes' => ['required', 'array', 'size:5'],
            'gov_nodes.*.ar' => ['required', 'string', 'max:65'],
            'gov_nodes.*.en' => ['required', 'string', 'max:75'],
            'timeline_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'timeline_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'timeline_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'timeline_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'gov_timeline' => ['required', 'array', 'size:7'],
            'gov_timeline.*.ar' => ['required', 'string', 'max:25'],
            'gov_timeline.*.en' => ['required', 'string', 'max:30'],
        ], $this->arabicLimitMessages());

        return [
            'projects_section' => [
                'eyebrow' => ['ar' => $v['proj_eyebrow_ar'], 'en' => $v['proj_eyebrow_en']],
                'title' => ['ar' => $v['proj_title_ar'], 'en' => $v['proj_title_en']],
                'subtitle' => ['ar' => $v['proj_subtitle_ar'], 'en' => $v['proj_subtitle_en']],
                'cta_all' => ['ar' => $v['proj_cta_ar'], 'en' => $v['proj_cta_en']],
            ],
            'models_section' => [
                'eyebrow' => ['ar' => $v['models_eyebrow_ar'], 'en' => $v['models_eyebrow_en']],
                'title' => ['ar' => $v['models_title_ar'], 'en' => $v['models_title_en']],
                'subtitle' => ['ar' => $v['models_subtitle_ar'], 'en' => $v['models_subtitle_en']],
            ],
            'first100' => [
                'eyebrow' => ['ar' => $v['f100_eyebrow_ar'], 'en' => $v['f100_eyebrow_en']],
                'title' => ['ar' => $v['f100_title_ar'], 'en' => $v['f100_title_en']],
                'subtitle' => ['ar' => $v['f100_subtitle_ar'], 'en' => $v['f100_subtitle_en']],
                'description' => ['ar' => $v['f100_desc_ar'], 'en' => $v['f100_desc_en']],
                'disclaimer' => ['ar' => $v['f100_disclaimer_ar'], 'en' => $v['f100_disclaimer_en']],
                'perks' => array_values($v['f100_perks']),
            ],
            'governance' => [
                'eyebrow' => ['ar' => $v['gov_eyebrow_ar'], 'en' => $v['gov_eyebrow_en']],
                'title' => ['ar' => $v['gov_title_ar'], 'en' => $v['gov_title_en']],
                'description' => ['ar' => $v['gov_desc_ar'], 'en' => $v['gov_desc_en']],
                'guarantees' => array_values($v['gov_guarantees']),
                'nodes' => array_values($v['gov_nodes']),
                'timeline_eyebrow' => ['ar' => $v['timeline_eyebrow_ar'], 'en' => $v['timeline_eyebrow_en']],
                'timeline_title' => ['ar' => $v['timeline_title_ar'], 'en' => $v['timeline_title_en']],
                'timeline' => array_values($v['gov_timeline']),
            ],
        ];
    }

    /**
     * @param  array<string, array{ar: int, en: int}>  $limits
     * @return array<string, mixed>
     */
    private function validateEngagementFooter(Request $request, array $limits): array
    {
        $v = $request->validate([
            'test_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'test_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'test_title_ar' => ['required', 'string', 'max:65'],
            'test_title_en' => ['required', 'string', 'max:75'],
            'test_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'test_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],

            'faq_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'faq_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'faq_title_ar' => ['required', 'string', 'max:'.$limits['title']['ar']],
            'faq_title_en' => ['required', 'string', 'max:'.$limits['title']['en']],
            'faq_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'faq_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],

            'lead_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'lead_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'lead_title_ar' => ['required', 'string', 'max:65'],
            'lead_title_en' => ['required', 'string', 'max:75'],
            'lead_desc_ar' => ['required', 'string', 'max:'.$limits['description']['ar']],
            'lead_desc_en' => ['required', 'string', 'max:'.$limits['description']['en']],
            'lead_next_title_ar' => ['required', 'string', 'max:45'],
            'lead_next_title_en' => ['required', 'string', 'max:50'],
            'lead_next_body_ar' => ['required', 'string', 'max:'.$limits['description']['ar']],
            'lead_next_body_en' => ['required', 'string', 'max:'.$limits['description']['en']],
            'lead_submit_ar' => ['required', 'string', 'max:'.$limits['button']['ar']],
            'lead_submit_en' => ['required', 'string', 'max:'.$limits['button']['en']],
            'lead_disclaimer_ar' => ['required', 'string', 'max:160'],
            'lead_disclaimer_en' => ['required', 'string', 'max:180'],

            'closing_blog_eyebrow_ar' => ['required', 'string', 'max:40'],
            'closing_blog_eyebrow_en' => ['required', 'string', 'max:45'],
            'closing_blog_title_ar' => ['required', 'string', 'max:70'],
            'closing_blog_title_en' => ['required', 'string', 'max:80'],
            'closing_statement_ar' => ['required', 'string', 'max:140'],
            'closing_statement_en' => ['required', 'string', 'max:160'],
            'footer_desc_ar' => ['required', 'string', 'max:'.$limits['description']['ar']],
            'footer_desc_en' => ['required', 'string', 'max:'.$limits['description']['en']],
        ], $this->arabicLimitMessages());

        return [
            'testimonials_section' => [
                'eyebrow' => ['ar' => $v['test_eyebrow_ar'], 'en' => $v['test_eyebrow_en']],
                'title' => ['ar' => $v['test_title_ar'], 'en' => $v['test_title_en']],
                'subtitle' => ['ar' => $v['test_subtitle_ar'], 'en' => $v['test_subtitle_en']],
            ],
            'faq_section' => [
                'eyebrow' => ['ar' => $v['faq_eyebrow_ar'], 'en' => $v['faq_eyebrow_en']],
                'title' => ['ar' => $v['faq_title_ar'], 'en' => $v['faq_title_en']],
                'subtitle' => ['ar' => $v['faq_subtitle_ar'], 'en' => $v['faq_subtitle_en']],
            ],
            'lead_form' => [
                'eyebrow' => ['ar' => $v['lead_eyebrow_ar'], 'en' => $v['lead_eyebrow_en']],
                'title' => ['ar' => $v['lead_title_ar'], 'en' => $v['lead_title_en']],
                'description' => ['ar' => $v['lead_desc_ar'], 'en' => $v['lead_desc_en']],
                'next_title' => ['ar' => $v['lead_next_title_ar'], 'en' => $v['lead_next_title_en']],
                'next_body' => ['ar' => $v['lead_next_body_ar'], 'en' => $v['lead_next_body_en']],
                'submit_label' => ['ar' => $v['lead_submit_ar'], 'en' => $v['lead_submit_en']],
                'disclaimer' => ['ar' => $v['lead_disclaimer_ar'], 'en' => $v['lead_disclaimer_en']],
            ],
            'closing' => [
                'blog_eyebrow' => ['ar' => $v['closing_blog_eyebrow_ar'], 'en' => $v['closing_blog_eyebrow_en']],
                'blog_title' => ['ar' => $v['closing_blog_title_ar'], 'en' => $v['closing_blog_title_en']],
                'statement' => ['ar' => $v['closing_statement_ar'], 'en' => $v['closing_statement_en']],
                'footer_description' => ['ar' => $v['footer_desc_ar'], 'en' => $v['footer_desc_en']],
            ],
        ];
    }

    /**
     * @param  array<string, array{ar: int, en: int}>  $limits
     * @return array<string, mixed>
     */
    private function validateInnerPages(Request $request, array $limits): array
    {
        $v = $request->validate([
            'p_proj_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'p_proj_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'p_proj_title_ar' => ['required', 'string', 'max:70'],
            'p_proj_title_en' => ['required', 'string', 'max:80'],
            'p_proj_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'p_proj_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],
            'p_proj_tab_current_ar' => ['required', 'string', 'max:35'],
            'p_proj_tab_current_en' => ['required', 'string', 'max:40'],
            'p_proj_tab_completed_ar' => ['required', 'string', 'max:35'],
            'p_proj_tab_completed_en' => ['required', 'string', 'max:40'],
            'p_proj_related_ar' => ['required', 'string', 'max:60'],
            'p_proj_related_en' => ['required', 'string', 'max:70'],

            'p_blog_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'p_blog_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'p_blog_title_ar' => ['required', 'string', 'max:70'],
            'p_blog_title_en' => ['required', 'string', 'max:80'],
            'p_blog_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'p_blog_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],
            'p_blog_cta_title_ar' => ['required', 'string', 'max:75'],
            'p_blog_cta_title_en' => ['required', 'string', 'max:85'],
            'p_blog_cta_sub_ar' => ['required', 'string', 'max:160'],
            'p_blog_cta_sub_en' => ['required', 'string', 'max:180'],

            'p_contact_eyebrow_ar' => ['required', 'string', 'max:'.$limits['eyebrow']['ar']],
            'p_contact_eyebrow_en' => ['required', 'string', 'max:'.$limits['eyebrow']['en']],
            'p_contact_title_ar' => ['required', 'string', 'max:70'],
            'p_contact_title_en' => ['required', 'string', 'max:80'],
            'p_contact_subtitle_ar' => ['required', 'string', 'max:'.$limits['subtitle']['ar']],
            'p_contact_subtitle_en' => ['required', 'string', 'max:'.$limits['subtitle']['en']],
            'p_contact_btn_ar' => ['required', 'string', 'max:'.$limits['button']['ar']],
            'p_contact_btn_en' => ['required', 'string', 'max:'.$limits['button']['en']],
        ], $this->arabicLimitMessages());

        return [
            'page_projects' => [
                'eyebrow' => ['ar' => $v['p_proj_eyebrow_ar'], 'en' => $v['p_proj_eyebrow_en']],
                'title' => ['ar' => $v['p_proj_title_ar'], 'en' => $v['p_proj_title_en']],
                'subtitle' => ['ar' => $v['p_proj_subtitle_ar'], 'en' => $v['p_proj_subtitle_en']],
                'tab_current' => ['ar' => $v['p_proj_tab_current_ar'], 'en' => $v['p_proj_tab_current_en']],
                'tab_completed' => ['ar' => $v['p_proj_tab_completed_ar'], 'en' => $v['p_proj_tab_completed_en']],
                'related_title' => ['ar' => $v['p_proj_related_ar'], 'en' => $v['p_proj_related_en']],
            ],
            'page_blog' => [
                'eyebrow' => ['ar' => $v['p_blog_eyebrow_ar'], 'en' => $v['p_blog_eyebrow_en']],
                'title' => ['ar' => $v['p_blog_title_ar'], 'en' => $v['p_blog_title_en']],
                'subtitle' => ['ar' => $v['p_blog_subtitle_ar'], 'en' => $v['p_blog_subtitle_en']],
                'cta_title' => ['ar' => $v['p_blog_cta_title_ar'], 'en' => $v['p_blog_cta_title_en']],
                'cta_subtitle' => ['ar' => $v['p_blog_cta_sub_ar'], 'en' => $v['p_blog_cta_sub_en']],
            ],
            'page_contact' => [
                'eyebrow' => ['ar' => $v['p_contact_eyebrow_ar'], 'en' => $v['p_contact_eyebrow_en']],
                'title' => ['ar' => $v['p_contact_title_ar'], 'en' => $v['p_contact_title_en']],
                'subtitle' => ['ar' => $v['p_contact_subtitle_ar'], 'en' => $v['p_contact_subtitle_en']],
                'form_button' => ['ar' => $v['p_contact_btn_ar'], 'en' => $v['p_contact_btn_en']],
            ],
        ];
    }

    /**
     * @param  array<string, array{ar: int, en: int}>  $limits
     * @return array<string, mixed>
     */
    private function validateTransparency(Request $request, array $limits): array
    {
        $v = $request->validate([
            'tr_eyebrow_ar' => ['required', 'string', 'max:70'],
            'tr_eyebrow_en' => ['required', 'string', 'max:80'],
            'tr_title_ar' => ['required', 'string', 'max:100'],
            'tr_title_en' => ['required', 'string', 'max:110'],
            'tr_badge_ar' => ['required', 'string', 'max:50'],
            'tr_badge_en' => ['required', 'string', 'max:55'],
            'tr_cta_primary_ar' => ['required', 'string', 'max:45'],
            'tr_cta_primary_en' => ['required', 'string', 'max:50'],
            'tr_cta_portal_ar' => ['required', 'string', 'max:45'],
            'tr_cta_portal_en' => ['required', 'string', 'max:50'],
            'tr_pillars' => ['required', 'array', 'size:4'],
            'tr_pillars.*.ar_t' => ['required', 'string', 'max:70'],
            'tr_pillars.*.ar_d' => ['required', 'string', 'max:190'],
            'tr_pillars.*.en_t' => ['required', 'string', 'max:80'],
            'tr_pillars.*.en_d' => ['required', 'string', 'max:210'],
            'tr_popup_badge_ar' => ['required', 'string', 'max:45'],
            'tr_popup_badge_en' => ['required', 'string', 'max:50'],
            'tr_popup_title_ar' => ['required', 'string', 'max:95'],
            'tr_popup_title_en' => ['required', 'string', 'max:105'],
            'tr_popup_body_ar' => ['required', 'string', 'max:320'],
            'tr_popup_body_en' => ['required', 'string', 'max:340'],
            'tr_popup_cta_primary_ar' => ['required', 'string', 'max:45'],
            'tr_popup_cta_primary_en' => ['required', 'string', 'max:50'],
            'tr_popup_cta_secondary_ar' => ['required', 'string', 'max:45'],
            'tr_popup_cta_secondary_en' => ['required', 'string', 'max:50'],
        ], $this->arabicLimitMessages());

        return [
            'transparency' => [
                'show_section' => $request->boolean('tr_show_section'),
                'popup_enabled' => $request->boolean('tr_popup_enabled'),
                'eyebrow' => ['ar' => $v['tr_eyebrow_ar'], 'en' => $v['tr_eyebrow_en']],
                'title' => ['ar' => $v['tr_title_ar'], 'en' => $v['tr_title_en']],
                'badge' => ['ar' => $v['tr_badge_ar'], 'en' => $v['tr_badge_en']],
                'cta_primary' => ['ar' => $v['tr_cta_primary_ar'], 'en' => $v['tr_cta_primary_en']],
                'cta_portal' => ['ar' => $v['tr_cta_portal_ar'], 'en' => $v['tr_cta_portal_en']],
                'pillars' => array_values($v['tr_pillars']),
                'popup_badge' => ['ar' => $v['tr_popup_badge_ar'], 'en' => $v['tr_popup_badge_en']],
                'popup_title' => ['ar' => $v['tr_popup_title_ar'], 'en' => $v['tr_popup_title_en']],
                'popup_body' => ['ar' => $v['tr_popup_body_ar'], 'en' => $v['tr_popup_body_en']],
                'popup_cta_primary' => ['ar' => $v['tr_popup_cta_primary_ar'], 'en' => $v['tr_popup_cta_primary_en']],
                'popup_cta_secondary' => ['ar' => $v['tr_popup_cta_secondary_ar'], 'en' => $v['tr_popup_cta_secondary_en']],
            ],
        ];
    }

    /** @return array<string, string> */
    private function arabicLimitMessages(): array
    {
        return [
            '*.required' => 'يرجى تعبئة جميع الحقول المطلوبة.',
            '*.max' => 'أحد النصوص تجاوز الحد الأقصى المسموح به (:max حرفاً) للحفاظ على تناسق تصميم الصفحة.',
        ];
    }
}
