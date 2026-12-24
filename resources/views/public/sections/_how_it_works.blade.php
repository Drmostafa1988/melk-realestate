@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $steps = $cms->list('how.steps');
@endphp

<section id="how-it-works" class="py-16 sm:py-20 lg:py-24 bg-melk-cream scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-12">
            <div class="space-y-2">
                <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('how.eyebrow', $locale) }}</p>
                <h2 class="text-3xl sm:text-4xl font-black text-melk-ink">{{ $cms->text('how.title', $locale) }}</h2>
            </div>
            <p class="text-sm sm:text-base text-melk-muted max-w-xl">{{ $cms->text('how.subtitle', $locale) }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
            @foreach($steps as $idx => $step)
                @php $isHighlight = $loop->last; @endphp
                <div data-melk-reveal style="--reveal-delay: {{ $idx * 50 }}ms" class="melk-card-lift group rounded-3xl p-6 flex flex-col justify-between gap-5 {{ $isHighlight ? 'bg-melk-emerald text-white shadow-xl border border-melk-pistachio/30' : 'bg-white text-melk-ink border border-melk-sand/90 hover:border-melk-emerald/45 shadow-[var(--shadow-melk-card)]' }}">
                    <div class="flex items-center justify-between">
                        <span class="text-2xl font-black tabular-nums transition-transform duration-300 group-hover:scale-110 {{ $isHighlight ? 'text-melk-pistachio' : 'text-melk-terracotta group-hover:text-melk-emerald' }}">
                            0{{ $idx + 1 }}
                        </span>
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center transition-all duration-300 {{ $isHighlight ? 'bg-melk-pistachio/15 text-melk-pistachio group-hover:bg-melk-pistachio group-hover:text-melk-emerald' : 'bg-melk-cream text-melk-emerald group-hover:bg-melk-emerald group-hover:text-melk-pistachio' }}">
                            @if($isHighlight)
                                <svg class="w-5 h-5 transition-transform duration-300 group-hover:rotate-12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z"/></svg>
                            @else
                                <svg class="w-4 h-4 rtl:rotate-180 transition-transform duration-300 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                            @endif
                        </span>
                    </div>
                    <div>
                        <h3 class="text-lg font-extrabold leading-snug {{ $isHighlight ? 'text-white' : 'text-melk-ink' }}">
                            {{ $isRtl ? ($step['ar_t'] ?? '') : ($step['en_t'] ?? $step['ar_t'] ?? '') }}
                        </h3>
                        <p class="mt-2 text-xs sm:text-sm leading-relaxed {{ $isHighlight ? 'text-white/80' : 'text-melk-muted' }}">
                            {{ $isRtl ? ($step['ar_d'] ?? '') : ($step['en_d'] ?? $step['ar_d'] ?? '') }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
