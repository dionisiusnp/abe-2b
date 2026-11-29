<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ui.errors.maintenance_title') }} — {{ config('app.name') }}</title>
    @vite(['resources/css/panel.css'])
</head>
<body class="bg-gray-100 text-gray-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-xl flex-col justify-center px-6">
        <h1 class="text-2xl font-semibold">{{ __('ui.errors.maintenance_title') }}</h1>

        <p class="mt-3 text-sm leading-6 text-gray-600">
            {{ $message !== '' ? $message : __('ui.errors.maintenance_text') }}
        </p>

        <p class="mt-6 text-sm text-gray-500">{{ __('ui.errors.maintenance_retry') }}</p>

        @auth
            <form method="POST" action="{{ route('logout') }}" class="mt-6">
                @csrf
                <button type="submit" class="btn btn--secondary">{{ __('ui.actions.logout') }}</button>
            </form>
        @endauth
    </main>
</body>
</html>
