<?php

return [

    'title' => 'Akun',
    'security_link' => 'Keamanan akun',

    'profile_heading' => 'Profil',
    'profile_intro' => 'Nama dan email yang dipakai di seluruh aplikasi.',
    'field_name' => 'Nama',
    'field_email' => 'Email',
    'field_email_hint' => 'Mengubah email mewajibkan verifikasi ulang.',
    'save_profile' => 'Simpan profil',
    'toasts' => [
        'profile_saved' => 'Profil diperbarui.',
        'preferences_saved' => 'Preferensi disimpan.',
        'password_saved' => 'Kata sandi diperbarui. Sesi lain sudah dicabut.',
        'two_factor_enabled' => 'Verifikasi dua langkah aktif.',
        'two_factor_disabled' => 'Verifikasi dua langkah dimatikan.',
        'sessions_revoked' => 'Sesi lain dicabut.',
    ],

    'security_heading' => 'Keamanan akun',
    'security_intro' => 'Ganti kata sandi secara berkala. Panjang minimum saat ini :min karakter dan wajib memuat huruf besar, huruf kecil, serta angka.',
    'field_current_password' => 'Kata sandi saat ini',
    'field_new_password' => 'Kata sandi baru',
    'field_password_confirm' => 'Ulangi kata sandi baru',
    'save_password' => 'Ganti kata sandi',

    'two_factor_heading' => 'Verifikasi dua langkah',
    'two_factor_intro' => 'Tambahkan kode dari aplikasi authenticator saat masuk. Opsional, tetapi sangat dianjurkan.',
    'two_factor_active' => 'Verifikasi dua langkah aktif pada akun ini.',
    'two_factor_scan' => 'Pindai kode QR dengan aplikasi authenticator (Google Authenticator, Authy, atau sejenisnya), lalu masukkan kode 6 digit.',
    'two_factor_manual' => 'Tidak bisa memindai? Masukkan kunci ini secara manual:',
    'field_code' => 'Kode 6 digit',
    'two_factor_confirm' => 'Aktifkan verifikasi dua langkah',
    'two_factor_start' => 'Mulai pengaturan',
    'two_factor_disable' => 'Matikan verifikasi dua langkah',
    'two_factor_disable_title' => 'Matikan verifikasi dua langkah?',
    'two_factor_disable_text' => 'Akun Anda hanya akan dilindungi kata sandi setelah ini.',
    'recovery_heading' => 'Kode pemulihan',
    'recovery_hint' => 'Simpan kode ini sekarang. Setiap kode hanya bisa dipakai sekali dan tidak akan ditampilkan lagi.',

    'sessions_heading' => 'Sesi aktif',
    'sessions_intro' => 'Perangkat yang sedang masuk ke akun Anda. Cabut sesi yang tidak dikenal.',
    'column_device' => 'Perangkat',
    'column_ip' => 'Alamat IP',
    'column_last_activity' => 'Aktivitas terakhir',
    'session_current' => 'Sesi ini',
    'sessions_empty' => 'Tidak ada sesi tercatat.',
    'sessions_revoke' => 'Cabut sesi lain',

    'preferences_heading' => 'Preferensi',
    'preferences_intro' => 'Bahasa, zona waktu, dan notifikasi.',
    'field_locale' => 'Bahasa',
    'field_timezone' => 'Zona waktu',
    'follow_platform' => 'Ikuti pengaturan platform',
    'field_help_button' => 'Tampilkan tombol panduan mengambang',
    'field_notify_invitation' => 'Email saat ada undangan pengguna',
    'field_notify_recommendation' => 'Email saat rekomendasi perlu disetujui',
    'save_preferences' => 'Simpan preferensi',

    'data_heading' => 'Data pribadi',
    'data_intro' => 'Unduh salinan data akun Anda dalam format JSON. Kata sandi dan kunci rahasia tidak disertakan.',
    'data_export' => 'Unduh data saya',

    'danger_heading' => 'Zona berbahaya',
    'danger_intro' => 'Menghapus akun menghilangkan akses Anda. Data kasus dan rekomendasi tetap tersimpan untuk jejak audit.',
    'delete_title' => 'Hapus akun Anda?',
    'delete_text' => 'Anda akan keluar dan tidak bisa masuk lagi dengan akun ini.',
    'delete_submit' => 'Hapus akun saya',

    'errors' => [
        'two_factor_already' => 'Verifikasi dua langkah sudah aktif.',
        'two_factor_expired' => 'Sesi pengaturan sudah berakhir. Mulai ulang pengaturan.',
        'two_factor_code' => 'Kode tidak cocok. Periksa jam perangkat lalu coba lagi.',
    ],

];
