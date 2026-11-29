@php
    // Shell auth (Section 11.7). Semua view auth memakai layout ini lewat
    // @extends, sehingga .auth-wrapper, pemilih bahasa, dan footer ringkas
    // hanya ditulis satu kali. Bahasa ikut sesi/cookie (Section 14.3).
    $brandLogo = \App\Support\Settings::get('app.logo_path');
    $appName = config('app.name');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title') — {{ $appName }}</title>

    @include('layouts.partials.favicon')

    {{-- Font lokal (Section 11.3): tidak ada permintaan ke CDN. --}}
    <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

    @vite(['resources/css/auth.css', 'resources/js/auth.js'])

    @include('layouts.partials.theme')
</head>
<body>
    <div class="auth-wrapper">
        <x-ui.locale-switcher variant="auth" class="auth-locale" />

        <main id="auth-main" class="auth-card @yield('card_class')">
            <a href="{{ route('home') }}" class="auth-card__logo">
                @if (is_string($brandLogo) && $brandLogo !== '')
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($brandLogo) }}"
                         alt="" width="40" height="40" style="object-fit:contain">
                @else
                    <x-brand-mark />
                @endif
                <span class="auth-card__brand">
                    <span class="auth-card__brand-name">{{ $appName }}</span>
                    <span class="auth-card__brand-sub">{{ __('landing.meta.title') }}</span>
                </span>
            </a>

            <h1 class="auth-card__title">@yield('title')</h1>
            @hasSection('subtitle')
                <p class="auth-card__subtitle">@yield('subtitle')</p>
            @endif

            @yield('content')
        </main>

        <footer class="auth-footer">
            <ul class="auth-footer__links">
                <li><a href="{{ route('terms') }}">{{ __('ui.footer.terms') }}</a></li>
                <li><span class="auth-footer__sep" aria-hidden="true">·</span></li>
                <li><a href="{{ route('privacy') }}">{{ __('ui.footer.privacy') }}</a></li>
                <li><span class="auth-footer__sep" aria-hidden="true">·</span></li>
                <li><a href="{{ route('sla') }}">{{ __('ui.footer.sla') }}</a></li>
            </ul>
            <p class="auth-footer__credit">
                {{ __('ui.footer.developed_by') }}
                @if (config('legal.aliria_credit_url'))
                    <a href="{{ config('legal.aliria_credit_url') }}" target="_blank" rel="noopener">{{ __('ui.footer.credit') }}</a>
                @else
                    {{ __('ui.footer.credit') }}
                @endif
                · {{ __('ui.footer.version', ['version' => app_version()]) }}
                @unless (app()->environment('production'))
                    <span class="auth-footer__env">{{ app()->environment() }}</span>
                @endunless
            </p>
        </footer>
    </div>
</body>
</html>
