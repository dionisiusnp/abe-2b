@php
    // Layout landing (Section 11.7). Header navigasi wajib ada di layout,
    // bukan di view halaman, agar muncul di landing dan halaman legal.
    $appName = config('app.name');
    $locale = \App\Support\Landing::localeFromRoute(request()->route()?->getName());
    $page = \App\Support\Landing::pageFromRoute(request()->route()?->getName());
    $homeUrl = \App\Support\Landing::url('home', $locale);
    $brandLogo = \App\Support\Settings::get('app.logo_path');
    $support = config('legal.support_email');
    $altId = \App\Support\Landing::url($page, 'id');
    $altEn = \App\Support\Landing::url($page, 'en');
    $canonical = $locale === 'en' ? $altEn : $altId;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', __('landing.meta.title')) — {{ $appName }}</title>
    <meta name="description" content="@yield('description', __('landing.meta.description'))">

    <link rel="canonical" href="{{ $canonical }}">
    <link rel="alternate" hreflang="id" href="{{ $altId }}">
    <link rel="alternate" hreflang="en" href="{{ $altEn }}">
    <link rel="alternate" hreflang="x-default" href="{{ $altId }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $appName }}">
    <meta property="og:title" content="@yield('title', __('landing.meta.title'))">
    <meta property="og:description" content="@yield('description', __('landing.meta.description'))">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:locale" content="{{ $locale === 'en' ? 'en_US' : 'id_ID' }}">
    <meta name="twitter:card" content="summary_large_image">

    @include('layouts.partials.favicon')

    {{-- Font lokal (Section 11.3): tidak ada permintaan ke CDN. --}}
    <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

    @vite(['resources/css/landing.css', 'resources/js/landing.js'])

    @include('layouts.partials.theme')
</head>
<body>
    <a href="#main" class="skip-link">{{ __('landing.nav.skip') }}</a>

    <header class="site-header" data-site-header data-scrolled="false">
        <div class="container site-header__inner">
            <a href="{{ $homeUrl }}" class="site-header__brand">
                @if (is_string($brandLogo) && $brandLogo !== '')
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($brandLogo) }}"
                         alt="" width="32" height="32" style="object-fit:contain">
                @else
                    <x-brand-mark style="width:32px;height:32px" />
                @endif
                <span class="site-header__brand-text">
                    <span class="site-header__name">{{ $appName }}</span>
                    <span class="site-header__tagline">PT. Avia Avian</span>
                </span>
            </a>

            <nav class="site-nav" aria-label="{{ __('landing.nav.label') }}">
                <a href="{{ $homeUrl }}#fitur" class="site-nav__link">{{ __('landing.nav.features') }}</a>
                <a href="{{ $homeUrl }}#cara-kerja" class="site-nav__link">{{ __('landing.nav.how') }}</a>
                <a href="{{ $homeUrl }}#tentang" class="site-nav__link">{{ __('landing.nav.about') }}</a>
                <a href="{{ $homeUrl }}#faq" class="site-nav__link">{{ __('landing.nav.faq') }}</a>
            </nav>

            <div class="site-header__actions">
                <x-ui.locale-switcher />
                @auth
                    <a href="{{ route('panel') }}" class="btn btn--ghost">{{ __('landing.nav.login') }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn--ghost">{{ __('landing.nav.login') }}</a>
                @endauth
                @if ($support)
                    <a href="mailto:{{ $support }}" class="btn btn--primary">{{ __('landing.nav.contact') }}</a>
                @endif
            </div>

            <button
                type="button"
                class="site-header__toggle"
                data-site-toggle
                data-label-open="{{ __('landing.nav.menu') }}"
                data-label-close="{{ __('landing.nav.menu_close') }}"
                aria-expanded="false"
                aria-controls="site-drawer"
            >
                <span class="visually-hidden" data-site-toggle-label>{{ __('landing.nav.menu') }}</span>
                <x-icon name="menu" />
            </button>
        </div>

        <div id="site-drawer" class="site-drawer" data-site-drawer data-open="false" aria-hidden="true">
            <ul class="site-drawer__list">
                <li><a href="{{ $homeUrl }}#fitur" class="site-drawer__link">{{ __('landing.nav.features') }}</a></li>
                <li><a href="{{ $homeUrl }}#cara-kerja" class="site-drawer__link">{{ __('landing.nav.how') }}</a></li>
                <li><a href="{{ $homeUrl }}#tentang" class="site-drawer__link">{{ __('landing.nav.about') }}</a></li>
                <li><a href="{{ $homeUrl }}#faq" class="site-drawer__link">{{ __('landing.nav.faq') }}</a></li>
            </ul>

            <div class="site-drawer__actions">
                <x-ui.locale-switcher />
                <a href="{{ route('login') }}" class="btn btn--primary btn--lg">{{ __('landing.nav.login') }}</a>
                @if ($support)
                    <a href="mailto:{{ $support }}" class="btn btn--secondary btn--lg">{{ __('landing.nav.contact') }}</a>
                @endif
            </div>
        </div>
    </header>

    <main id="main">
        @yield('content')
    </main>

    <x-landing.footer :locale="$locale" />
</body>
</html>
