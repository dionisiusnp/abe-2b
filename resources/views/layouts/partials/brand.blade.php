@php
    // Logo branding dari Pengaturan → Umum (Fase 4). Bila kosong, logo
    // bawaan dipakai. Warna tema belum diterapkan (redesain Fase 5).
    $brandLogo = \App\Support\Settings::get('app.logo_path');
@endphp

@if (is_string($brandLogo) && $brandLogo !== '')
    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($brandLogo) }}"
         alt="{{ config('app.name') }}" class="block h-9 w-auto" />
@else
    <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
@endif
