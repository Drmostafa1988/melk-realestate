@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $turnstile = app(\App\Services\TurnstileService::class);
    $budgetOptions = [
        ['value' => 'أقل من 1 مليون', 'label' => __('budget_under_1m')],
        ['value' => '1-1.5 مليون', 'label' => __('budget_1_1_5m')],
        ['value' => '1.5-2 مليون', 'label' => __('budget_1_5_2m')],
        ['value' => '2-3 مليون', 'label' => __('budget_2_3m')],
        ['value' => 'أكثر من 3 مليون', 'label' => __('budget_over_3m')],
    ];
    $propertyTypes = \App\Enums\PropertyType::cases();
    $timelines = \App\Enums\TargetTimeline::cases();
@endphp

{{-- Figma Section 17: "خلينا نعرفك" Rich Lead Qualification Form --}}
<section id="register-interest" class="py-16 sm:py-20 lg:py-24 bg-melk-cream border-t border-melk-sand/70 scroll-mt-20">
    <div
        x-data="melkFullLeadForm('{{ route('public.leads.store') }}', '{{ $locale }}')"
        @melk-apply-budget.window="applyCalculatorBudget($event.detail.budget)"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"
    >
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            {{-- Side Intro + "وبعدها؟" Card (Matches Figma Right Column in RTL) --}}
            <div class="lg:col-span-4 space-y-6">
                <div class="space-y-3">
                    <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('lead_form.eyebrow', $locale) }}</p>
                    <h2 class="text-3xl sm:text-4xl font-black text-melk-ink">{{ $cms->text('lead_form.title', $locale) }}</h2>
                    <p class="text-sm sm:text-base text-melk-muted leading-relaxed">{{ $cms->text('lead_form.description', $locale) }}</p>
                </div>

                <div class="rounded-3xl bg-melk-sage/75 border border-melk-sage-border p-6 space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-white text-melk-emerald flex items-center justify-center shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
                    </div>
                    <h3 class="text-lg font-extrabold text-melk-emerald">{{ $cms->text('lead_form.next_title', $locale) }}</h3>
                    <p class="text-sm text-melk-ink/80 leading-relaxed">{{ $cms->text('lead_form.next_body', $locale) }}</p>
                </div>
            </div>

            {{-- Form Surface Card (Exact Figma Fields) --}}
            <div class="lg:col-span-8 rounded-3xl bg-white p-6 sm:p-8 lg:p-10 border border-melk-sand shadow-[var(--shadow-melk-card)]">
                <template x-if="submitted">
                    <div class="py-12 text-center space-y-4">
                        <div class="w-16 h-16 mx-auto rounded-full bg-melk-pistachio text-melk-emerald flex items-center justify-center">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                        </div>
                        <h3 class="text-2xl font-black text-melk-emerald">{{ __('form_success_title') }}</h3>
                        <p class="text-sm sm:text-base text-melk-muted max-w-md mx-auto" x-text="successMessage || @js(__('form_success_body'))"></p>
                    </div>
                </template>

                <form x-show="!submitted" @submit.prevent="submit()" class="space-y-6">
                    {{-- Honeypot --}}
                    <input type="text" x-model="form.website_url" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs sm:text-sm font-extrabold text-melk-ink mb-2">{{ __('form_name') }} *</label>
                            <input type="text" required x-model="form.full_name" placeholder="{{ __('form_name_placeholder') }}" class="w-full min-h-[48px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald focus:ring-2 focus:ring-melk-emerald/15 outline-none text-sm">
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-extrabold text-melk-ink mb-2">{{ __('form_phone') }} *</label>
                            <input type="tel" required dir="ltr" x-model="form.phone" placeholder="{{ __('form_phone_placeholder') }}" class="w-full min-h-[48px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald focus:ring-2 focus:ring-melk-emerald/15 outline-none text-sm text-start">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs sm:text-sm font-extrabold text-melk-ink mb-2">{{ __('form_city') }}</label>
                            <input type="text" x-model="form.preferred_city" placeholder="{{ __('form_city_placeholder') }}" class="w-full min-h-[48px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald focus:ring-2 focus:ring-melk-emerald/15 outline-none text-sm">
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-extrabold text-melk-ink mb-2">{{ __('form_email') }}</label>
                            <input type="email" dir="ltr" x-model="form.email" placeholder="{{ __('form_email_placeholder') }}" class="w-full min-h-[48px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald focus:ring-2 focus:ring-melk-emerald/15 outline-none text-sm text-start">
                        </div>
                    </div>

                    {{-- Approximate Budget Radio Pills --}}
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2.5">
                            <label class="text-xs sm:text-sm font-extrabold text-melk-ink">{{ __('form_budget') }}</label>
                            <span x-show="form.calculator_budget_egp" class="text-xs font-extrabold text-melk-emerald bg-melk-pistachio/70 px-2.5 py-0.5 rounded-full tabular-nums">
                                {{ $isRtl ? 'من الحاسبة: ' : 'From slider: ' }}<span x-text="Number(form.calculator_budget_egp).toLocaleString('en-US')"></span> {{ __('currency_egp') }}
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach($budgetOptions as $opt)
                                <button
                                    type="button"
                                    @click="form.budget_tier = @js($opt['value'])"
                                    class="min-h-[42px] px-4 py-2 rounded-xl border text-xs sm:text-sm font-bold transition cursor-pointer"
                                    :class="form.budget_tier === @js($opt['value']) ? 'bg-melk-emerald text-white border-melk-emerald shadow-xs' : 'bg-white text-melk-ink border-melk-sand hover:border-melk-emerald/40'"
                                >
                                    {{ $opt['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Property Type Pills --}}
                    <div>
                        <label class="block text-xs sm:text-sm font-extrabold text-melk-ink mb-2.5">{{ __('form_property_type') }}</label>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach($propertyTypes as $pt)
                                <button
                                    type="button"
                                    @click="form.property_type = '{{ $pt->value }}'"
                                    class="min-h-[42px] px-5 py-2 rounded-xl border text-xs sm:text-sm font-bold transition cursor-pointer"
                                    :class="form.property_type === '{{ $pt->value }}' ? 'bg-melk-emerald text-white border-melk-emerald shadow-xs' : 'bg-white text-melk-ink border-melk-sand hover:border-melk-emerald/40'"
                                >
                                    {{ $pt->label($locale) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Target Timeline Pills --}}
                    <div>
                        <label class="block text-xs sm:text-sm font-extrabold text-melk-ink mb-2.5">{{ __('form_timeline') }}</label>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach($timelines as $tl)
                                <button
                                    type="button"
                                    @click="form.target_timeline = '{{ $tl->value }}'"
                                    class="min-h-[42px] px-4 py-2 rounded-xl border text-xs sm:text-sm font-bold transition cursor-pointer"
                                    :class="form.target_timeline === '{{ $tl->value }}' ? 'bg-melk-emerald text-white border-melk-emerald shadow-xs' : 'bg-white text-melk-ink border-melk-sand hover:border-melk-emerald/40'"
                                >
                                    {{ $tl->label($locale) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @if($turnstile->isEnabled())
                        <div class="cf-turnstile" data-sitekey="{{ $turnstile->siteKey() }}"></div>
                    @endif

                    <p x-show="error" x-text="error" class="text-xs sm:text-sm font-bold text-rose-700 bg-rose-50 px-4 py-3 rounded-xl"></p>

                    <div class="pt-2 space-y-3">
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="melk-btn-primary group w-full sm:w-auto min-h-[52px] px-8 py-3.5 rounded-2xl bg-melk-emerald text-white font-extrabold text-sm sm:text-base hover:bg-melk-emerald-dark shadow-lg shadow-melk-emerald/15 inline-flex items-center justify-center gap-2.5 cursor-pointer disabled:opacity-60"
                        >
                            <span x-show="!submitting">{{ $cms->text('lead_form.submit_label', $locale) }}</span>
                            <span x-show="submitting" x-cloak>{{ __('form_sending') }}</span>
                            <svg x-show="!submitting" class="w-4 h-4 text-melk-pistachio rtl:rotate-180 transition-transform duration-300 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </button>
                        <p class="text-xs text-melk-muted">{{ $cms->text('lead_form.disclaimer', $locale) }}</p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
    function melkFullLeadForm(endpoint, locale) {
        return {
            submitting: false,
            submitted: false,
            successMessage: '',
            error: '',
            form: {
                full_name: '',
                phone: '',
                email: '',
                preferred_city: '',
                budget_tier: '2-3 مليون',
                calculator_budget_egp: null,
                property_type: 'apartment',
                target_timeline: 'soon',
                source_page: 'landing_form',
                website_url: '',
            },

            applyCalculatorBudget(val) {
                const n = Number(val || 0);
                this.form.calculator_budget_egp = n;
                this.form.source_page = 'calculator';
                if (n < 1000000) this.form.budget_tier = 'أقل من 1 مليون';
                else if (n <= 1500000) this.form.budget_tier = '1-1.5 مليون';
                else if (n <= 2000000) this.form.budget_tier = '1.5-2 مليون';
                else if (n <= 3000000) this.form.budget_tier = '2-3 مليون';
                else this.form.budget_tier = 'أكثر من 3 مليون';
            },

            async submit() {
                this.submitting = true;
                this.error = '';
                const turnstileEl = document.querySelector('#register-interest [name="cf-turnstile-response"]');
                try {
                    const result = await window.melkSubmitLead(endpoint, {
                        ...this.form,
                        locale,
                        'cf-turnstile-response': turnstileEl ? turnstileEl.value : '',
                        utm_source: sessionStorage.getItem('melk_utm_source') || '',
                        utm_medium: sessionStorage.getItem('melk_utm_medium') || '',
                        utm_campaign: sessionStorage.getItem('melk_utm_campaign') || '',
                        utm_content: sessionStorage.getItem('melk_utm_content') || '',
                        utm_term: sessionStorage.getItem('melk_utm_term') || '',
                    }, locale);
                    if (!result.ok) return;
                    this.form.full_name = '';
                    this.form.phone = '';
                    this.form.email = '';
                    this.form.preferred_city = '';
                } finally {
                    this.submitting = false;
                }
            },
        };
    }
</script>
@endpush
