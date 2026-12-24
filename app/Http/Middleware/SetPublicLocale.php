<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetPublicLocale
{
    public function handle(Request $request, Closure $next, string $locale = 'ar'): Response
    {
        $resolved = in_array($locale, ['ar', 'en'], true) ? $locale : 'ar';
        app()->setLocale($resolved);

        return $next($request);
    }
}
