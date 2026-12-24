@php
    $locale = app()->getLocale();
    $guarantees = $cms->list('governance.guarantees');
    $govNodes = $cms->list('governance.nodes');
    $journey = $cms->list('governance.timeline');
@endphp

<section data-melk-section="governance" class="py-16 sm:py-20 lg:py-24 bg-melk-cream">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
            <div class="lg:col-span-6 space-y-4">
                <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('governance.eyebrow', $locale) }}</p>
                <h2 class="text-3xl sm:text-4xl font-black text-melk-ink leading-tight">{{ $cms->text('governance.title', $locale) }}</h2>
                <p class="text-base text-melk-muted leading-relaxed">{{ $cms->text('governance.description', $locale) }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3">
                    @foreach($guarantees as $g)
                        <div class="melk-card-lift rounded-2xl bg-white p-4 border border-melk-sand hover:border-melk-emerald/45 hover:bg-melk-sage/45 text-center font-extrabold text-sm text-melk-emerald cursor-default">
                            + {{ $g[$locale] ?? $g['ar'] ?? '' }}
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="space-y-2.5 max-w-md mx-auto">
                    @foreach($govNodes as $idx => $node)
                        <div data-melk-reveal style="--reveal-delay: {{ $idx * 65 }}ms" class="melk-card-lift rounded-2xl px-6 py-4 text-center font-extrabold text-sm sm:text-base shadow-sm cursor-default {{ $idx === 1 ? 'bg-melk-emerald text-white shadow-lg border border-melk-pistachio/35' : 'bg-white text-melk-ink border border-melk-sand hover:border-melk-emerald/40' }}">
                            {{ $node[$locale] ?? $node['ar'] ?? '' }}
                        </div>
                        @if(!$loop->last)
                            <div class="flex justify-center text-melk-emerald/50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5 12 21m0 0-7.5-7.5M12 21V3"/></svg>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<section class="bg-melk-emerald text-white py-14 sm:py-18 border-y border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-10 space-y-2">
            <p class="text-xs sm:text-sm font-extrabold text-melk-pistachio">{{ $cms->text('governance.timeline_eyebrow', $locale) }}</p>
            <h2 class="text-2xl sm:text-3xl lg:text-4xl font-black">{{ $cms->text('governance.timeline_title', $locale) }}</h2>
        </div>

        <div class="relative">
            <div class="hidden md:block absolute top-5 start-8 end-8 h-px bg-melk-pistachio/35"></div>
            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-5 relative z-10">
                @foreach($journey as $node)
                    <div data-melk-reveal style="--reveal-delay: {{ $loop->index * 60 }}ms" class="group flex flex-col items-center text-center gap-3 cursor-default">
                        <span class="w-10 h-10 rounded-full flex items-center justify-center border-2 transition-all duration-300 group-hover:scale-115 {{ $loop->last ? 'melk-pulse-ring relative bg-melk-pistachio border-melk-pistachio text-melk-emerald shadow-lg' : 'bg-melk-emerald border-melk-pistachio/80 text-melk-pistachio group-hover:bg-melk-pistachio group-hover:text-melk-emerald' }}">
                            @if($loop->last)
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z"/></svg>
                            @else
                                <span class="w-2.5 h-2.5 rounded-full bg-current"></span>
                            @endif
                        </span>
                        <span class="text-sm sm:text-base font-extrabold transition-colors duration-200 {{ $loop->last ? 'text-melk-pistachio' : 'text-white group-hover:text-melk-pistachio' }}">
                            {{ $node[$locale] ?? $node['ar'] ?? '' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
