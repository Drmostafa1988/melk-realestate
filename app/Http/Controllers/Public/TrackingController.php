<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\TrackingEvent;
use App\Models\TrackingSession;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

final class TrackingController extends Controller
{
    public const ALLOWED_EVENTS = [
        'page_view',
        'section_view',
        'scroll_milestone',
        'cta_click',
        'whatsapp_click',
        'phone_click',
        'calculator_used',
        'video_play',
        'form_view',
        'form_start',
        'form_error',
        'lead_submitted',
        'brochure_download',
    ];

    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    public function store(Request $request): Response
    {
        if (! (bool) $this->settings->get('tracking.first_party_enabled', true)) {
            return response()->noContent();
        }

        if (! Schema::hasTable('tracking_sessions') || ! Schema::hasTable('tracking_events')) {
            return response()->noContent();
        }

        // Ignore obvious crawler / bot user agents
        $ua = mb_strtolower((string) $request->userAgent());
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|headless|lighthouse|wget|curl/i', $ua) === 1) {
            return response()->noContent();
        }

        $data = $request->validate([
            'visitor_id' => ['required', 'string', 'min:8', 'max:80'],
            'session_id' => ['required', 'string', 'min:8', 'max:80'],
            'event_name' => ['required', 'string', Rule::in(self::ALLOWED_EVENTS)],
            'page_path' => ['nullable', 'string', 'max:255'],
            'locale' => ['nullable', 'string', Rule::in(['ar', 'en'])],
            'device_type' => ['nullable', 'string', Rule::in(['mobile', 'tablet', 'desktop'])],
            'referrer_host' => ['nullable', 'string', 'max:160'],
            'target_label' => ['nullable', 'string', 'max:120'],
            'scroll_depth' => ['nullable', 'integer', 'min:0', 'max:100'],
            'utm_source' => ['nullable', 'string', 'max:100'],
            'utm_medium' => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:150'],
            'utm_content' => ['nullable', 'string', 'max:150'],
            'utm_term' => ['nullable', 'string', 'max:150'],
        ]);

        $visitorHash = hash('sha256', 'melk_v:'.$data['visitor_id']);
        $sessionKey = hash('sha256', 'melk_s:'.$data['session_id']);
        $rawPath = (string) parse_url((string) ($data['page_path'] ?? '/'), PHP_URL_PATH);
        $pagePath = '/'.ltrim(preg_replace('/[\x00-\x1F\x7F<>"{}|\\^`]/', '', $rawPath) ?? '', '/');
        $pagePath = mb_substr($pagePath, 0, 250);
        $cleanTarget = isset($data['target_label']) && is_string($data['target_label'])
            ? mb_substr(trim(strip_tags($data['target_label'])), 0, 120)
            : null;

        $session = TrackingSession::query()->firstOrCreate(
            ['session_key' => $sessionKey],
            [
                'visitor_hash' => $visitorHash,
                'landing_path' => $pagePath,
                'locale' => $data['locale'] ?? 'ar',
                'device_type' => $data['device_type'] ?? 'desktop',
                'referrer_host' => ($data['referrer_host'] ?? null) ?: null,
                'utm_source' => ($data['utm_source'] ?? null) ?: null,
                'utm_medium' => ($data['utm_medium'] ?? null) ?: null,
                'utm_campaign' => ($data['utm_campaign'] ?? null) ?: null,
                'utm_content' => ($data['utm_content'] ?? null) ?: null,
                'utm_term' => ($data['utm_term'] ?? null) ?: null,
                'max_scroll_depth' => 0,
                'page_views_count' => 0,
                'last_seen_at' => now(),
            ]
        );

        $updates = ['last_seen_at' => now()];
        if ($data['event_name'] === 'page_view') {
            $updates['page_views_count'] = $session->page_views_count + 1;
        }
        if (isset($data['scroll_depth']) && (int) $data['scroll_depth'] > $session->max_scroll_depth) {
            $updates['max_scroll_depth'] = min(100, (int) $data['scroll_depth']);
        }
        $session->update($updates);

        TrackingEvent::query()->create([
            'tracking_session_id' => $session->id,
            'event_name' => $data['event_name'],
            'page_path' => $pagePath,
            'target_label' => $cleanTarget ?: null,
            'meta_json' => isset($data['scroll_depth']) ? ['scroll_depth' => (int) $data['scroll_depth']] : null,
            'created_at' => now(),
        ]);

        return response()->noContent();
    }
}
