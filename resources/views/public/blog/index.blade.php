@extends('public.layouts.public')

@php $locale = app()->getLocale(); @endphp

@section('content')
<section class="bg-melk-emerald text-white py-14 sm:py-18">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <p class="text-xs sm:text-sm font-extrabold text-melk-pistachio">{{ $cms->text('page_blog.eyebrow', $locale) }}</p>
        <h1 class="mt-2 text-3xl sm:text-4xl lg:text-5xl font-black">{{ $cms->text('page_blog.title', $locale) }}</h1>
        <p class="mt-3 text-sm sm:text-base text-white/80 max-w-2xl">{{ $cms->text('page_blog.subtitle', $locale) }}</p>
    </div>
</section>

<section class="py-12 sm:py-16 bg-melk-cream">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Category Filter Pills & Search --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-10">
            <div class="flex flex-wrap gap-2">
                <a href="{{ \App\Support\LocalizedUrl::route('public.blog.index') }}" class="px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeCategory === '' ? 'bg-melk-emerald text-white' : 'bg-white text-melk-ink border border-melk-sand hover:bg-melk-sage' }}">
                    {{ __('blog_all_categories') }}
                </a>
                @foreach($categories as $cat)
                    <a href="{{ \App\Support\LocalizedUrl::route('public.blog.index', ['category' => $cat->slug]) }}" class="px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold transition {{ $activeCategory === $cat->slug ? 'bg-melk-emerald text-white' : 'bg-white text-melk-ink border border-melk-sand hover:bg-melk-sage' }}">
                        {{ $cat->getTranslation('name', $locale) }}
                        <span class="opacity-70">({{ $cat->posts_count }})</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ \App\Support\LocalizedUrl::route('public.blog.index') }}" class="w-full md:w-72">
                @if($activeCategory !== '')
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="{{ __('blog_search_placeholder') }}"
                    class="w-full min-h-[44px] px-4 rounded-xl bg-white border border-melk-sand text-sm outline-none focus:border-melk-emerald"
                >
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($posts as $post)
                <article class="rounded-3xl overflow-hidden bg-white border border-melk-sand shadow-[var(--shadow-melk-card)] flex flex-col">
                    <a href="{{ \App\Support\LocalizedUrl::route('public.blog.show', $post) }}" class="block aspect-[16/9] bg-gradient-to-br from-melk-emerald to-[#1D5B40] overflow-hidden">
                        @if($post->imageUrl())
                            <img src="{{ $post->imageUrl() }}" alt="{{ $post->getTranslation('title', $locale) }}" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition duration-500">
                        @else
                            <div class="w-full h-full flex items-center justify-center p-6">
                                <span class="text-sm font-extrabold text-melk-pistachio">{{ $post->category?->getTranslation('name', $locale) ?? __('nav_blog') }}</span>
                            </div>
                        @endif
                    </a>
                    <div class="p-6 flex-1 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2 text-xs font-bold text-melk-terracotta mb-2">
                                @if($post->category)<span>{{ $post->category->getTranslation('name', $locale) }}</span><span>•</span>@endif
                                <span>{{ $post->reading_time_minutes }} {{ __('blog_reading_time') }}</span>
                            </div>
                            <h2 class="text-lg font-black text-melk-ink leading-snug hover:text-melk-emerald transition">
                                <a href="{{ \App\Support\LocalizedUrl::route('public.blog.show', $post) }}">{{ $post->getTranslation('title', $locale) }}</a>
                            </h2>
                            <p class="mt-2 text-sm text-melk-muted line-clamp-3">{{ $post->getTranslation('excerpt', $locale) }}</p>
                        </div>
                        <a href="{{ \App\Support\LocalizedUrl::route('public.blog.show', $post) }}" class="inline-flex items-center gap-1.5 text-xs font-extrabold text-melk-emerald hover:underline">
                            <span>{{ __('cta_read_article') }}</span>
                            <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-3xl bg-white p-12 text-center text-melk-muted font-bold">{{ __('no_results') }}</div>
            @endforelse
        </div>

        <div class="mt-10">{{ $posts->links() }}</div>
    </div>
</section>
@endsection
