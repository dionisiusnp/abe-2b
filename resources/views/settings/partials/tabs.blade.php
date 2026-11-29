@php
    $tabs = [
        ['route' => 'settings.general.edit', 'label' => __('settings.tabs.general'), 'active' => request()->routeIs('settings.general.*')],
        ['route' => 'settings.security.edit', 'label' => __('settings.tabs.security'), 'active' => request()->routeIs('settings.security.*')],
        ['route' => 'settings.mail.edit', 'label' => __('settings.tabs.mail'), 'active' => request()->routeIs('settings.mail.*')],
        ['route' => 'settings.llm.edit', 'label' => __('settings.tabs.llm'), 'active' => request()->routeIs('settings.llm.*')],
        ['route' => 'settings.maintenance.edit', 'label' => __('settings.tabs.maintenance'), 'active' => request()->routeIs('settings.maintenance.*')],
        ['route' => 'settings.audit.index', 'label' => __('settings.tabs.audit'), 'active' => request()->routeIs('settings.audit.*')],
    ];
@endphp

{{-- Tab vertikal di md ke atas, horizontal bergulir di mobile (Section 11.6). --}}
<nav aria-label="{{ __('settings.tabs.label') }}" class="settings-nav">
    <ul class="tabs settings-nav__list">
        @foreach ($tabs as $tab)
            <li class="settings-nav__item">
                <a href="{{ route($tab['route']) }}"
                   class="tabs__link"
                   @if ($tab['active']) aria-current="page" @endif>
                    {{ $tab['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
