<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PixelDeliveryLog;
use App\Services\AuditLogService;
use App\Services\MarketingAnalyticsService;
use App\Services\MetaCapiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

final class MarketingController extends Controller
{
    public function __construct(
        private readonly MarketingAnalyticsService $analytics,
        private readonly MetaCapiService $capi,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $allowedTabs = ['analytics', 'pixels', 'logs'];
        $activeTab = in_array($request->query('tab'), $allowedTabs, true)
            ? (string) $request->query('tab')
            : 'analytics';

        $days = in_array((int) $request->query('days', 30), [7, 30, 90], true)
            ? (int) $request->query('days', 30)
            : 30;

        $summary = $this->analytics->summary($days);
        $config = $this->capi->getConfig();

        $logs = Schema::hasTable('pixel_delivery_logs')
            ? PixelDeliveryLog::query()
                ->with(['lead:id,full_name,phone', 'project:id,title,code'])
                ->when($request->filled('event_name'), static fn ($q) => $q->where('event_name', (string) $request->query('event_name')))
                ->when($request->filled('status'), static fn ($q) => $q->where('delivery_status', (string) $request->query('status')))
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
            : collect();

        return view('admin.marketing.index', [
            'activeTab' => $activeTab,
            'days' => $days,
            'summary' => $summary,
            'config' => $config,
            'logs' => $logs,
            'filters' => $request->only(['event_name', 'status']),
        ]);
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ga4_measurement_id' => ['nullable', 'string', 'max:40', 'regex:/^(G-[A-Z0-9]+)?$/i'],
            'meta_pixel_id' => ['nullable', 'string', 'max:30', 'regex:/^(\d{8,20})?$/'],
            'gtm_container_id' => ['nullable', 'string', 'max:30', 'regex:/^(GTM-[A-Z0-9]+)?$/i'],
            'meta_capi_token' => ['nullable', 'string', 'max:500'],
            'capi_test_event_code' => ['nullable', 'string', 'max:60'],
            'capi_enabled' => ['nullable', 'boolean'],
            'first_party_enabled' => ['nullable', 'boolean'],
            'cookie_consent_enabled' => ['nullable', 'boolean'],
            'clear_capi_token' => ['nullable', 'boolean'],
        ]);

        $this->capi->saveConfig([
            'ga4_measurement_id' => $data['ga4_measurement_id'] ?? '',
            'meta_pixel_id' => $data['meta_pixel_id'] ?? '',
            'gtm_container_id' => $data['gtm_container_id'] ?? '',
            'meta_capi_token' => $data['meta_capi_token'] ?? '',
            'capi_test_event_code' => $data['capi_test_event_code'] ?? '',
            'capi_enabled' => $request->boolean('capi_enabled'),
            'first_party_enabled' => $request->boolean('first_party_enabled'),
            'cookie_consent_enabled' => $request->boolean('cookie_consent_enabled'),
            'clear_capi_token' => $request->boolean('clear_capi_token'),
        ]);

        $this->audit->record('marketing.config.updated');

        return redirect()
            ->route('admin.marketing.index', ['tab' => 'pixels'])
            ->with('success', 'تم حفظ إعدادات الـ Pixels و Meta Conversions API والتتبع الداخلي بنجاح.');
    }

    public function sendTestCapi(): RedirectResponse
    {
        $log = $this->capi->sendTestEvent();
        $this->audit->record('marketing.capi.test', $log);

        if (in_array($log->delivery_status, ['sent', 'test_mode'], true)) {
            return redirect()
                ->route('admin.marketing.index', ['tab' => 'logs'])
                ->with('success', 'تم إرسال حدث اختبار Meta CAPI بنجاح (HTTP ' . $log->http_status . ').');
        }

        return redirect()
            ->route('admin.marketing.index', ['tab' => 'logs'])
            ->withErrors(['capi' => 'فشل إرسال حدث الاختبار: ' . ($log->error_message ?: 'تحقق من Pixel ID و Access Token')]);
    }

    public function resetAnalytics(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $this->analytics->resetAll();
        $this->audit->record('marketing.analytics.reset');

        return redirect()
            ->route('admin.marketing.index', ['tab' => 'analytics'])
            ->with('success', 'تم تصفير بيانات تحليلات السلوك والزيارات السابقة بنجاح.');
    }
}
