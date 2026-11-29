@props([
    'action',
    'method' => 'POST',
    'title',
    'text' => null,
    'danger' => false,
    'confirmLabel' => null,
    'requireTyped' => null,
])

@php
    // Form destruktif (Section 11.6.A): dialog SweetAlert2 mengubah
    // `_confirmed` menjadi 1 hanya setelah pengguna menyetujui. Bila JS gagal
    // dimuat, nilai tetap 0 dan middleware RequireConfirmation menolak request.
    $upper = strtoupper($method);
    $confirmTitle = $title;
    $confirmText = $text ?? __('ui.dialog.destructive_text');
@endphp

<form
    method="POST"
    action="{{ $action }}"
    data-confirm
    data-confirm-title="{{ $confirmTitle }}"
    data-confirm-text="{{ $confirmText }}"
    data-confirm-danger="{{ $danger ? '1' : '0' }}"
    @if ($requireTyped !== null) data-confirm-typed="{{ $requireTyped }}" @endif
    @if ($confirmLabel !== null) data-confirm-label="{{ $confirmLabel }}" @endif
    {{ $attributes }}
>
    @csrf
    @if (! in_array($upper, ['GET', 'POST'], true))
        @method($upper)
    @endif

    <input type="hidden" name="_confirmed" value="0">

    {{ $slot }}
</form>
