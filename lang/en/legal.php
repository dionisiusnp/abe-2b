<?php

return [

    'meta_entity' => 'Operated by :entity',
    'meta_version' => 'Version :version',
    'meta_effective' => 'Effective from :date',
    'support_contact' => 'Questions: :email',

    'terms' => [
        'title' => 'Terms & Conditions',
        'intro' => 'These Terms & Conditions govern user access to and use of the application.',
        'c1' => 'The application is provided as-is to help diagnose paint problems in the field. Diagnosis results and recommendations are still evaluated by technical staff before implementation.',
        'c2' => 'Accounts are only created or invited by the superadmin. Users are responsible for keeping their password confidential and reporting any unauthorized use immediately.',
        'c3' => 'Case data, photos, and recommendations are used only for this service and are not shared with third parties beyond that need.',
        'c4' => 'The terms version only increases. Substantial changes require users to re-agree on their next login.',
    ],

    'privacy' => [
        'title' => 'Privacy Policy',
        'intro' => 'This policy explains what data is collected and how the application uses it.',
        'c1' => 'Data collected: account data (name, email, role), diagnosis case data (location, symptoms, notes), case photos, and activity logs.',
        'c2' => 'Purpose: run the diagnosis service, deliver recommendations, maintain security, and internal audit.',
        'c3' => 'Data is never sold. Data is only shared for service needs, such as WhatsApp links sent manually by staff.',
        'c4' => 'Users may request a copy or deletion of their personal data through the superadmin.',
    ],

    'sla' => [
        'title' => 'Service Level Agreement',
        'intro' => 'Commitment to application availability and support.',
        'c1' => 'The application is provided on a best-effort basis. Scheduled maintenance is announced at least 2 days in advance.',
        'c2' => 'This project is provided free of charge, so there is no financial compensation for service disruption.',
        'c3' => 'Disruptions can be reported to the support email with a screenshot as evidence.',
        'uptime' => 'Monthly uptime target: :target.',
        'support' => 'Support hours: :days, :start–:end (:timezone).',
        'response' => 'Target response time: critical ≤ :critical hours, high ≤ :high hours, normal ≤ :normal hours.',
    ],

];
