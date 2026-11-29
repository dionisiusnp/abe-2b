@extends('settings.layout')

@section('title', __('settings.security.title'))
@section('heading', __('settings.title').' · '.__('settings.security.title'))

@section('settings-content')
    <form method="POST" action="{{ route('settings.security.update') }}" class="space-y-6" novalidate>
        @csrf
        @method('PATCH')

        <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6 space-y-5">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">{{ __('settings.security.policy_heading') }}</h2>
                <p class="mt-1 text-sm text-gray-600">{{ __('settings.security.policy_intro') }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="security-password-min" :value="__('settings.security.field_password_min')" />
                    <x-text-input id="security-password-min" class="mt-1 block w-full" type="number"
                                  name="password_min" :value="old('password_min', $passwordMin)"
                                  min="8" max="72" required aria-describedby="security-password-min-hint" />
                    <p id="security-password-min-hint" class="mt-1 text-xs text-gray-500">
                        {{ __('settings.security.field_password_min_hint') }}
                    </p>
                    <x-input-error :messages="$errors->get('password_min')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="security-session" :value="__('settings.security.field_session_lifetime')" />
                    <x-text-input id="security-session" class="mt-1 block w-full" type="number"
                                  name="session_lifetime" :value="old('session_lifetime', $sessionLifetime)"
                                  min="15" max="1440" required aria-describedby="security-session-hint" />
                    <p id="security-session-hint" class="mt-1 text-xs text-gray-500">
                        {{ __('settings.security.field_session_lifetime_hint') }}
                    </p>
                    <x-input-error :messages="$errors->get('session_lifetime')" class="mt-2" />
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn btn--primary">{{ __('settings.security.save') }}</button>
        </div>
    </form>

    <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6 space-y-4">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">{{ __('settings.security.sessions_heading') }}</h2>
            <p class="mt-1 text-sm text-gray-600">
                {{ __('settings.security.sessions_intro', ['count' => $onlineCount]) }}
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left text-gray-500">
                        <th class="py-2 pe-3">{{ __('settings.security.column_user') }}</th>
                        <th class="py-2 pe-3">{{ __('settings.security.column_ip') }}</th>
                        <th class="py-2">{{ __('settings.security.column_last_activity') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activeSessions as $session)
                        <tr class="border-b last:border-0">
                            <td class="py-2 pe-3 text-gray-900">
                                {{ $session->user_name ?? '—' }}
                                <span class="block text-xs text-gray-500">{{ $session->user_email ?? '' }}</span>
                            </td>
                            <td class="py-2 pe-3 text-gray-600">{{ $session->ip_address ?? '—' }}</td>
                            <td class="py-2 text-gray-600">
                                {{ \App\Support\Time::display(\Carbon\Carbon::createFromTimestamp((int) $session->last_activity)) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-4 text-gray-500">{{ __('settings.security.sessions_empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
