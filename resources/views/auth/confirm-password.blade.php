@extends('layouts.auth')

@section('title', __('auth.confirm_title'))
@section('subtitle', __('auth.confirm_subtitle'))

@section('content')
    <form method="POST" action="{{ route('password.confirm') }}" class="auth-form" data-once novalidate>
        @csrf

        <x-ui.auth-field
            name="password"
            :label="__('auth.field_password')"
            type="password"
            required
            autofocus
            autocomplete="current-password"
        />

        <div class="auth-form__actions auth-form__actions--end">
            <button type="submit" class="btn btn--primary btn--block">{{ __('auth.confirm_submit') }}</button>
        </div>
    </form>
@endsection
