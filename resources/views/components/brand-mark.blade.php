@props(['variant' => 'color'])

@php
    // Tanda brand Aliria Tech: tetesan berisi siluet dua figur (Section 1).
    // `light` dipakai di atas latar navy gelap (footer landing).
    $navy = $variant === 'light' ? '#FFFFFF' : 'var(--color-primary)';
    $maroon = $variant === 'light' ? 'var(--navy-200)' : 'var(--color-accent)';
@endphp

<svg
    {{ $attributes->merge(['class' => 'brand-mark']) }}
    viewBox="0 0 48 48"
    role="img"
    aria-hidden="true"
    focusable="false"
>
    <path
        d="M24 3C24 3 9 19.5 9 30a15 15 0 0 0 30 0C39 19.5 24 3 24 3Z"
        fill="{{ $maroon }}"
    />
    <path
        d="M24 6.8C24 6.8 12.6 20 12.6 29.4A11.4 11.4 0 0 0 24 40.8V6.8Z"
        fill="{{ $navy }}"
    />
    <circle cx="24" cy="20.4" r="3.2" fill="{{ $maroon }}" />
    <path
        d="M17.6 30.6a6.4 6.4 0 0 1 12.8 0"
        fill="none"
        stroke="{{ $maroon }}"
        stroke-width="2.6"
        stroke-linecap="round"
    />
</svg>
