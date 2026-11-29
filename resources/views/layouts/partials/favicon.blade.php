@php
    // Favicon branding dari Pengaturan → Umum (Fase 4).
    $brandFavicon = \App\Support\Settings::get('app.favicon_path');
@endphp

@if (is_string($brandFavicon) && $brandFavicon !== '')
    <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($brandFavicon) }}">
@endif
