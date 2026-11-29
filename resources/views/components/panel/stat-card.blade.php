@props([
    'label',
    'value',
    'meta' => null,
    'icon' => null,
])

{{-- Kartu statistik (Section 11.6): label 14 muted, nilai 30/36 tabular. --}}
<div {{ $attributes->merge(['class' => 'stat']) }}>
    <p class="stat__label">
        @if ($icon !== null)
            <x-icon name="{{ $icon }}" size="16" />
        @endif
        {{ $label }}
    </p>
    <p class="stat__value">{{ $value }}</p>

    @if ($meta !== null)
        <p class="stat__meta">{{ $meta }}</p>
    @endif
</div>
