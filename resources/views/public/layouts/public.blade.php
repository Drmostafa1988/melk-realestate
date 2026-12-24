@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $dir = $isRtl ? 'rtl' : 'ltr';
    $siteSettings = $siteSettings ?? app(\App\Services\SettingsService::class)->all();
    $turnstile = app(\App\Services\TurnstileService::class);
    $brandName = data_get($siteSettings, "branding.site_name.{$locale}", __('brand_full'));
    $seo = $seoMeta ?? app(\App\Services\SeoMetaService::class)->forStaticPage('home', $locale);
    $pageTitle = trim($__env->yieldContent('title')) ?: ($seo['title'] ?? $brandName);
    $pageDesc = trim($__env->yieldContent('meta_description')) ?: ($seo['description'] ?? '');
    $pageKeywords = trim((string) ($seo['keywords'] ?? ''));
    $pageAuthor = trim((string) ($seo['author'] ?? $brandName));
    $pageRobots = trim((string) ($seo['robots'] ?? 'index, follow'));
    $pageCanonical = trim((string) ($seo['canonical'] ?? url()->current()));
    $ogType = trim($__env->yieldContent('og_type')) ?: ($seo['og_type'] ?? 'website');
    $ogTitle = trim((string) ($seo['og_title'] ?? $pageTitle));
    $ogDesc = trim((string) ($seo['og_description'] ?? $pageDesc));
    $ogImage = $seo['og_image'] ?? null;
    $twitterHandle = trim((string) ($seo['twitter_handle'] ?? ''));
    $googleVerify = trim((string) ($seo['google_verification'] ?? ''));
    $bingVerify = trim((string) ($seo['bing_verification'] ?? ''));
    $schemas = $seo['json_ld'] ?? ($jsonLd ?? []);
    $customLogoPath = data_get($siteSettings, 'branding.logo_path');
    $customLogoLightPath = data_get($siteSettings, 'branding.logo_light_path');
    $customLogoUrl = $customLogoPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($customLogoPath) : null;
    $customLogoLightUrl = $customLogoLightPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($customLogoLightPath) : $customLogoUrl;
    $whatsappNumber = preg_replace('/\D+/', '', (string) data_get($siteSettings, 'contact.whatsapp_number', '201000000000')) ?: '201000000000';
    $whatsappDefaultText = $isRtl
        ? 'مرحباً فريق مِلك، أرغب في معرفة تفاصيل مشاريع التملك بسعر التكلفة الحالية.'
        : 'Hello MELK team, I would like to learn more about current build-at-cost ownership opportunities.';
    $switchLocale = $isRtl ? 'en' : 'ar';
    $switchUrl = \App\Support\LocalizedUrl::forLocale($switchLocale);
    $arUrl = \App\Support\LocalizedUrl::forLocale('ar');
    $enUrl = \App\Support\LocalizedUrl::forLocale('en');
    $tracking = $siteSettings['tracking'] ?? [];
    $cookieEnabled = (bool) ($tracking['cookie_consent_enabled'] ?? true);
    $cms = $cms ?? app(\App\Services\PageContentService::class);
    $transparencyPopupEnabled = (bool) data_get($cms->all(), 'transparency.popup_enabled', true);
    $isHomeRoute = request()->routeIs('public.home', 'en.public.home');
    $portalEntryUrl = \Illuminate\Support\Facades\Route::has('portal.login') ? route('portal.login') : url('/portal');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <meta name="theme-color" content="#12412D">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDesc }}">
    @if($pageKeywords !== '')
        <meta name="keywords" content="{{ $pageKeywords }}">
    @endif
    @if($pageAuthor !== '')
        <meta name="author" content="{{ $pageAuthor }}">
    @endif
    <meta name="robots" content="{{ $pageRobots }}">
    <link rel="canonical" href="{{ $pageCanonical }}">
    <link rel="alternate" hreflang="ar" href="{{ $arUrl }}">
    <link rel="alternate" hreflang="en" href="{{ $enUrl }}">
    <link rel="alternate" hreflang="x-default" href="{{ $arUrl }}">

    @if($googleVerify !== '')
        <meta name="google-site-verification" content="{{ $googleVerify }}">
    @endif
    @if($bingVerify !== '')
        <meta name="msvalidate.01" content="{{ $bingVerify }}">
    @endif

    {{-- OpenGraph & Social Meta --}}
    <meta property="og:site_name" content="{{ $brandName }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDesc }}">
    <meta property="og:url" content="{{ $pageCanonical }}">
    <meta property="og:locale" content="{{ $isRtl ? 'ar_EG' : 'en_US' }}">
    <meta property="og:locale:alternate" content="{{ $isRtl ? 'en_US' : 'ar_EG' }}">
    @if($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endif
    @if(!empty($seo['article_published_time']))
        <meta property="article:published_time" content="{{ $seo['article_published_time'] }}">
    @endif
    @if(!empty($seo['article_modified_time']))
        <meta property="article:modified_time" content="{{ $seo['article_modified_time'] }}">
    @endif

    {{-- Twitter / X Card --}}
    <meta name="twitter:card" content="summary_large_image">
    @if($twitterHandle !== '')
        <meta name="twitter:site" content="{{ $twitterHandle }}">
    @endif
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDesc }}">
    @if($ogImage)
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif

    {{-- Fonts: Locale-Specific Non-Blocking Google Font (Cairo for AR, Plus Jakarta Sans for EN) --}}
    @php
        $googleFontHref = $isRtl
            ? 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap'
            : 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap';
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="{{ $googleFontHref }}">
    <link href="{{ $googleFontHref }}" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="{{ $googleFontHref }}" rel="stylesheet"></noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @if($turnstile->isEnabled())
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif

    @if(!empty($schemas))
        @foreach($schemas as $schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        @endforeach
    @endif

    @stack('head')
</head>
<body
    x-data="melkSiteShell({
        leadUrl: '{{ route('public.leads.store') }}',
        locale: '{{ $locale }}',
        cookieEnabled: {{ $cookieEnabled ? 'true' : 'false' }},
        transparencyPopupEnabled: {{ ($transparencyPopupEnabled && $isHomeRoute) ? 'true' : 'false' }},
        ga4: @js($tracking['ga4_measurement_id'] ?? ''),
        metaPixel: @js($tracking['meta_pixel_id'] ?? ''),
        gtm: @js($tracking['gtm_container_id'] ?? ''),
    })"
    x-init="init()"
    @open-lead-modal.window="openLeadModal($event.detail || {})"
    @open-video-modal.window="openVideoModal($event.detail || {})"
    class="min-h-screen flex flex-col bg-melk-cream text-melk-ink antialiased selection:bg-melk-pistachio selection:text-melk-emerald"
>
    {{-- Sticky Glassmorphic Architectural Header --}}
    <header class="sticky top-0 z-40 bg-melk-cream/92 backdrop-blur-md border-b border-melk-emerald/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 sm:h-[68px] gap-4">
                {{-- Brand Logo --}}
                <a href="{{ \App\Support\LocalizedUrl::route('public.home') }}" class="shrink-0 focus:outline-none">
                    <x-brand.logo variant="dark" :show-tagline="true" size="md" :custom-logo-url="$customLogoUrl" />
                </a>

                {{-- Desktop Navigation (Strictly Single-Line Across AR & EN) --}}
                <nav class="hidden lg:flex items-center gap-5 xl:gap-7 text-[13.5px] font-semibold text-melk-ink/85" aria-label="Main Navigation">
                    <a href="{{ \App\Support\LocalizedUrl::route('public.home') }}" data-active="{{ request()->routeIs('public.home', 'en.public.home') ? 'true' : 'false' }}" class="melk-nav-link whitespace-nowrap hover:text-melk-emerald transition {{ request()->routeIs('public.home', 'en.public.home') ? 'text-melk-emerald font-bold' : '' }}">
                        {{ __('nav_home') }}
                    </a>
                    <a href="{{ \App\Support\LocalizedUrl::route('public.projects.index') }}" data-active="{{ request()->routeIs('public.projects.*', 'en.public.projects.*') ? 'true' : 'false' }}" class="melk-nav-link whitespace-nowrap hover:text-melk-emerald transition {{ request()->routeIs('public.projects.*', 'en.public.projects.*') ? 'text-melk-emerald font-bold' : '' }}">
                        {{ __('nav_projects') }}
                    </a>
                    <a href="{{ \App\Support\LocalizedUrl::route('public.home') }}#calculator" class="melk-nav-link whitespace-nowrap hover:text-melk-emerald transition">
                        {{ __('nav_calculator') }}
                    </a>
                    <a href="{{ \App\Support\LocalizedUrl::route('public.home') }}#how-it-works" class="melk-nav-link whitespace-nowrap hover:text-melk-emerald transition">
                        {{ __('nav_how_it_works') }}
                    </a>
                    <a href="{{ \App\Support\LocalizedUrl::route('public.home') }}#transparency" class="melk-nav-link whitespace-nowrap hover:text-melk-emerald transition">
                        {{ __('nav_transparency') }}
                    </a>
                    <a href="{{ \App\Support\LocalizedUrl::route('public.blog.index') }}" data-active="{{ request()->routeIs('public.blog.*', 'en.public.blog.*') ? 'true' : 'false' }}" class="melk-nav-link whitespace-nowrap hover:text-melk-emerald transition {{ request()->routeIs('public.blog.*', 'en.public.blog.*') ? 'text-melk-emerald font-bold' : '' }}">
                        {{ __('nav_blog') }}
                    </a>
                    <a href="{{ \App\Support\LocalizedUrl::route('public.contact') }}" data-active="{{ request()->routeIs('public.contact', 'en.public.contact') ? 'true' : 'false' }}" class="melk-nav-link whitespace-nowrap hover:text-melk-emerald transition {{ request()->routeIs('public.contact', 'en.public.contact') ? 'text-melk-emerald font-bold' : '' }}">
                        {{ __('nav_contact') }}
                    </a>
                </nav>

                {{-- Right Actions (Language Toggle + Owner Portal CTA + Mobile Trigger — Clean Breathing Room) --}}
                <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                    <a
                        href="{{ $switchUrl }}"
                        class="melk-btn-secondary inline-flex items-center justify-center whitespace-nowrap min-h-[40px] px-3 rounded-xl border border-melk-emerald/20 bg-white/85 text-xs sm:text-sm font-bold text-melk-emerald hover:bg-melk-sage"
                        title="{{ $isRtl ? 'Switch to English' : 'التبديل للعربية' }}"
                    >
                        {{ $isRtl ? 'EN' : 'عربي' }}
                    </a>

                    <a
                        href="{{ $portalEntryUrl }}"
                        class="melk-btn-primary group hidden sm:inline-flex items-center gap-2 whitespace-nowrap min-h-[42px] px-4 lg:px-5 py-2 rounded-xl bg-melk-emerald text-white text-xs sm:text-sm font-extrabold hover:bg-melk-emerald-dark shadow-sm"
                    >
                        <svg class="w-4 h-4 text-melk-pistachio shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                        <span>{{ __('nav_owner_portal') }}</span>
                    </a>

                    {{-- Mobile Hamburger --}}
                    <button
                        type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-xl border border-melk-emerald/20 bg-white text-melk-emerald hover:bg-melk-sage transition"
                        aria-label="Toggle Menu"
                    >
                        <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                        <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mobile Slide-Down Drawer --}}
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="lg:hidden border-t border-melk-emerald/10 bg-white shadow-lg"
        >
            <div class="px-4 py-4 space-y-1.5 text-sm font-bold">
                <a @click="mobileMenuOpen = false" href="{{ \App\Support\LocalizedUrl::route('public.home') }}" class="block px-4 py-3 rounded-xl hover:bg-melk-cream {{ request()->routeIs('public.home', 'en.public.home') ? 'bg-melk-sage text-melk-emerald' : '' }}">{{ __('nav_home') }}</a>
                <a @click="mobileMenuOpen = false" href="{{ \App\Support\LocalizedUrl::route('public.projects.index') }}" class="block px-4 py-3 rounded-xl hover:bg-melk-cream {{ request()->routeIs('public.projects.*', 'en.public.projects.*') ? 'bg-melk-sage text-melk-emerald' : '' }}">{{ __('nav_projects') }}</a>
                <a @click="mobileMenuOpen = false" href="{{ \App\Support\LocalizedUrl::route('public.home') }}#calculator" class="block px-4 py-3 rounded-xl hover:bg-melk-cream">{{ __('nav_calculator') }}</a>
                <a @click="mobileMenuOpen = false" href="{{ \App\Support\LocalizedUrl::route('public.home') }}#how-it-works" class="block px-4 py-3 rounded-xl hover:bg-melk-cream">{{ __('nav_how_it_works') }}</a>
                <a @click="mobileMenuOpen = false" href="{{ \App\Support\LocalizedUrl::route('public.home') }}#transparency" class="block px-4 py-3 rounded-xl hover:bg-melk-cream">{{ __('nav_transparency') }}</a>
                <a @click="mobileMenuOpen = false" href="{{ \App\Support\LocalizedUrl::route('public.blog.index') }}" class="block px-4 py-3 rounded-xl hover:bg-melk-cream {{ request()->routeIs('public.blog.*', 'en.public.blog.*') ? 'bg-melk-sage text-melk-emerald' : '' }}">{{ __('nav_blog') }}</a>
                <a @click="mobileMenuOpen = false" href="{{ \App\Support\LocalizedUrl::route('public.contact') }}" class="block px-4 py-3 rounded-xl hover:bg-melk-cream {{ request()->routeIs('public.contact', 'en.public.contact') ? 'bg-melk-sage text-melk-emerald' : '' }}">{{ __('nav_contact') }}</a>
                <div class="pt-2 grid grid-cols-1 gap-2">
                    <a
                        href="{{ $portalEntryUrl }}"
                        class="w-full min-h-[44px] rounded-xl bg-melk-sage border border-melk-sage-border text-melk-emerald font-extrabold flex items-center justify-center gap-2"
                    >
                        <span>{{ __('nav_owner_portal') }}</span>
                    </a>
                    <button
                        type="button"
                        @click="mobileMenuOpen = false; $dispatch('open-lead-modal', { source: 'popup' })"
                        class="w-full min-h-[46px] rounded-xl bg-melk-emerald text-white font-bold flex items-center justify-center gap-2"
                    >
                        <span>{{ __('cta_register_in_melk') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Architectural Deep Forest Footer --}}
    <footer class="bg-melk-emerald text-white border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
                <div class="lg:col-span-2 space-y-4">
                    <x-brand.logo variant="light" :show-tagline="true" size="lg" :custom-logo-url="$customLogoLightUrl" />
                    <p class="text-white/75 text-sm sm:text-base leading-relaxed max-w-lg">
                        {{ $cms->text('closing.footer_description', $locale) }}
                    </p>
                    <div class="flex flex-wrap items-center gap-2.5 pt-2">
                        @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn'] as $sKey => $sLabel)
                            @if(!empty(data_get($siteSettings, "social.{$sKey}")))
                                <a href="{{ data_get($siteSettings, "social.{$sKey}") }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-melk-pistachio hover:text-melk-emerald text-xs font-bold transition">
                                    {{ $sLabel }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>

                <div>
                    <h3 class="text-melk-pistachio text-sm font-extrabold uppercase tracking-wider mb-4">{{ __('footer_links') }}</h3>
                    <ul class="space-y-2.5 text-sm text-white/80">
                        <li><a href="{{ \App\Support\LocalizedUrl::route('public.home') }}" class="hover:text-melk-pistachio transition">{{ __('nav_home') }}</a></li>
                        <li><a href="{{ \App\Support\LocalizedUrl::route('public.projects.index', ['type' => 'current']) }}" class="hover:text-melk-pistachio transition">{{ __('projects_current') }}</a></li>
                        <li><a href="{{ \App\Support\LocalizedUrl::route('public.projects.index', ['type' => 'completed']) }}" class="hover:text-melk-pistachio transition">{{ __('projects_completed') }}</a></li>
                        <li><a href="{{ \App\Support\LocalizedUrl::route('public.home') }}#calculator" class="hover:text-melk-pistachio transition">{{ __('nav_calculator') }}</a></li>
                        <li><a href="{{ \App\Support\LocalizedUrl::route('public.home') }}#transparency" class="hover:text-melk-pistachio transition">{{ __('nav_transparency') }}</a></li>
                        <li><a href="{{ $portalEntryUrl }}" class="hover:text-melk-pistachio transition font-bold text-melk-pistachio/95">{{ __('nav_owner_portal') }}</a></li>
                        <li><a href="{{ \App\Support\LocalizedUrl::route('public.blog.index') }}" class="hover:text-melk-pistachio transition">{{ __('nav_blog') }}</a></li>
                        <li><a href="{{ \App\Support\LocalizedUrl::route('public.contact') }}" class="hover:text-melk-pistachio transition">{{ __('nav_contact') }}</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-melk-pistachio text-sm font-extrabold uppercase tracking-wider mb-4">{{ __('footer_contact') }}</h3>
                    <ul class="space-y-3 text-sm text-white/85">
                        @if(!empty(data_get($siteSettings, 'contact.phone_primary')))
                            <li>
                                <a href="tel:{{ data_get($siteSettings, 'contact.phone_primary') }}" class="hover:text-melk-pistachio transition tabular-nums" dir="ltr">
                                    {{ data_get($siteSettings, 'contact.phone_primary') }}
                                </a>
                            </li>
                        @endif
                        @if(!empty(data_get($siteSettings, 'contact.email')))
                            <li>
                                <a href="mailto:{{ data_get($siteSettings, 'contact.email') }}" class="hover:text-melk-pistachio transition">
                                    {{ data_get($siteSettings, 'contact.email') }}
                                </a>
                            </li>
                        @endif
                        <li class="text-white/70 leading-relaxed">
                            {{ data_get($siteSettings, "contact.address.{$locale}") }}
                        </li>
                        <li class="pt-1">
                            <a
                                href="https://wa.me/{{ $whatsappNumber }}?text={{ rawurlencode($whatsappDefaultText) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-melk-pistachio text-melk-emerald font-extrabold text-xs hover:bg-white transition"
                            >
                                <span>{{ __('cta_whatsapp_us') }}</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 pt-6 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/65">
                <p>© {{ date('Y') }} {{ __('footer_rights') }}</p>
                <div class="flex items-center gap-4">
                    <a href="{{ $switchUrl }}" class="hover:text-melk-pistachio font-semibold transition">{{ $isRtl ? 'English Version' : 'النسخة العربية' }}</a>
                </div>
            </div>
        </div>
    </footer>

    {{-- Smart 2-in-1 Floating Scroll Action Button (Top / Bottom Arrow + Live Progress Ring) --}}
    <button
        type="button"
        id="melk-scroll-fab"
        class="melk-scroll-fab"
        data-label-up="{{ __('scroll_to_top') }}"
        data-label-down="{{ __('scroll_to_bottom') }}"
        aria-label="{{ __('scroll_to_bottom') }}"
        title="{{ __('scroll_to_bottom') }}"
    >
        <svg class="melk-scroll-ring" viewBox="0 0 52 52" aria-hidden="true">
            <circle cx="26" cy="26" r="23.5" fill="none" stroke="rgba(18,65,45,0.12)" stroke-width="2.5"></circle>
            <circle id="melk-scroll-ring-progress" class="melk-scroll-ring-progress" cx="26" cy="26" r="23.5" fill="none" stroke="#12412D" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="147.65" stroke-dashoffset="147.65"></circle>
        </svg>
        <svg class="melk-scroll-arrow w-5 h-5 relative z-10" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5 12 21m0 0-7.5-7.5M12 21V3"/>
        </svg>
    </button>

    {{-- Persistent Floating WhatsApp Button (Guaranteed Fixed FAB — Melk Brand Emerald + Pistachio Pulse) --}}
    <a
        href="https://wa.me/{{ $whatsappNumber }}?text={{ rawurlencode(trim($__env->yieldContent('whatsapp_message')) ?: $whatsappDefaultText) }}"
        target="_blank"
        rel="noopener noreferrer"
        data-melk-track-wa="floating_fab"
        aria-label="{{ __('cta_whatsapp_us') }}"
        class="melk-whatsapp-fab melk-pulse-ring inline-flex items-center gap-2.5 min-h-[52px] px-4 sm:px-5 rounded-full bg-melk-emerald text-white font-extrabold text-sm border border-melk-pistachio/45 shadow-[0_14px_34px_-8px_rgba(18,65,45,0.5)] hover:bg-melk-emerald-dark"
    >
        <svg class="w-6 h-6 shrink-0 text-melk-pistachio" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.92c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.18-1.24-6.17-3.47-8.42ZM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.74.98 1-3.65-.24-.38a9.86 9.86 0 0 1-1.51-5.24c0-5.46 4.44-9.9 9.9-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.46-4.44 9.88-9.9 9.88Zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.08.15.2 2.1 3.21 5.09 4.5.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/></svg>
        <span class="hidden sm:inline">{{ __('cta_whatsapp_us') }}</span>
    </a>

    {{-- Global Quick-Lead Popup Modal --}}
    <div
        x-show="leadModalOpen"
        x-cloak
        @keydown.escape.window="leadModalOpen = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-melk-emerald-dark/70 backdrop-blur-sm"
    >
        <div
            @click.outside="leadModalOpen = false"
            x-transition
            class="w-full max-w-lg rounded-3xl bg-white p-6 sm:p-8 shadow-2xl border border-melk-sage-border relative max-h-[90vh] overflow-y-auto"
        >
            <button
                type="button"
                @click="leadModalOpen = false"
                class="absolute top-4 end-4 w-9 h-9 rounded-full bg-melk-cream text-melk-ink hover:bg-melk-sage flex items-center justify-center cursor-pointer"
                aria-label="Close"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>

            <template x-if="modalSuccess">
                <div class="py-8 text-center space-y-4">
                    <div class="w-16 h-16 mx-auto rounded-full bg-melk-pistachio text-melk-emerald flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    </div>
                    <h3 class="text-2xl font-extrabold text-melk-emerald">{{ __('form_success_title') }}</h3>
                    <p class="text-sm text-melk-muted leading-relaxed" x-text="modalSuccessMessage || @js(__('form_success_body'))"></p>
                    <button type="button" @click="leadModalOpen = false" class="mt-2 px-6 py-3 rounded-xl bg-melk-emerald text-white font-bold text-sm cursor-pointer">
                        {{ $isRtl ? 'إغلاق' : 'Close' }}
                    </button>
                </div>
            </template>

            <template x-if="!modalSuccess">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-xs font-extrabold mb-3">
                        {{ __('brand_name') }} — {{ __('brand_tagline') }}
                    </span>
                    <h3 class="text-2xl font-extrabold text-melk-ink">{{ __('quick_form_title') }}</h3>
                    <p class="mt-1.5 text-sm text-melk-muted">{{ __('quick_form_subtitle') }}</p>

                    <form @submit.prevent="submitModalLead()" class="mt-6 space-y-4">
                        <input type="text" name="website_url" x-model="modalForm.website_url" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                        <div>
                            <label class="block text-xs font-bold text-melk-ink mb-1.5">{{ __('form_name') }} *</label>
                            <input type="text" required x-model="modalForm.full_name" placeholder="{{ __('form_name_placeholder') }}" class="w-full min-h-[46px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald focus:ring-2 focus:ring-melk-emerald/15 outline-none text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-melk-ink mb-1.5">{{ __('form_phone') }} *</label>
                            <input type="tel" required dir="ltr" x-model="modalForm.phone" placeholder="{{ __('form_phone_placeholder') }}" class="w-full min-h-[46px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald focus:ring-2 focus:ring-melk-emerald/15 outline-none text-sm text-start">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-melk-ink mb-1.5">{{ __('form_email') }}</label>
                            <input type="email" dir="ltr" x-model="modalForm.email" placeholder="{{ __('form_email_placeholder') }}" class="w-full min-h-[46px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald focus:ring-2 focus:ring-melk-emerald/15 outline-none text-sm text-start">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-melk-ink mb-1.5">{{ __('form_city') }}</label>
                            <input type="text" x-model="modalForm.preferred_city" placeholder="{{ __('form_city_placeholder') }}" class="w-full min-h-[46px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald focus:ring-2 focus:ring-melk-emerald/15 outline-none text-sm">
                        </div>

                        <p x-show="modalError" x-text="modalError" class="text-xs font-bold text-rose-600 bg-rose-50 px-3 py-2 rounded-lg"></p>

                        <button
                            type="submit"
                            :disabled="modalSubmitting"
                            class="w-full min-h-[48px] rounded-xl bg-melk-emerald text-white font-extrabold text-sm hover:bg-melk-emerald-dark transition disabled:opacity-60 cursor-pointer"
                        >
                            <span x-show="!modalSubmitting">{{ __('cta_start_with_melk') }}</span>
                            <span x-show="modalSubmitting" x-cloak>{{ __('form_sending') }}</span>
                        </button>

                        <p class="text-[11px] text-melk-muted text-center">{{ __('form_disclaimer') }}</p>
                    </form>
                </div>
            </template>
        </div>
    </div>

    {{-- Global Video Lightbox Modal (Instant Backdrop Close, Always-Visible Fixed Close Pill & Viewport-Safe 9:16 Frame) --}}
    <div
        x-show="videoModalOpen"
        x-cloak
        @click.self="closeVideoModal()"
        @keydown.escape.window="closeVideoModal()"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-melk-emerald-dark/90 backdrop-blur-md"
    >
        {{-- Always-Visible Fixed Top Close Pill (Never Pushed Off-Screen by Tall 9:16 Reels!) --}}
        <button
            type="button"
            @click="closeVideoModal()"
            class="fixed top-4 end-4 z-[60] inline-flex items-center gap-2 min-h-[42px] px-4 rounded-full bg-white text-melk-emerald hover:bg-melk-pistachio font-black text-xs shadow-xl border border-melk-pistachio/60 transition cursor-pointer"
            aria-label="{{ __('close_video') }}"
        >
            <span>{{ __('close_video') }}</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>

        <div
            @click.stop
            class="relative flex flex-col items-center"
            :class="videoVertical ? 'w-full max-w-[360px]' : 'w-full max-w-4xl'"
        >
            <div
                class="w-full rounded-3xl overflow-hidden bg-black shadow-[0_28px_70px_-12px_rgba(0,0,0,0.75)] border-2 border-melk-pistachio/45 ring-4 ring-white/10"
                :class="videoVertical ? 'h-[min(78vh,620px)] aspect-[9/16]' : 'aspect-video max-h-[80vh]'"
            >
                <template x-if="videoModalOpen && videoEmbedUrl">
                    <iframe :src="videoEmbedUrl" class="w-full h-full" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </template>
                <template x-if="videoModalOpen && !videoEmbedUrl && videoRawUrl">
                    <video :src="videoRawUrl" controls autoplay playsinline class="w-full h-full object-cover"></video>
                </template>
            </div>
            <p x-show="videoTitle" x-text="videoTitle" class="mt-3 text-center text-sm font-extrabold text-white/95 px-4"></p>
        </div>
    </div>

    {{-- First-Visit Transparency Spotlight Popup (Dynamic from Admin CMS, Once Per Session) --}}
    @if($transparencyPopupEnabled && $isHomeRoute)
    <div
        x-show="transparencyPopupOpen"
        x-cloak
        @click.self="closeTransparencyPopup()"
        @keydown.escape.window="closeTransparencyPopup()"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-180"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-melk-emerald-dark/70 backdrop-blur-sm"
    >
        <div
            @click.stop
            x-transition:enter="transition ease-out duration-250"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            class="w-full max-w-xl rounded-3xl bg-white overflow-hidden shadow-2xl border-2 border-melk-pistachio/70 relative"
        >
            {{-- Emerald Brand Top Band --}}
            <div class="bg-gradient-to-br from-melk-emerald to-melk-emerald-dark px-6 py-5 text-white relative">
                <button
                    type="button"
                    @click="closeTransparencyPopup()"
                    class="absolute top-4 end-4 w-9 h-9 rounded-full bg-white/15 hover:bg-melk-pistachio hover:text-melk-emerald text-white flex items-center justify-center transition cursor-pointer"
                    aria-label="Close"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black">
                    <span class="w-1.5 h-1.5 rounded-full bg-melk-emerald"></span>
                    <span>{{ $cms->text('transparency.popup_badge', $locale) }}</span>
                </span>
                <h3 class="mt-3 text-xl sm:text-2xl font-black leading-snug pe-8">
                    {{ $cms->text('transparency.popup_title', $locale) }}
                </h3>
            </div>

            {{-- Body --}}
            <div class="p-6 space-y-4">
                <p class="text-sm text-melk-ink/85 leading-relaxed font-medium">
                    {{ $cms->text('transparency.popup_body', $locale) }}
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach(array_slice($cms->list('transparency.pillars'), 0, 4) as $p)
                        <div class="flex items-start gap-2 rounded-xl bg-melk-cream/85 border border-melk-sand/80 px-3 py-2.5">
                            <span class="w-5 h-5 rounded-full bg-melk-emerald text-melk-pistachio flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            </span>
                            <span class="text-xs font-extrabold text-melk-ink leading-snug">
                                {{ $isRtl ? ($p['ar_t'] ?? '') : ($p['en_t'] ?? ($p['ar_t'] ?? '')) }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <a
                        href="#transparency"
                        @click="closeTransparencyPopup()"
                        class="melk-btn-primary flex-1 min-h-[46px] px-5 rounded-xl bg-melk-emerald text-white text-xs sm:text-sm font-black flex items-center justify-center gap-2"
                    >
                        <span>{{ $cms->text('transparency.popup_cta_primary', $locale) }}</span>
                    </a>
                    <button
                        type="button"
                        @click="closeTransparencyPopup(); $dispatch('open-lead-modal', { source: 'transparency_popup' })"
                        class="melk-btn-secondary flex-1 min-h-[46px] px-5 rounded-xl bg-melk-sage border border-melk-sage-border text-melk-emerald text-xs sm:text-sm font-black flex items-center justify-center cursor-pointer"
                    >
                        <span>{{ $cms->text('transparency.popup_cta_secondary', $locale) }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Cookie Consent Banner (Gates Marketing Pixels Cleanly — Positioned Above Start-Corner Scroll FAB) --}}
    <div
        x-show="showCookieBanner"
        x-cloak
        x-transition
        class="fixed bottom-20 start-4 end-4 sm:end-auto sm:max-w-md z-40 rounded-2xl bg-white p-4 sm:p-5 shadow-2xl border border-melk-emerald/15"
    >
        <p class="text-xs sm:text-sm text-melk-ink leading-relaxed">{{ __('cookie_text') }}</p>
        <div class="mt-3 flex items-center gap-2.5">
            <button type="button" @click="acceptCookies()" class="px-4 py-2 rounded-xl bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark transition cursor-pointer">
                {{ __('cookie_accept') }}
            </button>
            <button type="button" @click="declineCookies()" class="px-4 py-2 rounded-xl bg-melk-cream text-melk-ink text-xs font-bold hover:bg-melk-sand transition cursor-pointer">
                {{ __('cookie_decline') }}
            </button>
        </div>
    </div>

    <script>
        function melkSiteShell(cfg) {
            return {
                mobileMenuOpen: false,
                leadModalOpen: false,
                modalSubmitting: false,
                modalSuccess: false,
                modalSuccessMessage: '',
                modalError: '',
                modalForm: {
                    full_name: '',
                    phone: '',
                    email: '',
                    preferred_city: '',
                    source_page: 'popup',
                    project_id: null,
                    calculator_budget_egp: null,
                    website_url: '',
                },
                videoModalOpen: false,
                videoEmbedUrl: '',
                videoRawUrl: '',
                videoTitle: '',
                videoVertical: false,
                transparencyPopupOpen: false,
                showCookieBanner: false,

                init() {
                    this.captureUtmParams();
                    this.initScrollReveals();
                    this.initScrollFab();
                    const consent = localStorage.getItem('melk_cookie_consent');
                    if (cfg.cookieEnabled && !consent) {
                        this.showCookieBanner = true;
                    } else if (!cfg.cookieEnabled || consent === 'accepted') {
                        this.loadTrackingPixels();
                    }
                    if (cfg.transparencyPopupEnabled && !sessionStorage.getItem('melk_transparency_popup_seen')) {
                        setTimeout(() => {
                            if (!this.leadModalOpen && !this.videoModalOpen) {
                                this.transparencyPopupOpen = true;
                                sessionStorage.setItem('melk_transparency_popup_seen', '1');
                            }
                        }, 2400);
                    }
                },

                closeTransparencyPopup() {
                    this.transparencyPopupOpen = false;
                    sessionStorage.setItem('melk_transparency_popup_seen', '1');
                },

                initScrollFab() {
                    const btn = document.getElementById('melk-scroll-fab');
                    const ring = document.getElementById('melk-scroll-ring-progress');
                    if (!btn) return;
                    const circumference = 2 * Math.PI * 23.5;

                    const update = () => {
                        const scrollTop = window.pageYOffset || document.documentElement.scrollTop || 0;
                        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
                        if (docHeight <= 180) {
                            btn.style.display = 'none';
                            return;
                        }
                        btn.style.display = 'inline-flex';
                        const ratio = Math.min(1, Math.max(0, scrollTop / docHeight));
                        if (ring) {
                            ring.style.strokeDashoffset = String(circumference * (1 - ratio));
                        }
                        if (scrollTop > docHeight * 0.35) {
                            btn.classList.add('pointing-up');
                            btn.dataset.direction = 'up';
                            btn.setAttribute('aria-label', btn.dataset.labelUp || 'Top');
                            btn.setAttribute('title', btn.dataset.labelUp || 'Top');
                        } else {
                            btn.classList.remove('pointing-up');
                            btn.dataset.direction = 'down';
                            btn.setAttribute('aria-label', btn.dataset.labelDown || 'Bottom');
                            btn.setAttribute('title', btn.dataset.labelDown || 'Bottom');
                        }
                    };

                    let ticking = false;
                    const schedule = () => {
                        if (!ticking) {
                            window.requestAnimationFrame(() => {
                                update();
                                ticking = false;
                            });
                            ticking = true;
                        }
                    };

                    window.addEventListener('scroll', schedule, { passive: true });
                    window.addEventListener('resize', schedule, { passive: true });
                    window.requestAnimationFrame(update);

                    btn.addEventListener('click', () => {
                        const dir = btn.dataset.direction || 'down';
                        window.scrollTo({
                            top: dir === 'up' ? 0 : document.documentElement.scrollHeight,
                            behavior: 'smooth',
                        });
                    });
                },

                initScrollReveals() {
                    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    if (prefersReduced || !('IntersectionObserver' in window)) return;
                    const nodes = document.querySelectorAll('[data-melk-reveal]');
                    if (!nodes.length) return;
                    document.documentElement.classList.add('js-melk-motion');
                    const observer = new IntersectionObserver((entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) {
                                entry.target.classList.add('is-revealed');
                                observer.unobserve(entry.target);
                            }
                        });
                    }, { threshold: 0.12, rootMargin: '0px 0px -36px 0px' });
                    nodes.forEach((el) => observer.observe(el));
                },

                captureUtmParams() {
                    const params = new URLSearchParams(window.location.search);
                    const keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];
                    keys.forEach((k) => {
                        const v = params.get(k);
                        if (v) sessionStorage.setItem('melk_' + k, v);
                    });
                },

                getUtms() {
                    return {
                        utm_source: sessionStorage.getItem('melk_utm_source') || '',
                        utm_medium: sessionStorage.getItem('melk_utm_medium') || '',
                        utm_campaign: sessionStorage.getItem('melk_utm_campaign') || '',
                        utm_content: sessionStorage.getItem('melk_utm_content') || '',
                        utm_term: sessionStorage.getItem('melk_utm_term') || '',
                    };
                },

                openLeadModal(detail) {
                    this.modalSuccess = false;
                    this.modalError = '';
                    this.modalForm.source_page = detail.source || 'popup';
                    this.modalForm.project_id = detail.project_id || null;
                    this.modalForm.calculator_budget_egp = detail.calculator_budget_egp || null;
                    this.leadModalOpen = true;
                },

                async submitModalLead() {
                    this.modalSubmitting = true;
                    this.modalError = '';
                    try {
                        const result = await window.melkSubmitLead(cfg.leadUrl, {
                            ...this.modalForm,
                            ...this.getUtms(),
                            locale: cfg.locale,
                        }, cfg.locale);
                        if (!result.ok) {
                            this.modalError = result.message;
                            return;
                        }
                        this.modalForm.full_name = '';
                        this.modalForm.phone = '';
                        this.modalForm.email = '';
                        this.modalForm.preferred_city = '';
                        this.leadModalOpen = false;
                    } finally {
                        this.modalSubmitting = false;
                    }
                },

                openVideoModal(detail) {
                    this.videoEmbedUrl = detail.embedUrl ? (detail.embedUrl + (detail.embedUrl.includes('?') ? '&autoplay=1' : '?autoplay=1')) : '';
                    this.videoRawUrl = detail.rawUrl || '';
                    this.videoTitle = detail.title || '';
                    this.videoVertical = !!detail.vertical;
                    this.videoModalOpen = true;
                },

                closeVideoModal() {
                    this.videoModalOpen = false;
                    this.videoEmbedUrl = '';
                    this.videoRawUrl = '';
                },

                acceptCookies() {
                    localStorage.setItem('melk_cookie_consent', 'accepted');
                    this.showCookieBanner = false;
                    this.loadTrackingPixels();
                },

                declineCookies() {
                    localStorage.setItem('melk_cookie_consent', 'declined');
                    this.showCookieBanner = false;
                },

                loadTrackingPixels() {
                    if (cfg.ga4 && /^G-[A-Z0-9]+$/i.test(cfg.ga4) && !window.__melkGaLoaded) {
                        window.__melkGaLoaded = true;
                        const s = document.createElement('script');
                        s.async = true;
                        s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.ga4);
                        document.head.appendChild(s);
                        window.dataLayer = window.dataLayer || [];
                        function gtag(){ dataLayer.push(arguments); }
                        gtag('js', new Date());
                        gtag('config', cfg.ga4);
                    }
                    if (cfg.metaPixel && /^\d{8,20}$/.test(cfg.metaPixel) && !window.__melkFbLoaded) {
                        window.__melkFbLoaded = true;
                        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
                        n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
                        n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
                        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script',
                        'https://connect.facebook.net/en_US/fbevents.js');
                        window.fbq('init', cfg.metaPixel);
                        window.fbq('track', 'PageView');
                    }
                    if (cfg.gtm && /^GTM-[A-Z0-9]+$/i.test(cfg.gtm) && !window.__melkGtmLoaded) {
                        window.__melkGtmLoaded = true;
                        window.dataLayer = window.dataLayer || [];
                        window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
                        const s = document.createElement('script');
                        s.async = true;
                        s.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(cfg.gtm);
                        document.head.appendChild(s);
                    }
                },
            };
        }

        // Unified Public Lead Submitter: Silent CSRF 419 Auto-Refresh + Friendly Localized Errors + Branded SweetAlert2 + Pixel/CAPI Deduplication
        window.melkSubmitLead = async function (endpoint, payload, locale) {
            const isEn = locale === 'en';
            const csrfEndpoint = '{{ route('public.csrf') }}';
            const pixelEventId = 'melk_lead_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 9);
            payload = { ...payload, pixel_event_id: pixelEventId };

            const getToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
            const setToken = (t) => {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta && t) meta.setAttribute('content', t);
            };

            const doPost = async () => fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getToken(),
                },
                body: JSON.stringify(payload),
            });

            const friendlyError = (status, rawMsg) => {
                if (status === 429) {
                    if (rawMsg && !/too many attempts/i.test(String(rawMsg))) {
                        return rawMsg;
                    }
                    return isEn
                        ? 'Too many requests in a short time. Please wait a minute and try again.'
                        : 'تم إرسال عدة طلبات في وقت قصير، يرجى الانتظار دقيقة ثم المحاولة مجدداً.';
                }
                if (status === 419 || /csrf/i.test(String(rawMsg || ''))) {
                    return isEn
                        ? 'Your session refreshed automatically. Please click submit once more.'
                        : 'تم تجديد جلسة الصفحة تلقائياً، يرجى الضغط على إرسال مرة أخرى.';
                }
                if (status >= 500) {
                    return isEn
                        ? 'A temporary server issue occurred. Please try again shortly.'
                        : 'حدث خطأ مؤقت، يرجى المحاولة مرة أخرى بعد لحظات.';
                }
                return rawMsg || (isEn ? 'Please check your details and try again.' : 'يرجى مراجعة البيانات المدخلة والمحاولة مرة أخرى.');
            };

            try {
                let res = await doPost();

                // Transparently refresh CSRF token and retry once if session rotated in another tab
                if (res.status === 419) {
                    const tokRes = await fetch(csrfEndpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    if (tokRes.ok) {
                        const tokData = await tokRes.json();
                        if (tokData.token) {
                            setToken(tokData.token);
                            res = await doPost();
                        }
                    }
                }

                let data = {};
                try { data = await res.json(); } catch (_) {}

                if (!res.ok) {
                    const firstValidationErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                    const errMsg = firstValidationErr || friendlyError(res.status, data.message);
                    if (window.melkTrack) {
                        window.melkTrack('form_error', { target_label: payload.source_page || 'form' });
                    }
                    if (window.MelkSwal) {
                        window.MelkSwal.error(
                            isEn ? 'Please Check Your Input' : 'تعذّر إرسال الطلب',
                            errMsg
                        );
                    }
                    return { ok: false, message: errMsg };
                }

                if (window.melkTrack) {
                    window.melkTrack('lead_submitted', { target_label: payload.source_page || 'form' });
                }
                if (typeof window.fbq === 'function') {
                    try { window.fbq('track', 'Lead', { content_name: payload.source_page || 'MELK Lead' }, { eventID: pixelEventId }); } catch (_) {}
                }
                if (typeof window.gtag === 'function') {
                    try { window.gtag('event', 'generate_lead', { event_category: 'lead', event_label: payload.source_page || 'form' }); } catch (_) {}
                }

                const okMsg = data.message || (isEn
                    ? 'Thank you! Your interest has been registered and our team will contact you shortly.'
                    : 'تم تسجيل اهتمامك بنجاح! سيتواصل معك فريق مِلك قريباً بكل التفاصيل.');

                if (window.MelkSwal) {
                    window.MelkSwal.success(
                        isEn ? 'Registered Successfully!' : 'تم تسجيل طلبك بنجاح!',
                        okMsg
                    );
                }

                return { ok: true, message: okMsg, data };
            } catch (e) {
                const netErr = isEn ? 'Connection error. Please check your internet and try again.' : 'حدث خطأ في الاتصال، يرجى المحاولة مرة أخرى.';
                if (window.MelkSwal) {
                    window.MelkSwal.error(isEn ? 'Connection Issue' : 'مشكلة في الاتصال', netErr);
                }
                return { ok: false, message: netErr };
            }
        };
    </script>

    <script>
        window.__MELK_TRACKER__ = {
            enabled: {{ (bool) ($tracking['first_party_enabled'] ?? true) ? 'true' : 'false' }},
            endpoint: @js(route('public.tracking.store')),
            locale: @js($locale)
        };
    </script>
    <script src="{{ asset('js/melk-tracker.js') }}?v={{ file_exists(public_path('js/melk-tracker.js')) ? filemtime(public_path('js/melk-tracker.js')) : '1' }}" defer></script>

    @stack('scripts')
</body>
</html>
