@extends('layouts.panel')

@section('title', __('users.title'))
@section('breadcrumb', __('users.title'))

@section('content')
    <x-panel.page-header :title="__('users.title')" :description="__('users.invite_hint')" />

    <div class="stack">
        {{-- Undang pengguna --}}
        <section class="card">
            <div class="card__head">
                <h2 class="card__title">{{ __('users.invite_heading') }}</h2>
            </div>

            <div class="card__body">
                <form method="POST" action="{{ route('users.invite') }}" novalidate>
                    @csrf

                    <div class="form-row form-row--three">
                        <x-ui.field name="name" :label="__('users.name')" :value="old('name')" required maxlength="255" />
                        <x-ui.field name="email" :label="__('users.email')" type="email" :value="old('email')" required autocomplete="off" />

                        <div class="field">
                            <label for="invite-role" class="field__label">
                                {{ __('users.role') }}
                                <span class="field__req" aria-hidden="true">*</span>
                            </label>
                            <select id="invite-role" name="role" class="select" required
                                    @if ($errors->has('role')) aria-invalid="true" aria-describedby="invite-role-error" @endif>
                                @foreach ($roles as $role)
                                    <option value="{{ $role }}" @selected(old('role') === $role)>{{ $role }}</option>
                                @endforeach
                            </select>

                            <x-ui.form-error name="role" id="invite-role-error" />
                        </div>
                    </div>

                    <div class="space-top-md">
                        <button type="submit" class="btn btn--primary">
                            <x-icon name="mail" size="16" />
                            {{ __('users.invite') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>

        {{-- Filter --}}
        <form method="GET" action="{{ route('users.index') }}" class="filter-bar" role="search">
            <div class="filter-bar__field filter-bar__field--wide">
                <x-ui.field name="q" :label="__('users.search_label')" type="search" :value="$q"
                            :placeholder="__('users.search_placeholder')" />
            </div>

            <div class="filter-bar__field filter-bar__field--narrow">
                <label for="users-status" class="field__label">{{ __('users.filter_status') }}</label>
                <select id="users-status" name="status" class="select">
                    <option value="">{{ __('users.filter_all') }}</option>
                    <option value="inactive" @selected($statusFilter === 'inactive')>{{ __('users.status_inactive') }}</option>
                </select>
            </div>

            <div class="filter-bar__actions">
                <button type="submit" class="btn btn--secondary">
                    <x-icon name="search" size="16" />
                    {{ __('users.filter_submit') }}
                </button>
                @if ($q !== '' || $statusFilter !== null)
                    <a href="{{ route('users.index') }}" class="btn btn--ghost">{{ __('ui.actions.reset') }}</a>
                @endif
            </div>
        </form>

        {{-- Daftar pengguna --}}
        <section class="card">
            @if ($users->isEmpty())
                @if ($q !== '' || $statusFilter !== null)
                    <x-panel.empty-state icon="search" :title="__('users.no_results')" :text="__('users.search_placeholder')" />
                @else
                    <x-panel.empty-state icon="users" :title="__('users.empty')" :text="__('users.invite_hint')" />
                @endif
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('users.column_user') }}</th>
                                <th>{{ __('users.column_role') }}</th>
                                <th>{{ __('users.column_status') }}</th>
                                <th class="table__actions">{{ __('users.column_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $member)
                                @php
                                    $pending = $member->pendingInvitations()->latest()->first();
                                    $roleName = $member->roles()->first()?->name ?? $pending?->role ?? '–';
                                    $isSelf = $member->getKey() === auth()->id();
                                @endphp

                                <tr>
                                    <td>
                                        <span class="table__primary">{{ $member->name }}</span>
                                        @if ($isSelf)
                                            <span class="badge badge--info badge--plain">{{ __('account.session_current') }}</span>
                                        @endif
                                        <span class="table__muted">{{ $member->email }}</span>
                                    </td>
                                    <td>{{ $roleName }}</td>
                                    <td>
                                        @if (! $member->is_active)
                                            <x-ui.badge status="neutral" :label="__('users.status_inactive')" />
                                        @elseif ($pending !== null)
                                            <x-ui.badge status="warning" :label="__('users.status_pending')" />
                                        @else
                                            <x-ui.badge status="success" :label="__('users.status_active')" />
                                        @endif
                                    </td>
                                    <td class="table__actions">
                                        <div class="table__actions-group">
                                            <a href="{{ route('users.edit', $member) }}" class="btn btn--secondary btn--sm">
                                                {{ __('users.action_edit') }}
                                            </a>

                                            @if ($pending !== null)
                                                <x-ui.confirm-form
                                                    :action="route('users.resend', $member)"
                                                    :title="__('users.resend_title', ['name' => $member->name])"
                                                    :text="__('users.resend_text')"
                                                    :confirm-label="__('users.action_resend')"
                                                >
                                                    <button type="submit" class="btn btn--secondary btn--sm">
                                                        {{ __('users.action_resend') }}
                                                    </button>
                                                </x-ui.confirm-form>
                                            @endif

                                            @unless ($isSelf)
                                                <x-ui.confirm-form
                                                    :action="route('users.toggle', $member)"
                                                    :title="$member->is_active ? __('users.deactivate_title', ['name' => $member->name]) : __('users.action_activate')"
                                                    :text="$member->is_active ? __('users.deactivate_text') : null"
                                                    :confirm-label="$member->is_active ? __('users.action_deactivate') : __('users.action_activate')"
                                                    :danger="$member->is_active"
                                                >
                                                    <button type="submit" class="btn btn--ghost btn--sm">
                                                        {{ $member->is_active ? __('users.action_deactivate') : __('users.action_activate') }}
                                                    </button>
                                                </x-ui.confirm-form>

                                                <x-ui.confirm-form
                                                    :action="route('users.reset-password', $member)"
                                                    :title="__('users.reset_title', ['name' => $member->name])"
                                                    :text="__('users.reset_text')"
                                                    :confirm-label="__('users.action_reset')"
                                                    danger
                                                >
                                                    <button type="submit" class="btn btn--ghost btn--sm">
                                                        {{ __('users.action_reset') }}
                                                    </button>
                                                </x-ui.confirm-form>

                                                <x-ui.confirm-form
                                                    :action="route('users.destroy', $member)"
                                                    method="DELETE"
                                                    :title="__('users.delete_title', ['name' => $member->name])"
                                                    :text="__('users.delete_text')"
                                                    :confirm-label="__('ui.actions.delete')"
                                                    danger
                                                >
                                                    <button type="submit" class="btn btn--ghost btn--sm btn--text-danger">
                                                        {{ __('users.action_delete') }}
                                                    </button>
                                                </x-ui.confirm-form>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

            @endif
        </section>
    </div>
@endsection
