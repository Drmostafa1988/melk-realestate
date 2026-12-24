@extends('public.layouts.public')

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
@endphp

@section('content')
<section class="bg-melk-emerald text-white py-14 sm:py-18">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <p class="text-xs sm:text-sm font-extrabold text-melk-pistachio">{{ $cms->text('page_projects.eyebrow', $locale) }}</p>
        <h1 class="mt-2 text-3xl sm:text-4xl lg:text-5xl font-black">{{ $cms->text('page_projects.title', $locale) }}</h1>
        <p class="mt-3 text-sm sm:text-base text-white/80 max-w-2xl leading-relaxed">{{ $cms->text('page_projects.subtitle', $locale) }}</p>
    </div>
</section>

<section
    x-data="{ tab: '{{ $activeTab }}' }"
    class="py-12 sm:py-16 bg-melk-cream"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Modern Segmented Pill Switcher (Current vs. Completed — ZERO Engineering Services!) --}}
        <div class="inline-flex p-1.5 rounded-2xl bg-white border border-melk-sand shadow-xs mb-10">
            <button
                type="button"
                @click="tab = 'current'"
                class="min-h-[44px] px-5 sm:px-6 rounded-xl text-sm font-extrabold transition flex items-center gap-2 cursor-pointer"
                :class="tab === 'current' ? 'bg-melk-emerald text-white shadow-sm' : 'text-melk-ink hover:bg-melk-cream'"
            >
                <span>{{ $cms->text('page_projects.tab_current', $locale) }}</span>
                <span class="px-2 py-0.5 rounded-full text-xs tabular-nums" :class="tab === 'current' ? 'bg-white/20 text-white' : 'bg-melk-sage text-melk-emerald'">{{ $currentProjects->count() }}</span>
            </button>
            <button
                type="button"
                @click="tab = 'completed'"
                class="min-h-[44px] px-5 sm:px-6 rounded-xl text-sm font-extrabold transition flex items-center gap-2 cursor-pointer"
                :class="tab === 'completed' ? 'bg-melk-emerald text-white shadow-sm' : 'text-melk-ink hover:bg-melk-cream'"
            >
                <span>{{ $cms->text('page_projects.tab_completed', $locale) }}</span>
                <span class="px-2 py-0.5 rounded-full text-xs tabular-nums" :class="tab === 'completed' ? 'bg-white/20 text-white' : 'bg-melk-sage text-melk-emerald'">{{ $completedProjects->count() }}</span>
            </button>
        </div>

        {{-- Current Projects Grid --}}
        <div x-show="tab === 'current'" x-transition class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($currentProjects as $project)
                <article class="group rounded-3xl overflow-hidden bg-white border border-melk-sand hover:border-melk-emerald/40 shadow-[var(--shadow-melk-card)] transition flex flex-col">
                    <a href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $project) }}" class="relative block aspect-[16/10] bg-gradient-to-br from-melk-emerald to-[#1D5B40] overflow-hidden">
                        @if($project->coverUrl())
                            <img src="{{ $project->coverUrl() }}" alt="{{ $project->getTranslation('title', $locale) }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center p-6">
                                <span class="text-4xl font-black text-melk-pistachio">{{ $project->code ?: 'MELK' }}</span>
                                <span class="mt-2 text-xs font-bold text-white/80">{{ $project->getTranslation('city', $locale) }}</span>
                            </div>
                        @endif
                        @if($project->code)
                            <span class="absolute top-3 start-3 px-3 py-1 rounded-full bg-melk-emerald/90 text-melk-pistachio text-xs font-black">{{ $project->code }}</span>
                        @endif
                    </a>
                    <div class="p-6 flex-1 flex flex-col justify-between gap-5">
                        <div class="space-y-2">
                            <p class="text-xs font-bold text-melk-terracotta">
                                {{ $project->getTranslation('city', $locale) }}
                                @if($project->getTranslation('district', $locale)) — {{ $project->getTranslation('district', $locale) }} @endif
                            </p>
                            <h2 class="text-xl font-black text-melk-ink group-hover:text-melk-emerald transition">
                                <a href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $project) }}">{{ $project->getTranslation('title', $locale) }}</a>
                            </h2>
                            <p class="text-sm text-melk-muted line-clamp-2">{{ $project->getTranslation('subtitle', $locale) }}</p>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <div class="flex items-center justify-between text-xs font-bold mb-1.5">
                                    <span class="text-melk-muted">{{ __('project_progress') }}</span>
                                    <span class="text-melk-emerald font-black tabular-nums">{{ $project->completion_percentage }}%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-melk-sage overflow-hidden">
                                    <div class="h-full rounded-full bg-melk-emerald" style="width: {{ min(100, max(0, $project->completion_percentage)) }}%"></div>
                                </div>
                            </div>
                            <a href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $project) }}" class="w-full min-h-[44px] rounded-xl bg-melk-emerald text-white font-extrabold text-sm flex items-center justify-center gap-2 hover:bg-melk-emerald-dark transition">
                                <span>{{ __('cta_view_project') }}</span>
                                <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-3xl bg-white p-12 text-center text-melk-muted font-bold">{{ __('no_results') }}</div>
            @endforelse
        </div>

        {{-- Completed / Past Projects Grid --}}
        <div x-show="tab === 'completed'" x-cloak x-transition class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($completedProjects as $project)
                <article class="group rounded-3xl overflow-hidden bg-white border border-melk-sand hover:border-melk-emerald/35 shadow-[var(--shadow-melk-card)] transition flex flex-col">
                    <a href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $project) }}" class="relative block aspect-[16/10] bg-gradient-to-br from-[#234C39] to-[#123325] overflow-hidden">
                        @if($project->coverUrl())
                            <img src="{{ $project->coverUrl() }}" alt="{{ $project->getTranslation('title', $locale) }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center p-6 text-center">
                                <span class="px-3 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-xs font-black mb-2">
                                    {{ $project->getTranslation('completion_period_label', $locale) ?: '100%' }}
                                </span>
                                <span class="text-lg font-black text-white">{{ $project->getTranslation('city', $locale) }}</span>
                            </div>
                        @endif
                        <span class="absolute top-3 start-3 px-3 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-xs font-black">
                            {{ $isRtl ? 'مكتمل ومسلّم' : 'Delivered' }}
                        </span>
                    </a>
                    <div class="p-6 flex-1 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <p class="text-xs font-bold text-melk-terracotta">
                                {{ $project->getTranslation('city', $locale) }}
                                @if($project->getTranslation('completion_period_label', $locale)) • {{ $project->getTranslation('completion_period_label', $locale) }} @endif
                            </p>
                            <h2 class="text-xl font-black text-melk-ink">
                                <a href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $project) }}" class="hover:text-melk-emerald transition">{{ $project->getTranslation('title', $locale) }}</a>
                            </h2>
                            <p class="text-sm text-melk-muted leading-relaxed">{{ $project->getTranslation('subtitle', $locale) }}</p>
                        </div>
                        <a href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $project) }}" class="inline-flex items-center gap-1.5 text-sm font-extrabold text-melk-emerald hover:underline">
                            <span>{{ __('cta_view_project') }}</span>
                            <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-3xl bg-white p-12 text-center text-melk-muted font-bold">{{ __('no_results') }}</div>
            @endforelse
        </div>
    </div>
</section>
@endsection
