@props(['type' => 'info'])

@php
    $icon = match ($type) {
        'success' => 'check-circle',
        'error' => 'warning',
        default => 'info',
    };
@endphp

<div class="auth-alert auth-alert--{{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}">
    <x-icon :name="$icon" size="18" />
    <div>{{ $slot }}</div>
</div>
