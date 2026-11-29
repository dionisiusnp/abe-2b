@extends('settings.layout')

@section('title', __('settings.maintenance.title'))
@section('heading', __('settings.title').' · '.__('settings.maintenance.title'))

@section('settings-content')
    <div class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        {{ __('settings.maintenance.warning') }}
    </div>

    <form method="POST" action="{{ route('settings.maintenance.update') }}" class="space-y-6" novalidate>
        @csrf
        @method('PATCH')

        <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6 space-y-5">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('settings.maintenance.heading') }}</h2>

            <label class="flex items-start gap-2 text-sm text-gray-700">
                <input type="checkbox" name="enabled" value="1" class="mt-0.5 rounded border-gray-300"
                       @checked(old('enabled', $enabled)) aria-describedby="maintenance-enabled-hint" />
                <span>
                    {{ __('settings.maintenance.field_enabled') }}
                    <span id="maintenance-enabled-hint" class="block text-xs text-gray-500">
                        {{ __('settings.maintenance.field_enabled_hint') }}
                    </span>
                </span>
            </label>

            <div>
                <x-input-label for="maintenance-message" :value="__('settings.maintenance.field_message')" />
                <textarea id="maintenance-message" name="message" rows="3" maxlength="500"
                          class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                          aria-describedby="maintenance-message-hint">{{ old('message', $message) }}</textarea>
                <p id="maintenance-message-hint" class="mt-1 text-xs text-gray-500">
                    {{ __('settings.maintenance.field_message_hint') }}
                </p>
                <x-input-error :messages="$errors->get('message')" class="mt-2" />
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn btn--primary">{{ __('settings.maintenance.save') }}</button>
        </div>
    </form>
@endsection
