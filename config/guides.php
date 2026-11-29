<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Registri Topik Panduan (Section 13.4)
    |--------------------------------------------------------------------------
    |
    | Isi panduan disimpan di resources/guides/{locale}/{file}.md dan judulnya
    | lewat kunci bahasa (guides.topics.{key}), tidak ditulis langsung di sini.
    |
    | Skema tiap entri:
    |   key          string   ID stabil kebab-case, dipakai sebagai tautan
    |   title        string   kunci bahasa judul, mis. guides.topics.memulai
    |   group        string   kunci kelompok modul untuk pengelompokan
    |   order        int      urutan tampil dalam kelompoknya
    |   file         string   nama berkas Markdown di resources/guides/{locale}/
    |   keywords     array    kata kunci pencarian tambahan
    |   routes       array    pola nama route yang memicu topik saat tombol diklik
    |   can          ?string  permission atau role yang dibutuhkan; null = semua
    |   feature      ?string  fitur yang harus aktif, mis. 'llm'
    |   project_type string   '*' | 'single' | 'multi_tenant'
    |   monetization string   '*' | 'free' | 'subscription' | 'donation'
    |
    | Filter kanal dan kondisi project dijalankan di server pada setiap request;
    | topik yang tidak lolos filter tidak pernah terkirim ke browser.
    |
    | Tautan antar topik di dalam berkas Markdown ditulis
    | `[Judul](guide:kunci-topik)`. Saat dirender, skema `guide:` diganti URL
    | panel yang benar supaya berkas tidak bergantung pada awalan rute.
    |
    */

    // Kondisi project ini (keputusan Section 15). Dipakai untuk menyaring topik.
    'project_type' => 'single',
    'monetization' => 'free',

    // Urutan kelompok di daftar panduan. Kelompok di luar daftar tampil terakhir.
    'group_order' => ['start', 'cases', 'admin', 'help'],

    'topics' => [

        [
            'key' => 'memulai',
            'title' => 'guides.topics.memulai',
            'group' => 'guides.groups.start',
            'group_key' => 'start',
            'order' => 1,
            'file' => 'memulai.md',
            'keywords' => ['login', 'masuk', 'kata sandi pertama', 'menu', 'syarat'],
            'routes' => ['panel', 'first-login.*'],
            'can' => null,
            'feature' => null,
            'project_type' => '*',
            'monetization' => '*',
        ],

        [
            'key' => 'akun-keamanan',
            'title' => 'guides.topics.akun-keamanan',
            'group' => 'guides.groups.start',
            'group_key' => 'start',
            'order' => 2,
            'file' => 'akun-keamanan.md',
            'keywords' => ['profil', 'ganti kata sandi', '2fa', 'autentikator', 'sesi'],
            'routes' => ['account.edit', 'account.profile.*', 'account.password.*', 'account.two-factor.*', 'account.sessions.*', 'profile.*'],
            'can' => null,
            'feature' => null,
            'project_type' => '*',
            'monetization' => '*',
        ],

        [
            'key' => 'diagnosis-kasus',
            'title' => 'guides.topics.diagnosis-kasus',
            'group' => 'guides.groups.cases',
            'group_key' => 'cases',
            'order' => 1,
            'file' => 'diagnosis-kasus.md',
            'keywords' => ['kasus baru', 'lokasi', 'gejala', 'checklist', 'foto lapangan'],
            'routes' => ['cases.index', 'cases.create', 'cases.show', 'cases.checklist', 'cases.photos.*'],
            'can' => 'diagnoses.view',
            'feature' => null,
            'project_type' => '*',
            'monetization' => '*',
        ],

        [
            'key' => 'rekomendasi-sistem-cat',
            'title' => 'guides.topics.rekomendasi-sistem-cat',
            'group' => 'guides.groups.cases',
            'group_key' => 'cases',
            'order' => 2,
            'file' => 'rekomendasi-sistem-cat.md',
            'keywords' => ['rekomendasi', 'persetujuan', 'pdf', 'whatsapp', 'draft', 'terkirim'],
            'routes' => ['recommendations.*'],
            'can' => 'diagnoses.view',
            'feature' => null,
            'project_type' => '*',
            'monetization' => '*',
        ],

        [
            'key' => 'pengguna',
            'title' => 'guides.topics.pengguna',
            'group' => 'guides.groups.admin',
            'group_key' => 'admin',
            'order' => 1,
            'file' => 'pengguna.md',
            'keywords' => ['undang', 'role', 'nonaktifkan', 'reset kata sandi', 'superadmin'],
            'routes' => ['users.*'],
            'can' => 'users.manage',
            'feature' => null,
            'project_type' => '*',
            'monetization' => '*',
        ],

        [
            'key' => 'integrasi-llm',
            'title' => 'guides.topics.integrasi-llm',
            'group' => 'guides.groups.admin',
            'group_key' => 'admin',
            'order' => 2,
            'file' => 'integrasi-llm.md',
            'keywords' => ['ai', 'llm', 'api key', 'penyedia', 'model', 'tes koneksi'],
            'routes' => ['settings.llm.*'],
            'can' => 'settings.manage',
            'feature' => 'llm',
            'project_type' => '*',
            'monetization' => '*',
        ],

        [
            'key' => 'ekspor-data',
            'title' => 'guides.topics.ekspor-data',
            'group' => 'guides.groups.admin',
            'group_key' => 'admin',
            'order' => 3,
            'file' => 'ekspor-data.md',
            'keywords' => ['ekspor', 'unduh', 'json', 'pdf', 'data pribadi'],
            'routes' => ['account.export'],
            'can' => null,
            'feature' => null,
            'project_type' => '*',
            'monetization' => '*',
        ],

        [
            'key' => 'audit-log',
            'title' => 'guides.topics.audit-log',
            'group' => 'guides.groups.admin',
            'group_key' => 'admin',
            'order' => 4,
            'file' => 'audit-log.md',
            'keywords' => ['audit', 'log', 'riwayat', 'filter', 'pelaku'],
            'routes' => ['settings.audit.*'],
            'can' => 'settings.manage',
            'feature' => null,
            'project_type' => '*',
            'monetization' => '*',
        ],

        [
            'key' => 'maintenance',
            'title' => 'guides.topics.maintenance',
            'group' => 'guides.groups.admin',
            'group_key' => 'admin',
            'order' => 5,
            'file' => 'maintenance.md',
            'keywords' => ['maintenance', 'mode perawatan', 'pesan', 'whitelist'],
            'routes' => ['settings.maintenance.*'],
            'can' => 'settings.manage',
            'feature' => null,
            'project_type' => '*',
            'monetization' => '*',
        ],

        [
            'key' => 'bantuan',
            'title' => 'guides.topics.bantuan',
            'group' => 'guides.groups.help',
            'group_key' => 'help',
            'order' => 1,
            'file' => 'bantuan.md',
            'keywords' => ['dukungan', 'kontak', 'versi', 'syarat', 'privasi', 'sla'],
            'routes' => ['guides.*'],
            'can' => null,
            'feature' => null,
            'project_type' => '*',
            'monetization' => '*',
        ],

    ],

];
