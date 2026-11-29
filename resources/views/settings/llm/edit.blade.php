@extends('settings.layout')

@section('title', __('settings.llm.title'))
@section('heading', __('settings.title').' · '.__('settings.llm.title'))

@section('settings-content')
    @php
        $setting = $setting ?? null;
        $mask = $setting?->maskedApiKey();
        $reason = $setting?->unavailableReason();
    @endphp

    <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6 space-y-2">
        <p class="text-sm text-gray-700">{{ __('settings.llm.intro') }}</p>
        <p class="text-xs text-gray-500">{{ __('settings.llm.mode_note') }}</p>
    </div>

    <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6 space-y-2">
        <h3 class="text-base font-semibold text-gray-900">{{ __('settings.llm.section_status') }}</h3>

        <p class="text-sm {{ $setting?->isAvailable() ? 'text-green-700' : 'text-gray-700' }}">
            {{ $setting?->isAvailable() ? __('settings.llm.status_active') : __('settings.llm.status_inactive') }}
        </p>

        @if ($setting?->is_active && $reason !== null)
            <p class="text-sm text-amber-700">
                {{ __('settings.llm.status_unavailable', ['reason' => __('settings.llm.reasons.'.$reason)]) }}
            </p>
        @endif

        <p class="text-sm text-gray-600">
            @if ($setting?->last_tested_at === null)
                {{ __('settings.llm.status_never') }}
            @elseif ($setting->last_test_ok)
                {{ __('settings.llm.status_ok', ['date' => \App\Support\Time::display($setting->last_tested_at)]) }}
            @else
                {{ __('settings.llm.status_failed', [
                    'date' => \App\Support\Time::display($setting->last_tested_at),
                    'reason' => __('settings.llm.reasons.'.($setting->last_test_message ?? 'unreachable')),
                ]) }}
            @endif
        </p>

        @can('manage', App\Models\LlmSetting::class)
            <form method="POST" action="{{ route('settings.llm.test') }}" class="pt-2"
                  data-pending-form="1">
                @csrf
                <button type="submit" class="btn btn--secondary" data-pending-label="{{ __('ui.states.testing') }}">
                    {{ __('settings.llm.action_test') }}
                </button>
                <p class="mt-1 text-xs text-gray-500">{{ __('settings.llm.action_test_hint') }}</p>
            </form>
        @endcan
    </div>

    <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6">
        <form method="POST" action="{{ route('settings.llm.update') }}" class="space-y-6" novalidate>
            @csrf
            @method('PATCH')

            <fieldset class="space-y-4">
                <legend class="text-base font-semibold text-gray-900">{{ __('settings.llm.section_connection') }}</legend>

                <div>
                    <x-input-label for="llm-provider" :value="__('settings.llm.field_provider')" />
                    <select id="llm-provider" name="provider" required
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            aria-describedby="llm-provider-hint">
                        @foreach ($providers as $value => $label)
                            <option value="{{ $value }}" @selected(old('provider', $setting?->provider) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <p id="llm-provider-hint" class="mt-1 text-xs text-gray-500">{{ __('settings.llm.field_provider_hint') }}</p>
                    <x-input-error :messages="$errors->get('provider')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="llm-base-url" :value="__('settings.llm.field_base_url')" />
                    <x-text-input id="llm-base-url" class="mt-1 block w-full" type="url" name="base_url"
                                  :value="old('base_url', $setting?->base_url)"
                                  required aria-describedby="llm-base-url-hint" />
                    <p id="llm-base-url-hint" class="mt-1 text-xs text-gray-500">{{ __('settings.llm.field_base_url_hint') }}</p>
                    <x-input-error :messages="$errors->get('base_url')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="llm-model" :value="__('settings.llm.field_model')" />
                    <x-text-input id="llm-model" class="mt-1 block w-full" type="text" name="model_name"
                                  :value="old('model_name', $setting?->model_name)"
                                  required aria-describedby="llm-model-hint" />
                    <p id="llm-model-hint" class="mt-1 text-xs text-gray-500">{{ __('settings.llm.field_model_hint') }}</p>
                    <x-input-error :messages="$errors->get('model_name')" class="mt-2" />
                </div>
            </fieldset>

            <fieldset class="space-y-4 border-t border-gray-100 pt-6">
                <legend class="text-base font-semibold text-gray-900">{{ __('settings.llm.section_key') }}</legend>

                <div>
                    <x-input-label for="llm-api-key" :value="__('settings.llm.field_api_key')" />
                    <x-text-input id="llm-api-key" class="mt-1 block w-full" type="password" name="api_key"
                                  autocomplete="new-password" aria-describedby="llm-api-key-hint" />
                    <p id="llm-api-key-hint" class="mt-1 text-xs text-gray-500">
                        @if ($mask !== null)
                            {{ __('settings.llm.field_api_key_hint_saved', ['mask' => $mask]) }}
                        @elseif ($setting !== null && ! $setting->hasUsableApiKey() && $setting->getRawOriginal('api_key') !== null)
                            {{ __('settings.llm.field_api_key_unreadable') }}
                        @else
                            {{ __('settings.llm.field_api_key_hint_missing') }}
                        @endif
                        {{ __('settings.llm.field_api_key_hint_new') }}
                    </p>
                    <x-input-error :messages="$errors->get('api_key')" class="mt-2" />
                </div>

                @if ($mask !== null)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="clear_api_key" value="1"
                               class="rounded border-gray-300"
                               @checked(old('clear_api_key')) />
                        {{ __('settings.llm.field_clear_key') }}
                    </label>
                @endif
            </fieldset>

            <fieldset class="space-y-2 border-t border-gray-100 pt-6">
                <legend class="text-base font-semibold text-gray-900">{{ __('settings.llm.field_active') }}</legend>

                <label class="flex items-start gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="is_active" value="1"
                           class="mt-0.5 rounded border-gray-300"
                           @checked(old('is_active', $setting?->is_active))
                           aria-describedby="llm-active-hint" />
                    <span>
                        {{ __('settings.llm.field_active') }}
                        <span id="llm-active-hint" class="block text-xs text-gray-500">
                            {{ __('settings.llm.field_active_hint') }}
                        </span>
                    </span>
                </label>
            </fieldset>

            <div class="pt-2">
                <button type="submit" class="btn btn--primary">{{ __('settings.llm.action_save') }}</button>
            </div>
        </form>
    </div>
@endsection
