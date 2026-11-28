<x-guest-layout>
    @if ($error !== null || session('error'))
        <div class="mb-4 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-800">
            {{ session('error') ?? $error }}
        </div>

        <div class="flex items-center justify-between text-sm">
            <a href="{{ route('login') }}" class="underline text-gray-600 hover:text-gray-900">
                {{ __('invitation.back_to_login') }}
            </a>
        </div>
    @else
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-gray-900">
                {{ __('invitation.heading') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                {{ __('invitation.intro', [
                    'role' => $invitation->role,
                    'email' => $invitation->email,
                ]) }}
            </p>
        </div>

        <form method="POST" action="{{ route('invitations.accept', ['token' => request()->route('token')]) }}">
            @csrf

            <!-- Nama -->
            <div>
                <x-input-label for="name" :value="__('invitation.name')" />
                <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $invitation->user->name)" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <!-- Password -->
            <div class="mt-4">
                <x-input-label for="password" :value="__('first_login.password')" />
                <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <!-- Ulangi Password -->
            <div class="mt-4">
                <x-input-label for="password_confirmation" :value="__('first_login.password_confirm')" />
                <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            </div>

            <!-- Persetujuan Syarat (Section 12.4) -->
            <div class="mt-4">
                <label for="terms" class="inline-flex items-start gap-2">
                    <input id="terms" type="checkbox" name="terms" value="1"
                           class="mt-1 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                           {{ old('terms') ? 'checked' : '' }}>
                    <span class="text-sm text-gray-600">
                        {{ __('first_login.consent_i_agree') }}
                        <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="underline text-indigo-600">
                            {{ __('first_login.terms_link') }}
                        </a>
                        {{ __('first_login.consent_and') }}
                        <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="underline text-indigo-600">
                            {{ __('first_login.privacy_link') }}
                        </a>.
                    </span>
                </label>
                <x-input-error :messages="$errors->get('terms')" class="mt-2" />
            </div>

            <div class="flex items-center justify-end mt-4">
                <x-primary-button>{{ __('invitation.submit') }}</x-primary-button>
            </div>
        </form>
    @endif
</x-guest-layout>
