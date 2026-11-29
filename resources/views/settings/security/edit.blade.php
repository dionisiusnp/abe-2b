@extends('settings.layout')

@section('title', __('settings.security.title'))
@section('heading', __('settings.title').' – '.__('settings.security.title'))

@section('settings-content')
    <form method="POST" action="{{ route('settings.security.update') }}" class="stack" novalidate>
        @csrf
        @method('PATCH')

        <section class="card">
            <div class="card__head">
                <div>
                    <h2 class="card__title">{{ __('settings.security.policy_heading') }}</h2>
                    <p class="card__desc">{{ __('settings.security.policy_intro') }}</p>
                </div>
            </div>

            <div class="card__body">
                <div class="form-row">
                    <x-ui.field name="password_min" :label="__('settings.security.field_password_min')" type="number"
                                :value="old('password_min', $passwordMin)" :hint="__('settings.security.field_password_min_hint')"
                                min="8" max="72" required />
                    <x-ui.field name="session_lifetime" :label="__('settings.security.field_session_lifetime')" type="number"
                                :value="old('session_lifetime', $sessionLifetime)" :hint="__('settings.security.field_session_lifetime_hint')"
                                min="15" max="1440" required />
                </div>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">{{ __('settings.security.save') }}</button>
        </div>
    </form>

    <section class="card">
        <div class="card__head">
            <div>
                <h2 class="card__title">{{ __('settings.security.sessions_heading') }}</h2>
                <p class="card__desc">{{ __('settings.security.sessions_intro', ['count' => $onlineCount]) }}</p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('settings.security.column_user') }}</th>
                        <th>{{ __('settings.security.column_ip') }}</th>
                        <th>{{ __('settings.security.column_last_activity') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activeSessions as $session)
                        <tr>
                            <td>
                                <span class="table__primary">{{ $session->user_name ?? '–' }}</span>
                                <span class="table__muted">{{ $session->user_email ?? '' }}</span>
                            </td>
                            <td class="table__muted">{{ $session->ip_address ?? '–' }}</td>
                            <td class="table__muted">
                                {{ \App\Support\Time::display(\Carbon\Carbon::createFromTimestamp((int) $session->last_activity)) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="table__empty">{{ __('settings.security.sessions_empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
