@php
    // Logo branding dari Pengaturan → Umum (Fase 4). Bila kosong, tanda brand
    // Aliria Tech dipakai. Warna tema diterapkan lewat layouts.partials.theme.
    $brandLogo = \App\Support\Settings::get('app.logo_path');
@endphp

@if (is_string($brandLogo) && $brandLogo !== '')
    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($brandLogo) }}"
         alt="{{ config('app.name') }}" class="block h-9 w-auto" />
@else
    <x-brand-mark class="block h-9 w-9" />
@endif
