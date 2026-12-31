@props([
    'size' => 36,
    'showText' => true,
    'subtitle' => 'Mr. Boim Laundry',
    'hideSubtitleMobile' => false,
])

@php
    $px = (int) $size;
    $isSmall = $px <= 20;
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 sm:gap-3 select-none']) }}>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 256 256"
        width="{{ $px }}"
        height="{{ $px }}"
        class="shrink-0"
        @if ($showText)
            aria-hidden="true"
        @else
            role="img"
            aria-label="Rak Boim Logo"
        @endif
    >
        @if ($isSmall)
            <path fill="#1D1D1F" fill-rule="evenodd" d="
                M 72 8 H 184 C 222 8 248 34 248 72 V 184 C 248 222 222 248 184 248 H 72 C 34 248 8 222 8 184 V 72 C 8 34 34 8 72 8 Z
                M 128 46 A 82 82 0 1 1 128 210 A 82 82 0 1 1 128 46 Z
                M 100 94 A 12 12 0 0 1 112 106 V 146 A 12 12 0 0 1 88 146 V 106 A 12 12 0 0 1 100 94 Z
                M 156 94 A 12 12 0 0 1 168 106 V 146 A 12 12 0 0 1 144 146 V 106 A 12 12 0 0 1 156 94 Z
            "/>
        @else
            <path fill="#1D1D1F" fill-rule="evenodd" d="
                M 80 20 H 176 C 210 20 236 46 236 80 V 176 C 236 210 210 236 176 236 H 80 C 46 236 20 210 20 176 V 80 C 20 46 46 20 80 20 Z
                M 73 36 H 135 A 9 9 0 0 1 135 54 H 73 A 9 9 0 0 1 73 36 Z
                M 183 36 A 9 9 0 1 1 183 54 A 9 9 0 1 1 183 36 Z
                M 128 76 A 69 69 0 1 1 128 214 A 69 69 0 1 1 128 76 Z
                M 103 119 A 10 10 0 0 1 113 129 V 157 A 10 10 0 0 1 93 157 V 129 A 10 10 0 0 1 103 119 Z
                M 153 119 A 10 10 0 0 1 163 129 V 157 A 10 10 0 0 1 143 157 V 129 A 10 10 0 0 1 153 119 Z
            "/>
        @endif
    </svg>

    @if ($showText)
        <div class="flex flex-col leading-tight">
            <span class="whitespace-nowrap text-[15px] font-bold tracking-tight text-ink">Rak Boim</span>
            @if ($subtitle)
                <span class="{{ $hideSubtitleMobile ? 'hidden sm:inline' : '' }} whitespace-nowrap text-[11px] font-medium text-muted">{{ $subtitle }}</span>
            @endif
        </div>
    @endif
</div>
