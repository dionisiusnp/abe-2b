<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('users.title') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

            @include('settings.partials.flash')

            @if (session('temporary_password'))
                <div class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <p class="font-medium">{{ session('temporary_password.label') }}</p>
                    <code class="mt-2 block break-all rounded bg-white px-2 py-1 font-mono">{{ session('temporary_password.value') }}</code>
                    <p class="mt-1 text-xs">{{ __('users.temporary_password_hint') }}</p>
                </div>
            @endif

            <!-- Form Undang -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('users.invite_heading') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('users.invite_hint') }}</p>

                    <form method="POST" action="{{ route('users.invite') }}" class="mt-4 grid gap-4 sm:grid-cols-3" novalidate>
                        @csrf

                        <div>
                            <x-input-label for="invite-name" :value="__('users.name')" />
                            <x-text-input id="invite-name" class="mt-1 block w-full" type="text" name="name" :value="old('name')" required maxlength="255" />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="invite-email" :value="__('users.email')" />
                            <x-text-input id="invite-email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="invite-role" :value="__('users.role')" />
                            <select id="invite-role" name="role" required
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($roles as $role)
                                    <option value="{{ $role }}" @selected(old('role') === $role)>{{ $role }}</option>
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

            <!-- Filter -->
            <form method="GET" action="{{ route('users.index') }}" class="flex flex-col gap-3 bg-white p-4 shadow-sm sm:flex-row sm:items-end sm:rounded-lg sm:p-6">
                <div class="sm:w-72">
                    <x-input-label for="users-q" :value="__('users.search_label')" />
                    <x-text-input id="users-q" class="mt-1 block w-full" type="search" name="q" :value="$q"
                                  placeholder="{{ __('users.search_placeholder') }}" />
                </div>

                <div class="sm:w-56">
                    <x-input-label for="users-status" :value="__('users.filter_status')" />
                    <select id="users-status" name="status"
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">{{ __('users.filter_all') }}</option>
                        <option value="inactive" @selected($statusFilter === 'inactive')>{{ __('users.status_inactive') }}</option>
                    </select>
                </div>

                <button type="submit" class="btn btn--secondary">{{ __('users.filter_submit') }}</button>
            </form>

            <!-- Daftar Pengguna -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                                <th class="px-4 py-3">{{ __('users.column_user') }}</th>
                                <th class="px-4 py-3">{{ __('users.column_role') }}</th>
                                <th class="px-4 py-3">{{ __('users.column_status') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('users.column_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $member)
                                @php
                                    $pending = $member->pendingInvitations()->latest()->first();
                                    $roleName = $member->roles()->first()?->name ?? $pending?->role ?? '—';
                                    $isSelf = $member->getKey() === auth()->id();
                                @endphp
                                <tr class="border-b align-top last:border-0 hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900">
                                            {{ $member->name }}
                                            @if ($isSelf)
                                                <span class="ms-1 text-xs font-normal text-gray-500">({{ __('account.session_current') }})</span>
                                            @endif
                                        </div>
                                        <div class="text-gray-500">{{ $member->email }}</div>
                                    </td>
                                    <td class="px-4 py-3">{{ $roleName }}</td>
                                    <td class="px-4 py-3">
                                        @if (! $member->is_active)
                                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">
                                                {{ __('users.status_inactive') }}
                                            </span>
                                        @elseif ($pending !== null)
                                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">
                                                {{ __('users.status_pending') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800">
                                                {{ __('users.status_active') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <a href="{{ route('users.edit', $member) }}" class="btn btn--secondary btn--sm">
                                                {{ __('users.action_edit') }}
                                            </a>

                                            @if ($pending !== null)
                                                <form method="POST" action="{{ route('users.resend', $member) }}"
                                                      data-confirm
                                                      data-confirm-title="{{ __('users.resend_title', ['name' => $member->name]) }}"
                                                      data-confirm-text="{{ __('users.resend_text') }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn--secondary btn--sm">{{ __('users.action_resend') }}</button>
                                                </form>
                                            @endif

                                            @unless ($isSelf)
                                                <form method="POST" action="{{ route('users.toggle', $member) }}"
                                                      data-confirm
                                                      data-confirm-title="{{ $member->is_active ? __('users.deactivate_title', ['name' => $member->name]) : __('users.action_activate') }}"
                                                      data-confirm-text="{{ $member->is_active ? __('users.deactivate_text') : '' }}"
                                                      data-confirm-danger="{{ $member->is_active ? '1' : '0' }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn--ghost btn--sm">
                                                        {{ $member->is_active ? __('users.action_deactivate') : __('users.action_activate') }}
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('users.reset-password', $member) }}"
                                                      data-confirm
                                                      data-confirm-title="{{ __('users.reset_title', ['name' => $member->name]) }}"
                                                      data-confirm-text="{{ __('users.reset_text') }}" data-confirm-danger="1">
                                                    @csrf
                                                    <button type="submit" class="btn btn--ghost btn--sm">{{ __('users.action_reset') }}</button>
                                                </form>

                                                <form method="POST" action="{{ route('users.destroy', $member) }}"
                                                      data-confirm
                                                      data-confirm-title="{{ __('users.delete_title', ['name' => $member->name]) }}"
                                                      data-confirm-text="{{ __('users.delete_text') }}" data-confirm-danger="1">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn--ghost btn--sm text-[var(--danger-700)]">{{ __('users.action_delete') }}</button>
                                                </form>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-gray-500">
                                        {{ $q !== '' || $statusFilter !== null ? __('users.no_results') : __('users.empty') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
