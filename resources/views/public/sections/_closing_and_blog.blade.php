@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
@endphp

{{-- Latest Blog Insights Preview --}}
@if(data_get($siteSettings, 'landing.show_blog_preview', true) && $latestPosts->isNotEmpty())
<section class="py-16 sm:py-20 bg-white border-t border-melk-sand/60">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
            <div class="space-y-1.5">
                <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('closing.blog_eyebrow', $locale) }}</p>
                <h2 class="text-3xl sm:text-4xl font-black text-melk-ink">{{ $cms->text('closing.blog_title', $locale) }}</h2>
            </div>
            <a href="{{ \App\Support\LocalizedUrl::route('public.blog.index') }}" class="inline-flex items-center gap-2 text-sm font-extrabold text-melk-emerald hover:underline">
                <span>{{ __('cta_all_articles') }}</span>
                <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($latestPosts as $post)
                <article data-melk-reveal style="--reveal-delay: {{ $loop->index * 75 }}ms" class="melk-card-lift group rounded-3xl overflow-hidden bg-melk-cream/60 border border-melk-sand hover:border-melk-emerald/45 flex flex-col">
                    <a href="{{ \App\Support\LocalizedUrl::route('public.blog.show', $post) }}" class="relative block aspect-[16/9] bg-gradient-to-br from-melk-emerald to-[#1D5B40] overflow-hidden">
                        @if($post->imageUrl())
                            <img src="{{ $post->imageUrl() }}" alt="{{ $post->getTranslation('title', $locale) }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-107 transition duration-700 ease-out">
                        @else
                            <div class="w-full h-full flex items-center justify-center p-6">
                                <span class="text-sm font-extrabold text-melk-pistachio">{{ $post->category?->getTranslation('name', $locale) ?? __('nav_blog') }}</span>
                            </div>
                        @endif
                    </a>
                    <div class="p-6 flex-1 flex flex-col justify-between gap-4 bg-white">
                        <div>
                            <div class="flex items-center gap-2 text-xs font-bold text-melk-terracotta mb-2">
                                @if($post->category)
                                    <span>{{ $post->category->getTranslation('name', $locale) }}</span>
                                    <span>•</span>
                                @endif
                                <span>{{ $post->reading_time_minutes }} {{ __('blog_reading_time') }}</span>
                            </div>
                            <h3 class="text-lg font-black text-melk-ink leading-snug group-hover:text-melk-emerald transition">
                                <a href="{{ \App\Support\LocalizedUrl::route('public.blog.show', $post) }}">{{ $post->getTranslation('title', $locale) }}</a>
                            </h3>
                            <p class="mt-2 text-sm text-melk-muted line-clamp-2">{{ $post->getTranslation('excerpt', $locale) }}</p>
                        </div>
                        <a href="{{ \App\Support\LocalizedUrl::route('public.blog.show', $post) }}" class="inline-flex items-center gap-1.5 text-xs font-extrabold text-melk-emerald hover:underline">
                            <span>{{ __('cta_read_article') }}</span>
                            <svg class="w-3.5 h-3.5 rtl:rotate-180 transition-transform duration-300 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Figma Closing Brand Statement --}}
<section class="py-16 sm:py-20 bg-melk-cream">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-5">
        <p class="text-5xl sm:text-6xl font-black text-melk-emerald inline-block">
            {{ __('brand_name') }}
            <span class="block h-1.5 rounded-full bg-melk-pistachio mt-2"></span>
        </p>
        <p class="text-xl sm:text-2xl font-extrabold text-melk-ink">{{ __('brand_tagline') }}</p>
        <p class="text-base sm:text-lg text-melk-muted max-w-2xl mx-auto leading-relaxed">
            {{ $cms->text('closing.statement', $locale) }}
        </p>
    </div>
</section>
