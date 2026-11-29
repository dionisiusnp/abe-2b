@extends('layouts.auth')

@section('title', __('auth.login_title'))
@section('subtitle', __('auth.login_subtitle'))

@section('content')
    @if (session('status'))
        <x-ui.auth-alert type="success">{{ session('status') }}</x-ui.auth-alert>
    @endif

    <form method="POST" action="{{ route('login') }}" class="auth-form" data-once novalidate>
        @csrf

        <x-ui.auth-field
            name="email"
            :label="__('auth.field_email')"
            type="email"
            :value="old('email')"
            required
            autofocus
            autocomplete="username"
        />

        <x-ui.auth-field
            name="password"
            :label="__('auth.field_password')"
            type="password"
            required
            autocomplete="current-password"
        />

        <div class="auth-form__row" style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:16px">
            <label class="auth-form__check" for="remember_me" style="margin:0">
                <input id="remember_me" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>{{ __('auth.login_remember') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" style="font-size:13px;font-weight:500">{{ __('auth.login_forgot') }}</a>
            @endif
        </div>

        <div class="auth-form__actions auth-form__actions--end">
            <button type="submit" class="btn btn--primary btn--block">{{ __('auth.login_submit') }}</button>
        </div>
    </form>

    <p class="auth-back">
        <a href="{{ route('home') }}">{{ __('auth.login_back_home') }}</a>
    </p>
@endsection
