@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'autofocus' => false,
    'autocomplete' => null,
    'placeholder' => null,
    'inputmode' => null,
    'maxlength' => null,
    'min' => null,
    'max' => null,
    'disabled' => false,
    'inline' => false,
    'bag' => 'default',
])

@php
    use Illuminate\Support\Str;

    // Satu komponen untuk semua field (Section 11.6.B): label, kontrol, teks
    // bantuan, dan pesan error tepat di bawah kontrol. Tidak ada markup error
    // buatan sendiri di view mana pun.
    $id = $attributes->get('id') ?? 'field-'.Str::slug($name, '-');
    // `MessageBag::first()` mengembalikan string kosong (bukan null) untuk field
    // tanpa error, jadi hasilnya dinormalkan dulu supaya blok error kosong
    // tidak ikut dirender.
    $message = (string) $errors->getBag($bag)->first($name);
    $message = $message === '' ? null : $message;
    $describedBy = [];

    if ($hint !== null && ! $inline) {
        $describedBy[] = $id.'-hint';
    }

    if ($message !== null) {
        $describedBy[] = $id.'-error';
    }

    $controlAttributes = $attributes
        ->except(['id', 'class'])
        ->merge([
            'id' => $id,
            'name' => $name,
            'class' => 'input',
            'type' => $type,
            'value' => $value,
            'placeholder' => $placeholder,
            'autocomplete' => $autocomplete,
            'inputmode' => $inputmode,
            'maxlength' => $maxlength,
            'min' => $min,
            'max' => $max,
            'autofocus' => $autofocus,
            'required' => $required,
            'disabled' => $disabled,
            'aria-required' => $required ? 'true' : null,
            'aria-invalid' => $message !== null ? 'true' : null,
            'aria-describedby' => $describedBy === [] ? null : implode(' ', $describedBy),
        ])
        ->filter(fn ($value) => $value !== null && $value !== false);
@endphp

@if ($inline)
    <div class="check-row">
        <input @if ($message !== null) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
               {{ $controlAttributes->merge(['class' => null, 'type' => 'checkbox']) }}>
        <span>
            <label for="{{ $id }}" class="field__label">{{ $label ?? $slot }}</label>

            @if ($hint !== null)
                <span class="check-row__hint">{{ $hint }}</span>
            @endif

            @if ($message !== null)
                <span id="{{ $id }}-error" class="field__error">
                    <x-icon name="warning" size="14" />
                    <span>{{ $message }}</span>
                </span>
            @endif
        </span>
    </div>
@else
    <div {{ $attributes->only('class')->merge(['class' => 'field']) }}>
        <label for="{{ $id }}" class="field__label">
            {{ $label }}
            @if ($required)
                <span class="field__req" aria-hidden="true">*</span>
            @endif
        </label>

        @if ($slot->isEmpty())
            @if ($type === 'textarea')
                <textarea {{ $controlAttributes->merge(['class' => 'textarea', 'type' => null]) }}>{{ $value }}</textarea>
            @else
                <input {{ $controlAttributes }}>
            @endif
        @else
            {{ $slot }}
        @endif

        @if ($hint !== null)
            <p id="{{ $id }}-hint" class="field__hint">{{ $hint }}</p>
        @endif

        @if ($message !== null)
            <p id="{{ $id }}-error" class="field__error">
                <x-icon name="warning" size="14" />
                <span>{{ $message }}</span>
            </p>
        @endif
    </div>
@endif
