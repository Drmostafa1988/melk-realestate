<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\BlogPost;
use App\Models\Lead;
use App\Models\Project;
use App\Models\User;
use App\Policies\BlogPostPolicy;
use App\Policies\LeadPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\UserPolicy;
use App\Services\AdminNotificationService;
use App\Services\CalculatorService;
use App\Services\DynamicMailConfigService;
use App\Services\EmailTemplateService;
use App\Services\HtmlSanitizerService;
use App\Services\MarketingAnalyticsService;
use App\Services\MelkMailerService;
use App\Services\MetaCapiService;
use App\Services\PageContentService;
use App\Services\SettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
        $this->app->singleton(PageContentService::class);
        $this->app->singleton(CalculatorService::class);
        $this->app->singleton(HtmlSanitizerService::class);
        $this->app->singleton(DynamicMailConfigService::class);
        $this->app->singleton(EmailTemplateService::class);
        $this->app->singleton(AdminNotificationService::class);
        $this->app->singleton(MelkMailerService::class);
        $this->app->singleton(MetaCapiService::class);
        $this->app->singleton(MarketingAnalyticsService::class);
    }

    public function boot(): void
    {
        Gate::policy(Lead::class, LeadPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(BlogPost::class, BlogPostPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        View::composer('public.*', function ($view): void {
            $view->with('cms', app(PageContentService::class));
        });

        RateLimiter::for('leads', static function (Request $request): array {
            $isEn = ($request->input('locale') ?: app()->getLocale()) === 'en';
            $rawPhone = (string) $request->input('phone', '');
            $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
            $latin = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
            $digits = preg_replace('/\D+/', '', str_replace($arabic, $latin, $rawPhone)) ?? '';
            if (str_starts_with($digits, '0020')) {
                $digits = substr($digits, 2);
            } elseif (str_starts_with($digits, '01') && strlen($digits) === 11) {
                $digits = '2'.$digits;
            }

            $limits = [
                Limit::perMinute(6)->by('lead-ip:'.(string) $request->ip()),
            ];

            if (strlen($digits) >= 8) {
                $limits[] = Limit::perMinutes(15, 3)
                    ->by('lead-phone:'.$digits)
                    ->response(static function () use ($isEn) {
                        return response()->json([
                            'message' => $isEn
                                ? 'Your details are already registered with MELK! Our advisors will contact you shortly, or you can message us directly on WhatsApp.'
                                : 'تم تسجيل بياناتك بالفعل لدينا! سيتواصل معك فريق مِلك قريباً، كما يمكنك مراسلتنا مباشرة عبر واتساب.',
                        ], 429);
                    });
            }

            return $limits;
        });

        RateLimiter::for('brochure', static function (Request $request): Limit {
            return Limit::perMinute(20)->by((string) $request->ip());
        });

        RateLimiter::for('admin-login', static function (Request $request): Limit {
            $email = mb_strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(5)->by($email.'|'.(string) $request->ip());
        });

        RateLimiter::for('portal-login', static function (Request $request): array {
            $raw = trim((string) $request->input('identifier', ''));
            $isEmail = filter_var($raw, FILTER_VALIDATE_EMAIL) !== false;
            $normalizedId = $isEmail
                ? mb_strtolower($raw)
                : (\App\Models\PortalMember::normalizePhone($raw) ?: mb_strtolower($raw));

            $isEn = $request->session()->get('portal_locale', 'ar') === 'en';
            $lockResponse = static fn () => back()
                ->withInput($request->only('identifier'))
                ->withErrors([
                    'identifier' => $isEn
                        ? 'Too many sign-in attempts. For your account protection, please wait 15 minutes before trying again.'
                        : 'تم تجاوز الحد الأقصى لمحاولات تسجيل الدخول. حفاظاً على أمان حسابك المالي، يرجى الانتظار 15 دقيقة ثم المحاولة مجدداً.',
                ]);

            return [
                // Strict normalized-identifier + IP cap (prevents phone-format bypasses!)
                Limit::perMinutes(15, 5)
                    ->by('portal-id:'.$normalizedId.'|'.(string) $request->ip())
                    ->response($lockResponse),
                // Strict per-IP credential-stuffing / spray cap across all owner accounts
                Limit::perMinutes(15, 12)
                    ->by('portal-ip:'.(string) $request->ip())
                    ->response($lockResponse),
            ];
        });

        RateLimiter::for('portal-interact', static function (Request $request): Limit {
            $memberId = $request->user('member')?->id ?? 'guest';

            return Limit::perMinute(20)->by('portal-act:'.$memberId.'|'.(string) $request->ip());
        });

        RateLimiter::for('tracking', static function (Request $request): Limit {
            return Limit::perMinute(120)->by('trk:'.(string) $request->ip());
        });
    }
}
