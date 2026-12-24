<?php

use App\Http\Middleware\EnsureMemberIsActive;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ForceAdminArabicLocale;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SeoRedirectMiddleware;
use App\Http\Middleware\SetPortalLocale;
use App\Http\Middleware\SetPublicLocale;
use Illuminate\Http\Request;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(SeoRedirectMiddleware::class);

        $middleware->web(append: [
            SecurityHeadersMiddleware::class,
        ]);

        $middleware->alias([
            'localize' => LaravelLocalizationRoutes::class,
            'localizationRedirect' => LaravelLocalizationRedirectFilter::class,
            'localeSessionRedirect' => LocaleSessionRedirect::class,
            'localeViewPath' => LaravelLocalizationViewPath::class,
            'public.locale' => SetPublicLocale::class,
            'portal.locale' => SetPortalLocale::class,
            'admin.ar' => ForceAdminArabicLocale::class,
            'active.user' => EnsureUserIsActive::class,
            'active.member' => EnsureMemberIsActive::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(static function (Request $request): string {
            return $request->is('portal') || $request->is('portal/*')
                ? '/portal/login'
                : '/admin/login';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
