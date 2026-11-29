# Mengelola pengguna

**Ringkasan.** Halaman **Pengguna** dipakai untuk mengundang anggota, mengubah role, mengirim ulang undangan, mereset kata sandi, menonaktifkan, dan menghapus akun.

**Siapa yang bisa:** superadmin (permission `users.manage`).

## Langkah-langkah

1. Buka menu **Pengguna**, lalu isi **Nama**, **Email**, dan **Role** pada **Undang Pengguna**.
2. Tekan **Kirim Undangan**. Sistem mengirim tautan sekali pakai yang berlaku 7 hari; kata sandi tidak pernah dikirim lewat email.
3. Pantau status pada kolom **Status**: **Aktif**, **Menunggu undangan**, atau **Nonaktif**.
4. Untuk mengubah data, tekan **Ubah** pada baris pengguna, sesuaikan **Nama**, **Email**, atau **Role**, lalu tekan **Simpan perubahan**.
5. Untuk mengirim ulang tautan yang kedaluwarsa, tekan **Kirim ulang undangan** dan konfirmasi. Tautan lama langsung tidak berlaku.
6. Untuk memberi kata sandi baru, tekan **Reset kata sandi** lalu konfirmasi. Kata sandi sementara tampil satu kali di halaman ini dan wajib diganti saat pengguna masuk.
7. Untuk mencabut akses tanpa menghapus data, tekan **Nonaktifkan** lalu konfirmasi. Pengguna langsung keluar dan tidak bisa masuk sampai diaktifkan kembali.

## Hasil yang diharapkan

Anggota baru menerima undangan, role berlaku segera setelah perubahan disimpan, dan akun nonaktif kehilangan akses tanpa menghapus riwayat kasus.

## Masalah umum

- **Gejala:** sistem menolak perubahan. **Solusi:** superadmin terakhir tidak bisa diturunkan, dinonaktifkan, atau dihapus. Angkat superadmin lain lebih dulu.
- **Gejala:** tidak bisa menonaktifkan atau menghapus akun sendiri. **Solusi:** minta superadmin lain melakukan tindakan itu.
- **Gejala:** pengguna bilang undangan kedaluwarsa. **Solusi:** kirim ulang undangan; tautan lama otomatis batal.
- **Gejala:** email sudah dipakai. **Solusi:** pilih email lain; satu alamat hanya boleh untuk satu akun.

## Lihat juga

- [Audit log](guide:audit-log)
- [Memulai: masuk dan mengenal panel](guide:memulai)
- [Bantuan dan dukungan](guide:bantuan)
