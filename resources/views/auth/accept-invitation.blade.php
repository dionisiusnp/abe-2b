@extends('layouts.auth')

@section('card_class', 'auth-card--wide')
@section('title', __('auth.invitation_title'))

@section('content')
    @if ($error !== null || session('error'))
        <x-ui.auth-alert type="error">{{ session('error') ?? $error }}</x-ui.auth-alert>

        <p class="auth-back">
            <a href="{{ route('login') }}">{{ __('invitation.back_to_login') }}</a>
        </p>
    @else
        <p class="auth-card__subtitle" style="margin-top:8px">
            {{ __('invitation.intro', [
                'role' => $invitation->role,
                'email' => $invitation->email,
            ]) }}
        </p>

        <form method="POST" action="{{ route('invitations.accept', ['token' => request()->route('token')]) }}"
              class="auth-form" data-once novalidate>
            @csrf

            <x-ui.auth-field
                name="name"
                :label="__('auth.field_name')"
                :value="old('name', $invitation->user->name)"
                required
                autofocus
                autocomplete="name"
            />

            @php($passwordMin = \App\Support\Settings::int('security.password_min'))

            <x-ui.auth-field
                name="password"
                :label="__('auth.field_new_password')"
                type="password"
                :hint="__('auth.password_hint', ['min' => $passwordMin])"
                required
                autocomplete="new-password"
            />

            <x-ui.auth-field
                name="password_confirmation"
                :label="__('auth.field_password_confirm')"
                type="password"
                required
                autocomplete="new-password"
            />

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
                <button type="submit" class="btn btn--primary btn--block">{{ __('invitation.submit') }}</button>
            </div>
        </form>
    @endif
@endsection
