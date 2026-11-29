<x-guest-layout>
    <div class="mb-4">
        <h2 class="text-lg font-semibold text-gray-900">{{ __('auth.two_factor_heading') }}</h2>
        <p class="mt-1 text-sm text-gray-600">{{ __('auth.two_factor_intro') }}</p>
    </div>

    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf

        <div>
            <x-input-label for="code" :value="__('auth.two_factor_code')" />
            <x-text-input id="code" class="mt-1 block w-full" type="text" name="code" required autofocus
                          autocomplete="one-time-code" inputmode="numeric" maxlength="32" />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <p class="mt-3 text-xs text-gray-500">{{ __('auth.two_factor_recovery_hint') }}</p>

        <div class="mt-4 flex items-center justify-between">
            <a href="{{ route('login') }}" class="text-sm text-gray-600 underline hover:text-gray-900">
                {{ __('auth.two_factor_back') }}
            </a>

            <x-primary-button>{{ __('auth.two_factor_submit') }}</x-primary-button>
        </div>
    </form>
</x-guest-layout>
