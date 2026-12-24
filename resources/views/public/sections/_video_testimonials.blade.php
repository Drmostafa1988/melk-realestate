@php
    $isRtl = app()->getLocale() === 'ar';
@endphp

{{-- 3D Coverflow Portrait (9:16) Video Testimonials Carousel (Exact Match to Uploaded Screenshot Styled in Melk Identity!) --}}
@if(data_get($siteSettings, 'landing.show_testimonials', true) && $testimonials->isNotEmpty())
<section data-melk-section="testimonials" class="bg-[#0C2B1E] text-white py-16 sm:py-20 lg:py-24 overflow-hidden">
    <div
        x-data="melkVideoCoverflow(@js($testimonials), {{ $isRtl ? 'true' : 'false' }})"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"
    >
        <div class="text-center max-w-2xl mx-auto mb-12 space-y-2.5">
            <p class="text-xs sm:text-sm font-extrabold text-melk-pistachio">
                {{ $cms->text('testimonials_section.eyebrow') }}
            </p>
            <h2 class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight">
                {{ $cms->text('testimonials_section.title') }}
            </h2>
            <p class="text-sm sm:text-base text-white/75">
                {{ $cms->text('testimonials_section.subtitle') }}
            </p>
        </div>

        {{-- 3D Stacked Perspective Stage --}}
        <div
            @touchstart.passive="onTouchStart($event)"
            @touchend.passive="onTouchEnd($event)"
            class="melk-coverflow-stage relative h-[430px] sm:h-[490px] lg:h-[520px] flex items-center justify-center select-none"
        >
            <template x-for="(item, idx) in items" :key="item.id">
                <div
                    @click="handleCardClick(idx)"
                    :style="cardStyle(idx)"
                    class="melk-coverflow-card absolute w-[240px] sm:w-[270px] lg:w-[295px] aspect-[9/16] rounded-3xl overflow-hidden cursor-pointer bg-gradient-to-b from-[#174E37] to-[#0A2218]"
                    :class="offset(idx) === 0 ? 'ring-2 ring-melk-pistachio shadow-[0_24px_60px_rgba(0,0,0,0.55)]' : 'ring-1 ring-white/15'"
                >
                    {{-- Portrait Video Thumbnail or Branded Gradient --}}
                    <template x-if="item.thumbnail">
                        <img :src="item.thumbnail" :alt="item.name" loading="lazy" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!item.thumbnail">
                        <div class="w-full h-full bg-gradient-to-br from-melk-emerald via-[#19533A] to-[#0B251A] flex items-center justify-center p-6">
                            <span class="text-6xl font-black text-melk-pistachio/20" x-text="(item.name || 'M').charAt(0)"></span>
                        </div>
                    </template>

                    {{-- Dark Cinematic Scrim --}}
                    <div
                        class="absolute inset-0 transition duration-300"
                        :class="offset(idx) === 0 ? 'bg-gradient-to-t from-black/85 via-black/20 to-black/15' : 'bg-black/45'"
                    ></div>

                    {{-- Center Play Button (Spotlight on Active Center Card) --}}
                    <div
                        x-show="offset(idx) === 0"
                        class="absolute inset-0 flex items-center justify-center"
                    >
                        <span class="melk-pulse-ring relative w-16 h-16 rounded-full bg-white text-melk-emerald flex items-center justify-center shadow-2xl hover:scale-112 hover:bg-melk-pistachio transition duration-300">
                            <svg class="w-7 h-7 ms-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        </span>
                    </div>

                    {{-- Bottom Caption Strip --}}
                    <div class="absolute inset-x-0 bottom-0 p-4 sm:p-5 text-start">
                        <p class="text-sm sm:text-base font-black text-white leading-tight" x-text="item.name"></p>
                        <p class="text-[11px] font-bold text-melk-pistachio mt-0.5" x-text="item.subtitle"></p>
                        <p x-show="offset(idx) === 0 && item.quote" class="mt-2 text-xs text-white/85 line-clamp-2 leading-relaxed" x-text="item.quote"></p>
                    </div>
                </div>
            </template>
        </div>

        {{-- Navigation Controls (Arrows + Dots) --}}
        <div class="mt-6 flex items-center justify-center gap-4">
            <button
                type="button"
                @click="prev()"
                class="w-11 h-11 rounded-full bg-white/10 hover:bg-melk-pistachio hover:text-melk-emerald text-white flex items-center justify-center transition cursor-pointer"
                aria-label="Previous"
            >
                <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
            </button>

            <div class="flex items-center gap-2">
                <template x-for="(item, idx) in items" :key="'dot-' + item.id">
                    <button
                        type="button"
                        @click="active = idx"
                        class="h-2.5 rounded-full transition-all cursor-pointer"
                        :class="active === idx ? 'w-8 bg-melk-pistachio' : 'w-2.5 bg-white/30 hover:bg-white/60'"
                        :aria-label="'Slide ' + (idx + 1)"
                    ></button>
                </template>
            </div>

            <button
                type="button"
                @click="next()"
                class="w-11 h-11 rounded-full bg-white/10 hover:bg-melk-pistachio hover:text-melk-emerald text-white flex items-center justify-center transition cursor-pointer"
                aria-label="Next"
            >
                <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </button>
        </div>
    </div>
</section>

@push('scripts')
<script>
    function melkVideoCoverflow(items, isRtl) {
        return {
            items,
            isRtl,
            active: Math.floor(items.length / 2),
            touchStartX: 0,

            offset(idx) {
                const len = this.items.length;
                let diff = idx - this.active;
                if (diff > len / 2) diff -= len;
                if (diff < -len / 2) diff += len;
                return diff;
            },

            cardStyle(idx) {
                const d = this.offset(idx);
                const abs = Math.abs(d);
                if (abs > 3) {
                    return 'opacity: 0; pointer-events: none; transform: scale(0.5); z-index: 0;';
                }
                const dirSign = this.isRtl ? -1 : 1;
                const translateX = d * dirSign * 145;
                const scale = d === 0 ? 1 : Math.max(0.68, 1 - abs * 0.12);
                const rotateY = d * dirSign * -14;
                const zIndex = 30 - abs * 5;
                const opacity = d === 0 ? 1 : Math.max(0.35, 1 - abs * 0.22);

                return `transform: translateX(${translateX}px) scale(${scale}) rotateY(${rotateY}deg); z-index: ${zIndex}; opacity: ${opacity};`;
            },

            handleCardClick(idx) {
                if (this.offset(idx) !== 0) {
                    this.active = idx;
                    return;
                }
                const item = this.items[idx];
                window.dispatchEvent(new CustomEvent('open-video-modal', {
                    detail: {
                        embedUrl: item.embed_url || '',
                        rawUrl: item.raw_video_url || '',
                        title: item.name + (item.subtitle ? ' — ' + item.subtitle : ''),
                        vertical: true,
                    }
                }));
            },

            next() {
                this.active = (this.active + 1) % this.items.length;
            },

            prev() {
                this.active = (this.active - 1 + this.items.length) % this.items.length;
            },

            onTouchStart(e) {
                this.touchStartX = e.changedTouches[0].screenX;
            },

            onTouchEnd(e) {
                const delta = e.changedTouches[0].screenX - this.touchStartX;
                if (Math.abs(delta) < 40) return;
                if (this.isRtl) {
                    delta > 0 ? this.next() : this.prev();
                } else {
                    delta < 0 ? this.next() : this.prev();
                }
            },
        };
    }
</script>
@endpush
@endif
