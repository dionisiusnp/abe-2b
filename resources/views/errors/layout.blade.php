@props([
    'code',
    'title',
    'text',
    'tone' => 'danger',
    'icon' => 'warning',
    'detail' => null,
    'note' => null,
    'retry' => false,
    'panel' => true,
])

@php
    // Halaman galat (Section 11.7). Satu layout dipakai semua kode status
    // supaya tidak ada halaman yang jatuh ke tampilan bawaan Laravel.
    //
    // `panel` menyembunyikan tautan "Buka panel" untuk pengguna yang belum
    // masuk: menawarkan tautan yang hanya berakhir di halaman login hanya
    // menambah satu langkah tanpa manfaat.
    $support = config('legal.support_email');
    $showPanel = $panel && auth()->check();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }} &middot; {{ config('app.name') }}</title>

    @include('layouts.partials.favicon')

    <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

    @vite(['resources/css/errors.css'])

    @include('layouts.partials.theme')
</head>
<body>
    <div class="error-shell">
        <a href="{{ route('home') }}" class="error-brand">
            <x-brand-mark class="error-brand__mark" />
            <span class="error-brand__name">{{ config('app.name') }}</span>
        </a>

        <main class="error-card" id="main">
            <div class="error-card__inner">
                <span @class([
                    'error-icon',
                    'error-icon--warning' => $tone === 'warning',
                    'error-icon--info' => $tone === 'info',
                ])>
                    <x-icon :name="$icon" />
                </span>

                <p class="error-code">{{ $code }}</p>
                <h1 class="error-title">{{ $title }}</h1>
                <p class="error-text">{{ $text }}</p>

                @if (is_string($detail) && $detail !== '')
                    <p class="error-detail">{{ $detail }}</p>
                @endif

                @if (is_string($note) && $note !== '')
                    <p class="error-note">{{ $note }}</p>
                @endif

                <div class="error-actions">
                    @if ($retry)
                        <button type="button" class="btn btn--primary" onclick="window.location.reload()">
                            {{ __('ui.actions.retry') }}
                        </button>
                    @endif

                    <a href="{{ route('home') }}" class="btn {{ $retry ? 'btn--secondary' : 'btn--primary' }}">
                        {{ __('ui.errors.back_home') }}
                    </a>

                    @if ($showPanel)
                        <a href="{{ route('panel') }}" class="btn btn--secondary">
                            {{ __('ui.errors.open_panel') }}
                        </a>
                    @endif
                </div>

                @if (is_string($support) && $support !== '')
                    <p class="error-note">
                        {{ __('ui.errors.contact_support', ['email' => $support]) }}
                    </p>
                @endif
            </div>
        </main>

        <footer class="error-footer">
            <span>&copy; {{ date('Y') }} {{ config('legal.entity_name') ?: config('app.name') }}</span>
            <span class="error-footer__sep" aria-hidden="true">&middot;</span>
            <a href="{{ \App\Support\Landing::url('terms', app()->getLocale()) }}">{{ __('landing.legal.terms') }}</a>
            <span class="error-footer__sep" aria-hidden="true">&middot;</span>
            <a href="{{ \App\Support\Landing::url('privacy', app()->getLocale()) }}">{{ __('landing.legal.privacy') }}</a>
            <span class="error-footer__sep" aria-hidden="true">&middot;</span>
            <a href="{{ \App\Support\Landing::url('sla', app()->getLocale()) }}">{{ __('landing.legal.sla') }}</a>
        </footer>
    </div>
</body>
</html>
