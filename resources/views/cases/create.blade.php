<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('cases.create') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if ($errors->any())
                <div class="rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                    <ul class="list-disc ms-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('cases.store') }}" enctype="multipart/form-data" class="space-y-5">
                        @csrf

                        <div>
                            <x-input-label for="case-location" :value="__('cases.field_location')" />
                            <x-text-input id="case-location" class="block mt-1 w-full" type="text" name="location"
                                          :value="old('location')" required autofocus />
                            <p class="mt-1 text-xs text-gray-500">{{ __('cases.field_location_hint') }}</p>
                            <x-input-error :messages="$errors->get('location')" class="mt-2" />
                        </div>

                        <fieldset>
                            <legend class="text-sm font-medium text-gray-700">{{ __('cases.field_symptoms') }}</legend>
                            <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach ($symptoms as $symptom)
                                    <label class="flex items-center gap-2 rounded border border-gray-200 px-3 py-2 text-sm">
                                        <input type="checkbox" name="symptoms[]" value="{{ $symptom }}"
                                               class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                               @checked(in_array($symptom, old('symptoms', []), true))>
                                        {{ __('cases.symptoms.'.$symptom) }}
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('symptoms')" class="mt-2" />
                            <x-input-error :messages="$errors->get('symptoms.0')" class="mt-2" />
                        </fieldset>

                        <div>
                            <x-input-label for="case-phone" :value="__('cases.field_phone')" />
                            <x-text-input id="case-phone" class="block mt-1 w-full" type="text" name="contractor_phone"
                                          :value="old('contractor_phone')" placeholder="+6281234567890" />
                            <p class="mt-1 text-xs text-gray-500">{{ __('cases.field_phone_hint') }}</p>
                            <x-input-error :messages="$errors->get('contractor_phone')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="case-photos" :value="__('cases.field_photos')" />
                            <input id="case-photos" name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
                                   class="block mt-1 w-full text-sm text-gray-600 file:me-3 file:rounded file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200" />
                            <p class="mt-1 text-xs text-gray-500">
                                {{ __('cases.field_photos_hint', [
                                    'count' => $maxPhotos,
                                    'size' => $maxPhotoKb,
                                    'upload' => $phpUploadLimit,
                                    'post' => $phpPostLimit,
                                ]) }}
                            </p>
                            <x-input-error :messages="$errors->get('photos')" class="mt-2" />
                            <x-input-error :messages="$errors->get('photos.0')" class="mt-2" />
                        </div>

                        <div class="flex items-center gap-3">
                            <x-primary-button>{{ __('cases.create') }}</x-primary-button>
                            <a href="{{ route('cases.index') }}" class="btn btn--secondary">{{ __('cases.back') }}</a>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
