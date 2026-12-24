@php
    $locale = app()->getLocale();
    $videoTitle = $cms->text('video.title', $locale);
@endphp

@if($conceptVideoEmbed)
<section data-melk-section="video" class="bg-melk-emerald text-white py-14 sm:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <div class="lg:col-span-7 space-y-3">
                <span class="inline-block text-xs font-extrabold text-melk-pistachio tracking-wide">
                    {{ $cms->text('video.eyebrow', $locale) }}
                </span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black leading-snug">
                    {{ $videoTitle }}
                </h2>
                <p class="text-sm sm:text-base text-white/75 leading-relaxed max-w-2xl">
                    {{ $cms->text('video.subtitle', $locale) }}
                </p>
            </div>

            <div class="lg:col-span-5">
                <button
                    type="button"
                    @click="$dispatch('open-video-modal', { embedUrl: @js($conceptVideoEmbed), title: @js($videoTitle), vertical: false })"
                    class="melk-hero-media group relative block w-full aspect-video rounded-2xl overflow-hidden bg-melk-emerald-dark border border-white/15 hover:border-melk-pistachio/50 shadow-2xl cursor-pointer focus:outline-none"
                >
                    @if($conceptVideoThumb)
                        <img src="{{ $conceptVideoThumb }}" alt="{{ $videoTitle }}" loading="lazy" class="w-full h-full object-cover opacity-80 group-hover:scale-107 transition duration-700 ease-out">
                    @endif
                    <div class="melk-hero-sheen z-[5]" aria-hidden="true"></div>
                    <div class="absolute inset-0 z-10 bg-gradient-to-t from-melk-emerald-dark/80 via-melk-emerald/30 to-transparent flex flex-col items-center justify-center gap-3">
                        <span class="melk-pulse-ring relative w-16 h-16 rounded-full bg-melk-pistachio text-melk-emerald flex items-center justify-center shadow-xl group-hover:scale-112 group-hover:bg-white transition duration-300">
                            <svg class="w-7 h-7 ms-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        </span>
                        <span class="px-3.5 py-1 rounded-full bg-black/50 backdrop-blur-sm text-xs font-bold text-white border border-white/15 transition-colors group-hover:border-melk-pistachio/50">
                            {{ $cms->text('video.button_label', $locale) }}
                        </span>
                    </div>
                </button>
            </div>
        </div>
    </div>
</section>
@endif
