<?php

return [

    'title' => 'Pengguna',
    'invite_heading' => 'Undang Pengguna',
    'invite_hint' => 'Undangan hanya bisa dipakai sekali dan kedaluwarsa otomatis. Password tidak pernah dikirim lewat email.',
    'name' => 'Nama',
    'email' => 'Email',
    'role' => 'Role',
    'invite' => 'Kirim Undangan',
    'invited' => 'Undangan dikirim ke :email.',
    'column_user' => 'Pengguna',
    'column_role' => 'Role',
    'column_status' => 'Status',
    'column_actions' => 'Aksi',
    'status_active' => 'Aktif',
    'status_pending' => 'Menunggu undangan',
    'status_inactive' => 'Nonaktif',
    'empty' => 'Belum ada pengguna.',

    'search_label' => 'Cari pengguna',
    'search_placeholder' => 'Nama atau email',
    'filter_status' => 'Status',
    'filter_all' => 'Semua status',
    'filter_submit' => 'Terapkan',
    'no_results' => 'Tidak ada pengguna yang cocok dengan filter.',

    'edit_heading' => 'Ubah pengguna',
    'edit_intro' => 'Perubahan role berlaku segera. Superadmin terakhir tidak bisa diturunkan.',
    'save' => 'Simpan perubahan',
    'cancel' => 'Batal',

    'action_edit' => 'Ubah',
    'action_deactivate' => 'Nonaktifkan',
    'action_activate' => 'Aktifkan',
    'action_resend' => 'Kirim ulang undangan',
    'action_reset' => 'Reset kata sandi',
    'action_delete' => 'Hapus',

    'deactivate_title' => 'Nonaktifkan :name?',
    'deactivate_text' => 'Pengguna langsung keluar dan tidak bisa masuk sampai diaktifkan kembali.',
    'delete_title' => 'Hapus :name?',
    'delete_text' => 'Akun dihapus dari daftar. Data kasus dan rekomendasi tetap tersimpan.',
    'reset_title' => 'Reset kata sandi :name?',
    'reset_text' => 'Kata sandi sementara ditampilkan sekali di halaman ini dan wajib diganti saat masuk.',
    'resend_title' => 'Kirim ulang undangan ke :name?',
    'resend_text' => 'Tautan undangan lama langsung tidak berlaku.',

    'temporary_password' => 'Kata sandi sementara untuk :name:',
    'temporary_password_hint' => 'Salin sekarang. Nilai ini tidak ditampilkan lagi setelah halaman ditutup.',

    'toasts' => [
        'updated' => 'Data :name diperbarui.',
        'activated' => ':name diaktifkan.',
        'deactivated' => ':name dinonaktifkan.',
        'invitation_resent' => 'Undangan baru dikirim ke :email.',
        'password_reset' => 'Kata sandi :name direset.',
        'deleted' => ':name dihapus.',
    ],

    'errors' => [
        'email_taken' => 'Email itu sudah dipakai akun lain.',
        'last_superadmin' => 'Superadmin terakhir tidak bisa dinonaktifkan, diturunkan, atau dihapus.',
        'cannot_deactivate_self' => 'Anda tidak bisa menonaktifkan akun sendiri.',
        'cannot_delete_self' => 'Anda tidak bisa menghapus akun sendiri.',
        'no_pending_invitation' => 'Tidak ada undangan tertunda untuk pengguna ini.',
    ],

];
