<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('cases.title') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 p-4 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <form method="GET" action="{{ route('cases.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                        <div>
                            <x-input-label for="case-search" :value="__('cases.search_label')" />
                            <x-text-input id="case-search" class="block mt-1 w-full sm:w-64" type="search" name="q"
                                          :value="$q" placeholder="{{ __('cases.search_placeholder') }}" />
                        </div>
                        <div>
                            <x-input-label for="case-status" :value="__('cases.filter_status')" />
                            <select id="case-status" name="status"
                                    class="block mt-1 w-full sm:w-48 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('cases.filter_all') }}</option>
                                @foreach ($statuses as $value)
                                    <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>
                                        {{ __('cases.status.'.$value) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-primary-button class="mt-1">{{ __('cases.search_submit') }}</x-primary-button>
                        </div>
                    </form>

                    @can('create', App\Models\DiagnosisCase::class)
                        <a href="{{ route('cases.create') }}" class="btn btn--primary inline-flex items-center">
                            {{ __('cases.create') }}
                        </a>
                    @endcan
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <p class="text-sm text-gray-500 mb-4">{{ __('cases.index_hint') }}</p>

                    @if ($cases->isEmpty())
                        <p class="text-sm text-gray-600">{{ __('cases.empty') }}</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-left text-gray-500 border-b">
                                        <th class="py-2">{{ __('cases.column_location') }}</th>
                                        <th class="py-2">{{ __('cases.column_symptoms') }}</th>
                                        <th class="py-2">{{ __('cases.column_recommendation') }}</th>
                                        <th class="py-2">{{ __('cases.column_status') }}</th>
                                        <th class="py-2">{{ __('cases.column_created') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cases as $case)
                                        <tr class="border-b last:border-0">
                                            <td class="py-3">
                                                <a class="font-medium text-indigo-600 hover:underline"
                                                   href="{{ route('cases.show', $case) }}">
                                                    {{ $case->location }}
                                                </a>
                                                @if ($case->contractor_phone)
                                                    <div class="text-gray-500">{{ $case->contractor_phone }}</div>
                                                @endif
                                            </td>
                                            <td class="py-3">
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach ($case->symptoms ?? [] as $symptom)
                                                        <span class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-700">
                                                            {{ __('cases.symptoms.'.$symptom) }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="py-3">
                                                @if ($case->latestRecommendation)
                                                    <span class="rounded px-2 py-0.5 text-xs
                                                        @switch($case->latestRecommendation->status)
                                                            @case('approved') bg-green-100 text-green-800 @break
                                                            @case('sent') bg-blue-100 text-blue-800 @break
                                                            @case('pending_approval') bg-amber-100 text-amber-800 @break
                                                            @default bg-gray-100 text-gray-700
                                                        @endswitch">
                                                        {{ __('cases.rec_status.'.$case->latestRecommendation->status) }}
                                                    </span>
                                                @else
                                                    <span class="text-gray-400">—</span>
                                                @endif
                                            </td>
                                            <td class="py-3">{{ __('cases.status.'.$case->status) }}</td>
                                            <td class="py-3 text-gray-500">{{ \App\Support\Time::display($case->created_at) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            {{ $cases->links() }}
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
