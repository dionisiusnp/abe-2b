<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            @yield('heading')
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="grid gap-6 md:grid-cols-[220px_minmax(0,1fr)]">
                @include('settings.partials.tabs')

                <div class="space-y-6 min-w-0">
                    @include('settings.partials.flash')

                    @yield('settings-content')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
