@php
    $locale = app()->getLocale();
    $steps = array_values($cms->list('flow.steps'));
    $totalSteps = count($steps);
    $singleRowDesktop = $totalSteps <= 7;
    $icons = [
        'M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z',
        'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z',
        'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z',
        'M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z',
        'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21',
        'M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z',
        'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
        'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75',
        'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
    ];
@endphp

<section data-melk-section="flow" class="bg-melk-emerald text-white py-16 sm:py-20 lg:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end mb-12">
            <div class="lg:col-span-6 space-y-3">
                <p class="text-xs sm:text-sm font-extrabold text-melk-pistachio">{{ $cms->text('flow.eyebrow', $locale) }}</p>
                <h2 class="text-3xl sm:text-4xl font-black leading-[1.3]">{{ $cms->text('flow.title', $locale) }}</h2>
            </div>
            <div class="lg:col-span-6">
                <p class="text-sm sm:text-base text-white/80 leading-relaxed">{{ $cms->text('flow.description', $locale) }}</p>
            </div>
        </div>

        {{-- Flexible Directional Flow Pipeline (RTL Right→Left in Arabic, LTR Left→Right in English, Responsive on All Viewports) --}}
        <div class="flex flex-wrap items-stretch justify-center gap-y-4 {{ $singleRowDesktop ? 'lg:flex-nowrap' : '' }}">
            @foreach($steps as $idx => $step)
                @php $isLast = ($idx === $totalSteps - 1); @endphp

                <div data-melk-reveal style="--reveal-delay: {{ $idx * 55 }}ms" class="flex items-center {{ $singleRowDesktop ? 'w-1/2 sm:w-1/3 md:w-1/4 lg:w-auto lg:flex-1' : 'w-1/2 sm:w-1/3 md:w-1/4 lg:w-1/5' }} px-1 sm:px-1.5">
                    <div
                        class="relative w-full h-full rounded-2xl p-4 sm:p-5 flex flex-col items-center justify-center text-center gap-2.5 transition-all duration-300 ease-out hover:-translate-y-1.5 group {{ $isLast ? 'bg-melk-pistachio/20 border border-melk-pistachio/60 shadow-lg shadow-black/20 hover:bg-melk-pistachio/28' : 'bg-white/8 border border-white/12 hover:bg-white/16 hover:border-melk-pistachio/45 hover:shadow-lg hover:shadow-black/15' }}"
                    >
                        <span class="absolute top-2.5 start-3 text-[10px] font-black tabular-nums {{ $isLast ? 'text-melk-pistachio' : 'text-white/35 group-hover:text-melk-pistachio' }}">
                            {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                        </span>

                        <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-all duration-300 group-hover:scale-110 group-hover:-rotate-3 {{ $isLast ? 'bg-melk-pistachio text-melk-emerald shadow-sm' : 'bg-melk-pistachio/15 text-melk-pistachio group-hover:bg-melk-pistachio group-hover:text-melk-emerald' }}">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$idx % count($icons)] }}"/></svg>
                        </div>

                        <span class="text-sm sm:text-base font-extrabold {{ $isLast ? 'text-melk-pistachio' : 'text-white' }}">
                            {{ $step[$locale] ?? $step['ar'] ?? '' }}
                        </span>
                    </div>

                    {{-- Crisp Directional Flow Arrow Between Steps (Automatically Flips RTL / LTR) --}}
                    @if(!$isLast)
                        <div class="shrink-0 ps-1.5 sm:ps-2 flex items-center justify-center text-melk-pistachio/75" aria-hidden="true">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <p class="mt-10 text-center text-xl sm:text-2xl font-black text-melk-pistachio">{{ $cms->text('flow.closing', $locale) }}</p>
    </div>
</section>
