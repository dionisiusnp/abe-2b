<?php

return [

    'title' => 'Panel',
    'logged_in' => 'You are signed in.',

    'nav' => [
        'dashboard' => 'Dashboard',
        'groups' => [
            'main' => 'Main',
            'operations' => 'Operations',
            'administration' => 'Administration',
        ],
    ],

    'shell' => [
        'tagline' => 'Paint Problem Diagnosis',
        'nav_label' => 'Panel navigation',
        'breadcrumb_label' => 'Page location',
        'skip_to_content' => 'Skip to content',
        'open_menu' => 'Open navigation menu',
        'close_menu' => 'Close navigation menu',
        'collapse' => 'Collapse sidebar',
        'expand' => 'Expand sidebar',
    ],

    'account' => [
        'menu_label' => 'Account menu',
        'profile' => 'Profile',
        'security' => 'Security',
        'preferences' => 'Language and time zone',
        'guide' => 'User Guide',
        'logout' => 'Sign out',
    ],

    'dashboard' => [
        'title' => 'Dashboard',
        'subtitle' => 'Diagnosis workload and paint system recommendation summary.',
        'stat_open' => 'Open cases',
        'stat_open_meta' => 'Not marked complete yet',
        'stat_completed' => 'Completed cases',
        'stat_completed_meta' => 'Recommendation already sent',
        'stat_pending' => 'Awaiting approval',
        'stat_pending_meta' => 'Recommendation waiting for technical admin',
        'stat_users' => 'Active users',
        'stat_users_meta' => 'Accounts that can sign in',
        'recent_heading' => 'Recent cases',
        'recent_desc' => 'The ten cases you accessed last.',
        'recent_empty' => 'No cases yet.',
        'recent_empty_text' => 'Create a new case after inspecting the site.',
        'pending_heading' => 'Needs action',
        'pending_desc' => 'Recommendations awaiting approval.',
        'pending_empty' => 'No recommendation is awaiting approval.',
        'quick_heading' => 'Quick access',
        'quick_new_case' => 'New Case',
        'quick_new_case_hint' => 'Record location, symptoms, and field photos.',
        'quick_cases' => 'Case List',
        'quick_cases_hint' => 'Search diagnosis history by location.',
        'quick_account' => 'Account Settings',
        'quick_account_hint' => 'Profile, password, and language.',
    ],

    'table' => [
        'actions' => 'Actions',
        'showing' => 'Showing :from–:to of :total',
        'page_size' => 'Rows per page',
        'empty' => 'No data yet.',
        'no_results' => 'No results for this filter.',
    ],

];
