<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class SetPortalLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $sessionLocale = $request->session()->get('portal_locale');
        $memberLocale = Auth::guard('member')->user()?->preferred_locale;
        $locale = in_array($sessionLocale, ['ar', 'en'], true)
            ? $sessionLocale
            : (in_array($memberLocale, ['ar', 'en'], true) ? $memberLocale : 'ar');

        App::setLocale($locale);

        return $next($request);
    }
}
