@props(['locale' => 'id'])

@php
    // Footer baku bentuk penuh (Section 12.1). Kredit Aliria Tech wajib dan
    // tidak bisa dimatikan; versi berasal dari `APP_VERSION` lewat app_version().
    $creditUrl = config('legal.aliria_credit_url');
    $support = config('legal.support_email');
    $appName = config('app.name');
    $year = now()->setTimezone(config('app.display_timezone', 'Asia/Jakarta'))->year;
    $home = \App\Support\Landing::url('home', $locale);
    $terms = \App\Support\Landing::url('terms', $locale);
    $privacy = \App\Support\Landing::url('privacy', $locale);
    $sla = \App\Support\Landing::url('sla', $locale);
@endphp

<footer class="site-footer">
    <div class="container">
        <div class="site-footer__top">
            <div>
                <a href="{{ $home }}" class="site-footer__brand">
                    <x-brand-mark variant="light" class="brand-mark" />
                    <span class="site-footer__name">{{ $appName }}</span>
                </a>
                <p class="site-footer__desc">{{ __('landing.footer.description') }}</p>
            </div>

            <div>
                <h2 class="site-footer__heading">{{ __('landing.footer.product') }}</h2>
                <ul class="site-footer__list">
                    <li><a href="{{ $home }}#fitur">{{ __('landing.nav.features') }}</a></li>
                    <li><a href="{{ $home }}#cara-kerja">{{ __('landing.nav.how') }}</a></li>
                    <li><a href="{{ $home }}#tentang">{{ __('landing.nav.about') }}</a></li>
                    <li><a href="{{ $home }}#faq">{{ __('landing.nav.faq') }}</a></li>
                </ul>
            </div>

            <div>
                <h2 class="site-footer__heading">{{ __('landing.footer.legal') }}</h2>
                <ul class="site-footer__list">
                    <li><a href="{{ $terms }}">{{ __('landing.legal.terms') }}</a></li>
                    <li><a href="{{ $privacy }}">{{ __('landing.legal.privacy') }}</a></li>
                    <li><a href="{{ $sla }}">{{ __('landing.legal.sla') }}</a></li>
                </ul>
            </div>

            <div>
                <h2 class="site-footer__heading">{{ __('landing.footer.contact') }}</h2>
                @if ($support)
                    <ul class="site-footer__list">
                        <li><a href="mailto:{{ $support }}">{{ $support }}</a></li>
                    </ul>
                @endif
                <p class="site-footer__desc" style="margin-top:12px">{{ __('landing.footer.contact_note') }}</p>
            </div>
        </div>

        <div class="site-footer__bottom">
            <p>
                &copy; {{ $year }} {{ $appName }}.
                {{ __('ui.footer.developed_by') }}
                @if ($creditUrl)
                    <a href="{{ $creditUrl }}" target="_blank" rel="noopener">{{ __('ui.footer.credit') }}</a>
                @else
                    {{ __('ui.footer.credit') }}
                @endif
            </p>
            <p>
                {{ __('ui.footer.version', ['version' => app_version()]) }}
                @unless (app()->environment('production'))
                    <span class="site-footer__env">{{ app()->environment() }}</span>
                @endunless
            </p>
        </div>
    </div>
</footer>
