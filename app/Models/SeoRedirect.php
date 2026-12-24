<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoRedirect extends Model
{
    public const CACHE_KEY = 'melk.seo_redirects.active_map';

    /** @var array<int, string> */
    public const TYPES = ['301', '302', '307', '410', '451'];

    protected $fillable = [
        'source_url',
        'source_url_normalized',
        'destination_url',
        'redirect_type',
        'is_active',
        'hits_count',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'hits_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $redirect): void {
            $redirect->source_url_normalized = self::normalizeUrl($redirect->source_url);
            if ($redirect->destination_url !== null) {
                $redirect->destination_url = trim($redirect->destination_url) ?: null;
            }
        });

        static::saved(static fn () => self::flushCache());
        static::deleted(static fn () => self::flushCache());
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Normalize a URL or path to a consistent lowercase path without trailing slash (except root "/").
     */
    public static function normalizeUrl(?string $url): string
    {
        $raw = trim((string) $url);
        if ($raw === '') {
            return '/';
        }

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            $path = (string) (parse_url($raw, PHP_URL_PATH) ?: '/');
        } else {
            $path = (string) (parse_url($raw, PHP_URL_PATH) ?: $raw);
        }

        // Decode percent-encoded UTF-8 slugs so Arabic paths match consistently
        $decoded = rawurldecode($path);
        $decoded = str_replace('\\', '/', $decoded);
        $decoded = (string) preg_replace('#/+#', '/', $decoded);
        $trimmed = '/'.trim($decoded, '/');

        return $trimmed === '/' ? '/' : mb_strtolower($trimmed, 'UTF-8');
    }

    /**
     * Validate that a destination URL is either a safe relative path or an http(s) URL (no javascript:/data:/protocol-relative).
     */
    public static function isSafeDestination(?string $url): bool
    {
        if ($url === null || trim($url) === '') {
            return true;
        }

        $trimmed = trim($url);
        if (str_contains($trimmed, '\\') || str_starts_with($trimmed, '//')) {
            return false;
        }

        if (str_starts_with($trimmed, '/')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        $host = (string) parse_url($trimmed, PHP_URL_HOST);

        return in_array($scheme, ['http', 'https'], true) && $host !== '';
    }

    /**
     * Detect self-redirect or multi-hop redirect cycles (up to 20 hops).
     */
    public static function wouldCreateLoop(string $sourceNormalized, ?string $destinationUrl, ?int $ignoreId = null): bool
    {
        if ($destinationUrl === null || trim($destinationUrl) === '') {
            return false;
        }

        // Only trace internal destinations (relative or same-host)
        $trimmedDest = trim($destinationUrl);
        if (str_starts_with($trimmedDest, 'http://') || str_starts_with($trimmedDest, 'https://')) {
            $destHost = strtolower((string) parse_url($trimmedDest, PHP_URL_HOST));
            $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
            if ($appHost !== '' && $destHost !== $appHost) {
                return false;
            }
        }

        $destNormalized = self::normalizeUrl($trimmedDest);
        if ($destNormalized === $sourceNormalized) {
            return true;
        }

        $visited = [$sourceNormalized => true];
        $current = $destNormalized;
        $hops = 0;

        while ($hops < 20) {
            if (isset($visited[$current])) {
                return true;
            }
            $visited[$current] = true;

            $next = self::query()
                ->where('source_url_normalized', $current)
                ->where('is_active', true)
                ->when($ignoreId !== null, static fn ($q) => $q->where('id', '!=', $ignoreId))
                ->first(['destination_url', 'redirect_type']);

            if (! $next || ! $next->destination_url || in_array($next->redirect_type, ['410', '451'], true)) {
                return false;
            }

            $current = self::normalizeUrl($next->destination_url);
            $hops++;
        }

        return true;
    }

    /**
     * Cached lookup map keyed by source_url_normalized for zero-DB-query public requests.
     *
     * @return array<string, array{id: int, destination_url: ?string, redirect_type: string}>
     */
    public static function activeMap(): array
    {
        if (! Schema::hasTable('seo_redirects')) {
            return [];
        }

        /** @var array<string, array{id: int, destination_url: ?string, redirect_type: string}> */
        return Cache::remember(self::CACHE_KEY, 3600, static function (): array {
            return self::query()
                ->where('is_active', true)
                ->get(['id', 'source_url_normalized', 'destination_url', 'redirect_type'])
                ->mapWithKeys(static fn (self $r): array => [
                    $r->source_url_normalized => [
                        'id' => $r->id,
                        'destination_url' => $r->destination_url,
                        'redirect_type' => $r->redirect_type,
                    ],
                ])
                ->all();
        });
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            '301' => '301 — تحويل دائم (ينقل قوة SEO)',
            '302' => '302 — تحويل مؤقت',
            '307' => '307 — تحويل مؤقت (حفظ طريقة الطلب)',
            '410' => '410 — صفحة محذوفة نهائياً (Gone)',
            '451' => '451 — محجوبة لأسباب قانونية',
            default => $type,
        };
    }
}
