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

<nav aria-label="{{ __('settings.tabs.label') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
    <ul class="flex gap-1 overflow-x-auto p-2 md:flex-col md:overflow-visible">
        @foreach ($tabs as $tab)
            <li class="shrink-0 md:w-full">
                <a href="{{ route($tab['route']) }}"
                   @if ($tab['active']) aria-current="page" @endif
                   class="flex h-10 items-center rounded-md px-3 text-sm font-medium transition
                          {{ $tab['active']
                              ? 'bg-[var(--navy-50)] text-[var(--color-primary)]'
                              : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                    {{ $tab['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
