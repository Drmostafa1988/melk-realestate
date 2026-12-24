@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $models = $housingModels ?? collect();
    $useSlider = $models->count() > 3;
@endphp

@if(data_get($siteSettings, 'landing.show_housing_models', true) && $models->isNotEmpty())
<section data-melk-section="housing-models" class="py-16 sm:py-20 bg-melk-cream">
    <div
        x-data="{
            scroll(dir) {
                const track = this.$refs.track;
                if (!track) return;
                const amount = Math.max(300, track.clientWidth * 0.85);
                const sign = {{ $isRtl ? '-1' : '1' }} * dir;
                track.scrollBy({ left: amount * sign, behavior: 'smooth' });
            }
        }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"
    >
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div class="space-y-2 max-w-2xl">
                <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('models_section.eyebrow', $locale) }}</p>
                <h2 class="text-3xl sm:text-4xl font-black text-melk-ink">{{ $cms->text('models_section.title', $locale) }}</h2>
                @if($cms->text('models_section.subtitle', $locale) !== '')
                    <p class="text-sm sm:text-base text-melk-muted">{{ $cms->text('models_section.subtitle', $locale) }}</p>
                @endif
            </div>

            @if($useSlider)
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="scroll(-1)" class="w-11 h-11 rounded-xl bg-white border border-melk-sand text-melk-emerald hover:bg-melk-emerald hover:text-white flex items-center justify-center transition cursor-pointer" aria-label="Previous">
                        <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                    </button>
                    <button type="button" @click="scroll(1)" class="w-11 h-11 rounded-xl bg-white border border-melk-sand text-melk-emerald hover:bg-melk-emerald hover:text-white flex items-center justify-center transition cursor-pointer" aria-label="Next">
                        <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                    </button>
                </div>
            @endif
        </div>

        {{-- Smart Layout: 1-3 cards = Crisp 3-Col Figma Grid | 4+ cards = Smooth Horizontal Snap Slider --}}
        <div
            x-ref="track"
            class="{{ $useSlider ? 'flex gap-6 overflow-x-auto snap-x snap-mandatory pb-3 -mx-1 px-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden' : 'grid grid-cols-1 md:grid-cols-3 gap-6' }}"
        >
            @foreach($models as $idx => $m)
                <article data-melk-reveal style="--reveal-delay: {{ $idx * 75 }}ms" class="melk-card-lift group rounded-3xl overflow-hidden bg-white border border-melk-sand hover:border-melk-emerald/45 shadow-[var(--shadow-melk-card)] flex flex-col {{ $useSlider ? 'w-[85%] sm:w-[46%] lg:w-[31.6%] shrink-0 snap-start' : '' }}">
                    <div class="relative aspect-[16/10] bg-melk-emerald overflow-hidden">
                        @if($m->imageUrl())
                            <img src="{{ $m->imageUrl() }}" alt="{{ $m->getTranslation('title', $locale) }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-107 transition duration-700 ease-out">
                            <div class="absolute inset-0 bg-gradient-to-t from-melk-emerald-dark/65 via-transparent to-black/15"></div>
                        @endif
                        <div class="melk-hero-sheen z-[5]" aria-hidden="true"></div>
                        <span class="absolute z-10 top-3.5 start-3.5 px-3 py-1 rounded-full bg-white/92 backdrop-blur text-melk-emerald text-[11px] font-extrabold shadow-xs transition-transform duration-300 group-hover:scale-105">
                            {{ $m->getTranslation('badge', $locale) }}
                        </span>
                        <span class="absolute z-10 bottom-3 end-4 text-3xl font-black text-white/35 group-hover:text-melk-pistachio/80 transition-colors duration-300 tabular-nums">
                            0{{ $idx + 1 }}
                        </span>
                    </div>
                    <div class="p-6 flex-1">
                        <h3 class="text-xl sm:text-2xl font-black text-melk-ink group-hover:text-melk-emerald transition-colors duration-200">{{ $m->getTranslation('title', $locale) }}</h3>
                        <p class="mt-2 text-sm text-melk-muted leading-relaxed">{{ $m->getTranslation('description', $locale) }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
