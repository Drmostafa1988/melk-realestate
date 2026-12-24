<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class SlugHelper
{
    /**
     * Supports clean English slugs (melk-october-b2-31), Arabic Unicode slugs (شقق-بسعر-التكلفة),
     * or mixed slugs, without leading/trailing hyphens or unsafe characters.
     */
    public const REGEX = '/^[\p{Arabic}a-z0-9]+(?:-[\p{Arabic}a-z0-9]+)*$/u';

    /**
     * Generate a clean Arabic or English URL slug from the given text.
     */
    public static function slugify(?string $text): string
    {
        $value = trim((string) $text);
        if ($value === '') {
            return '';
        }

        // Strip Arabic diacritics (tashkeel) and tatweel
        $value = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $value);

        // Normalize lowercase for Latin letters
        $value = mb_strtolower($value, 'UTF-8');

        // Replace any non-Arabic / non-ASCII-alphanumeric character sequence with hyphen
        $value = (string) preg_replace('/[^\p{Arabic}a-z0-9]+/u', '-', $value);

        // Trim hyphens and cap length cleanly without cutting multibyte chars
        $value = trim($value, '-');
        if (mb_strlen($value, 'UTF-8') > 140) {
            $value = trim(mb_substr($value, 0, 140, 'UTF-8'), '-');
        }

        return $value;
    }

    /**
     * Generate a unique slug for an Eloquent model using primary (e.g. EN or manual)
     * with automatic fallback to secondary (e.g. AR title) and safe suffixing on collision.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function uniqueFor(
        string $modelClass,
        ?string $manualSlug,
        ?string $primaryTitle,
        ?string $fallbackTitle = null,
        string $defaultPrefix = 'item',
        ?int $ignoreId = null
    ): string {
        $base = self::slugify($manualSlug);
        if ($base === '') {
            $base = self::slugify($primaryTitle);
        }
        if ($base === '') {
            $base = self::slugify($fallbackTitle);
        }
        if ($base === '') {
            $base = $defaultPrefix.'-'.Str::lower(Str::random(5));
        }

        $candidate = $base;
        $counter = 2;

        while (self::exists($modelClass, $candidate, $ignoreId)) {
            $candidate = mb_substr($base, 0, 132, 'UTF-8').'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private static function exists(string $modelClass, string $slug, ?int $ignoreId): bool
    {
        $query = method_exists($modelClass, 'withTrashed')
            ? $modelClass::withTrashed()->where('slug', $slug)
            : $modelClass::query()->where('slug', $slug);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }
}
