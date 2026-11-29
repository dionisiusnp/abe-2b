@extends('layouts.auth')

@section('title', __('auth.reset_title'))
@section('subtitle', __('auth.reset_subtitle'))

@section('content')
    @php($passwordMin = \App\Support\Settings::int('security.password_min'))

    <form method="POST" action="{{ route('password.store') }}" class="auth-form" data-once novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-ui.auth-field
            name="email"
            :label="__('auth.field_email')"
            type="email"
            :value="old('email', $request->email)"
            required
            autofocus
            autocomplete="username"
        />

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

        <div class="auth-form__actions auth-form__actions--end">
            <button type="submit" class="btn btn--primary btn--block">{{ __('auth.reset_submit') }}</button>
        </div>
    </form>

    <p class="auth-back">
        <a href="{{ route('login') }}">{{ __('auth.forgot_back') }}</a>
    </p>
@endsection
