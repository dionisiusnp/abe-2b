<?php

return [

    'meta_entity' => 'Operated by :entity',
    'meta_version' => 'Version :version',
    'meta_effective' => 'Effective from :date',
    'support_contact' => 'Questions: :email',

    'days' => [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ],

    'terms' => [
        'title' => 'Terms & Conditions',
        'intro' => 'These Terms & Conditions govern user access to and use of the application. By signing in, you confirm that you have read and accepted these terms.',
        'sections' => [
            [
                'title' => 'Parties and definitions',
                'paragraphs' => [
                    'The application is operated by :entity as an internal tool for recording and diagnosing paint problems in the field.',
                    '“User” means a person who holds an account and uses the application. “Admin” means a user with the right to manage accounts, settings, and recommendation approvals.',
                ],
            ],
            [
                'title' => 'Scope of service',
                'paragraphs' => [
                    'The application supports case recording, symptom checklists, photo storage, and paint system recommendations drawn from the technical guide.',
                    'The application is a supporting tool and does not replace the company core systems. Diagnosis results are still evaluated by technical staff before use.',
                ],
            ],
            [
                'title' => 'Accounts and security',
                'paragraphs' => [
                    'Accounts are only created or invited by an admin. There is no self-registration.',
                    'Users set their own password on first sign-in. Passwords are never sent by email.',
                    'Users are responsible for keeping their password and verification codes confidential, and for reporting unauthorized use to an admin immediately.',
                ],
            ],
            [
                'title' => 'User obligations',
                'paragraphs' => [
                    'Users only enter data that is accurate and relevant to the case at hand, including photos taken at that location.',
                    'Sharing account access, copying data for purposes outside the work, or using the application for unlawful purposes is prohibited.',
                ],
            ],
            [
                'title' => 'Data and content',
                'paragraphs' => [
                    'Case data, photos, and recommendations are stored for the service and internal audit. Details are set out in the Privacy Policy.',
                    'Recommendations are not sent to external parties before a technical admin approves them.',
                ],
            ],
            [
                'title' => 'Availability and changes',
                'paragraphs' => [
                    'The application is provided on a best-effort basis. Scheduled maintenance is announced through internal channels.',
                    'The terms version only increases; it is never lowered. Substantial changes require users to re-agree on their next sign-in.',
                ],
            ],
            [
                'title' => 'Suspension of access',
                'paragraphs' => [
                    'An admin may deactivate an account that is no longer in use or that breaches these terms. Users can still open the legal pages and sign out.',
                ],
            ],
            [
                'title' => 'Governing law',
                'paragraphs' => [
                    'These terms are governed by the law in force in :country. Disputes are settled by discussion first.',
                ],
            ],
        ],
    ],

    'privacy' => [
        'title' => 'Privacy Policy',
        'intro' => 'This policy explains what data the application collects, why it is collected, and how users exercise their rights.',
        'sections' => [
            [
                'title' => 'Data we collect',
                'paragraphs' => [
                    'Account data: name, email address, role, and language and time zone preferences.',
                    'Case data: location, selected symptoms, notes, the contractor’s WhatsApp number, and uploaded case photos.',
                    'Technical data: last sign-in time, session IP address, and activity logs for security and audit purposes.',
                ],
            ],
            [
                'title' => 'How we use it',
                'paragraphs' => [
                    'To run the diagnosis service, assemble and deliver recommendations, protect account security, and trace data changes through the audit log.',
                ],
            ],
            [
                'title' => 'Basis and limits of use',
                'paragraphs' => [
                    'Data is used only for internal service purposes. It is never sold and never used for advertising.',
                    'Data is shared with other parties only where the service requires it, such as a WhatsApp link sent manually by staff.',
                ],
            ],
            [
                'title' => 'Retention and deletion',
                'paragraphs' => [
                    'Data is kept while the account is active and for as long as audit needs require. Business data is soft deleted so the audit trail stays intact.',
                    'Permanent deletion happens only on an approved request, except for data that must be retained for audit.',
                ],
            ],
            [
                'title' => 'Your rights',
                'paragraphs' => [
                    'Users may request a copy of their personal data through the export feature on the account page, and may request updates or deletion through an admin.',
                ],
            ],
            [
                'title' => 'Security',
                'paragraphs' => [
                    'Passwords are stored hashed. Additional credentials, such as API keys and SMTP passwords, are stored encrypted.',
                    'Access is limited by role. Every status change and approval is recorded in the audit log.',
                ],
            ],
            [
                'title' => 'Policy changes',
                'paragraphs' => [
                    'The policy version only increases. Substantial changes require users to re-agree on their next sign-in.',
                ],
            ],
        ],
    ],

    'sla' => [
        'title' => 'Service Level Agreement',
        'intro' => 'A commitment to application availability and support. This document describes service targets, not a compensation promise.',
        'sections' => [
            [
                'title' => 'Scope',
                'paragraphs' => [
                    'The service covers the web application, case data storage, and transactional email delivery through the configuration set by an admin.',
                ],
            ],
            [
                'title' => 'Availability',
                'paragraphs' => [
                    'The application is provided on a best-effort basis. Scheduled maintenance is announced at least :notice days in advance.',
                ],
            ],
            [
                'title' => 'Support',
                'paragraphs' => [
                    'Support is available on business days :days, from :start to :end (:timezone).',
                    'Target response time: critical issues :critical hours, high issues :high hours, normal requests :normal working hours.',
                ],
            ],
            [
                'title' => 'Reporting issues',
                'paragraphs' => [
                    'Report issues to the support address with the time they occurred, the steps taken, and a screenshot where available.',
                ],
            ],
            [
                'title' => 'Compensation',
                'paragraphs' => [
                    'This service is provided at no cost, so there is no financial compensation for disruption.',
                ],
            ],
            [
                'title' => 'Review',
                'paragraphs' => [
                    'This document is reviewed whenever a platform, hosting provider, or operational change affects it.',
                ],
            ],
        ],
    ],

];
