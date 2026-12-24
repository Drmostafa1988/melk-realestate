<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VideoTestimonial;
use App\Services\AuditLogService;
use App\Services\EmbedUrlService;
use App\Services\MediaOptimizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class TestimonialController extends Controller
{
    public function __construct(
        private readonly MediaOptimizationService $media,
        private readonly EmbedUrlService $embeds,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $provider = $request->query('provider');
        $status = $request->query('status');

        $testimonials = VideoTestimonial::query()
            ->when($search !== '', static function ($q) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $q->where(static function ($inner) use ($like): void {
                    $inner->where('client_name', 'like', $like)
                        ->orWhere('client_subtitle', 'like', $like)
                        ->orWhere('quote', 'like', $like);
                });
            })
            ->when(in_array($provider, ['youtube', 'vimeo'], true), static fn ($q) => $q->where('video_provider', $provider))
            ->when(in_array($status, ['active', 'inactive'], true), static fn ($q) => $q->where('is_active', $status === 'active'))
            ->ordered()
            ->get();

        return view('admin.testimonials.index', [
            'testimonials' => $testimonials,
            'filters' => $request->only(['q', 'provider', 'status']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->validateItem($request);
        if ($request->hasFile('thumbnail_file')) {
            $stored = $this->media->storeImage($request->file('thumbnail_file'), 'testimonials', 900);
            $payload['thumbnail_path'] = $stored['original'];
            $payload['thumbnail_webp'] = $stored['webp'];
        }

        $item = VideoTestimonial::query()->create($payload);
        $this->audit->record('testimonial.created', $item);

        return back()->with('success', 'تمت إضافة شهادة العميل بنجاح.');
    }

    public function update(Request $request, VideoTestimonial $testimonial): RedirectResponse
    {
        $payload = $this->validateItem($request);
        if ($request->hasFile('thumbnail_file')) {
            $this->media->deleteIfLocal($testimonial->thumbnail_path, $testimonial->thumbnail_webp);
            $stored = $this->media->storeImage($request->file('thumbnail_file'), 'testimonials', 900);
            $payload['thumbnail_path'] = $stored['original'];
            $payload['thumbnail_webp'] = $stored['webp'];
        }

        $testimonial->update($payload);
        $this->audit->record('testimonial.updated', $testimonial);

        return back()->with('success', 'تم تحديث شهادة العميل بنجاح.');
    }

    public function destroy(VideoTestimonial $testimonial): RedirectResponse
    {
        $this->media->deleteIfLocal($testimonial->thumbnail_path, $testimonial->thumbnail_webp);
        $this->audit->record('testimonial.deleted', $testimonial);
        $testimonial->delete();

        return back()->with('success', 'تم حذف الشهادة بنجاح.');
    }

    /** @return array<string, mixed> */
    private function validateItem(Request $request): array
    {
        $data = $request->validate([
            'client_name_ar' => ['required', 'string', 'max:120'],
            'client_name_en' => ['nullable', 'string', 'max:120'],
            'client_subtitle_ar' => ['nullable', 'string', 'max:160'],
            'client_subtitle_en' => ['nullable', 'string', 'max:160'],
            'quote_ar' => ['nullable', 'string', 'max:400'],
            'quote_en' => ['nullable', 'string', 'max:400'],
            'video_provider' => ['required', Rule::in(['youtube', 'vimeo'])],
            'video_url' => ['required', 'url:http,https', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'thumbnail_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($this->embeds->videoEmbedUrl($data['video_url']) === null) {
            abort(422, 'رابط الفيديو يجب أن يكون رابط YouTube أو Vimeo صالح.');
        }

        return [
            'client_name' => ['ar' => $data['client_name_ar'], 'en' => (string) (! empty($data['client_name_en']) ? $data['client_name_en'] : $data['client_name_ar'])],
            'client_subtitle' => ['ar' => (string) ($data['client_subtitle_ar'] ?? ''), 'en' => (string) ($data['client_subtitle_en'] ?? '')],
            'quote' => ['ar' => (string) ($data['quote_ar'] ?? ''), 'en' => (string) ($data['quote_en'] ?? '')],
            'video_provider' => $data['video_provider'],
            'video_url' => $data['video_url'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ];
    }
}
