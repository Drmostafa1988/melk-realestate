<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\PixelDeliveryLog;
use App\Models\TrackingEvent;
use App\Models\TrackingSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MarketingAnalyticsService
{
    /** @return array<string, string> */
    public static function sectionLabels(): array
    {
        return [
            'hero' => 'الهيرو وفورم التسجيل السريع',
            'video' => 'شريط الفيديو التعريفي',
            'problem' => 'المشكلة مش في البيت... في السعر',
            'flow' => 'مسار اتحاد الملاك التعاوني',
            'comparison' => 'مقارنة مِلك vs المطور التقليدي',
            'calculator' => 'حاسبة التوفير التفاعلية',
            'pillars' => 'مسارات خفض التكلفة الثمانية',
            'how-it-works' => 'كيف يعمل مِلك (8 خطوات)',
            'projects' => 'المشاريع الحالية',
            'transparency' => 'الشفافية الكاملة وبوابة الملاك',
            'housing-models' => 'النماذج السكنية',
            'first-100' => 'أول 100 أسرة',
            'governance' => 'الضمانات القانونية والجدول الزمني',
            'testimonials' => 'آراء العملاء (فيديو 3D)',
            'faq' => 'الأسئلة الشائعة',
            'register-interest' => 'فورم التسجيل الكاملة (خلينا نعرفك)',
        ];
    }

    /** @return array<string, mixed> */
    public function summary(int $days = 30): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $since = Carbon::now()->subDays($days);

        if (! Schema::hasTable('tracking_sessions') || ! Schema::hasTable('tracking_events')) {
            return $this->emptySummary($days);
        }

        $sessionsBase = TrackingSession::query()->where('created_at', '>=', $since);
        $eventsBase = TrackingEvent::query()->where('created_at', '>=', $since);

        $uniqueVisitors = (int) (clone $sessionsBase)->distinct()->count('visitor_hash');
        $totalSessions = (int) (clone $sessionsBase)->count();
        $pageViews = (int) (clone $eventsBase)->where('event_name', 'page_view')->count();
        $avgScroll = (int) round((float) ((clone $sessionsBase)->avg('max_scroll_depth') ?? 0));

        $eventCounts = (clone $eventsBase)
            ->selectRaw('event_name, COUNT(*) as total')
            ->groupBy('event_name')
            ->pluck('total', 'event_name')
            ->map(static fn ($v): int => (int) $v)
            ->all();

        $leadsPeriod = Lead::query()->where('created_at', '>=', $since);
        $totalLeads = (int) (clone $leadsPeriod)->count();
        $qualifiedLeads = (int) (clone $leadsPeriod)->whereIn('status', [
            LeadStatus::Qualified->value,
            LeadStatus::MeetingScheduled->value,
            LeadStatus::JoinedUnion->value,
        ])->count();
        $joinedLeads = (int) (clone $leadsPeriod)->where('status', LeadStatus::JoinedUnion->value)->count();

        $convRate = $totalSessions > 0 ? round(($totalLeads / $totalSessions) * 100, 1) : 0.0;

        // Scroll depth milestones (sessions reaching >= threshold)
        $scrollMilestones = [
            25 => (int) (clone $sessionsBase)->where('max_scroll_depth', '>=', 25)->count(),
            50 => (int) (clone $sessionsBase)->where('max_scroll_depth', '>=', 50)->count(),
            75 => (int) (clone $sessionsBase)->where('max_scroll_depth', '>=', 75)->count(),
            90 => (int) (clone $sessionsBase)->where('max_scroll_depth', '>=', 90)->count(),
        ];

        // Section visibility heatmap (unique sessions per homepage section)
        $rawSections = (clone $eventsBase)
            ->where('event_name', 'section_view')
            ->whereNotNull('target_label')
            ->selectRaw('target_label, COUNT(DISTINCT tracking_session_id) as sessions_count')
            ->groupBy('target_label')
            ->pluck('sessions_count', 'target_label')
            ->all();

        $sectionHeatmap = [];
        foreach (self::sectionLabels() as $key => $label) {
            $cnt = (int) ($rawSections[$key] ?? 0);
            $sectionHeatmap[] = [
                'key' => $key,
                'label' => $label,
                'sessions' => $cnt,
                'pct' => $totalSessions > 0 ? round(min(100, ($cnt / $totalSessions) * 100), 1) : 0.0,
            ];
        }

        // Top pages
        $topPages = (clone $eventsBase)
            ->where('event_name', 'page_view')
            ->selectRaw('page_path, COUNT(*) as views')
            ->groupBy('page_path')
            ->orderByDesc('views')
            ->limit(8)
            ->get();

        // UTM Attribution & Devices
        $utmSources = (clone $sessionsBase)
            ->whereNotNull('utm_source')->where('utm_source', '!=', '')
            ->selectRaw('utm_source as label, COUNT(*) as total')
            ->groupBy('utm_source')->orderByDesc('total')->limit(6)->get();

        $utmCampaigns = (clone $sessionsBase)
            ->whereNotNull('utm_campaign')->where('utm_campaign', '!=', '')
            ->selectRaw('utm_campaign as label, COUNT(*) as total')
            ->groupBy('utm_campaign')->orderByDesc('total')->limit(6)->get();

        $referrers = (clone $sessionsBase)
            ->whereNotNull('referrer_host')->where('referrer_host', '!=', '')
            ->selectRaw('referrer_host as label, COUNT(*) as total')
            ->groupBy('referrer_host')->orderByDesc('total')->limit(6)->get();

        $devices = (clone $sessionsBase)
            ->selectRaw('device_type as label, COUNT(*) as total')
            ->groupBy('device_type')->orderByDesc('total')->get();

        $locales = (clone $sessionsBase)
            ->selectRaw('locale as label, COUNT(*) as total')
            ->groupBy('locale')->orderByDesc('total')->get();

        $recentEvents = TrackingEvent::query()
            ->with('session:id,device_type,locale,utm_source,max_scroll_depth')
            ->latest('id')
            ->limit(25)
            ->get();

        $recentLeads = Lead::query()
            ->with('project:id,title,code')
            ->where('created_at', '>=', $since)
            ->latest('id')
            ->limit(10)
            ->get();

        $capiStats = [
            'sent' => Schema::hasTable('pixel_delivery_logs') ? PixelDeliveryLog::query()->where('delivery_status', 'sent')->count() : 0,
            'test_mode' => Schema::hasTable('pixel_delivery_logs') ? PixelDeliveryLog::query()->where('delivery_status', 'test_mode')->count() : 0,
            'failed' => Schema::hasTable('pixel_delivery_logs') ? PixelDeliveryLog::query()->where('delivery_status', 'failed')->count() : 0,
        ];

        return [
            'days' => $days,
            'kpis' => [
                'unique_visitors' => $uniqueVisitors,
                'sessions' => $totalSessions,
                'page_views' => $pageViews,
                'form_views' => $eventCounts['form_view'] ?? 0,
                'total_leads' => $totalLeads,
                'conv_rate' => $convRate,
                'avg_scroll' => $avgScroll,
            ],
            'funnel' => [
                ['label' => 'مشاهدات الصفحات (Page Views)', 'count' => $pageViews],
                ['label' => 'تفاعل مع حاسبة التوفير', 'count' => $eventCounts['calculator_used'] ?? 0],
                ['label' => 'الوصول لفورم التسجيل (Form View)', 'count' => $eventCounts['form_view'] ?? 0],
                ['label' => 'بدء ملء البيانات (Form Start)', 'count' => $eventCounts['form_start'] ?? 0],
                ['label' => 'تسجيل عميل فعلي (Leads)', 'count' => $totalLeads],
                ['label' => 'عميل مؤهل / موعد (Qualified)', 'count' => $qualifiedLeads],
                ['label' => 'انضم لاتحاد الملاك (Joined Union)', 'count' => $joinedLeads],
            ],
            'interactions' => [
                'cta_clicks' => $eventCounts['cta_click'] ?? 0,
                'whatsapp_clicks' => $eventCounts['whatsapp_click'] ?? 0,
                'phone_clicks' => $eventCounts['phone_click'] ?? 0,
                'calculator_used' => $eventCounts['calculator_used'] ?? 0,
                'video_plays' => $eventCounts['video_play'] ?? 0,
                'brochure_downloads' => $eventCounts['brochure_download'] ?? 0,
                'form_errors' => $eventCounts['form_error'] ?? 0,
            ],
            'scroll_milestones' => $scrollMilestones,
            'section_heatmap' => $sectionHeatmap,
            'top_pages' => $topPages,
            'utm_sources' => $utmSources,
            'utm_campaigns' => $utmCampaigns,
            'referrers' => $referrers,
            'devices' => $devices,
            'locales' => $locales,
            'recent_events' => $recentEvents,
            'recent_leads' => $recentLeads,
            'capi_stats' => $capiStats,
        ];
    }

    public function resetAll(): void
    {
        DB::transaction(static function (): void {
            if (Schema::hasTable('tracking_events')) {
                TrackingEvent::query()->delete();
            }
            if (Schema::hasTable('tracking_sessions')) {
                TrackingSession::query()->delete();
            }
        });
    }

    /** @return array<string, mixed> */
    private function emptySummary(int $days): array
    {
        return [
            'days' => $days,
            'kpis' => ['unique_visitors' => 0, 'sessions' => 0, 'page_views' => 0, 'form_views' => 0, 'total_leads' => 0, 'conv_rate' => 0, 'avg_scroll' => 0],
            'funnel' => [],
            'interactions' => ['cta_clicks' => 0, 'whatsapp_clicks' => 0, 'phone_clicks' => 0, 'calculator_used' => 0, 'video_plays' => 0, 'brochure_downloads' => 0, 'form_errors' => 0],
            'scroll_milestones' => [25 => 0, 50 => 0, 75 => 0, 90 => 0],
            'section_heatmap' => [],
            'top_pages' => collect(),
            'utm_sources' => collect(),
            'utm_campaigns' => collect(),
            'referrers' => collect(),
            'devices' => collect(),
            'locales' => collect(),
            'recent_events' => collect(),
            'recent_leads' => collect(),
            'capi_stats' => ['sent' => 0, 'test_mode' => 0, 'failed' => 0],
        ];
    }
}
