@props(['name' => 'form'])

@php
    // Satu baris ringkas di atas tombol aksi (Section 11.6.B) untuk kesalahan
    // yang tidak terikat field mana pun. Nama field internal tidak dibocorkan.
    $message = $errors->has($name)
        ? $errors->first($name)
        : __('ui.errors.form_invalid');
@endphp

@error($name)
    <p {{ $attributes->merge(['class' => 'field__error']) }} role="alert">
        <x-icon name="warning" size="14" />
        <span>{{ $message }}</span>
    </p>
@enderror
