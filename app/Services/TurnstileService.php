<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;

final class TurnstileService
{
    public function __construct(
        private readonly SettingsService $settings
    ) {}

    public function isEnabled(): bool
    {
        $siteKey = trim((string) $this->settings->get('tracking.turnstile_site_key', ''));
        $secretKey = trim((string) $this->settings->get('tracking.turnstile_secret_key', ''));

        return $siteKey !== '' && $secretKey !== '';
    }

    public function siteKey(): string
    {
        return trim((string) $this->settings->get('tracking.turnstile_site_key', ''));
    }

    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        if ($token === null || trim($token) === '') {
            return false;
        }

        $secretKey = trim((string) $this->settings->get('tracking.turnstile_secret_key', ''));

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secretKey,
                    'response' => trim($token),
                    'remoteip' => $ip,
                ]);

            return $response->successful() && (bool) $response->json('success', false);
        } catch (\Throwable) {
            // Fail closed on verification failure when Turnstile is actively configured
            return false;
        }
    }
}
