<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

final class DynamicMailConfigService
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /** @return array<string, mixed> */
    public function getConfig(): array
    {
        $stored = (array) $this->settings->get('mail', []);

        return array_replace($this->defaults(), $stored);
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        $contactEmail = (string) $this->settings->get('contact.email', 'info@melkrealestate.eg');

        return [
            'master_enabled' => true,
            'driver' => 'log', // smtp | log | sendmail | resend | postmark
            'host' => '',
            'port' => 587,
            'encryption' => 'tls', // tls | ssl | none
            'username' => '',
            'password_encrypted' => '',
            'api_key_encrypted' => '',
            'from_name' => 'مِلك — Melk Real Estate',
            'from_address' => $contactEmail !== '' ? $contactEmail : 'noreply@melkrealestate.eg',
            'reply_to_address' => $contactEmail,
            'admin_recipients' => [$contactEmail !== '' ? $contactEmail : 'admin@melkrealestate.eg'],
            'cc_recipients' => [],
            'notify_assigned_agent' => true,
            'timeout' => 15,
        ];
    }

    /**
     * Save mail configuration dynamically to site_settings (zero .env edits required).
     *
     * @param  array<string, mixed>  $input
     */
    public function saveConfig(array $input): void
    {
        $existing = $this->getConfig();

        $passwordEncrypted = (string) ($existing['password_encrypted'] ?? '');
        if (! empty($input['clear_password'])) {
            $passwordEncrypted = '';
        } elseif (isset($input['password']) && is_string($input['password']) && $input['password'] !== '') {
            $passwordEncrypted = Crypt::encryptString($input['password']);
        }

        $apiKeyEncrypted = (string) ($existing['api_key_encrypted'] ?? '');
        if (! empty($input['clear_api_key'])) {
            $apiKeyEncrypted = '';
        } elseif (isset($input['api_key']) && is_string($input['api_key']) && $input['api_key'] !== '') {
            $apiKeyEncrypted = Crypt::encryptString(trim($input['api_key']));
        }

        $driver = in_array((string) ($input['driver'] ?? 'log'), ['smtp', 'log', 'sendmail', 'resend', 'postmark'], true)
            ? (string) $input['driver']
            : 'log';

        $encryption = in_array((string) ($input['encryption'] ?? 'tls'), ['tls', 'ssl', 'none'], true)
            ? (string) $input['encryption']
            : 'tls';

        $fromName = trim((string) ($input['from_name'] ?? ''));
        if ($fromName === '' || mb_strtolower($fromName) === 'laravel') {
            $fromName = 'مِلك — Melk Real Estate';
        }

        $payload = [
            'master_enabled' => (bool) ($input['master_enabled'] ?? false),
            'driver' => $driver,
            'host' => trim((string) ($input['host'] ?? '')),
            'port' => max(1, min(65535, (int) ($input['port'] ?? 587))),
            'encryption' => $encryption,
            'username' => trim((string) ($input['username'] ?? '')),
            'password_encrypted' => $passwordEncrypted,
            'api_key_encrypted' => $apiKeyEncrypted,
            'from_name' => $this->stripCrlf($fromName),
            'from_address' => $this->stripCrlf(mb_strtolower(trim((string) ($input['from_address'] ?? '')))),
            'reply_to_address' => $this->stripCrlf(mb_strtolower(trim((string) ($input['reply_to_address'] ?? '')))),
            'admin_recipients' => $this->parseEmailList($input['admin_recipients'] ?? []),
            'cc_recipients' => $this->parseEmailList($input['cc_recipients'] ?? []),
            'notify_assigned_agent' => (bool) ($input['notify_assigned_agent'] ?? true),
            'timeout' => max(5, min(60, (int) ($input['timeout'] ?? 15))),
        ];

        $this->settings->put('mail', 'mail', $payload);
    }

    public function hasPassword(): bool
    {
        return trim((string) ($this->getConfig()['password_encrypted'] ?? '')) !== '';
    }

    public function hasApiKey(): bool
    {
        return trim((string) ($this->getConfig()['api_key_encrypted'] ?? '')) !== '';
    }

    public function decryptedPassword(): string
    {
        $enc = trim((string) ($this->getConfig()['password_encrypted'] ?? ''));
        if ($enc === '') {
            return '';
        }

        try {
            return Crypt::decryptString($enc);
        } catch (DecryptException) {
            return '';
        }
    }

    public function decryptedApiKey(): string
    {
        $enc = trim((string) ($this->getConfig()['api_key_encrypted'] ?? ''));
        if ($enc === '') {
            return '';
        }

        try {
            return Crypt::decryptString($enc);
        } catch (DecryptException) {
            return '';
        }
    }

    /**
     * Apply dynamic mail settings at runtime right before dispatching an email.
     * Returns the effective mailer name to use.
     */
    public function applyRuntimeConfig(): string
    {
        $cfg = $this->getConfig();
        $driver = (string) ($cfg['driver'] ?? 'log');

        // Keep Laravel's array mailer intact during automated PHPUnit Mail::fake() / array testing
        if (app()->runningUnitTests() && config('mail.default') === 'array') {
            $this->applyFromHeaders($cfg);

            return 'array';
        }

        $this->applyFromHeaders($cfg);

        if ($driver === 'smtp') {
            $host = trim((string) ($cfg['host'] ?? ''));
            if ($host === '') {
                // Safe fallback to log if SMTP driver selected without host yet
                config()->set('mail.default', 'log');
                Mail::purge('log');

                return 'log';
            }

            $encryption = (string) ($cfg['encryption'] ?? 'tls');
            $scheme = match ($encryption) {
                'ssl' => 'smtps',
                'tls' => 'smtp',
                default => null,
            };

            config()->set('mail.default', 'smtp');
            config()->set('mail.mailers.smtp', [
                'transport' => 'smtp',
                'scheme' => $scheme,
                'url' => null,
                'host' => $host,
                'port' => (int) ($cfg['port'] ?? 587),
                'encryption' => $encryption === 'none' ? null : $encryption,
                'username' => (string) ($cfg['username'] ?? ''),
                'password' => $this->decryptedPassword(),
                'timeout' => (int) ($cfg['timeout'] ?? 15),
                'local_domain' => parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST) ?: 'localhost',
            ]);

            Mail::purge('smtp');

            return 'smtp';
        }

        if ($driver === 'resend') {
            config()->set('services.resend.key', $this->decryptedApiKey());
            config()->set('mail.default', 'resend');
            Mail::purge('resend');

            return 'resend';
        }

        if ($driver === 'postmark') {
            config()->set('services.postmark.token', $this->decryptedApiKey());
            config()->set('mail.default', 'postmark');
            Mail::purge('postmark');

            return 'postmark';
        }

        if ($driver === 'sendmail') {
            config()->set('mail.default', 'sendmail');
            Mail::purge('sendmail');

            return 'sendmail';
        }

        config()->set('mail.default', 'log');
        Mail::purge('log');

        return 'log';
    }

    /** @return array<string, array<string, mixed>> */
    public function presets(): array
    {
        return [
            'hostinger' => [
                'label' => 'Hostinger / استضافة رسمية',
                'driver' => 'smtp',
                'host' => 'smtp.hostinger.com',
                'port' => 465,
                'encryption' => 'ssl',
                'hint' => 'مثالي لإيميل الدومين الرسمي (مثل info@melkrealestate.eg) على Hostinger.',
            ],
            'zoho' => [
                'label' => 'Zoho Mail',
                'driver' => 'smtp',
                'host' => 'smtp.zoho.com',
                'port' => 587,
                'encryption' => 'tls',
                'hint' => 'استخدم App Password من إعدادات الأمان في Zoho Mail.',
            ],
            'gmail' => [
                'label' => 'Gmail / Google Workspace',
                'driver' => 'smtp',
                'host' => 'smtp.gmail.com',
                'port' => 587,
                'encryption' => 'tls',
                'hint' => 'يتطلب تفعيل 2FA وإنشاء App Password من حساب Google.',
            ],
            'office365' => [
                'label' => 'Microsoft 365 / Outlook',
                'driver' => 'smtp',
                'host' => 'smtp.office365.com',
                'port' => 587,
                'encryption' => 'tls',
                'hint' => 'تأكد من تفعيل Authenticated SMTP للبريد من لوحة Microsoft 365.',
            ],
            'cpanel' => [
                'label' => 'cPanel / سيرفر خاص (VPS)',
                'driver' => 'smtp',
                'host' => 'mail.melkrealestate.eg',
                'port' => 465,
                'encryption' => 'ssl',
                'hint' => 'استبدل الدومين بـ mail.yourdomain.com مع بيانات حساب البريد.',
            ],
            'log' => [
                'label' => 'وضع التجربة المحلي (Log Mode)',
                'driver' => 'log',
                'host' => '',
                'port' => 587,
                'encryption' => 'tls',
                'hint' => 'لا يرسل إيميلات فعلية للإنترنت؛ يحفظ الإرسال في سجل النظام للتجربة الآمنة.',
            ],
        ];
    }

    /**
     * @param  string|array<int, string>  $raw
     * @return array<int, string>
     */
    public function parseEmailList(string|array $raw): array
    {
        $items = is_array($raw)
            ? $raw
            : (preg_split('/[\s,;،]+/u', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        $clean = [];
        foreach ($items as $item) {
            $email = $this->stripCrlf(mb_strtolower(trim((string) $item)));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                $clean[$email] = $email;
            }
        }

        return array_values($clean);
    }

    /** @param array<string, mixed> $cfg */
    private function applyFromHeaders(array $cfg): void
    {
        $fromAddress = trim((string) ($cfg['from_address'] ?? ''));
        if ($fromAddress === '' || filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false) {
            $fromAddress = 'noreply@melkrealestate.eg';
        }

        $fromName = trim((string) ($cfg['from_name'] ?? ''));
        if ($fromName === '' || mb_strtolower($fromName) === 'laravel') {
            $fromName = 'مِلك — Melk Real Estate';
        }

        config()->set('mail.from.address', $fromAddress);
        config()->set('mail.from.name', $fromName);
    }

    private function stripCrlf(string $value): string
    {
        return str_replace(["\r", "\n", "\0"], '', $value);
    }
}
