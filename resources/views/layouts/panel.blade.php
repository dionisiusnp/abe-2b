<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@hasSection('title')@yield('title') &middot; @endif{{ config('app.name', 'Laravel') }}</title>

        @include('layouts.partials.favicon')

        {{-- Font lokal (Section 11.3): tidak ada permintaan ke CDN. --}}
        <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

        <script @cspNonce>
            window.i18n = { ui: @json(__('ui')), timezone: @json(config('app.display_timezone')), locale: @json(app()->getLocale()) };
        </script>

        @vite(['resources/css/panel.css', 'resources/js/app.js'])

        @include('layouts.partials.theme')
    </head>
    <body class="panel-body">
        @php
            $panelUser = auth()->user();
            $initialSource = trim((string) $panelUser?->name);
            $initials = $initialSource === ''
                ? '?'
                : collect(explode(' ', $initialSource))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
        @endphp

        <div class="panel" data-panel x-data="panelShell()" :data-collapsed="collapsed ? 'true' : 'false'">
            <a href="#main" class="skip-link">{{ __('panel.shell.skip_to_content') }}</a>

            {{-- Sidebar (Section 11.6): menu tanpa akses tidak dirender. --}}
            <aside class="panel-sidebar" id="panel-sidebar" data-panel-sidebar :data-open="drawer ? 'true' : 'false'">
                <div class="panel-sidebar__brand-row">
                    <a href="{{ route('panel') }}" class="panel-sidebar__brand">
                        @include('layouts.partials.brand')
                        <span class="panel-sidebar__brand-text">
                            <span class="panel-sidebar__name">{{ config('app.name') }}</span>
                            <span class="panel-sidebar__tagline">{{ __('panel.shell.tagline') }}</span>
                        </span>
                    </a>

                    <button
                        type="button"
                        class="panel-sidebar__collapse"
                        @click="toggleCollapsed()"
                        :aria-expanded="collapsed ? 'false' : 'true'"
                        :aria-label="collapsed ? @js(__('panel.shell.expand')) : @js(__('panel.shell.collapse'))"
                        :title="collapsed ? @js(__('panel.shell.expand')) : @js(__('panel.shell.collapse'))"
                    >
                        <x-icon name="chevron-double-left" size="18" />
                    </button>
                </div>

                <nav aria-label="{{ __('panel.shell.nav_label') }}">
                    <p class="panel-nav__label">{{ __('panel.nav.groups.main') }}</p>
                    <ul class="panel-nav">
                        <li>
                            <a href="{{ route('panel') }}" class="panel-nav__link"
                               @if (request()->routeIs('panel')) aria-current="page" @endif>
                                <x-icon name="home" size="20" />
                                <span class="panel-nav__text">{{ __('panel.nav.dashboard') }}</span>
                            </a>
                        </li>
                    </ul>

                    @can('diagnoses.view')
                        <p class="panel-nav__label">{{ __('panel.nav.groups.operations') }}</p>
                        <ul class="panel-nav">
                            <li>
                                <a href="{{ route('cases.index') }}" class="panel-nav__link"
                                   @if (request()->routeIs('cases.*')) aria-current="page" @endif>
                                    <x-icon name="clipboard-check" size="20" />
                                    <span class="panel-nav__text">{{ __('cases.title') }}</span>
                                </a>
                            </li>
                        </ul>
                    @endcan

                    @canany(['users.manage', 'settings.manage'])
                        <p class="panel-nav__label">{{ __('panel.nav.groups.administration') }}</p>
                        <ul class="panel-nav">
                            @can('users.manage')
                                <li>
                                    <a href="{{ route('users.index') }}" class="panel-nav__link"
                                       @if (request()->routeIs('users.*')) aria-current="page" @endif>
                                        <x-icon name="users" size="20" />
                                        <span class="panel-nav__text">{{ __('users.title') }}</span>
                                    </a>
                                </li>
                            @endcan

                            @can('settings.manage')
                                <li>
                                    <a href="{{ route('settings.general.edit') }}" class="panel-nav__link"
                                       @if (request()->routeIs('settings.*')) aria-current="page" @endif>
                                        <x-icon name="cog" size="20" />
                                        <span class="panel-nav__text">{{ __('settings.title') }}</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    @endcanany
                </nav>

                <div class="panel-sidebar__foot">
                    <span>{{ __('ui.footer.version', ['version' => app_version()]) }}</span>
                </div>
            </aside>

            <button
                type="button"
                class="panel-drawer-backdrop"
                x-show="drawer"
                x-cloak
                @click="drawer = false"
                aria-label="{{ __('panel.shell.close_menu') }}"
                tabindex="-1"
            ></button>

            <div class="panel-shell">
                <header class="panel-topbar">
                    <button
                        type="button"
                        class="panel-topbar__toggle"
                        @click="drawer = true"
                        aria-controls="panel-sidebar"
                        :aria-expanded="drawer ? 'true' : 'false'"
                        aria-label="{{ __('panel.shell.open_menu') }}"
                    >
                        <x-icon name="menu" size="20" />
                    </button>

                    <nav class="panel-crumbs" aria-label="{{ __('panel.shell.breadcrumb_label') }}">
                        <span class="panel-crumbs__item" aria-current="page">
                            @hasSection('breadcrumb')
                                @yield('breadcrumb')
                            @else
                                {{ __('panel.nav.dashboard') }}
                            @endif
                        </span>
                    </nav>

                    <div class="panel-topbar__right">
                        <div class="account-menu" x-data="{ menu: false }" @keydown.escape.window="menu = false">
                            <button
                                type="button"
                                class="account-menu__trigger"
                                @click="menu = ! menu"
                                :aria-expanded="menu ? 'true' : 'false'"
                                aria-haspopup="menu"
                                aria-controls="account-menu"
                            >
                                <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                                <span class="visually-hidden">{{ __('panel.account.menu_label') }}</span>
                                <x-icon name="chevron-down" size="16" />
                            </button>

                            <div
                                id="account-menu"
                                class="account-menu__panel"
                                x-show="menu"
                                x-cloak
                                @click.outside="menu = false"
                                role="menu"
                            >
                                <div class="account-menu__head">
                                    <p class="account-menu__name">{{ $panelUser?->name }}</p>
                                    <p class="account-menu__email">{{ $panelUser?->email }}</p>
                                </div>

                                <a href="{{ route('account.edit') }}" class="account-menu__item" role="menuitem">
                                    <x-icon name="user-circle" size="18" />
                                    <span>{{ __('panel.account.profile') }}</span>
                                </a>
                                <a href="{{ route('account.edit') }}#keamanan" class="account-menu__item" role="menuitem">
                                    <x-icon name="lock" size="18" />
                                    <span>{{ __('panel.account.security') }}</span>
                                </a>
                                <a href="{{ route('account.edit') }}#preferensi" class="account-menu__item" role="menuitem">
                                    <x-icon name="cog" size="18" />
                                    <span>{{ __('panel.account.preferences') }}</span>
                                </a>

                                @if (\Illuminate\Support\Facades\Route::has('guides.index'))
                                    <a href="{{ route('guides.index') }}" class="account-menu__item" role="menuitem">
                                        <x-icon name="question" size="18" />
                                        <span>{{ __('panel.account.guide') }}</span>
                                    </a>
                                @endif

                                <div class="account-menu__sep" role="separator"></div>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="account-menu__item account-menu__item--danger" role="menuitem">
                                        <x-icon name="logout" size="18" />
                                        <span>{{ __('ui.actions.logout') }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                <main id="main" class="panel-main" tabindex="-1">
                    <div class="panel-content @yield('content-class')">
                        <x-panel.flash />
                        @yield('content')
                    </div>
                </main>

                @include('layouts.partials.panel-footer')
            </div>
        </div>

        @include('layouts.partials.help-widget')
    </body>
</html>
