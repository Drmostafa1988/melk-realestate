<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PixelDeliveryLog;
use App\Models\TrackingEvent;
use App\Models\TrackingSession;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class Phase3MarketingAnalyticsAndCapiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_public_tracker_records_page_views_scroll_milestones_and_section_reach_while_ignoring_bots(): void
    {
        $headers = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/125.0'];

        $this->withHeaders($headers)->postJson('/t/event', [
            'visitor_id' => 'v_test_visitor_1',
            'session_id' => 's_test_session_1',
            'event_name' => 'page_view',
            'page_path' => '/',
            'locale' => 'ar',
            'device_type' => 'mobile',
            'utm_source' => 'facebook',
            'utm_campaign' => 'october_launch',
        ])->assertNoContent();

        $this->withHeaders($headers)->postJson('/t/event', [
            'visitor_id' => 'v_test_visitor_1',
            'session_id' => 's_test_session_1',
            'event_name' => 'scroll_milestone',
            'page_path' => '/',
            'target_label' => '75%',
            'scroll_depth' => 75,
        ])->assertNoContent();

        $this->withHeaders($headers)->postJson('/t/event', [
            'visitor_id' => 'v_test_visitor_1',
            'session_id' => 's_test_session_1',
            'event_name' => 'section_view',
            'page_path' => '/',
            'target_label' => 'transparency',
        ])->assertNoContent();

        // Bot traffic must be silently ignored (zero DB rows created)
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->postJson('/t/event', [
            'visitor_id' => 'v_bot_999',
            'session_id' => 's_bot_999',
            'event_name' => 'page_view',
        ])->assertNoContent();

        $this->assertSame(1, TrackingSession::query()->count());
        $session = TrackingSession::query()->firstOrFail();
        $this->assertSame(75, $session->max_scroll_depth);
        $this->assertSame('facebook', $session->utm_source);
        $this->assertSame(3, TrackingEvent::query()->count());

        // Unknown event name must be rejected by strict allowlist
        $this->withHeaders($headers)->postJson('/t/event', [
            'visitor_id' => 'v_test_visitor_1',
            'session_id' => 's_test_session_1',
            'event_name' => 'evil_injected_event',
        ])->assertUnprocessable();
    }

    public function test_marketing_dashboard_rbac_capi_encryption_and_lead_capi_dispatch(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        ]);

        $agent = User::factory()->create(['is_active' => true]);
        $agent->assignRole('sales_agent');
        $this->actingAs($agent)->get('/admin/marketing')->assertForbidden();

        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('super_admin');

        // Save encrypted Meta CAPI configuration from dashboard (zero .env edits)
        $this->actingAs($admin)->put('/admin/marketing/config', [
            'meta_pixel_id' => '123456789012345',
            'ga4_measurement_id' => 'G-MELK2026',
            'meta_capi_token' => 'EAA_SUPER_SECRET_TOKEN_XYZ',
            'capi_test_event_code' => 'TEST999',
            'capi_enabled' => '1',
            'first_party_enabled' => '1',
            'cookie_consent_enabled' => '1',
        ])->assertRedirect('/admin/marketing?tab=pixels');

        // Verify token is encrypted in site_settings (never stored in plaintext)
        $rawRow = \App\Models\SiteSetting::query()->where('key', 'tracking')->firstOrFail();
        $this->assertStringNotContainsString('EAA_SUPER_SECRET_TOKEN_XYZ', json_encode($rawRow->value));

        // Submitting a lead automatically dispatches Meta CAPI Lead event with hashed PII & deduplication event_id
        $this->postJson('/leads', [
            'full_name' => 'أحمد ماركتنج',
            'phone' => '01055667788',
            'email' => 'capi.lead@example.com',
            'source_page' => 'hero',
            'pixel_event_id' => 'melk_lead_dedup_001',
        ])->assertCreated();

        $log = PixelDeliveryLog::query()->where('event_id', 'melk_lead_dedup_001')->firstOrFail();
        $this->assertSame('Lead', $log->event_name);
        $this->assertSame('test_mode', $log->delivery_status);
        $this->assertSame(200, $log->http_status);

        // Verify marketing dashboard & logs tabs render cleanly
        $this->actingAs($admin)->get('/admin/marketing?tab=analytics')->assertOk()->assertSee('قمع التحويل المباشر');
        $this->actingAs($admin)->get('/admin/marketing?tab=logs')->assertOk()->assertSee('melk_lead_dedup_001');

        // Only super_admin can reset analytics
        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('sales_manager');
        $this->actingAs($manager)->delete('/admin/marketing/reset')->assertForbidden();
        $this->actingAs($admin)->delete('/admin/marketing/reset')->assertRedirect('/admin/marketing?tab=analytics');
    }
}
