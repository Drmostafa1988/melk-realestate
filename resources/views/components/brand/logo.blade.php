@props([
    'variant' => 'dark', // dark | light
    'showTagline' => false,
    'size' => 'md', // sm | md | lg
    'customLogoUrl' => null,
])

@php
    $isEn = app()->getLocale() === 'en';
    $textColor = $variant === 'light' ? 'text-white' : 'text-melk-emerald';
    $accentColor = $variant === 'light' ? '#D7ECA7' : '#12412D';
    $subColor = $variant === 'light' ? 'text-white/75' : 'text-melk-muted';
    $heightClass = match ($size) {
        'sm' => 'h-8',
        'lg' => 'h-12',
        default => 'h-10',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3 select-none']) }}>
    @if($customLogoUrl)
        <img src="{{ $customLogoUrl }}" alt="{{ config('app.name') }}" class="{{ $heightClass }} w-auto object-contain" />
    @else
        {{-- Default Architectural Minimalist Melk Emblem + Typographic Wordmark (Swappable from Dashboard) --}}
        <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="{{ $heightClass }} w-auto shrink-0" aria-hidden="true">
            <rect x="2" y="2" width="36" height="36" rx="10" fill="{{ $variant === 'light' ? 'rgba(215, 236, 167, 0.14)' : '#12412D' }}" stroke="{{ $accentColor }}" stroke-width="1.5"/>
            <path d="M10 27V17.5L20 10L30 17.5V27" stroke="{{ $variant === 'light' ? '#D7ECA7' : '#F6F6EE' }}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M16.5 27V21.5C16.5 20.6716 17.1716 20 18 20H22C22.8284 20 23.5 20.6716 23.5 21.5V27" stroke="{{ $variant === 'light' ? '#FFFFFF' : '#D7ECA7' }}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <line x1="12" y1="30.5" x2="28" y2="30.5" stroke="#D7ECA7" stroke-width="2.2" stroke-linecap="round"/>
        </svg>

        <span class="flex flex-col leading-none">
            <span class="font-extrabold tracking-tight {{ $textColor }} {{ $size === 'lg' ? 'text-3xl' : ($size === 'sm' ? 'text-xl' : 'text-2xl') }}">
                {{ $isEn ? 'MELK' : 'مِلك' }}
            </span>
            @if($showTagline)
                <span class="mt-1 text-[11px] font-semibold {{ $subColor }}">
                    {{ $isEn ? 'Share. Build. Own.' : 'نشارك. نبني. نملك.' }}
                </span>
            @endif
        </span>
    @endif
</span>
