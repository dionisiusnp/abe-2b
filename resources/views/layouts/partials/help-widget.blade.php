@php
    // Tombol panduan mengambang (Section 13.2). Tanpa JS tombol tetap tautan
    // biasa ke halaman panduan penuh; modal hanya lapisan tambahan.
    $helpEnabled = \App\Support\Settings::bool('app.help_button_enabled')
        && (auth()->user()?->help_button_visible ?? true);
    $helpCurrent = \App\Support\Guides::forRoute(request()->route()?->getName(), auth()->user());
    $helpEndpoints = [
        'list' => route('guides.index', ['format' => 'json']),
        'topicBase' => url('/panel/guides'),
    ];
    $helpSupport = config('legal.support_email');
    $helpText = [
        'count' => __('guides.search_count'),
        'empty' => __('guides.empty'),
        'emptyHint' => __('guides.empty_hint'),
        'searchEmpty' => __('guides.search_empty'),
        'searchEmptyHint' => __('guides.search_empty_hint'),
        'notAvailable' => __('guides.not_available'),
        'loadFailed' => __('guides.load_failed'),
        'loadFailedHint' => __('guides.load_failed_hint'),
    ];
@endphp

@if ($helpEnabled)
    <div
        class="help-widget-scope"
        x-data="helpWidget(@js($helpEndpoints), @js($helpCurrent), @js($helpText))"
        @keydown.escape.window="closeModal()"
    >
        <a
            href="{{ route('guides.index') }}"
            class="help-widget"
            data-help-trigger
            x-ref="trigger"
            @click="openModal($event)"
            aria-label="{{ __('guides.open') }}"
            aria-haspopup="dialog"
            :aria-expanded="open ? 'true' : 'false'"
        >
            <x-icon name="question" size="24" />
            <span class="help-widget__tip">{{ __('guides.button_label') }}</span>
        </a>

        <div
            class="help-modal"
            x-show="open"
            x-cloak
            x-ref="modal"
            @focusin.window="trapFocus($event)"
            role="dialog"
            aria-modal="true"
            aria-labelledby="help-modal-title"
            data-help-modal
        >
            <div class="help-modal__backdrop" @click="closeModal()"></div>

            <div class="help-modal__panel" x-ref="panel">
                <header class="help-modal__head">
                    <div class="help-modal__headline">
                        <h2 id="help-modal-title" class="help-modal__title" x-ref="title" tabindex="-1">
                            {{ __('guides.title') }}
                        </h2>
                        <button type="button" class="help-modal__close" @click="closeModal()"
                                aria-label="{{ __('ui.actions.close') }}">
                            <x-icon name="close" size="20" />
                        </button>
                    </div>

                    <p class="help-modal__search">
                        <label for="help-search" class="visually-hidden">{{ __('guides.search_label') }}</label>
                        <input
                            id="help-search"
                            type="search"
                            class="input"
                            x-model="search"
                            placeholder="{{ __('guides.search_placeholder') }}"
                            @input="view = 'list'"
                        >
                    </p>

                    <p class="visually-hidden" aria-live="polite" x-text="announcement"></p>
                </header>

                <div class="help-modal__body">
                    {{-- Daftar topik --}}
                    <nav class="help-modal__nav" :class="{ 'is-hidden-mobile': view === 'topic' }"
                         aria-label="{{ __('guides.topic_list_label') }}">
                        <p class="help-modal__loading" x-show="loading">{{ __('guides.loading') }}</p>

                        <p class="help-modal__error" x-show="error" x-cloak role="alert">
                            <span>{{ __('guides.load_failed') }}</span>
                            <button type="button" class="btn btn--secondary btn--sm" @click="loadTopics()">
                                {{ __('guides.retry') }}
                            </button>
                        </p>

                        <template x-for="group in filteredGroups" :key="group.key">
                            <div class="help-modal__group">
                                <p class="help-modal__group-label" x-text="group.label"></p>
                                <ul class="help-modal__list">
                                    <template x-for="topic in group.topics" :key="topic.key">
                                        <li>
                                            <button
                                                type="button"
                                                class="help-modal__topic"
                                                :class="{ 'is-active': activeKey === topic.key }"
                                                :aria-current="activeKey === topic.key ? 'true' : null"
                                                @click="openTopic(topic)"
                                            >
                                                <span x-text="topic.title"></span>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        <div class="help-modal__empty" x-show="! loading && ! error && filteredTopics.length === 0" x-cloak>
                            <p x-text="search === '' ? text.empty : text.searchEmpty"></p>
                            <p class="help-modal__empty-hint"
                               x-text="search === '' ? text.emptyHint : text.searchEmptyHint"></p>
                            @if ($helpSupport)
                                <a class="help-modal__empty-link" href="mailto:{{ $helpSupport }}">
                                    {{ __('guides.support') }}
                                </a>
                            @endif
                        </div>
                    </nav>

                    {{-- Isi topik --}}
                    <section class="help-modal__content" :class="{ 'is-hidden-mobile': view === 'list' }"
                             aria-live="polite">
                        <button type="button" class="help-modal__back" @click="view = 'list'">
                            <x-icon name="arrow-left" size="16" />
                            <span>{{ __('guides.back') }}</span>
                        </button>

                        <p class="help-modal__loading" x-show="topicLoading">{{ __('guides.loading') }}</p>

                        <p class="help-modal__error" x-show="topicError" x-cloak role="alert">
                            <span x-text="topicError"></span>
                            <button type="button" class="btn btn--secondary btn--sm" @click="retryTopic()">
                                {{ __('guides.retry') }}
                            </button>
                        </p>

                        <div class="guide-prose" x-show="! topicLoading && ! topicError" x-html="html"></div>

                        <p class="help-modal__note" x-show="fallback" x-cloak>{{ __('guides.fallback_note') }}</p>
                    </section>
                </div>

                <footer class="help-modal__foot">
                    <span>{{ __('guides.footer_version', ['version' => app_version()]) }}</span>
                    @if ($helpSupport)
                        <a href="mailto:{{ $helpSupport }}">{{ __('guides.footer_support', ['email' => $helpSupport]) }}</a>
                    @endif
                </footer>
            </div>
        </div>
    </div>
@endif
