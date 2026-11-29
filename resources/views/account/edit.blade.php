@extends('layouts.panel')

@section('title', __('account.title'))
@section('breadcrumb', __('account.title'))

@section('content')
    <x-panel.page-header :title="__('account.title')" :description="$user->email" />

    <div class="stack">
        {{-- Profil --}}
        <section id="profil" class="card">
            <div class="card__head">
                <div>
                    <h2 class="card__title">{{ __('account.profile_heading') }}</h2>
                    <p class="card__desc">{{ __('account.profile_intro') }}</p>
                </div>
            </div>

            <div class="card__body">
                <form method="POST" action="{{ route('account.profile.update') }}" novalidate>
                    @csrf
                    @method('PATCH')

                    <div class="inline-col inline-col--16">
                        <x-ui.field name="name" :label="__('account.field_name')" :value="old('name', $user->name)"
                                    required maxlength="255" />
                        <x-ui.field name="email" :label="__('account.field_email')" type="email"
                                    :value="old('email', $user->email)" :hint="__('account.field_email_hint')" required />
                    </div>

                    <div class="actions-end">
                        <button type="submit" class="btn btn--primary">{{ __('account.save_profile') }}</button>
                    </div>
                </form>
            </div>
        </section>

        {{-- Keamanan --}}
        <section id="keamanan" class="card">
            <div class="card__head">
                <div>
                    <h2 class="card__title">{{ __('account.security_heading') }}</h2>
                    <p class="card__desc">{{ __('account.security_intro', ['min' => $passwordMin]) }}</p>
                </div>
            </div>

            <div class="card__body">
                <form method="POST" action="{{ route('account.password.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="inline-col inline-col--16">
                        <x-ui.field name="current_password" :label="__('account.field_current_password')" type="password"
                                    autocomplete="current-password" required />

                        <div class="form-row">
                            <x-ui.field name="password" :label="__('account.field_new_password')" type="password"
                                        autocomplete="new-password" required />
                            <x-ui.field name="password_confirmation" :label="__('account.field_password_confirm')" type="password"
                                        autocomplete="new-password" required />
                        </div>
                    </div>

                    <div class="actions-end">
                        <button type="submit" class="btn btn--primary">{{ __('account.save_password') }}</button>
                    </div>
                </form>

                {{-- Verifikasi dua langkah --}}
                <div class="section-divider section-divider--spaced">
                    <h3 class="card__title card__title--md">{{ __('account.two_factor_heading') }}</h3>

                    <x-ui.form-error name="two_factor" class="space-top-sm" />

                    @if ($user->hasTwoFactorEnabled())
                        <p class="alert alert--success space-top-sm">
                            <x-icon name="shield-check" size="18" />
                            <span>{{ __('account.two_factor_active') }}</span>
                        </p>

                        <x-ui.confirm-form
                            :action="route('account.two-factor.disable')"
                            method="DELETE"
                            :title="__('account.two_factor_disable_title')"
                            :text="__('account.two_factor_disable_text')"
                            :confirm-label="__('account.two_factor_disable')"
                            danger
                            class="space-top-md max-form"
                        >
                            <x-ui.field name="password" :label="__('account.field_current_password')" type="password"
                                        autocomplete="current-password" id="account-2fa-password" required />

                            <button type="submit" class="btn btn--danger space-top-sm">
                                {{ __('account.two_factor_disable') }}
                            </button>
                        </x-ui.confirm-form>
                    @elseif ($pendingQr !== null)
                        <p class="card__desc space-top-sm">{{ __('account.two_factor_scan') }}</p>

                        <div class="field-row space-top-sm">
                            <div class="qr-box">
                                {!! $pendingQr !!}
                            </div>

                            <div class="inline-col inline-col--12 field--grow">
                                <p class="card__desc">{{ __('account.two_factor_manual') }}</p>
                                <code class="secret-code">{{ $pendingSecret }}</code>

                                <form method="POST" action="{{ route('account.two-factor.confirm') }}" novalidate>
                                    @csrf

                                    <div class="max-compact">
                                        <x-ui.field name="code" :label="__('account.field_code')" inputmode="numeric"
                                                    autocomplete="one-time-code" maxlength="8" required />
                                    </div>

                                    <button type="submit" class="btn btn--primary space-top-sm">
                                        {{ __('account.two_factor_confirm') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <p class="card__desc space-top-sm">{{ __('account.two_factor_intro') }}</p>

                        <form method="POST" action="{{ route('account.two-factor.start') }}" class="space-top-sm">
                            @csrf
                            <button type="submit" class="btn btn--secondary">{{ __('account.two_factor_start') }}</button>
                        </form>
                    @endif

                    @if ($recoveryCodes !== [])
                        <div class="alert alert--warning alert--block space-top-md">
                            <p class="alert__title">{{ __('account.recovery_heading') }}</p>
                            <p class="alert__meta">{{ __('account.recovery_hint') }}</p>
                            <ul class="list-plain recovery-codes">
                                @foreach ($recoveryCodes as $code)
                                    <li>{{ $code }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                {{-- Sesi aktif --}}
                <div class="section-divider section-divider--spaced">
                    <h3 class="card__title card__title--md">{{ __('account.sessions_heading') }}</h3>
                    <p class="card__desc">{{ __('account.sessions_intro') }}</p>

                    <div class="table-wrap space-top-sm">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>{{ __('account.column_device') }}</th>
                                    <th>{{ __('account.column_ip') }}</th>
                                    <th>{{ __('account.column_last_activity') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($sessions as $session)
                                    <tr>
                                        <td>
                                            {{ \Illuminate\Support\Str::limit((string) $session->user_agent, 60) ?: '–' }}
                                            @if ($session->id === $currentSessionId)
                                                <x-ui.badge status="success" :label="__('account.session_current')" />
                                            @endif
                                        </td>
                                        <td class="table__muted">{{ $session->ip_address ?? '–' }}</td>
                                        <td class="table__muted">
                                            {{ \App\Support\Time::display(\Carbon\Carbon::createFromTimestamp((int) $session->last_activity)) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="table__empty">{{ __('account.sessions_empty') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($sessions->count() > 1)
                        <x-ui.confirm-form
                            :action="route('account.sessions.revoke')"
                            method="DELETE"
                            :title="__('account.sessions_revoke')"
                            :text="__('account.sessions_intro')"
                            :confirm-label="__('account.sessions_revoke')"
                            danger
                            class="space-top-sm"
                        >
                            <button type="submit" class="btn btn--secondary">{{ __('account.sessions_revoke') }}</button>
                        </x-ui.confirm-form>
                    @endif
                </div>
            </div>
        </section>

        {{-- Preferensi --}}
        <section id="preferensi" class="card">
            <div class="card__head">
                <div>
                    <h2 class="card__title">{{ __('account.preferences_heading') }}</h2>
                    <p class="card__desc">{{ __('account.preferences_intro') }}</p>
                </div>
            </div>

            <div class="card__body">
                <form method="POST" action="{{ route('account.preferences.update') }}" novalidate>
                    @csrf
                    @method('PATCH')

                    <div class="form-row">
                        <div class="field">
                            <label for="account-locale" class="field__label">{{ __('account.field_locale') }}</label>
                            <select id="account-locale" name="locale" class="select"
                                    @if ($errors->has('locale')) aria-invalid="true" aria-describedby="account-locale-error" @endif>
                                <option value="">{{ __('account.follow_platform') }}</option>
                                @foreach ($locales as $locale)
                                    <option value="{{ $locale }}" @selected(old('locale', $user->locale) === $locale)>
                                        {{ __('settings.locales.'.$locale) }}
                                    </option>
                                @endforeach
                            </select>

                            <x-ui.form-error name="locale" id="account-locale-error" />
                        </div>

                        <div class="field">
                            <label for="account-timezone" class="field__label">{{ __('account.field_timezone') }}</label>
                            <select id="account-timezone" name="timezone" class="select"
                                    @if ($errors->has('timezone')) aria-invalid="true" aria-describedby="account-timezone-error" @endif>
                                <option value="">{{ __('account.follow_platform') }}</option>
                                @foreach ($timezones as $zone)
                                    <option value="{{ $zone }}" @selected(old('timezone', $user->timezone) === $zone)>
                                        {{ $zone }}
                                    </option>
                                @endforeach
                            </select>

                            <x-ui.form-error name="timezone" id="account-timezone-error" />
                        </div>
                    </div>

                    <div class="check-list space-top-md">
                        <label class="check-row">
                            <input type="checkbox" name="help_button_visible" value="1"
                                   @checked(old('help_button_visible', $user->help_button_visible))>
                            <span>{{ __('account.field_help_button') }}</span>
                        </label>

                        <label class="check-row">
                            <input type="checkbox" name="notify_invitation" value="1"
                                   @checked(old('notify_invitation', $user->notify_invitation))>
                            <span>{{ __('account.field_notify_invitation') }}</span>
                        </label>

                        <label class="check-row">
                            <input type="checkbox" name="notify_recommendation" value="1"
                                   @checked(old('notify_recommendation', $user->notify_recommendation))>
                            <span>{{ __('account.field_notify_recommendation') }}</span>
                        </label>
                    </div>

                    <div class="actions-end">
                        <button type="submit" class="btn btn--primary">{{ __('account.save_preferences') }}</button>
                    </div>
                </form>
            </div>
        </section>

        {{-- Data pribadi --}}
        <section id="data" class="card">
            <div class="card__head">
                <div>
                    <h2 class="card__title">{{ __('account.data_heading') }}</h2>
                    <p class="card__desc">{{ __('account.data_intro') }}</p>
                </div>
            </div>

            <div class="card__body">
                <a href="{{ route('account.export') }}" class="btn btn--secondary">
                    <x-icon name="document" size="16" />
                    {{ __('account.data_export') }}
                </a>
            </div>
        </section>

        {{-- Zona berbahaya --}}
        <section class="card card--danger">
            <div class="card__head">
                <div>
                    <h2 class="card__title card__title--danger">{{ __('account.danger_heading') }}</h2>
                    <p class="card__desc">{{ __('account.danger_intro') }}</p>
                </div>
            </div>

            <div class="card__body">
                <x-ui.confirm-form
                    :action="route('profile.destroy')"
                    method="DELETE"
                    :title="__('account.delete_title')"
                    :text="__('account.delete_text')"
                    :confirm-label="__('account.delete_submit')"
                    danger
                    class="max-form"
                >
                    <x-ui.field name="password" :label="__('account.field_current_password')" type="password"
                                autocomplete="current-password" id="account-delete-password" bag="userDeletion" required />

                    <button type="submit" class="btn btn--danger space-top-sm">
                        {{ __('account.delete_submit') }}
                    </button>
                </x-ui.confirm-form>
            </div>
        </section>
    </div>
@endsection
