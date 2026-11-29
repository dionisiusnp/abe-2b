@extends('settings.layout')

@section('title', __('settings.general.title'))
@section('heading', __('settings.title').' · '.__('settings.general.title'))

@section('settings-content')
    <form method="POST" action="{{ route('settings.general.update') }}" enctype="multipart/form-data"
          class="space-y-6" novalidate>
        @csrf
        @method('PATCH')

        <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6 space-y-5">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">{{ __('settings.general.branding_heading') }}</h2>
                <p class="mt-1 text-sm text-gray-600">{{ __('settings.general.branding_intro') }}</p>
            </div>

            <div>
                <x-input-label for="general-name" :value="__('settings.general.field_name')" />
                <x-text-input id="general-name" class="mt-1 block w-full" type="text" name="name"
                              :value="old('name', $name)" required maxlength="80" />
                <p class="mt-1 text-xs text-gray-500">{{ __('settings.general.field_name_hint') }}</p>
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="general-logo" :value="__('settings.general.field_logo')" />
                    <input id="general-logo" name="logo" type="file" accept="image/png,image/svg+xml,image/webp"
                           class="mt-1 block w-full text-sm text-gray-700 file:me-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium"
                           aria-describedby="general-logo-hint" />
                    <p id="general-logo-hint" class="mt-1 text-xs text-gray-500">{{ __('settings.general.field_logo_hint') }}</p>
                    @if ($logoPath)
                        <label class="mt-2 flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="remove_logo" value="1" class="rounded border-gray-300">
                            {{ __('settings.general.remove_logo') }}
                        </label>
                    @endif
                    <x-input-error :messages="$errors->get('logo')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="general-favicon" :value="__('settings.general.field_favicon')" />
                    <input id="general-favicon" name="favicon" type="file" accept="image/png,image/x-icon,image/svg+xml"
                           class="mt-1 block w-full text-sm text-gray-700 file:me-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium"
                           aria-describedby="general-favicon-hint" />
                    <p id="general-favicon-hint" class="mt-1 text-xs text-gray-500">{{ __('settings.general.field_favicon_hint') }}</p>
                    @if ($faviconPath)
                        <label class="mt-2 flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="remove_favicon" value="1" class="rounded border-gray-300">
                            {{ __('settings.general.remove_favicon') }}
                        </label>
                    @endif
                    <x-input-error :messages="$errors->get('favicon')" class="mt-2" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 border-t border-gray-100 pt-5">
                <div>
                    <x-input-label for="general-color-primary" :value="__('settings.general.field_theme_primary')" />
                    <x-text-input id="general-color-primary" class="mt-1 block w-full" type="text" name="theme_primary"
                                  :value="old('theme_primary', $themePrimary)" maxlength="64"
                                  aria-describedby="general-color-hint" />
                </div>
                <div>
                    <x-input-label for="general-color-accent" :value="__('settings.general.field_theme_accent')" />
                    <x-text-input id="general-color-accent" class="mt-1 block w-full" type="text" name="theme_accent"
                                  :value="old('theme_accent', $themeAccent)" maxlength="64" />
                </div>
                <p id="general-color-hint" class="text-xs text-gray-500 sm:col-span-2">
                    {{ __('settings.general.field_theme_hint') }}
                </p>
            </div>
        </div>

        <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6 space-y-5">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">{{ __('settings.general.regional_heading') }}</h2>
                <p class="mt-1 text-sm text-gray-600">{{ __('settings.general.regional_intro') }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="general-locale" :value="__('settings.general.field_locale')" />
                    <select id="general-locale" name="locale" required
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            aria-describedby="general-locale-hint">
                        @foreach ($locales as $localeOption)
                            <option value="{{ $localeOption }}" @selected(old('locale', $locale) === $localeOption)>
                                {{ __('settings.locales.'.$localeOption) }}
                            </option>
                        @endforeach
                    </select>
                    <p id="general-locale-hint" class="mt-1 text-xs text-gray-500">{{ __('settings.general.field_locale_hint') }}</p>
                    <x-input-error :messages="$errors->get('locale')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="general-timezone" :value="__('settings.general.field_timezone')" />
                    <select id="general-timezone" name="timezone" required
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            aria-describedby="general-timezone-hint">
                        @foreach ($timezones as $zone)
                            <option value="{{ $zone }}" @selected(old('timezone', $timezone) === $zone)>
                                {{ $zone }}
                            </option>
                        @endforeach
                    </select>
                    <p id="general-timezone-hint" class="mt-1 text-xs text-gray-500">{{ __('settings.general.field_timezone_hint') }}</p>
                    <x-input-error :messages="$errors->get('timezone')" class="mt-2" />
                </div>
            </div>

            <label class="flex items-start gap-2 text-sm text-gray-700">
                <input type="checkbox" name="help_button_enabled" value="1"
                       class="mt-0.5 rounded border-gray-300"
                       @checked(old('help_button_enabled', $helpEnabled)) />
                <span>
                    {{ __('settings.general.field_help_button') }}
                    <span class="block text-xs text-gray-500">{{ __('settings.general.field_help_button_hint') }}</span>
                </span>
            </label>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn btn--primary">{{ __('settings.general.save') }}</button>
        </div>
    </form>
@endsection
