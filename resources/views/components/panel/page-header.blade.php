@props([
    'title' => null,
    'description' => null,
])

{{-- Header halaman (Section 11.6): judul H1, deskripsi muted, satu area aksi. --}}
<div {{ $attributes->merge(['class' => 'page-head']) }}>
    <div>
        <h1 class="page-head__title">{{ $title ?? $slot }}</h1>

        @if ($description !== null)
            <p class="page-head__sub">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="page-head__actions">{{ $actions }}</div>
    @endisset
</div>
