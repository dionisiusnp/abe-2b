@extends('layouts.panel')

@section('title', __('cases.create'))
@section('breadcrumb', __('cases.create'))
@section('content-class', 'panel-content--narrow')

@section('content')
    <x-panel.page-header :title="__('cases.create')" :description="__('cases.field_location_hint')" />

    <form method="POST" action="{{ route('cases.store') }}" enctype="multipart/form-data" class="stack" novalidate>
        @csrf

        <section class="card">
            <div class="card__head">
                <h2 class="card__title">{{ __('cases.create') }}</h2>
            </div>

            <div class="card__body">
                <div class="form-grid">
                    <x-ui.field name="location" :label="__('cases.field_location')" :value="old('location')"
                                :hint="__('cases.field_location_hint')" required autofocus maxlength="255" />

                    <fieldset class="field reset-fieldset">
                        <legend class="field__label">{{ __('cases.field_symptoms') }}
                            <span class="field__req" aria-hidden="true">*</span>
                        </legend>

                        <div class="check-grid space-top-xs">
                            @foreach ($symptoms as $symptom)
                                <label class="check-row check-row--boxed">
                                    <input type="checkbox" name="symptoms[]" value="{{ $symptom }}"
                                           @checked(in_array($symptom, old('symptoms', []), true))
                                           @if ($errors->has('symptoms') || $errors->has('symptoms.0')) aria-invalid="true" @endif>
                                    <span>{{ __('cases.symptoms.'.$symptom) }}</span>
                                </label>
                            @endforeach
                        </div>

                        <x-ui.form-error name="symptoms" />
                        <x-ui.form-error name="symptoms.0" />
                    </fieldset>

                    <x-ui.field name="contractor_phone" :label="__('cases.field_phone')" type="tel"
                                :value="old('contractor_phone')" :hint="__('cases.field_phone_hint')"
                                placeholder="+6281234567890" autocomplete="tel" inputmode="tel" />

                    <div class="field">
                        <label for="case-photos" class="field__label">{{ __('cases.field_photos') }}</label>
                        <input id="case-photos" name="photos[]" type="file" multiple
                               accept="image/jpeg,image/png,image/webp"
                               class="input input--file"
                               @if ($errors->has('photos') || $errors->has('photos.0')) aria-invalid="true" @endif>
                        <p class="field__hint">
                            {{ __('cases.field_photos_hint', [
                                'count' => $maxPhotos,
                                'size' => $maxPhotoKb,
                                'upload' => $phpUploadLimit,
                                'post' => $phpPostLimit,
                            ]) }}
                        </p>

                        <x-ui.form-error name="photos" />
                        <x-ui.form-error name="photos.0" />
                    </div>
                </div>
            </div>
        </section>

        <div class="form-actions">
            <a href="{{ route('cases.index') }}" class="btn btn--ghost">{{ __('ui.actions.cancel') }}</a>
            <button type="submit" class="btn btn--primary">{{ __('cases.create') }}</button>
        </div>
    </form>
@endsection
