@props(['status', 'label' => null])

@php
    // Pemetaan badge baku (Section 11.6). Status yang tidak dikenal jatuh ke
    // netral supaya tidak pernah tampil tanpa latar.
    $variant = match ($status) {
        'active', 'approved', 'sent', 'completed', 'yes' => 'success',
        'pending', 'pending_approval', 'warning', 'trialing', 'inactive' => 'warning',
        'suspended', 'danger', 'failed', 'rejected', 'no' => 'danger',
        'info', 'demo', 'ai' => 'info',
        default => 'neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => 'badge badge--'.$variant]) }}>
    {{ $label ?? $slot }}
</span>
