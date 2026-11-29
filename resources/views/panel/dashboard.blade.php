@extends('layouts.panel')

@section('title', __('panel.dashboard.title'))
@section('breadcrumb', __('panel.dashboard.title'))
@section('content-class', '')

@section('content')
    <x-panel.page-header :title="__('panel.dashboard.title')" :description="__('panel.dashboard.subtitle')">
        <x-slot name="actions">
            @if ($canCreateCase)
                <a href="{{ route('cases.create') }}" class="btn btn--primary">
                    <x-icon name="plus" size="16" />
                    {{ __('cases.create') }}
                </a>
            @endif
        </x-slot>
    </x-panel.page-header>

    <div class="stack">
        @if ($canViewCases)
            <div class="stat-grid stat-grid--four">
                <x-panel.stat-card
                    :label="__('panel.dashboard.stat_open')"
                    :value="number_format($stats['open'], 0, ',', '.')"
                    :meta="__('panel.dashboard.stat_open_meta')"
                    icon="clipboard-check"
                />
                <x-panel.stat-card
                    :label="__('panel.dashboard.stat_completed')"
                    :value="number_format($stats['completed'], 0, ',', '.')"
                    :meta="__('panel.dashboard.stat_completed_meta')"
                    icon="check-circle"
                />
                <x-panel.stat-card
                    :label="__('panel.dashboard.stat_pending')"
                    :value="number_format($stats['pending'], 0, ',', '.')"
                    :meta="__('panel.dashboard.stat_pending_meta')"
                    icon="clock"
                />

                @if ($stats['users'] !== null)
                    <x-panel.stat-card
                        :label="__('panel.dashboard.stat_users')"
                        :value="number_format($stats['users'], 0, ',', '.')"
                        :meta="__('panel.dashboard.stat_users_meta')"
                        icon="users"
                    />
                @endif
            </div>

            <div class="detail-grid">
                <section class="card">
                    <div class="card__head">
                        <div>
                            <h2 class="card__title">{{ __('panel.dashboard.recent_heading') }}</h2>
                            <p class="card__desc">{{ __('panel.dashboard.recent_desc') }}</p>
                        </div>
                        <a href="{{ route('cases.index') }}" class="btn btn--ghost btn--sm">
                            {{ __('cases.title') }}
                        </a>
                    </div>

                    @if ($recent->isEmpty())
                        <x-panel.empty-state
                            icon="clipboard-check"
                            :title="__('panel.dashboard.recent_empty')"
                            :text="__('panel.dashboard.recent_empty_text')"
                            :action-route="$canCreateCase ? route('cases.create') : null"
                            :action-label="$canCreateCase ? __('cases.create') : null"
                        />
                    @else
                        <div class="table-wrap space-top-md">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>{{ __('cases.column_location') }}</th>
                                        <th>{{ __('cases.column_status') }}</th>
                                        <th>{{ __('cases.column_created') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recent as $case)
                                        <tr>
                                            <td>
                                                <a href="{{ route('cases.show', $case) }}" class="table__primary">
                                                    {{ $case->location }}
                                                </a>
                                                <span class="table__muted">{{ $case->creator?->name }}</span>
                                            </td>
                                            <td>
                                                <x-ui.badge :status="$case->status" :label="__('cases.status.'.$case->status)" />
                                            </td>
                                            <td class="table__muted">
                                                {{ \App\Support\Time::display($case->created_at) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>

                <div class="stack">
                    @if ($canApprove)
                        <section class="card">
                            <div class="card__head">
                                <div>
                                    <h2 class="card__title">{{ __('panel.dashboard.pending_heading') }}</h2>
                                    <p class="card__desc">{{ __('panel.dashboard.pending_desc') }}</p>
                                </div>
                            </div>

                            <div class="card__body">
                                @if ($pending->isEmpty())
                                    <p class="card__desc">{{ __('panel.dashboard.pending_empty') }}</p>
                                @else
                                    <ul class="list-plain inline-col">
                                        @foreach ($pending as $recommendation)
                                            <li>
                                                <a href="{{ route('cases.show', $recommendation->case) }}" class="table__primary">
                                                    {{ $recommendation->case?->location }}
                                                </a>
                                                <span class="table__muted">
                                                    {{ $recommendation->creator?->name }}
                                                    &middot;
                                                    {{ \App\Support\Time::display($recommendation->created_at) }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </section>
                    @endif

                    <section class="card">
                        <div class="card__head">
                            <h2 class="card__title">{{ __('panel.dashboard.quick_heading') }}</h2>
                        </div>

                        <div class="card__body inline-col">
                            @if ($canCreateCase)
                                <a href="{{ route('cases.create') }}" class="quick-link">
                                    <x-icon name="plus" size="18" />
                                    <span>
                                        {{ __('panel.dashboard.quick_new_case') }}
                                        <span class="table__muted">{{ __('panel.dashboard.quick_new_case_hint') }}</span>
                                    </span>
                                </a>
                            @endif

                            <a href="{{ route('cases.index') }}" class="quick-link">
                                <x-icon name="folder" size="18" />
                                <span>
                                    {{ __('panel.dashboard.quick_cases') }}
                                    <span class="table__muted">{{ __('panel.dashboard.quick_cases_hint') }}</span>
                                </span>
                            </a>

                            <a href="{{ route('account.edit') }}" class="quick-link">
                                <x-icon name="user-circle" size="18" />
                                <span>
                                    {{ __('panel.dashboard.quick_account') }}
                                    <span class="table__muted">{{ __('panel.dashboard.quick_account_hint') }}</span>
                                </span>
                            </a>
                        </div>
                    </section>
                </div>
            </div>
        @else
            <section class="card">
                <div class="card__body">
                    <p class="card__desc">{{ __('panel.logged_in') }}</p>
                    <a href="{{ route('account.edit') }}" class="btn btn--primary space-top-md">
                        {{ __('account.title') }}
                    </a>
                </div>
            </section>
        @endif
    </div>
@endsection
