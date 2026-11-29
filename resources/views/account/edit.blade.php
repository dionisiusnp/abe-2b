@section('title', __('account.title'))

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('account.title') }}
            </h2>
            <p class="text-sm text-gray-500">{{ $user->email }}</p>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-4xl space-y-6 sm:px-6 lg:px-8">

            @include('settings.partials.flash')

            <!-- Profil -->
            <section id="profil" class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('account.profile_heading') }}</h3>
                <p class="mt-1 text-sm text-gray-600">{{ __('account.profile_intro') }}</p>

                <form method="POST" action="{{ route('account.profile.update') }}" class="mt-5 space-y-4" novalidate>
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="account-name" :value="__('account.field_name')" />
                        <x-text-input id="account-name" class="mt-1 block w-full" type="text" name="name"
                                      :value="old('name', $user->name)" required maxlength="255" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="account-email" :value="__('account.field_email')" />
                        <x-text-input id="account-email" class="mt-1 block w-full" type="email" name="email"
                                      :value="old('email', $user->email)" required aria-describedby="account-email-hint" />
                        <p id="account-email-hint" class="mt-1 text-xs text-gray-500">{{ __('account.field_email_hint') }}</p>
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn btn--primary">{{ __('account.save_profile') }}</button>
                    </div>
                </form>
            </section>

            <!-- Keamanan -->
            <section id="keamanan" class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('account.security_heading') }}</h3>
                <p class="mt-1 text-sm text-gray-600">{{ __('account.security_intro', ['min' => $passwordMin]) }}</p>

                <form method="POST" action="{{ route('account.password.update') }}" class="mt-5 space-y-4" novalidate>
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="account-current-password" :value="__('account.field_current_password')" />
                        <x-text-input id="account-current-password" class="mt-1 block w-full" type="password"
                                      name="current_password" autocomplete="current-password" required />
                        <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="account-password" :value="__('account.field_new_password')" />
                            <x-text-input id="account-password" class="mt-1 block w-full" type="password"
                                          name="password" autocomplete="new-password" required />
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="account-password-confirm" :value="__('account.field_password_confirm')" />
                            <x-text-input id="account-password-confirm" class="mt-1 block w-full" type="password"
                                          name="password_confirmation" autocomplete="new-password" required />
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn btn--primary">{{ __('account.save_password') }}</button>
                    </div>
                </form>

                <div class="mt-8 border-t border-gray-100 pt-6">
                    <h4 class="text-base font-semibold text-gray-900">{{ __('account.two_factor_heading') }}</h4>

                    @error('two_factor')
                        <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror

                    @if ($user->hasTwoFactorEnabled())
                        <p class="mt-2 text-sm text-green-700">{{ __('account.two_factor_active') }}</p>

                        <form method="POST" action="{{ route('account.two-factor.disable') }}" class="mt-3 space-y-3"
                              data-confirm data-confirm-title="{{ __('account.two_factor_disable_title') }}"
                              data-confirm-text="{{ __('account.two_factor_disable_text') }}" data-confirm-danger="1">
                            @csrf
                            @method('DELETE')

                            <div class="sm:max-w-sm">
                                <x-input-label for="account-2fa-password" :value="__('account.field_current_password')" />
                                <x-text-input id="account-2fa-password" class="mt-1 block w-full" type="password"
                                              name="password" autocomplete="current-password" required />
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>

                            <button type="submit" class="btn btn--danger">{{ __('account.two_factor_disable') }}</button>
                        </form>
                    @elseif ($pendingQr !== null)
                        <p class="mt-2 text-sm text-gray-700">{{ __('account.two_factor_scan') }}</p>

                        <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-start">
                            <div class="w-48 shrink-0 rounded-md border border-gray-200 bg-white p-2">
                                {!! $pendingQr !!}
                            </div>

                            <div class="space-y-3">
                                <p class="text-sm text-gray-600">{{ __('account.two_factor_manual') }}</p>
                                <code class="block break-all rounded bg-gray-100 px-2 py-1 text-sm">{{ $pendingSecret }}</code>

                                <form method="POST" action="{{ route('account.two-factor.confirm') }}" class="space-y-3" novalidate>
                                    @csrf
                                    <div class="sm:max-w-xs">
                                        <x-input-label for="account-2fa-code" :value="__('account.field_code')" />
                                        <x-text-input id="account-2fa-code" class="mt-1 block w-full" type="text"
                                                      name="code" inputmode="numeric" autocomplete="one-time-code"
                                                      maxlength="8" required />
                                        <x-input-error :messages="$errors->get('code')" class="mt-2" />
                                    </div>
                                    <button type="submit" class="btn btn--primary">{{ __('account.two_factor_confirm') }}</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <p class="mt-2 text-sm text-gray-600">{{ __('account.two_factor_intro') }}</p>

                        <form method="POST" action="{{ route('account.two-factor.start') }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn--secondary">{{ __('account.two_factor_start') }}</button>
                        </form>
                    @endif

                    @if ($recoveryCodes !== [])
                        <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 p-4">
                            <p class="text-sm font-medium text-amber-900">{{ __('account.recovery_heading') }}</p>
                            <p class="mt-1 text-xs text-amber-900">{{ __('account.recovery_hint') }}</p>
                            <ul class="mt-2 grid gap-1 font-mono text-sm text-amber-900 sm:grid-cols-2">
                                @foreach ($recoveryCodes as $code)
                                    <li>{{ $code }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <div class="mt-8 border-t border-gray-100 pt-6">
                    <h4 class="text-base font-semibold text-gray-900">{{ __('account.sessions_heading') }}</h4>
                    <p class="mt-1 text-sm text-gray-600">{{ __('account.sessions_intro') }}</p>

                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-gray-500">
                                    <th class="py-2 pe-3">{{ __('account.column_device') }}</th>
                                    <th class="py-2 pe-3">{{ __('account.column_ip') }}</th>
                                    <th class="py-2">{{ __('account.column_last_activity') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($sessions as $session)
                                    <tr class="border-b last:border-0">
                                        <td class="py-2 pe-3 text-gray-700">
                                            {{ \Illuminate\Support\Str::limit((string) $session->user_agent, 60) ?: '—' }}
                                            @if ($session->id === $currentSessionId)
                                                <span class="ms-1 rounded bg-green-100 px-1.5 py-0.5 text-xs text-green-800">
                                                    {{ __('account.session_current') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-2 pe-3 text-gray-600">{{ $session->ip_address ?? '—' }}</td>
                                        <td class="py-2 text-gray-600">
                                            {{ \App\Support\Time::display(\Carbon\Carbon::createFromTimestamp((int) $session->last_activity)) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="py-4 text-gray-500">{{ __('account.sessions_empty') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($sessions->count() > 1)
                        <form method="POST" action="{{ route('account.sessions.revoke') }}" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn--secondary">{{ __('account.sessions_revoke') }}</button>
                        </form>
                    @endif
                </div>
            </section>

            <!-- Preferensi -->
            <section id="preferensi" class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('account.preferences_heading') }}</h3>
                <p class="mt-1 text-sm text-gray-600">{{ __('account.preferences_intro') }}</p>

                <form method="POST" action="{{ route('account.preferences.update') }}" class="mt-5 space-y-4" novalidate>
                    @csrf
                    @method('PATCH')

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="account-locale" :value="__('account.field_locale')" />
                            <select id="account-locale" name="locale"
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ __('account.follow_platform') }}</option>
                                @foreach ($locales as $locale)
                                    <option value="{{ $locale }}" @selected(old('locale', $user->locale) === $locale)>
                                        {{ __('settings.locales.'.$locale) }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('locale')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="account-timezone" :value="__('account.field_timezone')" />
                            <select id="account-timezone" name="timezone"
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ __('account.follow_platform') }}</option>
                                @foreach ($timezones as $zone)
                                    <option value="{{ $zone }}" @selected(old('timezone', $user->timezone) === $zone)>
                                        {{ $zone }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('timezone')" class="mt-2" />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="help_button_visible" value="1" class="rounded border-gray-300"
                                   @checked(old('help_button_visible', $user->help_button_visible)) />
                            {{ __('account.field_help_button') }}
                        </label>

                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="notify_invitation" value="1" class="rounded border-gray-300"
                                   @checked(old('notify_invitation', $user->notify_invitation)) />
                            {{ __('account.field_notify_invitation') }}
                        </label>

                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="notify_recommendation" value="1" class="rounded border-gray-300"
                                   @checked(old('notify_recommendation', $user->notify_recommendation)) />
                            {{ __('account.field_notify_recommendation') }}
                        </label>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn btn--primary">{{ __('account.save_preferences') }}</button>
                    </div>
                </form>
            </section>

            <!-- Data pribadi -->
            <section id="data" class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6">
                <h3 class="text-lg font-semibold text-gray-900">{{ __('account.data_heading') }}</h3>
                <p class="mt-1 text-sm text-gray-600">{{ __('account.data_intro') }}</p>

                <a href="{{ route('account.export') }}" class="btn btn--secondary mt-4 inline-flex">
                    {{ __('account.data_export') }}
                </a>
            </section>

            <!-- Zona berbahaya -->
            <section class="rounded-lg border border-[var(--danger-700)] bg-white p-4 sm:p-6">
                <h3 class="text-lg font-semibold text-[var(--danger-700)]">{{ __('account.danger_heading') }}</h3>
                <p class="mt-1 text-sm text-gray-600">{{ __('account.danger_intro') }}</p>

                <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 space-y-3"
                      data-confirm data-confirm-title="{{ __('account.delete_title') }}"
                      data-confirm-text="{{ __('account.delete_text') }}" data-confirm-danger="1">
                    @csrf
                    @method('DELETE')

                    <div class="sm:max-w-sm">
                        <x-input-label for="account-delete-password" :value="__('account.field_current_password')" />
                        <x-text-input id="account-delete-password" class="mt-1 block w-full" type="password"
                                      name="password" autocomplete="current-password" required />
                        <x-input-error :messages="$errors->get('password', 'userDeletion')" class="mt-2" />
                    </div>

                    <button type="submit" class="btn btn--danger">{{ __('account.delete_submit') }}</button>
                </form>
            </section>

        </div>
    </div>
</x-app-layout>
