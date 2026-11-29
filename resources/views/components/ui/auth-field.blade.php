@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'autofocus' => false,
    'autocomplete' => null,
    'inputmode' => null,
    'maxlength' => null,
    'code' => false,
])

@php
    $id = 'field-'.$name;
    $invalid = $errors->has($name);
    $describedBy = [];
    if ($hint) {
        $describedBy[] = $id.'-hint';
    }
    if ($invalid) {
        $describedBy[] = $id.'-error';
    }
@endphp

<div class="auth-form__field">
    <label for="{{ $id }}" class="auth-form__label">
        {{ $label }}
        @if ($required)<span aria-hidden="true">*</span>@endif
    </label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($value !== null) value="{{ $value }}" @endif
        class="auth-form__input @if ($code) auth-form__input--code @endif"
        @if ($required) required aria-required="true" @endif
        @if ($autofocus) autofocus @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        @if ($maxlength) maxlength="{{ $maxlength }}" @endif
        @if ($describedBy !== []) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
        @if ($invalid) aria-invalid="true" @endif
        {{ $attributes }}
    >

    @if ($hint)
        <p id="{{ $id }}-hint" class="auth-form__hint">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $id }}-error" class="auth-form__error">
            <x-icon name="warning" size="16" />
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
