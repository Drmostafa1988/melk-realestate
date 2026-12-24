@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $rows = $cms->list('comparison.rows');
@endphp

<section data-melk-section="comparison" class="py-16 sm:py-20 lg:py-24 bg-melk-cream">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12 space-y-3">
            <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('comparison.eyebrow', $locale) }}</p>
            <h2 class="text-3xl sm:text-4xl font-black text-melk-ink">{{ $cms->text('comparison.title', $locale) }}</h2>
            <p class="text-sm sm:text-base text-melk-muted">{{ $cms->text('comparison.subtitle', $locale) }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div data-melk-reveal class="melk-card-lift rounded-3xl overflow-hidden bg-melk-sage/75 border border-melk-sage-border hover:border-melk-emerald/45 shadow-[var(--shadow-melk-card)]">
                <div class="bg-melk-emerald px-6 py-5 text-white flex items-center justify-between">
                    <h3 class="text-2xl font-black">{{ __('brand_name') }}</h3>
                    <span class="px-3 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-xs font-extrabold">{{ $cms->text('comparison.melk_badge', $locale) }}</span>
                </div>
                <ul class="divide-y divide-melk-emerald/10">
                    @foreach($rows as $row)
                        <li class="group px-6 py-4 flex items-center gap-3 text-sm sm:text-base font-bold text-melk-ink transition-colors duration-200 hover:bg-melk-pistachio/25">
                            <span class="w-6 h-6 rounded-full bg-melk-emerald/15 text-melk-emerald flex items-center justify-center shrink-0 transition-all duration-200 group-hover:bg-melk-emerald group-hover:text-melk-pistachio group-hover:scale-110">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            </span>
                            <span class="transition-transform duration-200 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1">{{ $isRtl ? ($row['melk_ar'] ?? '') : ($row['melk_en'] ?? $row['melk_ar'] ?? '') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div data-melk-reveal style="--reveal-delay: 100ms" class="melk-card-lift rounded-3xl overflow-hidden bg-white border border-melk-sand shadow-[var(--shadow-melk-card)]">
                <div class="bg-melk-sand px-6 py-5 text-melk-ink flex items-center justify-between">
                    <h3 class="text-xl sm:text-2xl font-extrabold">{{ $cms->text('comparison.trad_title', $locale) }}</h3>
                    <span class="px-3 py-1 rounded-full bg-white/80 text-melk-muted text-xs font-bold">{{ $cms->text('comparison.trad_badge', $locale) }}</span>
                </div>
                <ul class="divide-y divide-melk-sand/70">
                    @foreach($rows as $row)
                        <li class="px-6 py-4 flex items-center gap-3 text-sm sm:text-base font-medium text-melk-muted transition-colors duration-200 hover:bg-melk-alabaster">
                            <span class="w-6 h-6 rounded-full bg-melk-cream text-melk-muted/70 flex items-center justify-center shrink-0 text-xs font-bold">–</span>
                            <span>{{ $isRtl ? ($row['trad_ar'] ?? '') : ($row['trad_en'] ?? $row['trad_ar'] ?? '') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>
