@php
    // Warna brand dari Pengaturan → Umum (Section 11.9). Hanya nilai HEX yang
    // diterima; nilai lain diabaikan supaya warna tetap lolos kontras bawaan.
    $primary = \App\Support\Settings::string('app.theme_primary');
    $accent = \App\Support\Settings::string('app.theme_accent');

    $hex = fn (?string $value) => is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1;

    $overrides = [];

    if ($hex($primary)) {
        $overrides[] = '--color-primary:'.$primary;
        $overrides[] = '--color-primary-hover:color-mix(in srgb, '.$primary.' 85%, black)';
    }

    if ($hex($accent)) {
        $overrides[] = '--color-accent:'.$accent;
    }
@endphp

@if ($overrides !== [])
    <style>:root{!! implode(';', $overrides) !!}}</style>
@endif
