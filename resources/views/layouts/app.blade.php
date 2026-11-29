<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@hasSection('title')@yield('title') — @endif{{ config('app.name', 'Laravel') }}</title>

        @include('layouts.partials.favicon')

        {{-- Font lokal (Section 11.3): tidak ada permintaan ke CDN. --}}
        <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

        <!-- Scripts -->
        <script>
            window.i18n = { ui: @json(__('ui')), timezone: @json(config('app.display_timezone')), locale: @json(app()->getLocale()) };
        </script>
        @vite(['resources/css/panel.css', 'resources/js/app.js'])

        @include('layouts.partials.theme')
    </head>
    <body class="font-sans antialiased">
        <div class="flex min-h-screen flex-col bg-gray-100">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="flex-1">
                {{ $slot }}
            </main>

            @include('layouts.partials.panel-footer')
        </div>
    </body>
</html>
