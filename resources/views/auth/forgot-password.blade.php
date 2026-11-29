@extends('layouts.auth')

@section('title', __('auth.forgot_title'))
@section('subtitle', __('auth.forgot_subtitle'))

@section('content')
    @if (session('status'))
        <x-ui.auth-alert type="success">{{ session('status') }}</x-ui.auth-alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="auth-form" data-once novalidate>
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

        <div class="auth-form__actions auth-form__actions--end">
            <button type="submit" class="btn btn--primary btn--block">{{ __('auth.forgot_submit') }}</button>
        </div>
    </form>

    <p class="auth-back">
        <a href="{{ route('login') }}">{{ __('auth.forgot_back') }}</a>
    </p>
@endsection
