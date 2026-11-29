<?php

return [

    'title' => 'Pengaturan',
    'nav_llm' => 'Integrasi LLM',

    'llm' => [
        'title' => 'Integrasi LLM',
        'intro' => 'Opsi AI membaca foto kasus lalu mengusulkan rekomendasi dari panduan teknis. Hasilnya selalu berupa draf yang wajib disetujui admin teknis. Fitur inti tetap berjalan tanpa AI.',
        'mode_note' => 'Hanya mode cloud yang tersedia. Shared hosting tidak menjalankan model AI sendiri.',

        'section_connection' => 'Koneksi penyedia',
        'section_key' => 'Kunci API',
        'section_status' => 'Status',

        'field_provider' => 'Penyedia',
        'field_provider_hint' => 'Pilih penyedia. Semua pilihan memakai format API yang sama (OpenAI-compatible).',
        'field_base_url' => 'Base URL',
        'field_base_url_hint' => 'Alamat endpoint tanpa /chat/completions. Contoh: https://api.openai.com/v1',
        'field_model' => 'Nama model',
        'field_model_hint' => 'Contoh: gpt-4o-mini. Model harus mendukung masukan gambar.',
        'field_api_key' => 'API key',
        'field_api_key_hint_new' => 'Kunci disimpan terenkripsi dan tidak pernah ditampilkan penuh.',
        'field_api_key_hint_saved' => 'Kunci tersimpan: :mask. Kosongkan kolom untuk mempertahankan kunci lama.',
        'field_api_key_hint_missing' => 'Belum ada kunci tersimpan. Fitur AI tetap nonaktif sampai kunci diisi.',
        'field_api_key_unreadable' => 'Kunci tersimpan tidak bisa dibaca. Kemungkinan APP_KEY berubah. Isi ulang kunci.',
        'field_clear_key' => 'Hapus kunci yang tersimpan',
        'field_active' => 'Aktifkan opsi AI',
        'field_active_hint' => 'Saat nonaktif, tombol analisis AI disembunyikan dan request AI ditolak server.',

        'status_never' => 'Belum pernah diuji.',
        'status_ok' => 'Koneksi berhasil pada :date.',
        'status_failed' => 'Uji gagal pada :date. Alasan: :reason.',
        'status_active' => 'Opsi AI aktif.',
        'status_inactive' => 'Opsi AI nonaktif.',
        'status_unavailable' => 'Opsi AI diaktifkan tetapi belum siap dipakai: :reason.',

        'action_test' => 'Uji koneksi',
        'action_test_hint' => 'Mengirim satu permintaan kecil tanpa data kasus. Hasil uji disimpan di audit log.',
        'action_save' => 'Simpan pengaturan',

        'reasons' => [
            'inactive' => 'opsi AI dimatikan',
            'missing_key' => 'API key belum diisi atau tidak terbaca',
            'missing_model' => 'nama model belum diisi',
            'unsupported_provider' => 'penyedia belum didukung',
            'invalid_key' => 'API key ditolak penyedia',
            'timeout' => 'penyedia tidak menjawab sebelum batas waktu',
            'unreachable' => 'endpoint tidak bisa dihubungi',
            'rate_limited' => 'kuota penyedia sedang penuh',
            'invalid_response' => 'jawaban penyedia tidak bisa dibaca',
            'no_guideline' => 'belum ada panduan teknis aktif',
        ],

        'errors' => [
            'provider_required' => 'Penyedia wajib dipilih.',
            'base_url_required' => 'Base URL wajib diisi.',
            'base_url_invalid' => 'Base URL harus berupa alamat lengkap, misalnya https://api.openai.com/v1.',
            'provider_unsupported' => 'Penyedia itu belum didukung. Pilih salah satu dari daftar.',
            'model_required' => 'Nama model wajib diisi.',
            'key_missing' => 'Isi API key terlebih dahulu, lalu simpan, sebelum menguji koneksi.',
            'test_failed' => 'Koneksi gagal: :reason.',
        ],

        'toasts' => [
            'saved' => 'Pengaturan LLM disimpan.',
            'test_ok' => 'Koneksi ke penyedia LLM berhasil.',
        ],
    ],

];
