@extends('public.layouts.public')

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $whatsappNumber = preg_replace('/\D+/', '', (string) data_get($siteSettings, 'contact.whatsapp_number', '201000000000')) ?: '201000000000';
@endphp

@section('content')
<section class="bg-melk-emerald text-white py-14 sm:py-18">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <p class="text-xs sm:text-sm font-extrabold text-melk-pistachio">{{ $cms->text('page_contact.eyebrow', $locale) }}</p>
        <h1 class="mt-2 text-3xl sm:text-4xl lg:text-5xl font-black">{{ $cms->text('page_contact.title', $locale) }}</h1>
        <p class="mt-3 text-sm sm:text-base text-white/80 max-w-2xl">{{ $cms->text('page_contact.subtitle', $locale) }}</p>
    </div>
</section>

<section class="py-12 sm:py-16 bg-melk-cream">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
        {{-- Contact Cards --}}
        <div class="lg:col-span-5 space-y-4">
            <div class="rounded-3xl bg-white p-6 border border-melk-sand shadow-[var(--shadow-melk-card)] space-y-5">
                @if(!empty(data_get($siteSettings, 'contact.phone_primary')))
                    <div>
                        <p class="text-xs font-extrabold text-melk-terracotta">{{ __('contact_phone') }}</p>
                        <a href="tel:{{ data_get($siteSettings, 'contact.phone_primary') }}" dir="ltr" class="mt-1 inline-block text-lg font-black text-melk-emerald hover:underline tabular-nums">
                            {{ data_get($siteSettings, 'contact.phone_primary') }}
                        </a>
                    </div>
                @endif
                @if(!empty(data_get($siteSettings, 'contact.email')))
                    <div class="pt-4 border-t border-melk-cream">
                        <p class="text-xs font-extrabold text-melk-terracotta">{{ __('contact_email') }}</p>
                        <a href="mailto:{{ data_get($siteSettings, 'contact.email') }}" class="mt-1 inline-block text-base font-bold text-melk-ink hover:text-melk-emerald">
                            {{ data_get($siteSettings, 'contact.email') }}
                        </a>
                    </div>
                @endif
                <div class="pt-4 border-t border-melk-cream">
                    <p class="text-xs font-extrabold text-melk-terracotta">{{ __('contact_office') }}</p>
                    <p class="mt-1 text-sm font-bold text-melk-ink">{{ data_get($siteSettings, "contact.address.{$locale}") }}</p>
                </div>
                <div class="pt-4 border-t border-melk-cream">
                    <p class="text-xs font-extrabold text-melk-terracotta">{{ __('contact_hours') }}</p>
                    <p class="mt-1 text-sm text-melk-muted font-semibold">{{ data_get($siteSettings, "contact.working_hours.{$locale}") }}</p>
                </div>
                <div class="pt-4 border-t border-melk-cream">
                    <a href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener noreferrer" class="w-full min-h-[46px] rounded-xl bg-melk-emerald text-white font-extrabold text-sm flex items-center justify-center gap-2 hover:bg-melk-emerald-dark border border-melk-pistachio/30 shadow-sm transition">
                        <svg class="w-5 h-5 text-melk-pistachio shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.92c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.18-1.24-6.17-3.47-8.42ZM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.74.98 1-3.65-.24-.38a9.86 9.86 0 0 1-1.51-5.24c0-5.46 4.44-9.9 9.9-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.46-4.44 9.88-9.9 9.88Zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.08.15.2 2.1 3.21 5.09 4.5.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/></svg>
                        <span>{{ __('cta_whatsapp_us') }}</span>
                    </a>
                </div>
            </div>

            @if($mapEmbedUrl)
                <div class="rounded-3xl overflow-hidden border border-melk-sand aspect-[16/10] bg-white">
                    <iframe src="{{ $mapEmbedUrl }}" class="w-full h-full" style="border:0;" loading="lazy" allowfullscreen></iframe>
                </div>
            @endif
        </div>

        {{-- Contact Form --}}
        <div
            x-data="{
                full_name: '', phone: '', email: '', preferred_city: '', message: '', website_url: '',
                submitting: false, done: false, error: '',
                async send() {
                    this.submitting = true; this.error = '';
                    try {
                        const result = await window.melkSubmitLead('{{ route('public.leads.store') }}', {
                            full_name: this.full_name, phone: this.phone, email: this.email, preferred_city: this.preferred_city,
                            message: this.message, website_url: this.website_url, source_page: 'contact', locale: '{{ $locale }}',
                            utm_source: sessionStorage.getItem('melk_utm_source') || '', utm_campaign: sessionStorage.getItem('melk_utm_campaign') || ''
                        }, '{{ $locale }}');
                        if (!result.ok) return;
                        this.full_name = ''; this.phone = ''; this.email = ''; this.preferred_city = ''; this.message = '';
                    } finally { this.submitting = false; }
                }
            }"
            class="lg:col-span-7 rounded-3xl bg-white p-6 sm:p-10 border border-melk-sand shadow-[var(--shadow-melk-card)]"
        >
            <template x-if="done">
                <div class="py-12 text-center space-y-3">
                    <div class="w-16 h-16 mx-auto rounded-full bg-melk-pistachio text-melk-emerald flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    </div>
                    <h2 class="text-2xl font-black text-melk-emerald">{{ __('form_success_title') }}</h2>
                    <p class="text-sm text-melk-muted">{{ __('form_success_body') }}</p>
                </div>
            </template>

            <form x-show="!done" @submit.prevent="send()" class="space-y-5">
                <input type="text" x-model="website_url" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold text-melk-ink mb-2">{{ __('form_name') }} *</label>
                        <input type="text" required x-model="full_name" placeholder="{{ __('form_name_placeholder') }}" class="w-full min-h-[48px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-melk-ink mb-2">{{ __('form_phone') }} *</label>
                        <input type="tel" required dir="ltr" x-model="phone" placeholder="{{ __('form_phone_placeholder') }}" class="w-full min-h-[48px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm text-start">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold text-melk-ink mb-2">{{ __('form_email') }}</label>
                        <input type="email" dir="ltr" x-model="email" placeholder="{{ __('form_email_placeholder') }}" class="w-full min-h-[48px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm text-start">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-melk-ink mb-2">{{ __('form_city') }}</label>
                        <input type="text" x-model="preferred_city" placeholder="{{ __('form_city_placeholder') }}" class="w-full min-h-[48px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-melk-ink mb-2">{{ __('form_message') }}</label>
                    <textarea rows="4" x-model="message" placeholder="{{ __('form_message_placeholder') }}" class="w-full p-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm"></textarea>
                </div>
                <p x-show="error" x-text="error" class="text-xs font-bold text-rose-600"></p>
                <button type="submit" :disabled="submitting" class="w-full sm:w-auto min-h-[50px] px-8 rounded-2xl bg-melk-emerald text-white font-extrabold text-sm hover:bg-melk-emerald-dark transition cursor-pointer disabled:opacity-60">
                    <span x-show="!submitting">{{ $cms->text('page_contact.form_button', $locale) }}</span>
                    <span x-show="submitting" x-cloak>{{ __('form_sending') }}</span>
                </button>
            </form>
        </div>
    </div>
</section>
@endsection
