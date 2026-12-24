<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\SeoRedirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class SeoRedirectMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Only apply SEO canonicalization & redirects to public GET/HEAD non-AJAX requests
        if (! in_array($request->getMethod(), ['GET', 'HEAD'], true) || $request->expectsJson() || $request->ajax()) {
            return $next($request);
        }

        $rawRequestUri = (string) $request->server('REQUEST_URI', '/');
        $pathOnly = (string) (parse_url($rawRequestUri, PHP_URL_PATH) ?: '/');
        $queryString = (string) (parse_url($rawRequestUri, PHP_URL_QUERY) ?: '');

        // Never interfere with Admin Dashboard, health endpoint, or asset paths
        if (
            $pathOnly === '/admin'
            || str_starts_with($pathOnly, '/admin/')
            || $pathOnly === '/up'
            || str_starts_with($pathOnly, '/build/')
            || str_starts_with($pathOnly, '/storage/')
        ) {
            return $next($request);
        }

        // 1) Single-hop URL canonicalization: strip www. (trusted host only), strip /index.php, strip trailing slash (except root)
        $host = $request->getHost();
        $canonicalHost = $host;
        $needsCanonicalRedirect = false;

        if (str_starts_with(strtolower($host), 'www.')) {
            $strippedHost = substr($host, 4);
            $trustedAppHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
            $trustedAppHost = str_starts_with($trustedAppHost, 'www.') ? substr($trustedAppHost, 4) : $trustedAppHost;
            if ($trustedAppHost !== '' && strtolower($strippedHost) === $trustedAppHost) {
                $canonicalHost = $strippedHost;
                $needsCanonicalRedirect = true;
            }
        }

        $cleanPath = $pathOnly;
        if (str_starts_with($cleanPath, '/index.php')) {
            $cleanPath = substr($cleanPath, strlen('/index.php')) ?: '/';
            $needsCanonicalRedirect = true;
        }

        if ($cleanPath !== '/' && str_ends_with($cleanPath, '/')) {
            $cleanPath = rtrim($cleanPath, '/') ?: '/';
            $needsCanonicalRedirect = true;
        }

        if ($needsCanonicalRedirect) {
            $port = $request->getPort();
            $isDefaultPort = ($request->isSecure() && $port === 443) || (! $request->isSecure() && $port === 80);
            $hostWithPort = $isDefaultPort ? $canonicalHost : $canonicalHost.':'.$port;
            $target = $request->getScheme().'://'.$hostWithPort.$cleanPath.($queryString !== '' ? '?'.$queryString : '');

            return redirect()->away($target, 301);
        }

        // 2) Check cached active SEO Redirect rules (0 DB queries on cache hit!)
        $normalized = SeoRedirect::normalizeUrl($cleanPath);
        $activeMap = SeoRedirect::activeMap();

        if (! isset($activeMap[$normalized])) {
            return $next($request);
        }

        $rule = $activeMap[$normalized];
        $status = (int) $rule['redirect_type'];

        // Lightweight hit counter update (non-blocking)
        try {
            DB::table('seo_redirects')->where('id', $rule['id'])->increment('hits_count');
        } catch (\Throwable) {
            // Never break visitor navigation on hit count error
        }

        if (in_array($status, [410, 451], true)) {
            abort($status);
        }

        $destination = trim((string) ($rule['destination_url'] ?? ''));
        if ($destination === '' || ! SeoRedirect::isSafeDestination($destination)) {
            return $next($request);
        }

        if ($queryString !== '' && ! str_contains($destination, '?')) {
            $destination .= '?'.$queryString;
        }

        $redirectCode = in_array($status, [301, 302, 307], true) ? $status : 301;

        return str_starts_with($destination, 'http://') || str_starts_with($destination, 'https://')
            ? redirect()->away($destination, $redirectCode)
            : redirect($destination, $redirectCode);
    }
}
