@extends('layouts.auth')

@section('title', __('auth.two_factor_title'))
@section('subtitle', __('auth.two_factor_subtitle'))

@section('content')
    <form method="POST" action="{{ route('two-factor.verify') }}" class="auth-form" data-once novalidate>
        @csrf

        <x-ui.auth-field
            name="code"
            :label="__('auth.two_factor_code')"
            inputmode="numeric"
            maxlength="32"
            required
            autofocus
            autocomplete="one-time-code"
            code
        />

        <p class="auth-form__hint">{{ __('auth.two_factor_recovery_hint') }}</p>

        <div class="auth-form__actions auth-form__actions--end">
            <button type="submit" class="btn btn--primary btn--block">{{ __('auth.two_factor_submit') }}</button>
        </div>
    </form>

    <p class="auth-back">
        <a href="{{ route('login') }}">{{ __('auth.two_factor_back') }}</a>
    </p>
@endsection
