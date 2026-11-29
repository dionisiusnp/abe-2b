@props(['variant' => 'landing'])

@php
    // Pemilih bahasa (Section 14.4): teks "ID | EN", tanpa bendera.
    // Landing dan legal memakai awalan URL; auth memakai rute /locale/{locale}
    // yang menyimpan pilihan di cookie lalu kembali ke halaman asal.
    $active = app()->getLocale() === 'en' ? 'en' : 'id';

    if ($variant === 'landing') {
        $page = \App\Support\Landing::pageFromRoute(request()->route()?->getName());
        $targets = [
            'id' => \App\Support\Landing::url($page, 'id'),
            'en' => \App\Support\Landing::url($page, 'en'),
        ];
    } else {
        $targets = [
            'id' => route('locale.update', ['locale' => 'id']),
            'en' => route('locale.update', ['locale' => 'en']),
        ];
    }
@endphp

<nav {{ $attributes->merge(['class' => 'locale-switcher']) }} aria-label="{{ __('ui.locale.label') }}">
    <a href="{{ $targets['id'] }}" class="locale-switcher__link" hreflang="id" lang="id"
       title="{{ __('ui.locale.id_name') }}"
       @if ($active === 'id') aria-current="true" @endif>ID</a>
    <span class="locale-switcher__sep" aria-hidden="true">|</span>
    <a href="{{ $targets['en'] }}" class="locale-switcher__link" hreflang="en" lang="en"
       title="{{ __('ui.locale.en_name') }}"
       @if ($active === 'en') aria-current="true" @endif>EN</a>
</nav>
