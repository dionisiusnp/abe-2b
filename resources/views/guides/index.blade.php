@extends('layouts.panel')

@section('title', __('guides.title'))
@section('breadcrumb', __('guides.breadcrumb'))

@section('content')
    <x-panel.page-header :title="__('guides.title')" :description="__('guides.subtitle')" />

    @if ($topics === [])
        <x-panel.empty-state
            icon="question"
            :title="__('guides.empty')"
            :text="__('guides.empty_hint')"
        />
    @else
        <div class="guide-layout">
            <nav class="guide-nav" aria-label="{{ __('guides.topic_list_label') }}">
                @foreach ($groups as $group)
                    <div class="guide-nav__group">
                        <p class="card__title card__title--sm">{{ $group['label'] }}</p>

                        <ul class="guide-nav__list space-top-sm">
                            @foreach ($topics as $topic)
                                @continue($topic['group_key'] !== $group['key'])
                                <li>
                                    <a href="{{ route('guides.show', ['key' => $topic['key']]) }}"
                                       class="guide-nav__link"
                                       @if ($active !== null && $active['key'] === $topic['key']) aria-current="page" @endif>
                                        {{ $topic['title'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="stack">
                @if ($active === null)
                    <x-panel.empty-state
                        icon="question"
                        :title="__('guides.not_available')"
                        :text="__('guides.not_available_hint')"
                    />
                @else
                    <article class="card">
                        <div class="card__body">
                            @if ($active['fallback'])
                                <p class="alert alert--warning">
                                    <x-icon name="warning" size="18" />
                                    <span>{{ __('guides.fallback_note') }}</span>
                                </p>
                            @endif

                            @if ($content === null)
                                <p class="card__desc">{{ __('guides.not_available') }}</p>
                                <p class="card__desc">{{ __('guides.not_available_hint') }}</p>
                            @else
                                <div class="guide-prose">{!! $content !!}</div>
                            @endif
                        </div>
                    </article>

                    @if ($supportEmail)
                        <p class="card__desc">
                            {{ __('guides.footer_support', ['email' => $supportEmail]) }}
                            <a href="mailto:{{ $supportEmail }}">{{ __('guides.support') }}</a>
                        </p>
                    @endif
                @endif
            </div>
        </div>
    @endif
@endsection
