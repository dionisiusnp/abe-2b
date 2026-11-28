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
    |   group        string   kunci bahasa kelompok modul untuk pengelompokan
    |   order        int      urutan tampil dalam kelompoknya
    |   file         string   nama berkas Markdown di resources/guides/{locale}/
    |   keywords     array    kata kunci pencarian tambahan
    |   routes       array    pola nama route yang memicu topik saat tombol diklik
    |   can          ?string  permission atau role yang dibutuhkan; null = semua
    |   project_type string   '*' | 'single' | 'multi_tenant'
    |   monetization string   '*' | 'free' | 'subscription' | 'donation'
    |
    | Filter kanal dan kondisi project dijalankan di server pada setiap request;
    | topik yang tidak lolos filter tidak pernah terkirim ke browser.
    |
    */

    'topics' => [],

];
