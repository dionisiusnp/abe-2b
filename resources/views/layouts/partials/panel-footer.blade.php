@php
    // Footer panel bentuk strip (Section 12.1): kredit dan versi konsisten di
    // semua permukaan, memakai kelas panel (bukan utilitas Tailwind).
    $creditUrl = config('legal.aliria_credit_url');
    $appName = config('app.name');
    $year = now()->setTimezone(config('app.display_timezone', 'Asia/Jakarta'))->year;
@endphp

<footer class="panel-footer">
    <div class="panel-footer__inner">
        <p>&copy; {{ $year }} {{ $appName }}</p>
        <p class="panel-footer__links">
            @if ($creditUrl)
                <a href="{{ $creditUrl }}" target="_blank" rel="noopener">{{ __('ui.footer.credit') }}</a>
            @else
                <span>{{ __('ui.footer.credit') }}</span>
            @endif
            <span aria-hidden="true">&middot;</span>
            <span>{{ __('ui.footer.version', ['version' => app_version()]) }}</span>
            @unless (app()->environment('production'))
                <span class="badge badge--neutral">{{ app()->environment() }}</span>
            @endunless
            <span aria-hidden="true">&middot;</span>
            <a href="{{ route('terms') }}">{{ __('ui.footer.terms') }}</a>
            <span aria-hidden="true">&middot;</span>
            <a href="{{ route('privacy') }}">{{ __('ui.footer.privacy') }}</a>
            <span aria-hidden="true">&middot;</span>
            <a href="{{ route('sla') }}">{{ __('ui.footer.sla') }}</a>
        </p>
    </div>
</footer>
