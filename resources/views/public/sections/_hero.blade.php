@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $heroImagePath = (string) data_get($cms->all(), 'hero.image_path', '');
    $heroImageUrl = $heroImagePath !== '' ? \Illuminate\Support\Facades\Storage::disk('public')->url($heroImagePath) : null;
@endphp

@if($heroImageUrl)
    @push('head')
        <link rel="preload" as="image" href="{{ $heroImageUrl }}" fetchpriority="high">
    @endpush
@endif

<section data-melk-section="hero" class="relative py-8 sm:py-10 lg:py-8 lg:min-h-[calc(100svh-69px)] flex items-center bg-melk-cream overflow-hidden">
    {{-- Whisper-Quiet Architectural Cream Canvas Ambience --}}
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute inset-0 melk-login-grid opacity-60"></div>
        <div class="melk-ambient-a absolute -top-28 -end-20 w-[24rem] h-[24rem] rounded-full bg-melk-pistachio/35 blur-3xl"></div>
        <div class="melk-ambient-b absolute -bottom-32 -start-24 w-[26rem] h-[26rem] rounded-full bg-melk-sage/70 blur-3xl"></div>
    </div>

    <div class="relative z-10 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 lg:gap-10 items-center">
            {{-- Editorial Story Copy + Above-the-Fold Quick Lead Form (100% Dynamic from CMS) --}}
            <div class="lg:col-span-7 space-y-3.5 sm:space-y-4">
                <p class="melk-stagger melk-delay-1 inline-flex items-center gap-2 text-xs sm:text-sm font-extrabold text-melk-terracotta tracking-wide">
                    <span class="relative flex h-2.5 w-2.5 shrink-0">
                        <span class="melk-status-ping absolute inline-flex h-full w-full rounded-full bg-melk-terracotta opacity-60"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-melk-terracotta"></span>
                    </span>
                    <span>{{ $cms->text('hero.eyebrow', $locale) }}</span>
                </p>

                <h1 class="melk-stagger melk-delay-2 text-2xl sm:text-4xl lg:text-[2.65rem] font-black text-melk-ink leading-[1.18] tracking-tight">
                    {{ $cms->text('hero.title', $locale) }}
                </h1>

                <div class="melk-stagger melk-delay-3 flex flex-wrap items-baseline gap-x-3.5 gap-y-1">
                    <span class="text-3xl sm:text-4xl font-black text-melk-emerald relative">
                        {{ __('brand_name') }}
                        <span class="block h-1 w-full rounded-full bg-melk-pistachio mt-0.5"></span>
                    </span>
                    <span class="text-base sm:text-lg font-bold text-melk-emerald/85">
                        {{ data_get($siteSettings, "branding.tagline.{$locale}", __('brand_tagline')) }}
                    </span>
                </div>

                <p class="melk-stagger melk-delay-4 text-sm sm:text-[15px] text-melk-muted leading-relaxed max-w-2xl">
                    {{ $cms->text('hero.description', $locale) }}
                </p>

                {{-- Primary & Secondary Dynamic CTAs (Clean, Calm, High-Contrast Executive Focal CTA) --}}
                <div class="melk-stagger melk-delay-5 flex flex-wrap items-center gap-3 pt-1">
                    <a
                        href="#register-interest"
                        data-melk-track-cta="hero_register_interest"
                        class="melk-btn-primary melk-hero-cta-attention group inline-flex items-center justify-center gap-2.5 min-h-[48px] px-7 py-2.5 rounded-xl bg-melk-emerald text-white font-black text-sm sm:text-[15px] hover:bg-melk-emerald-dark ring-2 ring-melk-pistachio ring-offset-2 ring-offset-melk-cream shadow-[0_12px_28px_-10px_rgba(18,65,45,0.5)]"
                    >
                        <span>{{ $cms->text('hero.cta_primary', $locale) }}</span>
                        <svg class="w-4 h-4 text-melk-pistachio rtl:rotate-180 transition-transform duration-300 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </a>
                    <a
                        href="#how-it-works"
                        class="melk-btn-secondary inline-flex items-center justify-center gap-2 min-h-[48px] px-5 py-2.5 rounded-xl border border-melk-emerald/25 bg-white/90 text-melk-emerald font-bold text-sm hover:bg-melk-sage"
                    >
                        <span>{{ $cms->text('hero.cta_secondary', $locale) }}</span>
                    </a>
                </div>

                {{-- Above-the-Fold Quick Lead Capture Card --}}
                <div
                    x-data="{
                        full_name: '',
                        phone: '',
                        website_url: '',
                        submitting: false,
                        done: false,
                        error: '',
                        async send() {
                            this.submitting = true; this.error = '';
                            try {
                                const result = await window.melkSubmitLead('{{ route('public.leads.store') }}', {
                                    full_name: this.full_name,
                                    phone: this.phone,
                                    website_url: this.website_url,
                                    source_page: 'hero',
                                    locale: '{{ $locale }}',
                                    utm_source: sessionStorage.getItem('melk_utm_source') || '',
                                    utm_medium: sessionStorage.getItem('melk_utm_medium') || '',
                                    utm_campaign: sessionStorage.getItem('melk_utm_campaign') || ''
                                }, '{{ $locale }}');
                                if (!result.ok) return;
                                this.full_name = '';
                                this.phone = '';
                            } finally {
                                this.submitting = false;
                            }
                        }
                    }"
                    class="mt-2 p-4 rounded-2xl bg-white border border-melk-sage-border shadow-[var(--shadow-melk-card)]"
                >
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <span class="text-xs sm:text-sm font-extrabold text-melk-emerald">
                            {{ $cms->text('hero.quick_form_title', $locale) }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-extrabold shrink-0">
                            {{ $cms->text('hero.quick_form_badge', $locale) }}
                        </span>
                    </div>

                    <template x-if="done">
                        <div class="flex items-center gap-3 p-3 rounded-xl bg-melk-sage text-melk-emerald text-sm font-bold">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            <span>{{ __('form_success_title') }} {{ __('form_success_body') }}</span>
                        </div>
                    </template>

                    <form x-show="!done" @submit.prevent="send()" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                        <input type="text" x-model="website_url" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                        <input type="text" required x-model="full_name" placeholder="{{ __('form_name_placeholder') }}" class="sm:col-span-4 min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">
                        <input type="tel" required dir="ltr" x-model="phone" placeholder="{{ __('form_phone_placeholder') }}" class="sm:col-span-4 min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm text-start">
                        <button type="submit" :disabled="submitting" class="melk-btn-primary sm:col-span-4 min-h-[44px] px-4 rounded-xl bg-melk-emerald text-white font-extrabold text-sm hover:bg-melk-emerald-dark cursor-pointer disabled:opacity-60">
                            <span x-show="!submitting">{{ $cms->text('hero.quick_form_button', $locale) }}</span>
                            <span x-show="submitting" x-cloak>{{ __('form_sending') }}</span>
                        </button>
                    </form>
                    <p x-show="error" x-text="error" class="mt-2 text-xs font-bold text-rose-600"></p>
                </div>
            </div>

            {{-- Photorealistic Architectural Residence Card + Luxury Hover Choreography --}}
            <div class="lg:col-span-5">
                <div class="melk-hero-media group relative rounded-[1.75rem] overflow-hidden bg-melk-emerald p-5 sm:p-6 min-h-[380px] lg:min-h-[440px] flex flex-col justify-between shadow-[var(--shadow-melk-elevated)] border border-melk-emerald/15">
                    @if($heroImageUrl)
                        <img
                            src="{{ $heroImageUrl }}"
                            alt="{{ $cms->text('hero.title', $locale) }}"
                            width="640"
                            height="440"
                            fetchpriority="high"
                            decoding="async"
                            class="melk-hero-media-img absolute inset-0 w-full h-full object-cover"
                        >
                        <div class="absolute inset-0 bg-gradient-to-t from-melk-emerald-dark/85 via-melk-emerald/25 to-melk-emerald-dark/45 transition-opacity duration-500 group-hover:opacity-90"></div>
                    @endif

                    {{-- Architectural Glass Sheen Sweep on Hover --}}
                    <div class="melk-hero-sheen z-[5]" aria-hidden="true"></div>

                    <div class="relative z-10 flex items-center justify-between gap-3 transition-transform duration-500 ease-out group-hover:-translate-y-0.5">
                        <span class="px-3.5 py-1.5 rounded-full bg-melk-emerald-dark/80 backdrop-blur-md text-white text-xs font-bold border border-white/25 shadow-sm transition-colors duration-300 group-hover:border-melk-pistachio/50">
                            {{ $cms->text('hero.card_badge', $locale) }}
                        </span>
                        <span class="relative overflow-hidden px-3.5 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-xs font-black tabular-nums shadow-md transition-transform duration-300 group-hover:scale-105">
                            {{ $isRtl ? 'توفير حتى ' : 'Save up to ' }}{{ number_format((float) $initialCalc['saving_percent'], 0) }}%
                            <span class="melk-sheen-bar pointer-events-none absolute inset-0 bg-[linear-gradient(105deg,transparent_32%,rgba(255,255,255,0.75)_50%,transparent_68%)]" aria-hidden="true"></span>
                        </span>
                    </div>

                    <div class="relative z-10 rounded-2xl bg-melk-cream/95 backdrop-blur-md p-3.5 sm:p-4 shadow-xl border border-white transition-all duration-500 ease-out group-hover:-translate-y-1.5 group-hover:bg-white group-hover:border-melk-pistachio/80 group-hover:shadow-2xl">
                        <div class="grid grid-cols-11 items-center gap-2 text-center">
                            <div class="col-span-5">
                                <p class="text-[11px] font-bold text-melk-muted">{{ $cms->text('hero.card_trad_label', $locale) }}</p>
                                <p class="mt-0.5 text-sm sm:text-base font-extrabold text-melk-terracotta line-through tabular-nums">
                                    {{ number_format($initialCalc['market_price_egp']) }} {{ __('currency_egp') }}
                                </p>
                                <p class="text-[10px] text-melk-muted">{{ $cms->text('hero.card_trad_sub', $locale) }}</p>
                            </div>
                            <div class="col-span-1 flex justify-center text-melk-terracotta transition-transform duration-300 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1">
                                <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                            </div>
                            <div class="col-span-5">
                                <p class="text-[11px] font-extrabold text-melk-emerald">{{ __('brand_name') }}</p>
                                <p class="mt-0.5 text-base sm:text-lg font-black text-melk-emerald tabular-nums transition-transform duration-300 group-hover:scale-105">
                                    {{ number_format($initialCalc['melk_price_egp']) }} {{ __('currency_egp') }}
                                </p>
                                <p class="text-[10px] text-melk-emerald/75 font-semibold">{{ $cms->text('hero.card_melk_sub', $locale) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
