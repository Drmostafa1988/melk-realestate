@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $tiles = $cms->list('problem.tiles');
    $bgs = ['bg-melk-sage', 'bg-melk-sage', 'bg-melk-sage', 'bg-melk-sand-soft', 'bg-melk-sand-soft', 'bg-melk-sand-soft', 'bg-melk-sand', 'bg-melk-sand', 'bg-melk-sand'];
@endphp

<section data-melk-section="problem" class="py-16 sm:py-20 lg:py-24 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
            <div class="lg:col-span-5 space-y-4">
                <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('problem.eyebrow', $locale) }}</p>
                <h2 class="text-3xl sm:text-4xl font-black text-melk-ink leading-tight">{{ $cms->text('problem.title', $locale) }}</h2>
                <p class="text-base text-melk-muted leading-relaxed">{{ $cms->text('problem.description', $locale) }}</p>

                <div class="pt-4">
                    <p class="text-3xl sm:text-4xl lg:text-5xl font-black text-melk-terracotta tabular-nums">{{ $cms->text('problem.price_display', $locale) }}</p>
                    <p class="mt-1 text-xs font-bold text-melk-terracotta/80">{{ $cms->text('problem.price_note', $locale) }}</p>
                    <p class="mt-4 text-lg font-extrabold text-melk-ink">{{ $cms->text('problem.closing', $locale) }}</p>
                </div>
            </div>

            <div class="lg:col-span-7">
                <p class="text-xs font-bold text-melk-muted mb-3 text-center lg:text-start">{{ $cms->text('problem.grid_caption', $locale) }}</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
                    @foreach($tiles as $idx => $tile)
                        <div data-melk-reveal style="--reveal-delay: {{ $idx * 45 }}ms" class="melk-card-lift {{ $bgs[$idx % count($bgs)] }} group rounded-2xl p-5 sm:p-7 flex items-center justify-center text-center min-h-[96px] sm:min-h-[112px] border border-melk-emerald/8 hover:border-melk-emerald/35 hover:bg-melk-pistachio/45 cursor-default">
                            <span class="text-sm sm:text-base font-extrabold text-melk-ink transition-transform duration-200 group-hover:scale-105 group-hover:text-melk-emerald">{{ $tile[$locale] ?? $tile['ar'] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
