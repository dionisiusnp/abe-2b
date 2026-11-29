@extends('settings.layout')

@section('title', __('settings.llm.title'))
@section('heading', __('settings.title').' – '.__('settings.llm.title'))

@section('settings-content')
    @php
        $setting = $setting ?? null;
        $mask = $setting?->maskedApiKey();
        $reason = $setting?->unavailableReason();
    @endphp

    <section class="card">
        <div class="card__body">
            <p class="card__desc">{{ __('settings.llm.intro') }}</p>
            <p class="field__hint">{{ __('settings.llm.mode_note') }}</p>
        </div>
    </section>

    <section class="card">
        <div class="card__head">
            <h2 class="card__title">{{ __('settings.llm.section_status') }}</h2>
        </div>

        <div class="card__body inline-col">
            @if ($setting?->isAvailable())
                <x-ui.badge status="success" :label="__('settings.llm.status_active')" />
            @else
                <x-ui.badge status="neutral" :label="__('settings.llm.status_inactive')" />
            @endif

            @if ($setting?->is_active && $reason !== null)
                <p class="alert alert--warning">
                    <x-icon name="warning" size="18" />
                    <span>{{ __('settings.llm.status_unavailable', ['reason' => __('settings.llm.reasons.'.$reason)]) }}</span>
                </p>
            @endif

            <p class="card__desc">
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
                <form method="POST" action="{{ route('settings.llm.test') }}" data-pending-form="1">
                    @csrf
                    <button type="submit" class="btn btn--secondary" data-pending-label="{{ __('ui.states.testing') }}">
                        <x-icon name="sparkles" size="16" />
                        {{ __('settings.llm.action_test') }}
                    </button>
                    <p class="field__hint">{{ __('settings.llm.action_test_hint') }}</p>
                </form>
            @endcan
        </div>
    </section>

    <section class="card">
        <div class="card__body">
            <form method="POST" action="{{ route('settings.llm.update') }}" class="stack" novalidate>
                @csrf
                @method('PATCH')

                <fieldset class="reset-fieldset">
                    <legend class="card__title">{{ __('settings.llm.section_connection') }}</legend>

                    <div class="form-grid space-top-md">
                        <div class="field">
                            <label for="llm-provider" class="field__label">
                                {{ __('settings.llm.field_provider') }}
                                <span class="field__req" aria-hidden="true">*</span>
                            </label>
                            <select id="llm-provider" name="provider" class="select" required
                                    aria-describedby="llm-provider-hint"
                                    @if ($errors->has('provider')) aria-invalid="true" @endif>
                                @foreach ($providers as $value => $label)
                                    <option value="{{ $value }}" @selected(old('provider', $setting?->provider) === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <p id="llm-provider-hint" class="field__hint">{{ __('settings.llm.field_provider_hint') }}</p>

                            <x-ui.form-error name="provider" />
                        </div>

                        <x-ui.field name="base_url" :label="__('settings.llm.field_base_url')" type="url"
                                    :value="old('base_url', $setting?->base_url)" :hint="__('settings.llm.field_base_url_hint')" required />
                        <x-ui.field name="model_name" :label="__('settings.llm.field_model')"
                                    :value="old('model_name', $setting?->model_name)" :hint="__('settings.llm.field_model_hint')" required />
                    </div>
                </fieldset>

                <fieldset class="reset-fieldset section-divider">
                    <legend class="card__title">{{ __('settings.llm.section_key') }}</legend>

                    <div class="space-top-md">
                        <x-ui.field name="api_key" :label="__('settings.llm.field_api_key')" type="password"
                                    autocomplete="new-password" />
                        <p class="field__hint field__hint--attached">
                            @if ($mask !== null)
                                {{ __('settings.llm.field_api_key_hint_saved', ['mask' => $mask]) }}
                            @elseif ($setting !== null && ! $setting->hasUsableApiKey() && $setting->getRawOriginal('api_key') !== null)
                                {{ __('settings.llm.field_api_key_unreadable') }}
                            @else
                                {{ __('settings.llm.field_api_key_hint_missing') }}
                            @endif
                            {{ __('settings.llm.field_api_key_hint_new') }}
                        </p>
                    </div>

                    @if ($mask !== null)
                        <label class="check-row">
                            <input type="checkbox" name="clear_api_key" value="1" @checked(old('clear_api_key'))>
                            <span>{{ __('settings.llm.field_clear_key') }}</span>
                        </label>
                    @endif
                </fieldset>

                <fieldset class="reset-fieldset section-divider">
                    <legend class="card__title">{{ __('settings.llm.field_active') }}</legend>

                    <label class="check-row space-top-sm">
                        <input type="checkbox" name="is_active" value="1"
                               @checked(old('is_active', $setting?->is_active))
                               aria-describedby="llm-active-hint">
                        <span>
                            {{ __('settings.llm.field_active') }}
                            <span id="llm-active-hint" class="check-row__hint">{{ __('settings.llm.field_active_hint') }}</span>
                        </span>
                    </label>
                </fieldset>

                <div class="actions-end actions-end--flat">
                    <button type="submit" class="btn btn--primary">{{ __('settings.llm.action_save') }}</button>
                </div>
            </form>
        </div>
    </section>
@endsection
