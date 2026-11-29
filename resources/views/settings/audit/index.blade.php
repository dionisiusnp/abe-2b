@extends('settings.layout')

@section('title', __('settings.audit.title'))
@section('heading', __('settings.title').' · '.__('settings.audit.title'))

@section('settings-content')
    <form method="GET" action="{{ route('settings.audit.index') }}" class="flex flex-col gap-3 bg-white p-4 shadow-sm sm:flex-row sm:items-end sm:rounded-lg sm:p-6">
        <div class="sm:w-64">
            <x-input-label for="audit-q" :value="__('settings.audit.search_label')" />
            <x-text-input id="audit-q" class="mt-1 block w-full" type="search" name="q" :value="$q"
                          placeholder="{{ __('settings.audit.search_placeholder') }}" />
        </div>

        <div class="sm:w-56">
            <x-input-label for="audit-log" :value="__('settings.audit.filter_log')" />
            <select id="audit-log" name="log"
                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">{{ __('settings.audit.filter_all') }}</option>
                @foreach ($logNames as $name)
                    <option value="{{ $name }}" @selected($log === $name)>{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="btn btn--secondary">{{ __('settings.audit.filter_submit') }}</button>
        <a href="{{ route('settings.audit.index') }}" class="btn btn--ghost">{{ __('ui.actions.reset') }}</a>
    </form>

    <div class="bg-white shadow-sm sm:rounded-lg">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <th class="px-4 py-3">{{ __('settings.audit.column_time') }}</th>
                        <th class="px-4 py-3">{{ __('settings.audit.column_log') }}</th>
                        <th class="px-4 py-3">{{ __('settings.audit.column_description') }}</th>
                        <th class="px-4 py-3">{{ __('settings.audit.column_causer') }}</th>
                        <th class="px-4 py-3">{{ __('settings.audit.column_properties') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $logRow)
                        <tr class="border-b align-top last:border-0 hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                {{ \App\Support\Time::display($logRow->created_at) }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">
                                    {{ $logRow->log_name ?? '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $logRow->description }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $logRow->causer?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @php($properties = $logRow->properties?->toArray() ?? [])
                                @if ($properties === [])
                                    <span class="text-gray-400">—</span>
                                @else
                                    <dl class="space-y-0.5 text-xs text-gray-600">
                                        @foreach ($properties as $key => $value)
                                            <div class="flex gap-1">
                                                <dt class="font-medium">{{ $key }}:</dt>
                                                <dd class="break-all">
                                                    {{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}
                                                </dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-gray-500">{{ __('settings.audit.empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t px-4 py-3">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
