@extends('layouts.panel')

@section('title', __('cases.title'))
@section('breadcrumb', __('cases.title'))

@section('content')
    <x-panel.page-header :title="__('cases.title')" :description="__('cases.index_hint')">
        <x-slot name="actions">
            @can('create', App\Models\DiagnosisCase::class)
                <a href="{{ route('cases.create') }}" class="btn btn--primary">
                    <x-icon name="plus" size="16" />
                    {{ __('cases.create') }}
                </a>
            @endcan
        </x-slot>
    </x-panel.page-header>

    <div class="stack">
        <form method="GET" action="{{ route('cases.index') }}" class="filter-bar" role="search">
            <div class="filter-bar__field">
                <x-ui.field name="q" :label="__('cases.search_label')" type="search" :value="$q"
                            :placeholder="__('cases.search_placeholder')" autocomplete="off" />
            </div>

            <div class="filter-bar__field">
                <label for="case-status" class="field__label">{{ __('cases.filter_status') }}</label>
                <select id="case-status" name="status" class="select">
                    <option value="">{{ __('cases.filter_all') }}</option>
                    @foreach ($statuses as $value)
                        <option value="{{ $value }}" @selected($status === $value)>
                            {{ __('cases.status.'.$value) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-bar__actions">
                <button type="submit" class="btn btn--secondary">
                    <x-icon name="search" size="16" />
                    {{ __('cases.search_submit') }}
                </button>
                @if ($q !== '' || $status !== null)
                    <a href="{{ route('cases.index') }}" class="btn btn--ghost">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        <section class="card">
            @if ($cases->isEmpty())
                @if ($q !== '' || $status !== null)
                    <x-panel.empty-state
                        icon="search"
                        :title="__('ui.states.no_results')"
                        :text="__('cases.empty')"
                    />
                @else
                    <x-panel.empty-state
                        icon="clipboard-check"
                        :title="__('cases.empty')"
                        :text="__('cases.index_hint')"
                        :action-route="auth()->user()->can('create', App\Models\DiagnosisCase::class) ? route('cases.create') : null"
                        :action-label="auth()->user()->can('create', App\Models\DiagnosisCase::class) ? __('cases.create') : null"
                    />
                @endif
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('cases.column_location') }}</th>
                                <th>{{ __('cases.column_symptoms') }}</th>
                                <th>{{ __('cases.column_recommendation') }}</th>
                                <th>{{ __('cases.column_status') }}</th>
                                <th>{{ __('cases.column_created') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cases as $case)
                                <tr>
                                    <td>
                                        <a href="{{ route('cases.show', $case) }}" class="table__primary">
                                            {{ $case->location }}
                                        </a>
                                        @if ($case->contractor_phone)
                                            <span class="table__muted">{{ $case->contractor_phone }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="inline-row space-top-xs">
                                            @foreach ($case->symptoms ?? [] as $symptom)
                                                <span class="badge badge--neutral badge--plain">
                                                    {{ __('cases.symptoms.'.$symptom) }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td>
                                        @if ($case->latestRecommendation)
                                            <x-ui.badge
                                                :status="$case->latestRecommendation->status"
                                                :label="__('cases.rec_status.'.$case->latestRecommendation->status)"
                                            />
                                        @else
                                            <span class="table__muted">&ndash;</span>
                                        @endif
                                    </td>
                                    <td>
                                        <x-ui.badge :status="$case->status" :label="__('cases.status.'.$case->status)" />
                                    </td>
                                    <td class="table__muted">{{ \App\Support\Time::display($case->created_at) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($cases->hasPages())
                    <div class="pagination">
                        <p>
                            {{ __('panel.table.showing', [
                                'from' => $cases->firstItem(),
                                'to' => $cases->lastItem(),
                                'total' => $cases->total(),
                            ]) }}
                        </p>
                        {{ $cases->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
