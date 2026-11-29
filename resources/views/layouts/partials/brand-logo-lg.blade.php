@php
    // Logo branding besar untuk halaman tamu (login/2FA).
    $brandLogo = \App\Support\Settings::get('app.logo_path');
@endphp

@if (is_string($brandLogo) && $brandLogo !== '')
    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($brandLogo) }}"
         alt="{{ config('app.name') }}" class="h-16 w-auto" />
@else
    <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
@endif
