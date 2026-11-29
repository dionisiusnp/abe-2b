<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('users.edit_heading') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-2xl space-y-6 sm:px-6 lg:px-8">

            @include('settings.partials.flash')

            <div class="bg-white p-4 shadow-sm sm:rounded-lg sm:p-6">
                <p class="text-sm text-gray-600">{{ __('users.edit_intro') }}</p>

                <form method="POST" action="{{ route('users.update', $user) }}" class="mt-5 space-y-4" novalidate>
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="user-name" :value="__('users.name')" />
                        <x-text-input id="user-name" class="mt-1 block w-full" type="text" name="name"
                                      :value="old('name', $user->name)" required maxlength="255" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="user-email" :value="__('users.email')" />
                        <x-text-input id="user-email" class="mt-1 block w-full" type="email" name="email"
                                      :value="old('email', $user->email)" required />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="user-role" :value="__('users.role')" />
                        <select id="user-role" name="role" required
                                class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($roles as $role)
                                <option value="{{ $role }}" @selected(old('role', $currentRole) === $role)>{{ $role }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('role')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('users.index') }}" class="btn btn--ghost">{{ __('users.cancel') }}</a>
                        <button type="submit" class="btn btn--primary">{{ __('users.save') }}</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
