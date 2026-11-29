@extends('settings.layout')

@section('title', __('settings.audit.title'))
@section('heading', __('settings.title').' – '.__('settings.audit.title'))

@section('settings-content')
    <form method="GET" action="{{ route('settings.audit.index') }}" class="filter-bar" role="search">
        <div class="filter-bar__field">
            <x-ui.field name="q" :label="__('settings.audit.search_label')" type="search" :value="$q"
                        :placeholder="__('settings.audit.search_placeholder')" />
        </div>

        <div class="filter-bar__field filter-bar__field--narrow">
            <label for="audit-log" class="field__label">{{ __('settings.audit.filter_log') }}</label>
            <select id="audit-log" name="log" class="select">
                <option value="">{{ __('settings.audit.filter_all') }}</option>
                @foreach ($logNames as $name)
                    <option value="{{ $name }}" @selected($log === $name)>{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div class="filter-bar__actions">
            <button type="submit" class="btn btn--secondary">
                <x-icon name="search" size="16" />
                {{ __('settings.audit.filter_submit') }}
            </button>
            <a href="{{ route('settings.audit.index') }}" class="btn btn--ghost">{{ __('ui.actions.reset') }}</a>
        </div>
    </form>

    <section class="card">
        @if ($logs->isEmpty())
            <x-panel.empty-state icon="document" :title="__('settings.audit.empty')" :text="__('settings.audit.search_placeholder')" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('settings.audit.column_time') }}</th>
                            <th>{{ __('settings.audit.column_log') }}</th>
                            <th>{{ __('settings.audit.column_description') }}</th>
                            <th>{{ __('settings.audit.column_causer') }}</th>
                            <th>{{ __('settings.audit.column_properties') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $logRow)
                            <tr>
                                <td class="table__muted table__nowrap">
                                    {{ \App\Support\Time::display($logRow->created_at) }}
                                </td>
                                <td>
                                    <span class="badge badge--neutral badge--plain">{{ $logRow->log_name ?? '–' }}</span>
                                </td>
                                <td class="table__strong">{{ $logRow->description }}</td>
                                <td class="table__muted">{{ $logRow->causer?->name ?? '–' }}</td>
                                <td>
                                    @php($properties = $logRow->properties?->toArray() ?? [])

                                    @if ($properties === [])
                                        <span class="table__muted">–</span>
                                    @else
                                        <dl class="props">
                                            @foreach ($properties as $key => $value)
                                                <div class="props__row">
                                                    <dt class="props__key">{{ $key }}:</dt>
                                                    <dd class="props__value">
                                                        {{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}
                                                    </dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="pagination">
                    <p>
                        {{ __('panel.table.showing', [
                            'from' => $logs->firstItem(),
                            'to' => $logs->lastItem(),
                            'total' => $logs->total(),
                        ]) }}
                    </p>
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
