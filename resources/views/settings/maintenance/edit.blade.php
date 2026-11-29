@extends('settings.layout')

@section('title', __('settings.maintenance.title'))
@section('heading', __('settings.title').' – '.__('settings.maintenance.title'))

@section('settings-content')
    <div class="alert alert--warning">
        <x-icon name="warning" size="18" />
        <span>{{ __('settings.maintenance.warning') }}</span>
    </div>

    <form method="POST" action="{{ route('settings.maintenance.update') }}" class="stack" novalidate>
        @csrf
        @method('PATCH')

        <section class="card">
            <div class="card__head">
                <h2 class="card__title">{{ __('settings.maintenance.heading') }}</h2>
            </div>

            <div class="card__body">
                <label class="check-row">
                    <input type="checkbox" name="enabled" value="1"
                           @checked(old('enabled', $enabled))
                           aria-describedby="maintenance-enabled-hint">
                    <span>
                        {{ __('settings.maintenance.field_enabled') }}
                        <span id="maintenance-enabled-hint" class="check-row__hint">
                            {{ __('settings.maintenance.field_enabled_hint') }}
                        </span>
                    </span>
                </label>

                <div class="space-top-md">
                    <x-ui.field name="message" :label="__('settings.maintenance.field_message')" :value="old('message', $message)"
                                :hint="__('settings.maintenance.field_message_hint')" maxlength="500" />
                </div>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">{{ __('settings.maintenance.save') }}</button>
        </div>
    </form>
@endsection
