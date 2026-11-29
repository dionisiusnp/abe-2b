@extends('layouts.auth')

@section('title', __('auth.verify_title'))
@section('subtitle', __('auth.verify_subtitle'))

@section('content')
    @if (session('status') == 'verification-link-sent')
        <x-ui.auth-alert type="success">{{ __('auth.verify_sent') }}</x-ui.auth-alert>
    @endif

    <div class="auth-form">
        <form method="POST" action="{{ route('verification.send') }}" data-once>
            @csrf
            <button type="submit" class="btn btn--primary btn--block">{{ __('auth.verify_resend') }}</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" style="margin-top:12px">
            @csrf
            <button type="submit" class="btn btn--ghost btn--block">{{ __('auth.verify_logout') }}</button>
        </form>
    </div>
@endsection
