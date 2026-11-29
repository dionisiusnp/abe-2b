@extends('settings.layout')

@section('title', __('settings.mail.title'))
@section('heading', __('settings.title').' · '.__('settings.mail.title'))

@section('settings-content')
    <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6 space-y-2">
        <p class="text-sm text-gray-700">{{ __('settings.mail.intro') }}</p>
        <p class="text-xs text-gray-500">{{ __('settings.mail.current_mailer', ['mailer' => $currentMailer]) }}</p>
    </div>

    <form method="POST" action="{{ route('settings.mail.update') }}" class="space-y-6" novalidate>
        @csrf
        @method('PATCH')

        <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6 space-y-5">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('settings.mail.server_heading') }}</h2>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <x-input-label for="mail-host" :value="__('settings.mail.field_host')" />
                    <x-text-input id="mail-host" class="mt-1 block w-full" type="text" name="host"
                                  :value="old('host', $host)" required maxlength="255" />
                    <x-input-error :messages="$errors->get('host')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="mail-port" :value="__('settings.mail.field_port')" />
                    <x-text-input id="mail-port" class="mt-1 block w-full" type="number" name="port"
                                  :value="old('port', $port)" required min="1" max="65535" />
                    <x-input-error :messages="$errors->get('port')" class="mt-2" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="mail-username" :value="__('settings.mail.field_username')" />
                    <x-text-input id="mail-username" class="mt-1 block w-full" type="text" name="username"
                                  :value="old('username', $username)" autocomplete="off" />
                    <x-input-error :messages="$errors->get('username')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="mail-password" :value="__('settings.mail.field_password')" />
                    <x-text-input id="mail-password" class="mt-1 block w-full" type="password" name="password"
                                  autocomplete="new-password" aria-describedby="mail-password-hint" />
                    <p id="mail-password-hint" class="mt-1 text-xs text-gray-500">
                        {{ $hasPassword ? __('settings.mail.field_password_saved') : __('settings.mail.field_password_missing') }}
                    </p>
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>
            </div>

            @if ($hasPassword)
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="clear_password" value="1" class="rounded border-gray-300">
                    {{ __('settings.mail.clear_password') }}
                </label>
            @endif

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <x-input-label for="mail-encryption" :value="__('settings.mail.field_encryption')" />
                    <select id="mail-encryption" name="encryption" required
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach (['tls', 'ssl', 'none'] as $option)
                            <option value="{{ $option }}" @selected(old('encryption', $encryption) === $option)>
                                {{ __('settings.mail.encryption_'.$option) }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('encryption')" class="mt-2" />
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="mail-from-name" :value="__('settings.mail.field_from_name')" />
                    <x-text-input id="mail-from-name" class="mt-1 block w-full" type="text" name="from_name"
                                  :value="old('from_name', $fromName)" required maxlength="120" />
                    <x-input-error :messages="$errors->get('from_name')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="mail-from-address" :value="__('settings.mail.field_from_address')" />
                <x-text-input id="mail-from-address" class="mt-1 block w-full" type="email" name="from_address"
                              :value="old('from_address', $fromAddress)" required />
                <x-input-error :messages="$errors->get('from_address')" class="mt-2" />
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn btn--primary">{{ __('settings.mail.save') }}</button>
        </div>
    </form>

    <form method="POST" action="{{ route('settings.mail.test') }}" class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6 space-y-4"
          data-pending-form="1">
        @csrf

        <div>
            <h2 class="text-lg font-semibold text-gray-900">{{ __('settings.mail.test_heading') }}</h2>
            <p class="mt-1 text-sm text-gray-600">{{ __('settings.mail.test_intro') }}</p>
        </div>

        <div class="sm:max-w-sm">
            <x-input-label for="mail-test-address" :value="__('settings.mail.field_test_address')" />
            <x-text-input id="mail-test-address" class="mt-1 block w-full" type="email" name="test_address"
                          :value="old('test_address', auth()->user()->email)" required />
            <x-input-error :messages="$errors->get('test_address')" class="mt-2" />
            <x-input-error :messages="$errors->get('mail')" class="mt-2" />
        </div>

        <button type="submit" class="btn btn--secondary" data-pending-label="{{ __('ui.states.loading') }}">
            {{ __('settings.mail.test_submit') }}
        </button>
    </form>
@endsection
