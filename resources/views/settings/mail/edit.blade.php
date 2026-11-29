@extends('settings.layout')

@section('title', __('settings.mail.title'))
@section('heading', __('settings.title').' – '.__('settings.mail.title'))

@section('settings-content')
    <section class="card">
        <div class="card__body">
            <p class="card__desc">{{ __('settings.mail.intro') }}</p>
            <p class="field__hint">{{ __('settings.mail.current_mailer', ['mailer' => $currentMailer]) }}</p>
        </div>
    </section>

    <form method="POST" action="{{ route('settings.mail.update') }}" class="stack" novalidate>
        @csrf
        @method('PATCH')

        <section class="card">
            <div class="card__head">
                <h2 class="card__title">{{ __('settings.mail.server_heading') }}</h2>
            </div>

            <div class="card__body">
                <div class="form-grid">
                    <div class="form-row form-row--wide">
                        <x-ui.field name="host" :label="__('settings.mail.field_host')" :value="old('host', $host)"
                                    required maxlength="255" />
                        <x-ui.field name="port" :label="__('settings.mail.field_port')" type="number"
                                    :value="old('port', $port)" min="1" max="65535" required />
                    </div>

                    <div class="form-row">
                        <x-ui.field name="username" :label="__('settings.mail.field_username')"
                                    :value="old('username', $username)" autocomplete="off" />
                        <x-ui.field name="password" :label="__('settings.mail.field_password')" type="password"
                                    :hint="$hasPassword ? __('settings.mail.field_password_saved') : __('settings.mail.field_password_missing')"
                                    autocomplete="new-password" />
                    </div>

                    @if ($hasPassword)
                        <label class="check-row">
                            <input type="checkbox" name="clear_password" value="1">
                            <span>{{ __('settings.mail.clear_password') }}</span>
                        </label>
                    @endif

                    <div class="form-row form-row--three">
                        <div class="field">
                            <label for="mail-encryption" class="field__label">
                                {{ __('settings.mail.field_encryption') }}
                                <span class="field__req" aria-hidden="true">*</span>
                            </label>
                            <select id="mail-encryption" name="encryption" class="select" required
                                    @if ($errors->has('encryption')) aria-invalid="true" @endif>
                                @foreach (['tls', 'ssl', 'none'] as $option)
                                    <option value="{{ $option }}" @selected(old('encryption', $encryption) === $option)>
                                        {{ __('settings.mail.encryption_'.$option) }}
                                    </option>
                                @endforeach
                            </select>

                            <x-ui.form-error name="encryption" />
                        </div>

                        <div class="form-span-2">
                            <x-ui.field name="from_name" :label="__('settings.mail.field_from_name')"
                                        :value="old('from_name', $fromName)" required maxlength="120" />
                        </div>
                    </div>

                    <x-ui.field name="from_address" :label="__('settings.mail.field_from_address')" type="email"
                                :value="old('from_address', $fromAddress)" required />
                </div>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">{{ __('settings.mail.save') }}</button>
        </div>
    </form>

    <section class="card">
        <div class="card__head">
            <div>
                <h2 class="card__title">{{ __('settings.mail.test_heading') }}</h2>
                <p class="card__desc">{{ __('settings.mail.test_intro') }}</p>
            </div>
        </div>

        <div class="card__body">
            <form method="POST" action="{{ route('settings.mail.test') }}" data-pending-form="1" novalidate>
                @csrf

                <div class="max-test">
                    <x-ui.field name="test_address" :label="__('settings.mail.field_test_address')" type="email"
                                :value="old('test_address', auth()->user()->email)" required />
                </div>

                <x-ui.form-error name="mail" />

                <button type="submit" class="btn btn--secondary space-top-sm"
                        data-pending-label="{{ __('ui.states.loading') }}">
                    <x-icon name="mail" size="16" />
                    {{ __('settings.mail.test_submit') }}
                </button>
            </form>
        </div>
    </section>
@endsection
