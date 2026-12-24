<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Lead;
use App\Models\PixelDeliveryLog;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

final class MetaCapiService
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /** @return array<string, mixed> */
    public function getConfig(): array
    {
        $tracking = (array) $this->settings->get('tracking', []);

        return [
            'ga4_measurement_id' => (string) ($tracking['ga4_measurement_id'] ?? ''),
            'meta_pixel_id' => (string) ($tracking['meta_pixel_id'] ?? ''),
            'gtm_container_id' => (string) ($tracking['gtm_container_id'] ?? ''),
            'cookie_consent_enabled' => (bool) ($tracking['cookie_consent_enabled'] ?? true),
            'capi_enabled' => (bool) ($tracking['capi_enabled'] ?? false),
            'capi_test_event_code' => (string) ($tracking['capi_test_event_code'] ?? ''),
            'has_capi_token' => ! empty($tracking['meta_capi_token_encrypted']),
            'first_party_enabled' => (bool) ($tracking['first_party_enabled'] ?? true),
        ];
    }

    /** @param array<string, mixed> $input */
    public function saveConfig(array $input): void
    {
        $existing = (array) $this->settings->get('tracking', []);
        $tokenEncrypted = (string) ($existing['meta_capi_token_encrypted'] ?? '');

        if (! empty($input['clear_capi_token'])) {
            $tokenEncrypted = '';
        } elseif (! empty($input['meta_capi_token']) && is_string($input['meta_capi_token'])) {
            $tokenEncrypted = Crypt::encryptString(trim($input['meta_capi_token']));
        }

        $merged = array_merge($existing, [
            'ga4_measurement_id' => strtoupper(trim((string) ($input['ga4_measurement_id'] ?? ($existing['ga4_measurement_id'] ?? '')))),
            'meta_pixel_id' => trim((string) ($input['meta_pixel_id'] ?? ($existing['meta_pixel_id'] ?? ''))),
            'gtm_container_id' => strtoupper(trim((string) ($input['gtm_container_id'] ?? ($existing['gtm_container_id'] ?? '')))),
            'cookie_consent_enabled' => (bool) ($input['cookie_consent_enabled'] ?? ($existing['cookie_consent_enabled'] ?? true)),
            'capi_enabled' => (bool) ($input['capi_enabled'] ?? false),
            'capi_test_event_code' => trim((string) ($input['capi_test_event_code'] ?? '')),
            'meta_capi_token_encrypted' => $tokenEncrypted,
            'first_party_enabled' => (bool) ($input['first_party_enabled'] ?? true),
        ]);

        $this->settings->put('tracking', 'tracking', $merged);
    }

    public function sendLeadEvent(Lead $lead, string $eventName = 'Lead', ?string $eventId = null): ?PixelDeliveryLog
    {
        if (! Schema::hasTable('pixel_delivery_logs')) {
            return null;
        }

        $cfg = $this->getConfig();
        $pixelId = trim((string) $cfg['meta_pixel_id']);
        $safeEventId = $eventId && trim($eventId) !== '' ? mb_substr(trim($eventId), 0, 75) : 'melk_'.strtolower($eventName).'_'.$lead->id.'_'.Str::random(8);

        if (! $cfg['capi_enabled'] || $pixelId === '') {
            return null;
        }

        $accessToken = $this->decryptedToken();
        if ($accessToken === '') {
            return PixelDeliveryLog::query()->create([
                'lead_id' => $lead->id,
                'project_id' => $lead->project_id,
                'pixel_id' => $pixelId,
                'event_name' => $eventName,
                'event_id' => $safeEventId,
                'channel' => 'capi',
                'delivery_status' => 'skipped',
                'error_message' => 'Meta CAPI Access Token غير مُعد في لوحة التتبع.',
                'payload_summary' => ['source_page' => $lead->source_page, 'locale' => $lead->locale],
            ]);
        }

        $userData = array_filter([
            'ph' => $lead->phone_normalized ? [hash('sha256', $lead->phone_normalized)] : null,
            'em' => $lead->email ? [hash('sha256', mb_strtolower(trim($lead->email)))] : null,
            'client_ip_address' => $lead->ip_address ?: null,
        ]);

        $eventPayload = [
            'event_name' => $eventName,
            'event_time' => now()->timestamp,
            'event_id' => $safeEventId,
            'action_source' => 'website',
            'event_source_url' => $lead->referrer_url ?: url('/'),
            'user_data' => $userData,
            'custom_data' => array_filter([
                'content_name' => $lead->project?->getTranslation('title', 'en') ?? 'MELK Real Estate Lead',
                'lead_source' => $lead->source_page,
                'currency' => 'EGP',
                'value' => $lead->calculator_budget_egp ?: null,
            ]),
        ];

        return $this->dispatchToGraphApi($pixelId, $accessToken, $eventPayload, $cfg['capi_test_event_code'], $lead->id, $lead->project_id);
    }

    public function sendTestEvent(): PixelDeliveryLog
    {
        $cfg = $this->getConfig();
        $pixelId = trim((string) $cfg['meta_pixel_id']);
        $accessToken = $this->decryptedToken();
        $eventId = 'melk_test_'.Str::random(10);

        if ($pixelId === '' || $accessToken === '') {
            return PixelDeliveryLog::query()->create([
                'pixel_id' => $pixelId ?: 'unconfigured',
                'event_name' => 'TestEvent',
                'event_id' => $eventId,
                'channel' => 'capi',
                'delivery_status' => 'failed',
                'error_message' => 'يرجى إدخال Meta Pixel ID و Access Token أولاً قبل إرسال حدث اختبار.',
            ]);
        }

        $eventPayload = [
            'event_name' => 'Lead',
            'event_time' => now()->timestamp,
            'event_id' => $eventId,
            'action_source' => 'website',
            'event_source_url' => url('/'),
            'user_data' => [
                'em' => [hash('sha256', 'test@melkrealestate.eg')],
            ],
            'custom_data' => [
                'content_name' => 'MELK CAPI Health Check',
                'currency' => 'EGP',
            ],
        ];

        return $this->dispatchToGraphApi($pixelId, $accessToken, $eventPayload, $cfg['capi_test_event_code'], null, null);
    }

    /** @param array<string, mixed> $eventPayload */
    private function dispatchToGraphApi(
        string $pixelId,
        string $accessToken,
        array $eventPayload,
        string $testCode,
        ?int $leadId,
        ?int $projectId,
    ): PixelDeliveryLog {
        $body = ['data' => [$eventPayload]];
        if ($testCode !== '') {
            $body['test_event_code'] = $testCode;
        }

        $summary = [
            'event_source_url' => $eventPayload['event_source_url'] ?? null,
            'has_hashed_phone' => ! empty($eventPayload['user_data']['ph']),
            'has_hashed_email' => ! empty($eventPayload['user_data']['em']),
            'test_mode' => $testCode !== '',
        ];

        try {
            $response = Http::timeout(4)
                ->acceptJson()
                ->post("https://graph.facebook.com/v21.0/{$pixelId}/events?access_token=".urlencode($accessToken), $body);

            if ($response->successful()) {
                return PixelDeliveryLog::query()->create([
                    'lead_id' => $leadId,
                    'project_id' => $projectId,
                    'pixel_id' => $pixelId,
                    'event_name' => (string) $eventPayload['event_name'],
                    'event_id' => (string) $eventPayload['event_id'],
                    'channel' => 'capi',
                    'delivery_status' => $testCode !== '' ? 'test_mode' : 'sent',
                    'http_status' => $response->status(),
                    'attempt_count' => 1,
                    'payload_summary' => $summary,
                    'sent_at' => now(),
                ]);
            }

            $err = (string) ($response->json('error.message') ?? mb_substr($response->body(), 0, 280));

            return PixelDeliveryLog::query()->create([
                'lead_id' => $leadId,
                'project_id' => $projectId,
                'pixel_id' => $pixelId,
                'event_name' => (string) $eventPayload['event_name'],
                'event_id' => (string) $eventPayload['event_id'],
                'channel' => 'capi',
                'delivery_status' => 'failed',
                'http_status' => $response->status(),
                'attempt_count' => 1,
                'error_message' => $err,
                'payload_summary' => $summary,
            ]);
        } catch (Throwable $e) {
            return PixelDeliveryLog::query()->create([
                'lead_id' => $leadId,
                'project_id' => $projectId,
                'pixel_id' => $pixelId,
                'event_name' => (string) $eventPayload['event_name'],
                'event_id' => (string) $eventPayload['event_id'],
                'channel' => 'capi',
                'delivery_status' => 'failed',
                'attempt_count' => 1,
                'error_message' => mb_substr($e->getMessage(), 0, 300),
                'payload_summary' => $summary,
            ]);
        }
    }

    private function decryptedToken(): string
    {
        $enc = (string) $this->settings->get('tracking.meta_capi_token_encrypted', '');
        if ($enc === '') {
            return '';
        }

        try {
            return Crypt::decryptString($enc);
        } catch (DecryptException) {
            return '';
        }
    }
}
