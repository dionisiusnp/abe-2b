<?php

return [

    'meta' => [
        'title' => 'Field Paint Problem Diagnosis',
        'description' => 'A diagnosis tool for field inspectors: symptom checklist, case photos, and paint system recommendations approved by technical admins.',
    ],

    'nav' => [
        'features' => 'Features',
        'how' => 'How it works',
        'about' => 'About',
        'faq' => 'FAQ',
        'login' => 'Sign in',
        'contact' => 'Contact Admin',
        'menu' => 'Open menu',
        'menu_close' => 'Close menu',
        'label' => 'Main navigation',
        'skip' => 'Skip to content',
    ],

    'hero' => [
        'eyebrow' => 'Internal tool of PT. Avia Avian',
        'title' => 'Diagnose paint problems right from the field',
        'lead' => 'Inspectors fill in the symptom checklist, attach photos, and receive paint system recommendations from the technical guide. Every recommendation is reviewed by a technical admin before it reaches the contractor.',
        'cta_primary' => 'Sign in to the app',
        'cta_secondary' => 'Contact Admin',
        'note' => 'Accounts are created by an admin. There is no self-registration.',
        'card' => [
            'path' => 'panel/cases/case-0182',
            'title' => 'Mr. Santoso residence, Bekasi',
            'badge' => 'Awaiting approval',
            'location_label' => 'Location',
            'location_value' => 'Bathroom wall, ground floor',
            'symptom_label' => 'Symptoms',
            'symptom_value' => 'Seepage and mould',
            'guideline_label' => 'Guide',
            'guideline_value' => 'Damp masonry exterior',
            'checklist' => [
                'Surface feels damp to the touch',
                'Black spots spread across the corner',
                'Old paint is blistering and peeling',
            ],
            'footer' => 'Updated 2 hours ago',
        ],
        'trust' => [
            'Standard checklist for seepage, mould, and peeling',
            'Recommendations follow the current technical guide',
            'Case history stored per location',
        ],
    ],

    'features' => [
        'eyebrow' => 'Features',
        'title' => 'What the app covers',
        'lead' => 'Four core tasks, from filling the form in the field to a recommendation sent to the contractor.',
        'items' => [
            [
                'icon' => 'clipboard-check',
                'title' => 'Diagnosis checklist',
                'text' => 'Symptom options for seepage, mould, and peeling paint. A single case may contain more than one symptom.',
            ],
            [
                'icon' => 'camera',
                'title' => 'Photos and location notes',
                'text' => 'Case photos are stored with location notes, so the history of each house or building is easy to trace.',
            ],
            [
                'icon' => 'document',
                'title' => 'Recommendations from the guide',
                'text' => 'Paint system recommendations come from a versioned technical guide. Older recommendations keep the guide version they used.',
            ],
            [
                'icon' => 'shield-check',
                'title' => 'Technical admin approval',
                'text' => 'A recommendation is never sent before approval. The send button activates only after the approval is recorded.',
            ],
            [
                'icon' => 'sparkles',
                'title' => 'Optional AI assistance',
                'text' => 'When an admin enables it, AI reads the photos and suggests a draft. The result is still a draft that staff must approve.',
            ],
            [
                'icon' => 'chat',
                'title' => 'Delivery to the contractor',
                'text' => 'Approved recommendations export as PDF. Staff send the link over regular WhatsApp and log it on the case.',
            ],
        ],
    ],

    'how' => [
        'eyebrow' => 'How it works',
        'title' => 'Four steps per case',
        'lead' => 'Every case follows the same flow, so results are easy to compare across locations.',
        'steps' => [
            [
                'title' => 'Record the case',
                'text' => 'The inspector enters the location, symptoms, and the contractor’s WhatsApp number.',
            ],
            [
                'title' => 'Complete the evidence',
                'text' => 'The checklist is filled in and case photos are uploaded straight from the field.',
            ],
            [
                'title' => 'Pick a recommendation',
                'text' => 'The app suggests a paint system from the technical guide; the inspector picks the matching one.',
            ],
            [
                'title' => 'Approve and send',
                'text' => 'A technical admin approves, then the PDF is sent to the contractor and logged.',
            ],
        ],
    ],

    'about' => [
        'eyebrow' => 'About',
        'title' => 'Built for PT. Avia Avian field work',
        'p1' => 'This app helps the technical team record paint problems in the field the same way every time. Before, notes were spread across WhatsApp messages, notebooks, and separate spreadsheets.',
        'p2' => 'The app complements the company systems rather than replacing them. Its scope is narrow: record cases, assemble recommendations, and keep a traceable history.',
        'p3' => 'Because it is an internal tool, there is no paid plan and no self-registration. Accounts are created by an admin, and each user sets their own password on first sign-in.',
        'panel_title' => 'Deliberate limits',
        'panel_items' => [
            'It does not replace ERP or sales systems.',
            'It does not send messages automatically; staff still send them.',
            'AI output is always a draft and never sent without approval.',
        ],
        'cta' => 'Request access from an admin',
    ],

    'faq' => [
        'eyebrow' => 'FAQ',
        'title' => 'Frequently asked questions',
        'items' => [
            [
                'q' => 'How do I get an account?',
                'a' => 'An admin creates or invites the account. After accepting the invitation, you set your own password and accept the Terms & Conditions on first sign-in.',
            ],
            [
                'q' => 'Can the app work offline?',
                'a' => 'No. Filling the checklist and uploading photos need an internet connection. Save the draft before leaving a location when the signal is unstable.',
            ],
            [
                'q' => 'Can a recommendation go straight to the contractor?',
                'a' => 'Not yet. A technical admin must approve it first. Once approved, the PDF can be downloaded and staff send the link over WhatsApp.',
            ],
            [
                'q' => 'What happens when AI is turned off?',
                'a' => 'Every core feature keeps working. The checklist, photos, and manual recommendations from the technical guide do not depend on AI.',
            ],
            [
                'q' => 'What if one case has two symptoms at once?',
                'a' => 'The checklist supports multiple selections. Seepage and mould can be recorded in the same case.',
            ],
            [
                'q' => 'Can case history be searched?',
                'a' => 'Yes. The case list can be filtered by location and status, so the history of each house or building is easy to find.',
            ],
            [
                'q' => 'Where is my data stored?',
                'a' => 'Data is stored on the application server owned by the company. Details on collection and use are in the Privacy Policy.',
            ],
        ],
    ],

    'cta' => [
        'title' => 'Already have an account?',
        'text' => 'Sign in to continue working on open cases. No account yet? Contact an admin to be invited.',
        'primary' => 'Sign in',
        'secondary' => 'Contact Admin',
    ],

    'footer' => [
        'description' => 'A paint problem diagnosis tool for PT. Avia Avian field inspectors.',
        'product' => 'Product',
        'legal' => 'Legal',
        'contact' => 'Contact',
        'contact_note' => 'The support channel for technical questions and account access requests.',
    ],

    'legal' => [
        'terms' => 'Terms & Conditions',
        'privacy' => 'Privacy Policy',
        'sla' => 'SLA',
        'toc' => 'Contents',
        'version' => 'Version :version',
        'effective' => 'Effective from :date',
        'entity' => 'Operated by :entity',
        'contact_title' => 'Questions about this document',
        'contact_text' => 'Contact :email if any part needs clarification.',
        'back_home' => 'Back to home',
        'not_reviewed' => 'This document has not been reviewed by legal counsel and is not yet valid for publication.',
    ],

];
