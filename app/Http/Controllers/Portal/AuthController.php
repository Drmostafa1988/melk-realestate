<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\PortalMember;
use App\Services\AdminNotificationService;
use App\Services\AuditLogService;
use App\Services\SettingsService;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

final class AuthController extends Controller
{
    /** Constant-time dummy bcrypt hash to eliminate user-enumeration timing oracles. */
    private const DUMMY_BCRYPT_HASH = '$2y$12$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ01234';

    public function __construct(
        private readonly SettingsService $settings,
        private readonly TurnstileService $turnstile,
        private readonly AdminNotificationService $notifications,
        private readonly AuditLogService $audit,
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('member')->check()) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.auth.login', [
            'siteSettings' => $this->settings->all(),
            'turnstileEnabled' => $this->turnstile->isEnabled(),
            'turnstileSiteKey' => $this->turnstile->siteKey(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $isEn = app()->getLocale() === 'en';

        // Invisible honeypot guard against automated credential-stuffing bots
        if ($request->filled('company_website')) {
            return back()->withErrors([
                'identifier' => $isEn ? 'Invalid request.' : 'طلب غير صالح.',
            ]);
        }

        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string', 'max:120'],
            'cf-turnstile-response' => ['nullable', 'string'],
        ]);

        // Enforce Cloudflare Turnstile automatically when enabled in Admin Settings
        if ($this->turnstile->isEnabled()) {
            $verified = $this->turnstile->verify($data['cf-turnstile-response'] ?? null, $request->ip());
            if (! $verified) {
                return back()
                    ->withInput($request->only('identifier'))
                    ->withErrors([
                        'identifier' => $isEn
                            ? 'Security verification failed. Please complete the check and try again.'
                            : 'فشل التحقق الأمني، يرجى المحاولة مرة أخرى.',
                    ]);
            }
        }

        $raw = trim($data['identifier']);
        $isEmail = filter_var($raw, FILTER_VALIDATE_EMAIL) !== false;
        $normalizedPhone = PortalMember::normalizePhone($raw);
        $normalizedKey = $isEmail ? mb_strtolower($raw) : ($normalizedPhone ?: mb_strtolower($raw));

        $member = $isEmail
            ? PortalMember::query()->where('email', mb_strtolower($raw))->first()
            : ($normalizedPhone !== ''
                ? PortalMember::query()->where('phone_normalized', $normalizedPhone)->first()
                : null);

        // Always execute Hash::check in constant time even when account does not exist
        $passwordOk = $member !== null
            ? Hash::check($data['password'], $member->password)
            : Hash::check($data['password'], self::DUMMY_BCRYPT_HASH) && false;

        if (! $member || ! $passwordOk) {
            $this->notifications->recordFailedLoginAttempt('portal:'.$normalizedKey, $request->ip());

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors([
                    'identifier' => $isEn
                        ? 'Invalid email/phone or password. Please check your credentials and try again.'
                        : 'البريد الإلكتروني / رقم الموبايل أو كلمة المرور غير صحيحة، يرجى المحاولة مرة أخرى.',
                ]);
        }

        if (! $member->is_active) {
            return back()
                ->withInput($request->only('identifier'))
                ->withErrors([
                    'identifier' => $isEn
                        ? 'Your co-owner account is currently inactive. Please contact MELK management.'
                        : 'حسابك غير مفعّل حالياً، يرجى التواصل مع إدارة مِلك.',
                ]);
        }

        Auth::guard('member')->login($member, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('portal_locale', $member->preferred_locale ?: 'ar');

        $member->forceFill(['last_login_at' => now()])->save();
        $this->audit->record('portal.member.login', $member, ['ip' => $request->ip()]);

        // Only honor session intended URL if it strictly stays inside `/portal` (zero cross-area redirect!)
        $intended = (string) $request->session()->pull('url.intended', '');
        $intendedPath = (string) parse_url($intended, PHP_URL_PATH);
        if ($intended !== '' && str_starts_with($intendedPath, '/portal') && ! str_starts_with($intendedPath, '/portal/login')) {
            return redirect($intendedPath.(parse_url($intended, PHP_URL_QUERY) ? '?'.parse_url($intended, PHP_URL_QUERY) : ''));
        }

        return redirect()->route('portal.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('member')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    public function switchLocale(Request $request, string $locale): RedirectResponse
    {
        $safe = $locale === 'en' ? 'en' : 'ar';
        $request->session()->put('portal_locale', $safe);

        $member = Auth::guard('member')->user();
        if ($member instanceof PortalMember) {
            $member->update(['preferred_locale' => $safe]);
        }

        $referer = (string) $request->headers->get('referer', '');
        $refHost = parse_url($referer, PHP_URL_HOST);
        $refPath = (string) parse_url($referer, PHP_URL_PATH);
        if ($refHost === $request->getHost() && str_starts_with($refPath, '/portal')) {
            $query = parse_url($referer, PHP_URL_QUERY);

            return redirect($refPath.($query ? '?'.$query : ''));
        }

        return redirect()->route(Auth::guard('member')->check() ? 'portal.dashboard' : 'portal.login');
    }
}
