@extends('layouts.landing')

@php
    $support = config('legal.support_email');
@endphp
@section('title', __('landing.meta.title'))
@section('description', __('landing.meta.description'))

@section('content')
    {{-- Hero: dua kolom di lg, teks lebih dulu di mobile (Section 11.5). --}}
    <section class="hero">
        <div class="container hero__grid">
            <div>
                <span class="eyebrow">{{ __('landing.hero.eyebrow') }}</span>
                <h1 class="hero__title">{{ __('landing.hero.title') }}</h1>
                <p class="hero__lead">{{ __('landing.hero.lead') }}</p>

                <div class="hero__actions">
                    <a href="{{ route('login') }}" class="btn btn--primary btn--lg">
                        {{ __('landing.hero.cta_primary') }}
                        <x-icon name="arrow-right" size="20" />
                    </a>
                    @if ($support)
                        <a href="mailto:{{ $support }}" class="btn btn--secondary btn--lg">
                            {{ __('landing.hero.cta_secondary') }}
                        </a>
                    @endif
                </div>

                <p class="hero__note">{{ __('landing.hero.note') }}</p>

                <ul class="trust" style="margin-top:32px">
                    @foreach (__('landing.hero.trust') as $item)
                        <li class="trust__item">
                            <x-icon name="check-circle" size="20" />
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="hero__visual" aria-hidden="true">
                <div class="case-card">
                    <div class="case-card__bar">
                        <span class="case-card__dots">
                            <span class="case-card__dot"></span>
                            <span class="case-card__dot"></span>
                            <span class="case-card__dot"></span>
                        </span>
                        <span class="case-card__path">{{ __('landing.hero.card.path') }}</span>
                    </div>

                    <div class="case-card__body">
                        <div class="case-card__head">
                            <span class="case-card__title">{{ __('landing.hero.card.title') }}</span>
                            <span class="badge badge--warning">{{ __('landing.hero.card.badge') }}</span>
                        </div>

                        <div class="case-card__meta">
                            <div class="case-card__row">
                                <span class="case-card__label">{{ __('landing.hero.card.location_label') }}</span>
                                <span>{{ __('landing.hero.card.location_value') }}</span>
                            </div>
                            <div class="case-card__row">
                                <span class="case-card__label">{{ __('landing.hero.card.symptom_label') }}</span>
                                <span>{{ __('landing.hero.card.symptom_value') }}</span>
                            </div>
                            <div class="case-card__row">
                                <span class="case-card__label">{{ __('landing.hero.card.guideline_label') }}</span>
                                <span>{{ __('landing.hero.card.guideline_value') }}</span>
                            </div>
                        </div>

                        <ul class="case-card__checklist">
                            @foreach (__('landing.hero.card.checklist') as $item)
                                <li>
                                    <x-icon name="check" size="16" />
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="case-card__footer">
                            <span>{{ __('landing.hero.card.footer') }}</span>
                            <span class="badge badge--success">Checklist</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Fitur --}}
    <section class="section section--muted" id="fitur">
        <div class="container">
            <div class="section__head" data-reveal>
                <span class="eyebrow">{{ __('landing.features.eyebrow') }}</span>
                <h2 class="section__title">{{ __('landing.features.title') }}</h2>
                <p class="section__lead">{{ __('landing.features.lead') }}</p>
            </div>

            <div class="feature-grid">
                @foreach (__('landing.features.items') as $item)
                    <article class="feature-card" data-reveal>
                        <span class="feature-card__icon">
                            <x-icon :name="$item['icon']" />
                        </span>
                        <h3 class="feature-card__title">{{ $item['title'] }}</h3>
                        <p class="feature-card__text">{{ $item['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Cara kerja --}}
    <section class="section" id="cara-kerja">
        <div class="container">
            <div class="section__head" data-reveal>
                <span class="eyebrow">{{ __('landing.how.eyebrow') }}</span>
                <h2 class="section__title">{{ __('landing.how.title') }}</h2>
                <p class="section__lead">{{ __('landing.how.lead') }}</p>
            </div>

            <ol class="steps">
                @foreach (__('landing.how.steps') as $step)
                    <li class="step" data-reveal>
                        <span class="step__number">{{ $loop->iteration }}</span>
                        <h3 class="step__title">{{ $step['title'] }}</h3>
                        <p class="step__text">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Tentang: pengganti section Pricing/Donasi pada project `free` (Section 4.4) --}}
    <section class="section section--muted" id="tentang">
        <div class="container">
            <div class="about">
                <div data-reveal>
                    <span class="eyebrow">{{ __('landing.about.eyebrow') }}</span>
                    <h2 class="section__title">{{ __('landing.about.title') }}</h2>

                    <div class="about__text" style="margin-top:24px">
                        <p>{{ __('landing.about.p1') }}</p>
                        <p>{{ __('landing.about.p2') }}</p>
                        <p>{{ __('landing.about.p3') }}</p>
                    </div>
                </div>

                <aside class="about__panel" data-reveal>
                    <h3 class="about__panel-title">{{ __('landing.about.panel_title') }}</h3>
                    <ul class="about__list">
                        @foreach (__('landing.about.panel_items') as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>

                    @if ($support)
                        <a href="mailto:{{ $support }}" class="btn btn--secondary" style="margin-top:20px">
                            {{ __('landing.about.cta') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn--secondary" style="margin-top:20px">
                            {{ __('landing.about.cta') }}
                        </a>
                    @endif
                </aside>
            </div>
        </div>
    </section>

    {{-- FAQ: <details> supaya berfungsi tanpa JS --}}
    <section class="section" id="faq">
        <div class="container">
            <div class="section__head" style="margin-inline:auto;text-align:center" data-reveal>
                <span class="eyebrow">{{ __('landing.faq.eyebrow') }}</span>
                <h2 class="section__title">{{ __('landing.faq.title') }}</h2>
            </div>

            <div class="faq">
                @foreach (__('landing.faq.items') as $item)
                    <details class="faq__item">
                        <summary class="faq__question">{{ $item['q'] }}</summary>
                        <p class="faq__answer">{{ $item['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA band: satu-satunya band navy sebelum footer (Section 11.5) --}}
    <section class="cta-band">
        <div class="container cta-band__inner">
            <div>
                <h2 class="cta-band__title">{{ __('landing.cta.title') }}</h2>
                <p class="cta-band__text">{{ __('landing.cta.text') }}</p>
            </div>

            <div class="cta-band__actions">
                <a href="{{ route('login') }}" class="btn btn--inverse btn--lg">{{ __('landing.cta.primary') }}</a>
                @if ($support)
                    <a href="mailto:{{ $support }}" class="btn btn--ghost btn--lg" style="color:#fff">
                        {{ __('landing.cta.secondary') }}
                    </a>
                @endif
            </div>
        </div>
    </section>
@endsection
