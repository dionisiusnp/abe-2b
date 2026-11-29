@extends('layouts.panel')

@section('title', __('users.edit_heading'))
@section('breadcrumb', __('users.edit_heading'))
@section('content-class', 'panel-content--narrow')

@section('content')
    <x-panel.page-header :title="__('users.edit_heading')" :description="__('users.edit_intro')" />

    <form method="POST" action="{{ route('users.update', $user) }}" class="stack" novalidate>
        @csrf
        @method('PATCH')

        <section class="card">
            <div class="card__body form-grid">
                <x-ui.field name="name" :label="__('users.name')" :value="old('name', $user->name)" required maxlength="255" />
                <x-ui.field name="email" :label="__('users.email')" type="email" :value="old('email', $user->email)" required />

                <div class="field">
                    <label for="user-role" class="field__label">
                        {{ __('users.role') }}
                        <span class="field__req" aria-hidden="true">*</span>
                    </label>
                    <select id="user-role" name="role" class="select" required
                            @if ($errors->has('role')) aria-invalid="true" aria-describedby="user-role-error" @endif>
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(old('role', $currentRole) === $role)>{{ $role }}</option>
                        @endforeach
                    </select>

                    <x-ui.form-error name="role" id="user-role-error" />
                </div>
            </div>
        </section>

        <div class="form-actions">
            <a href="{{ route('users.index') }}" class="btn btn--ghost">{{ __('users.cancel') }}</a>
            <button type="submit" class="btn btn--primary">{{ __('users.save') }}</button>
        </div>
    </form>
@endsection
