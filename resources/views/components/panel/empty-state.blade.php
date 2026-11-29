@props([
    'title' => null,
    'text' => null,
    'icon' => 'folder',
    'action' => null,
    'actionLabel' => null,
    'actionRoute' => null,
])

{{-- Empty state baku (Section 11.6): dua varian, maksimal satu aksi. --}}
<div {{ $attributes->merge(['class' => 'empty']) }}>
    <x-icon name="{{ $icon }}" size="48" class="empty__icon" />

    @if ($title !== null)
        <p class="empty__title">{{ $title }}</p>
    @endif

    @if ($text !== null)
        <p class="empty__text">{{ $text }}</p>
    @endif

    @if ($actionRoute !== null && $actionLabel !== null)
        <a href="{{ $actionRoute }}" class="btn btn--primary empty__action">{{ $actionLabel }}</a>
    @elseif ($action !== null && $actionLabel !== null)
        <button type="button" class="btn btn--primary empty__action" {{ $action }}>{{ $actionLabel }}</button>
    @endif
</div>
