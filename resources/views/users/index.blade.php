<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('users.title') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 p-4 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Form Undang -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('users.invite_heading') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('users.invite_hint') }}</p>

                    <form method="POST" action="{{ route('users.invite') }}" class="mt-4 grid gap-4 sm:grid-cols-3">
                        @csrf

                        <div>
                            <x-input-label for="invite-name" :value="__('users.name')" />
                            <x-text-input id="invite-name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="invite-email" :value="__('users.email')" />
                            <x-text-input id="invite-email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="invite-role" :value="__('users.role')" />
                            <select id="invite-role" name="role" required
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                @foreach ($roles as $role)
                                    <option value="{{ $role }}" {{ old('role') === $role ? 'selected' : '' }}>
                                        {{ $role }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('role')" class="mt-2" />
                        </div>

                        <div class="sm:col-span-3">
                            <x-primary-button>{{ __('users.invite') }}</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Daftar Pengguna -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="py-2">{{ __('users.column_user') }}</th>
                                <th class="py-2">{{ __('users.column_role') }}</th>
                                <th class="py-2">{{ __('users.column_status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $member)
                                @php
                                    $pending = $member->pendingInvitations()->latest()->first();
                                    $roleName = $member->roles()->first()?->name ?? $pending?->role ?? '—';
                                @endphp
                                <tr class="border-b last:border-0">
                                    <td class="py-3">
                                        <div class="font-medium text-gray-900">{{ $member->name }}</div>
                                        <div class="text-gray-500">{{ $member->email }}</div>
                                    </td>
                                    <td class="py-3">{{ $roleName }}</td>
                                    <td class="py-3">
                                        @if ($pending !== null)
                                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">
                                                {{ __('users.status_pending') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">
                                                {{ __('users.status_active') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-4 text-gray-500">{{ __('users.empty') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
