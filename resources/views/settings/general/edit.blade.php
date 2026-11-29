@extends('settings.layout')

@section('title', __('settings.general.title'))
@section('heading', __('settings.title').' – '.__('settings.general.title'))

@section('settings-content')
    <form method="POST" action="{{ route('settings.general.update') }}" enctype="multipart/form-data"
          class="stack" novalidate>
        @csrf
        @method('PATCH')

        <section class="card">
            <div class="card__head">
                <div>
                    <h2 class="card__title">{{ __('settings.general.branding_heading') }}</h2>
                    <p class="card__desc">{{ __('settings.general.branding_intro') }}</p>
                </div>
            </div>

            <div class="card__body">
                <div class="form-grid">
                    <x-ui.field name="name" :label="__('settings.general.field_name')" :value="old('name', $name)"
                                :hint="__('settings.general.field_name_hint')" required maxlength="80" />

                    <div class="form-row">
                        <div class="field">
                            <label for="general-logo" class="field__label">{{ __('settings.general.field_logo') }}</label>
                            <input id="general-logo" name="logo" type="file"
                                   accept="image/png,image/svg+xml,image/webp"
                                   class="input input--file"
                                   aria-describedby="general-logo-hint">
                            <p id="general-logo-hint" class="field__hint">{{ __('settings.general.field_logo_hint') }}</p>

                            @if ($logoPath)
                                <label class="check-row">
                                    <input type="checkbox" name="remove_logo" value="1">
                                    <span>{{ __('settings.general.remove_logo') }}</span>
                                </label>
                            @endif

                            <x-ui.form-error name="logo" />
                        </div>

                        <div class="field">
                            <label for="general-favicon" class="field__label">{{ __('settings.general.field_favicon') }}</label>
                            <input id="general-favicon" name="favicon" type="file"
                                   accept="image/png,image/x-icon,image/svg+xml"
                                   class="input input--file"
                                   aria-describedby="general-favicon-hint">
                            <p id="general-favicon-hint" class="field__hint">{{ __('settings.general.field_favicon_hint') }}</p>

                            @if ($faviconPath)
                                <label class="check-row">
                                    <input type="checkbox" name="remove_favicon" value="1">
                                    <span>{{ __('settings.general.remove_favicon') }}</span>
                                </label>
                            @endif

                            <x-ui.form-error name="favicon" />
                        </div>
                    </div>

                    <div class="form-row section-divider">
                        <x-ui.field name="theme_primary" :label="__('settings.general.field_theme_primary')"
                                    :value="old('theme_primary', $themePrimary)" :hint="__('settings.general.field_theme_hint')" maxlength="64" />
                        <x-ui.field name="theme_accent" :label="__('settings.general.field_theme_accent')"
                                    :value="old('theme_accent', $themeAccent)" maxlength="64" />
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card__head">
                <div>
                    <h2 class="card__title">{{ __('settings.general.regional_heading') }}</h2>
                    <p class="card__desc">{{ __('settings.general.regional_intro') }}</p>
                </div>
            </div>

            <div class="card__body">
                <div class="form-row">
                    <div class="field">
                        <label for="general-locale" class="field__label">
                            {{ __('settings.general.field_locale') }}
                            <span class="field__req" aria-hidden="true">*</span>
                        </label>
                        <select id="general-locale" name="locale" class="select" required
                                aria-describedby="general-locale-hint"
                                @if ($errors->has('locale')) aria-invalid="true" @endif>
                            @foreach ($locales as $localeOption)
                                <option value="{{ $localeOption }}" @selected(old('locale', $locale) === $localeOption)>
                                    {{ __('settings.locales.'.$localeOption) }}
                                </option>
                            @endforeach
                        </select>
                        <p id="general-locale-hint" class="field__hint">{{ __('settings.general.field_locale_hint') }}</p>

                        <x-ui.form-error name="locale" />
                    </div>

                    <div class="field">
                        <label for="general-timezone" class="field__label">
                            {{ __('settings.general.field_timezone') }}
                            <span class="field__req" aria-hidden="true">*</span>
                        </label>
                        <select id="general-timezone" name="timezone" class="select" required
                                aria-describedby="general-timezone-hint"
                                @if ($errors->has('timezone')) aria-invalid="true" @endif>
                            @foreach ($timezones as $zone)
                                <option value="{{ $zone }}" @selected(old('timezone', $timezone) === $zone)>
                                    {{ $zone }}
                                </option>
                            @endforeach
                        </select>
                        <p id="general-timezone-hint" class="field__hint">{{ __('settings.general.field_timezone_hint') }}</p>

                        <x-ui.form-error name="timezone" />
                    </div>
                </div>

                <label class="check-row space-top-md">
                    <input type="checkbox" name="help_button_enabled" value="1"
                           @checked(old('help_button_enabled', $helpEnabled))>
                    <span>
                        {{ __('settings.general.field_help_button') }}
                        <span class="check-row__hint">{{ __('settings.general.field_help_button_hint') }}</span>
                    </span>
                </label>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">{{ __('settings.general.save') }}</button>
        </div>
    </form>
@endsection
