<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identitas penyelenggara
    |--------------------------------------------------------------------------
    */

    'entity_name' => env('LEGAL_ENTITY_NAME'),
    'entity_address' => env('LEGAL_ENTITY_ADDRESS'),
    'governing_country' => env('LEGAL_GOVERNING_COUNTRY', 'ID'),
    'jurisdiction_city' => env('LEGAL_JURISDICTION_CITY'),

    /*
    |--------------------------------------------------------------------------
    | Versi & tanggal berlaku TOS + Kebijakan Privasi
    |--------------------------------------------------------------------------
    |
    | Versi hanya naik, tidak pernah diturunkan (Section 12.4).
    |
    */

    'version' => env('LEGAL_VERSION', '1.0'),
    'effective_date' => env('LEGAL_EFFECTIVE_DATE'),

    /*
    |--------------------------------------------------------------------------
    | Service Level Agreement
    |--------------------------------------------------------------------------
    |
    | uptime_target kosong = upaya terbaik tanpa persentase.
    | credit_enabled hanya berarti bila project berbayar; project free
    | selalu false sehingga tidak ada klausul kompensasi.
    |
    */

    'sla' => [
        'version' => env('SLA_VERSION', '1.0'),
        'effective_date' => env('SLA_EFFECTIVE_DATE'),
        'uptime_target' => env('SLA_UPTIME_TARGET'),
        'support_days' => env('SLA_SUPPORT_DAYS', '1-5'),
        'support_timezone' => env('SLA_SUPPORT_TIMEZONE', 'Asia/Jakarta'),
        'support_start' => env('SLA_SUPPORT_START', '09:00'),
        'support_end' => env('SLA_SUPPORT_END', '17:00'),
        'response_critical_hours' => (int) env('SLA_RESPONSE_CRITICAL_HOURS', 4),
        'response_high_hours' => (int) env('SLA_RESPONSE_HIGH_HOURS', 8),
        'response_normal_hours' => (int) env('SLA_RESPONSE_NORMAL_HOURS', 24),
        'maintenance_notice_days' => (int) env('SLA_MAINTENANCE_NOTICE_DAYS', 2),
        'credit_enabled' => (bool) env('SLA_CREDIT_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Dukungan & kredit pengembang
    |--------------------------------------------------------------------------
    */

    'support_email' => env('SUPPORT_EMAIL'),
    'aliria_credit_url' => env('ALIRIA_CREDIT_URL'),

];
