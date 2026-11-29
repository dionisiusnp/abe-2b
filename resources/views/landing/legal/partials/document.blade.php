@php
    // Isi dokumen legal (Section 12.3): judul, versi, tanggal berlaku, daftar
    // isi ber-anchor, isi bernomor, dan kontak. Teks dari `lang/*/legal.php`;
    // nilai yang berubah per deployment dari `config/legal.php`.
    // View pemanggil menyediakan @extends dan @section('content').
    $locale = app()->getLocale();
    $doc = __("legal.{$group}");

    $entity = config('legal.entity_name') ?: config('app.name');

    $countryCodes = ['ID' => ['id' => 'Indonesia', 'en' => 'Indonesia']];
    $countryCode = strtoupper((string) config('legal.governing_country', 'ID'));
    $country = $countryCodes[$countryCode][$locale] ?? $countryCode;

    $dayNames = __('legal.days');
    $days = collect(explode('-', (string) config('legal.sla.support_days', '1-5')))
        ->map(fn ($day) => $dayNames[(int) trim($day)] ?? null)
        ->filter()
        ->implode($locale === 'en' ? ' to ' : '–');

    $replacements = [
        'entity' => $entity,
        'country' => $country,
        'notice' => config('legal.sla.maintenance_notice_days'),
        'days' => $days,
        'start' => config('legal.sla.support_start'),
        'end' => config('legal.sla.support_end'),
        'timezone' => config('legal.sla.support_timezone'),
        'critical' => config('legal.sla.response_critical_hours'),
        'high' => config('legal.sla.response_high_hours'),
        'normal' => config('legal.sla.response_normal_hours'),
    ];

    $version = $group === 'sla' ? config('legal.sla.version') : config('legal.version');
    $effectiveRaw = $group === 'sla' ? config('legal.sla.effective_date') : config('legal.effective_date');

    try {
        $effective = $effectiveRaw ? \Illuminate\Support\Carbon::parse($effectiveRaw) : null;
    } catch (\Throwable $e) {
        $effective = null; // Format salah → baris tanggal disembunyikan (Section 12.5).
    }

    $placeholders = array_map(fn ($key) => ':'.$key, array_keys($replacements));
    $values = array_map(fn ($value) => (string) $value, array_values($replacements));
    $fill = fn (?string $text) => $text === null ? '' : strtr($text, array_combine($placeholders, $values));
@endphp

<article class="legal">
    <div class="container legal__grid">
        <aside class="legal__toc">
            <p class="legal__toc-title">{{ __('landing.legal.toc') }}</p>
            <ol class="legal__toc-list">
                @foreach ($doc['sections'] as $section)
                    <li>
                        <a href="#bagian-{{ $loop->iteration }}">{{ $loop->iteration }}. {{ $section['title'] }}</a>
                    </li>
                @endforeach
            </ol>
        </aside>

        <div class="legal__body">
            <p class="legal__meta">
                <span>{{ __('landing.legal.entity', ['entity' => $entity]) }}</span>
                <span>{{ __('landing.legal.version', ['version' => $version]) }}</span>
                @if ($effective)
                    <span>{{ __('landing.legal.effective', ['date' => $effective->locale($locale)->isoFormat('D MMMM YYYY')]) }}</span>
                @endif
            </p>

            <h1 class="legal__title">{{ $doc['title'] }}</h1>
            <p class="legal__intro">{{ $fill($doc['intro']) }}</p>

            @foreach ($doc['sections'] as $section)
                <section class="legal__section" id="bagian-{{ $loop->iteration }}">
                    <h2>{{ $loop->iteration }}. {{ $section['title'] }}</h2>
                    @foreach ($section['paragraphs'] as $paragraph)
                        <p>{{ $fill($paragraph) }}</p>
                    @endforeach
                </section>
            @endforeach

            <div class="legal__contact">
                <strong>{{ __('landing.legal.contact_title') }}</strong>
                <p style="margin-top:6px">
                    @if (config('legal.support_email'))
                        {{ __('landing.legal.contact_text', ['email' => config('legal.support_email')]) }}
                    @else
                        {{ __('landing.footer.contact_note') }}
                    @endif
                </p>
            </div>

            <p style="margin-top:24px">
                <a href="{{ \App\Support\Landing::url('home', $locale) }}">{{ __('landing.legal.back_home') }}</a>
            </p>
        </div>
    </div>
</article>
