@extends('layouts.auth')

@section('card_class', 'auth-card--wide')
@section('title', __('auth.first_login_title'))
@section('subtitle', __('auth.first_login_subtitle'))

@section('content')
    <p class="auth-card__subtitle" style="margin-top:4px">
        {{ __('first_login.heading', ['name' => $user->name]) }}
    </p>

    <form method="POST" action="{{ route('first-login.store') }}" class="auth-form" data-once novalidate>
        @csrf

        @if ($user->must_change_password)
            @php($passwordMin = \App\Support\Settings::int('security.password_min'))

            <x-ui.auth-field
                name="password"
                :label="__('first_login.password')"
                type="password"
                :hint="__('auth.password_hint', ['min' => $passwordMin])"
                required
                autofocus
                autocomplete="new-password"
            />

            <x-ui.auth-field
                name="password_confirmation"
                :label="__('first_login.password_confirm')"
                type="password"
                required
                autocomplete="new-password"
            />
        @endif

        <div class="auth-form__row" style="margin-top:16px">
            <label class="auth-form__check" for="terms">
                <input id="terms" type="checkbox" name="terms" value="1" @checked(old('terms'))>
                <span>
                    {{ __('first_login.consent_i_agree') }}
                    <a href="{{ route('terms') }}" target="_blank" rel="noopener">{{ __('first_login.terms_link') }}</a>
                    {{ __('first_login.consent_and') }}
                    <a href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('first_login.privacy_link') }}</a>.
                </span>
            </label>
            @error('terms')
                <p class="auth-form__error">
                    <x-icon name="warning" size="16" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="auth-form__actions auth-form__actions--end">
            <button type="submit" class="btn btn--primary btn--block">{{ __('first_login.submit') }}</button>
        </div>
    </form>

    <div class="auth-back">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn--link">{{ __('first_login.logout_instead') }}</button>
        </form>
    </div>
@endsection
