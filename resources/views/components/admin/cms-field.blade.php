@props([
    'label',
    'nameAr',
    'nameEn',
    'valueAr' => '',
    'valueEn' => '',
    'maxAr' => 85,
    'maxEn' => 95,
    'type' => 'text', // text | textarea
    'rows' => 2,
])

<div
    x-data="{
        ar: @js((string) old($nameAr, $valueAr)),
        en: @js((string) old($nameEn, $valueEn)),
    }"
    class="grid grid-cols-1 md:grid-cols-2 gap-3.5"
>
    <div>
        <div class="flex items-center justify-between gap-2 mb-1">
            <label class="text-xs font-extrabold text-melk-ink">{{ $label }} (عربي) *</label>
            <span class="text-[11px] font-black tabular-nums" :class="ar.length >= {{ $maxAr - 4 }} ? 'text-melk-terracotta' : 'text-melk-emerald'" x-text="ar.length + ' / {{ $maxAr }}'"></span>
        </div>
        @if($type === 'textarea')
            <textarea name="{{ $nameAr }}" rows="{{ $rows }}" required maxlength="{{ $maxAr }}" x-model="ar" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm"></textarea>
        @else
            <input type="text" name="{{ $nameAr }}" required maxlength="{{ $maxAr }}" x-model="ar" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">
        @endif
    </div>

    <div>
        <div class="flex items-center justify-between gap-2 mb-1">
            <label class="text-xs font-extrabold text-melk-muted">{{ $label }} (English) *</label>
            <span class="text-[11px] font-black tabular-nums" :class="en.length >= {{ $maxEn - 4 }} ? 'text-melk-terracotta' : 'text-melk-emerald'" x-text="en.length + ' / {{ $maxEn }}'"></span>
        </div>
        @if($type === 'textarea')
            <textarea dir="ltr" name="{{ $nameEn }}" rows="{{ $rows }}" required maxlength="{{ $maxEn }}" x-model="en" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm"></textarea>
        @else
            <input type="text" dir="ltr" name="{{ $nameEn }}" required maxlength="{{ $maxEn }}" x-model="en" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">
        @endif
    </div>
</div>
