<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Route;

final class LocalizedUrl
{
    public static function route(string $name, mixed $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $baseName = str_starts_with($name, 'en.') ? substr($name, 3) : $name;

        if ($locale === 'en' && Route::has('en.'.$baseName)) {
            return route('en.'.$baseName, $parameters);
        }

        return route($baseName, $parameters);
    }

    public static function forLocale(string $targetLocale, ?string $path = null): string
    {
        $rawPath = $path ?? '/'.ltrim(request()->path(), '/');
        $cleanPath = preg_replace('#^/(ar|en)(/|$)#', '/', $rawPath) ?: '/';
        $cleanPath = '/'.ltrim($cleanPath, '/');

        $query = $path === null ? request()->getQueryString() : null;
        $suffix = $query ? '?'.$query : '';

        if ($targetLocale === 'en') {
            $enPath = $cleanPath === '/' ? '/en' : '/en'.$cleanPath;

            return url($enPath).$suffix;
        }

        return url($cleanPath).$suffix;
    }
}
