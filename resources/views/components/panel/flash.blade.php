@php
    // Pesan server menjadi toast SweetAlert2 (Section 11.6.A). Tidak ada banner
    // flash buatan sendiri di tiap halaman: satu komponen ini untuk semuanya.
    $flashes = [];

    if (session('status')) {
        $flashes[] = ['type' => 'success', 'text' => session('status')];
    }

    if (session('error')) {
        $flashes[] = ['type' => 'error', 'text' => session('error')];
    }

    if (session('temporary_password')) {
        $temporary = session('temporary_password');
        $flashes[] = [
            'type' => 'warning',
            'title' => is_array($temporary) ? ($temporary['label'] ?? null) : null,
            'text' => is_array($temporary) ? ($temporary['value'] ?? null) : (string) $temporary,
            'confirmText' => __('ui.actions.close'),
            'persistent' => true,
        ];
    }
@endphp

@if ($flashes !== [])
    <div hidden data-flash-payload='@json($flashes)'></div>
@endif
