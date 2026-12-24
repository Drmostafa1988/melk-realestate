@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $disclaimer = data_get($calculatorConfig, "disclaimer.{$locale}", '');
@endphp

{{-- Figma Section 05 (Pistachio Lime #D7ECA7) + Silky-Smooth Animated Dual-Mode Savings Slider --}}
<section id="calculator" class="bg-melk-pistachio py-16 sm:py-20 lg:py-24 scroll-mt-20">
    <div
        x-data="melkSavingsCalculator(@js($calculatorConfig), '{{ $locale }}', {{ $isRtl ? 'true' : 'false' }})"
        x-init="init()"
        class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8"
    >
        <div data-melk-reveal class="text-center mb-10">
            <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('calculator_copy.eyebrow', $locale) }}</p>
            <h2 class="mt-2.5 text-3xl sm:text-4xl lg:text-5xl font-black text-melk-ink leading-[1.35]">{{ $cms->text('calculator_copy.title', $locale) }}</h2>
            <p class="mt-4 sm:mt-5 text-sm sm:text-base text-melk-ink/80 max-w-2xl mx-auto leading-relaxed">{{ $cms->text('calculator_copy.subtitle', $locale) }}</p>
        </div>

        {{-- Dynamic Side-by-Side Numbers with Smooth 60fps Rolling Tween --}}
        <div data-melk-reveal style="--reveal-delay: 80ms" class="grid grid-cols-1 md:grid-cols-11 items-center gap-4 sm:gap-6 text-center mb-8">
            <div class="melk-card-lift md:col-span-5 rounded-3xl bg-white/75 backdrop-blur-sm p-6 border border-melk-emerald/10">
                <p class="text-xs sm:text-sm font-bold text-melk-ink/75">
                    {{ $isRtl ? 'النموذج التقليدي • سعر السوق' : 'Traditional Model • Market Price' }}
                </p>
                <p class="mt-2 text-3xl sm:text-4xl lg:text-5xl font-black text-melk-ink tabular-nums" x-text="formatNumber(displayBudget)"></p>
                <p class="mt-1 text-xs font-bold text-melk-ink/70">{{ __('currency_egp_full') }}</p>
            </div>

            <div class="md:col-span-1 flex justify-center text-melk-emerald">
                <span class="w-11 h-11 rounded-full bg-white/90 flex items-center justify-center shadow-sm transition-transform duration-300" :class="dragging ? 'scale-110 bg-melk-emerald text-melk-pistachio' : ''">
                    <svg class="w-6 h-6 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                </span>
            </div>

            <div class="melk-card-lift md:col-span-5 rounded-3xl bg-white p-6 border-2 border-melk-emerald shadow-[var(--shadow-melk-card)]">
                <p class="text-xs sm:text-sm font-extrabold text-melk-emerald">
                    {{ $isRtl ? 'مِلك • سعر مستهدف توضيحي' : 'MELK • Estimated Cost Target' }}
                </p>
                <p class="mt-2 text-3xl sm:text-4xl lg:text-5xl font-black text-melk-emerald tabular-nums" x-text="formatNumber(displayMelkPrice)"></p>
                <p class="mt-1 text-xs font-bold text-melk-emerald/75">{{ __('currency_egp_full') }}*</p>
            </div>
        </div>

        {{-- Dark Forest Savings Banner Pill with Subtle Shimmer --}}
        <div data-melk-reveal style="--reveal-delay: 140ms" class="relative overflow-hidden rounded-2xl bg-melk-emerald text-white px-6 py-5 sm:px-8 sm:py-6 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-xl mb-8 transition-transform duration-300" :class="dragging ? 'scale-[1.01]' : ''">
            <div class="melk-sheen-bar pointer-events-none absolute inset-0 bg-[linear-gradient(105deg,transparent_34%,rgba(215,236,167,0.14)_50%,transparent_66%)]" aria-hidden="true"></div>
            <div class="relative z-10 text-center sm:text-start">
                <p class="text-xs font-bold text-melk-pistachio/90">
                    {{ $isRtl ? 'التوفير المتوقع لك مع مِلك' : 'Your Estimated Direct Savings' }}
                </p>
                <p class="text-2xl sm:text-3xl lg:text-4xl font-black tabular-nums mt-0.5">
                    <span>{{ $isRtl ? 'وفّرت ' : 'Save ' }}</span>
                    <span class="text-melk-pistachio" x-text="formatNumber(displaySavings)"></span>
                    <span> {{ __('currency_egp_full') }}</span>
                </p>
            </div>
            <div class="relative z-10 flex flex-col items-center sm:items-end gap-1.5">
                <span class="px-4 py-1.5 rounded-full bg-melk-pistachio text-melk-emerald text-sm sm:text-base font-black tabular-nums shadow-sm">
                    {{ $isRtl ? 'توفير يصل إلى ' : 'Up to ' }}<span x-text="savingPercent"></span>%
                </span>
                <span x-show="activeBracketLabel" x-text="activeBracketLabel" class="text-xs font-semibold text-white/80"></span>
            </div>
        </div>

        {{-- Silky-Smooth Animated Track + Floating Tooltip Slider Card --}}
        <div data-melk-reveal style="--reveal-delay: 200ms" class="rounded-3xl bg-white/95 p-6 sm:p-8 shadow-[var(--shadow-melk-card)] border border-melk-emerald/10">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
                <div>
                    <h3 class="text-base sm:text-lg font-extrabold text-melk-ink">{{ $cms->text('calculator_copy.slider_title', $locale) }}</h3>
                    <p class="text-xs sm:text-sm text-melk-muted">{{ $cms->text('calculator_copy.slider_subtitle', $locale) }}</p>
                </div>
                <span class="inline-flex items-center self-start sm:self-center px-4 py-1.5 rounded-xl bg-melk-sage text-melk-emerald font-black text-sm tabular-nums border border-melk-sage-border transition-transform duration-200" :class="dragging ? 'scale-105 bg-melk-pistachio/80' : ''">
                    <span x-text="formatNumber(displayBudget)"></span>&nbsp;{{ __('currency_egp') }}
                </span>
            </div>

            {{-- Quick Preset Budget Pills for Instant Smooth Glide --}}
            <div class="flex flex-wrap items-center gap-2 mb-8">
                <template x-for="preset in quickPresets" :key="preset">
                    <button
                        type="button"
                        @click="setBudget(preset)"
                        class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold border transition-all duration-200 cursor-pointer tabular-nums"
                        :class="budget === preset ? 'bg-melk-emerald text-white border-melk-emerald shadow-sm -translate-y-0.5' : 'bg-melk-alabaster text-melk-ink border-melk-sand hover:border-melk-emerald/45 hover:bg-melk-sage/60'"
                        x-text="formatMillions(preset)"
                    ></button>
                </template>
            </div>

            {{-- Custom Layered Animated Progress Track + Floating Bubble + Accessible Native Range --}}
            <div class="relative pt-7 pb-2 select-none">
                {{-- Floating Tooltip Bubble Riding Smoothly With the Thumb --}}
                <div
                    class="pointer-events-none absolute top-0 z-10 transition-all duration-150 ease-out"
                    :style="thumbBubbleStyle"
                >
                    <div
                        class="inline-flex items-center px-2.5 py-1 rounded-lg bg-melk-emerald text-melk-pistachio text-[11px] font-black tabular-nums shadow-md whitespace-nowrap transition-transform duration-200"
                        :class="dragging ? 'scale-110 -translate-y-0.5' : ''"
                    >
                        <span x-text="formatMillions(budget)"></span>
                    </div>
                </div>

                {{-- Visual Track Layer --}}
                <div class="relative flex items-center">
                    <div class="pointer-events-none absolute inset-x-0 h-3 rounded-full bg-melk-sage border border-melk-emerald/10 overflow-hidden shadow-inner">
                        <div
                            class="melk-slider-fill h-full rounded-full"
                            :style="`width: ${fillPercent}%`"
                        ></div>
                    </div>

                    <input
                        type="range"
                        :min="cfg.min_budget_egp"
                        :max="cfg.max_budget_egp"
                        :step="cfg.step_egp"
                        x-model.number="budget"
                        @pointerdown="dragging = true"
                        @pointerup="dragging = false"
                        @pointercancel="dragging = false"
                        @blur="dragging = false"
                        @input="animateNumbers()"
                        aria-label="{{ __('nav_calculator') }}"
                        class="w-full melk-range"
                    >
                </div>
            </div>

            <div class="mt-2.5 flex items-center justify-between text-xs font-bold text-melk-muted tabular-nums">
                <span x-text="formatMillions(cfg.min_budget_egp)"></span>
                <span x-text="formatMillions(Math.round((cfg.min_budget_egp + cfg.max_budget_egp) / 2))"></span>
                <span x-text="formatMillions(cfg.max_budget_egp)"></span>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 pt-5 border-t border-melk-sand/70">
                <p class="text-xs text-melk-muted leading-relaxed">
                    * {{ $disclaimer }}
                </p>
                <button
                    type="button"
                    @click="applyToLeadForm()"
                    class="melk-btn-primary group shrink-0 w-full sm:w-auto min-h-[46px] px-6 py-3 rounded-xl bg-melk-emerald text-white font-extrabold text-sm hover:bg-melk-emerald-dark inline-flex items-center justify-center gap-2 cursor-pointer"
                >
                    <span>{{ $cms->text('calculator_copy.cta_button', $locale) }}</span>
                    <svg class="w-4 h-4 text-melk-pistachio rtl:rotate-180 transition-transform duration-300 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                </button>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
    function melkSavingsCalculator(cfg, locale, isRtl) {
        const initial = Number(cfg.default_budget_egp || 3000000);
        return {
            cfg,
            locale,
            isRtl,
            budget: initial,
            dragging: false,
            displayBudget: initial,
            displaySavings: 0,
            displayMelkPrice: 0,
            rafId: null,

            init() {
                this.displayBudget = this.budget;
                this.displaySavings = this.savings;
                this.displayMelkPrice = this.melkPrice;
            },

            get minVal() {
                return Number(this.cfg.min_budget_egp || 1500000);
            },

            get maxVal() {
                return Number(this.cfg.max_budget_egp || 9000000);
            },

            get fillPercent() {
                const span = Math.max(1, this.maxVal - this.minVal);
                return Math.min(100, Math.max(0, ((this.budget - this.minVal) / span) * 100));
            },

            get thumbBubbleStyle() {
                // Clamp slightly so bubble stays nicely inside card edges on min/max
                const pct = Math.min(93, Math.max(7, this.fillPercent));
                return this.isRtl
                    ? `right: ${pct}%; transform: translateX(50%);`
                    : `left: ${pct}%; transform: translateX(-50%);`;
            },

            get quickPresets() {
                const min = this.minVal;
                const max = this.maxVal;
                const step = Number(this.cfg.step_egp || 100000);
                const points = [0.15, 0.35, 0.6, 0.85].map((r) => {
                    const raw = min + (max - min) * r;
                    return Math.round(raw / step) * step;
                });
                return [...new Set([min, ...points, max])].slice(0, 5);
            },

            setBudget(val) {
                this.budget = Number(val);
                this.animateNumbers();
            },

            animateNumbers() {
                const targetB = this.budget;
                const targetS = this.savings;
                const targetM = this.melkPrice;
                const startB = this.displayBudget;
                const startS = this.displaySavings;
                const startM = this.displayMelkPrice;
                const duration = 260;
                const t0 = performance.now();

                if (this.rafId) cancelAnimationFrame(this.rafId);

                const tick = (now) => {
                    const p = Math.min(1, (now - t0) / duration);
                    const ease = 1 - Math.pow(1 - p, 3);
                    this.displayBudget = Math.round(startB + (targetB - startB) * ease);
                    this.displaySavings = Math.round(startS + (targetS - startS) * ease);
                    this.displayMelkPrice = Math.round(startM + (targetM - startM) * ease);
                    if (p < 1) {
                        this.rafId = requestAnimationFrame(tick);
                    }
                };
                this.rafId = requestAnimationFrame(tick);
            },

            get activeBracket() {
                if (this.cfg.mode !== 'tiered_brackets' || !Array.isArray(this.cfg.brackets) || this.cfg.brackets.length === 0) {
                    return null;
                }
                const found = this.cfg.brackets.find(b => this.budget >= Number(b.min_egp) && this.budget <= Number(b.max_egp));
                if (found) return found;
                return this.budget < Number(this.cfg.brackets[0].min_egp)
                    ? this.cfg.brackets[0]
                    : this.cfg.brackets[this.cfg.brackets.length - 1];
            },

            get savingPercent() {
                const pct = this.activeBracket
                    ? Number(this.activeBracket.saving_percent)
                    : Number(this.cfg.fixed_saving_percent || 55);
                return Math.round(pct * 10) / 10;
            },

            get activeBracketLabel() {
                if (!this.activeBracket) return '';
                return this.locale === 'en' ? (this.activeBracket.label_en || '') : (this.activeBracket.label_ar || '');
            },

            get savings() {
                return Math.round(this.budget * (this.savingPercent / 100));
            },

            get melkPrice() {
                return Math.max(0, this.budget - this.savings);
            },

            formatNumber(val) {
                return Number(val || 0).toLocaleString('en-US');
            },

            formatMillions(val) {
                const m = (Number(val) / 1000000).toFixed(1).replace(/\.0$/, '');
                return this.locale === 'en' ? `${m}M EGP` : `${m} مليون ج.م`;
            },

            applyToLeadForm() {
                window.dispatchEvent(new CustomEvent('melk-apply-budget', { detail: { budget: this.budget } }));
                const target = document.getElementById('register-interest');
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }
        };
    }
</script>
@endpush
