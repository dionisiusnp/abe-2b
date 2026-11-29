@php
    // Footer panel bentuk strip (Section 12.1). Shell panel dirapikan penuh
    // di Fase 6; isi footer sudah baku sejak sekarang supaya kredit dan versi
    // konsisten di semua permukaan.
    $creditUrl = config('legal.aliria_credit_url');
    $appName = config('app.name');
    $year = now()->setTimezone(config('app.display_timezone', 'Asia/Jakarta'))->year;
@endphp

<footer class="border-t border-line bg-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-3 text-xs text-muted sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
        <p>&copy; {{ $year }} {{ $appName }}</p>
        <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
            @if ($creditUrl)
                <a href="{{ $creditUrl }}" target="_blank" rel="noopener" class="hover:text-primary">{{ __('ui.footer.credit') }}</a>
            @else
                <span>{{ __('ui.footer.credit') }}</span>
            @endif
            <span aria-hidden="true">·</span>
            <span>{{ __('ui.footer.version', ['version' => app_version()]) }}</span>
            @unless (app()->environment('production'))
                <span class="rounded-sm border border-line px-1 uppercase">{{ app()->environment() }}</span>
            @endunless
            <span aria-hidden="true">·</span>
            <a href="{{ route('terms') }}" class="hover:text-primary">{{ __('ui.footer.terms') }}</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('privacy') }}" class="hover:text-primary">{{ __('ui.footer.privacy') }}</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('sla') }}" class="hover:text-primary">{{ __('ui.footer.sla') }}</a>
        </p>
    </div>
</footer>
