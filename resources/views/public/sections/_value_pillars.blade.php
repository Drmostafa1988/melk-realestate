@php
    $locale = app()->getLocale();
    $pillars = $cms->list('pillars.items');
@endphp

<section data-melk-section="pillars" class="py-16 sm:py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12 space-y-2.5">
            <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('pillars.eyebrow', $locale) }}</p>
            <h2 class="text-3xl sm:text-4xl font-black text-melk-ink">{{ $cms->text('pillars.title', $locale) }}</h2>
            <p class="text-sm sm:text-base text-melk-muted">{{ $cms->text('pillars.subtitle', $locale) }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($pillars as $idx => $pillar)
                <div data-melk-reveal style="--reveal-delay: {{ $idx * 45 }}ms" class="melk-card-lift group rounded-2xl bg-melk-cream border border-melk-sand/80 p-6 flex items-center justify-between gap-4 hover:border-melk-emerald/45 hover:bg-melk-sage/55 cursor-default">
                    <span class="text-sm sm:text-base font-extrabold text-melk-ink leading-snug transition-colors duration-200 group-hover:text-melk-emerald">
                        {{ $pillar[$locale] ?? $pillar['ar'] ?? '' }}
                    </span>
                    <span class="w-10 h-10 rounded-xl bg-white text-melk-emerald flex items-center justify-center shrink-0 font-black text-xs border border-melk-sand transition-all duration-300 group-hover:bg-melk-emerald group-hover:text-melk-pistachio group-hover:border-melk-emerald group-hover:scale-110">
                        0{{ $idx + 1 }}
                    </span>
                </div>
            @endforeach
        </div>

        <p class="mt-10 text-center text-lg sm:text-xl font-black text-melk-emerald">{{ $cms->text('pillars.closing', $locale) }}</p>
    </div>
</section>
