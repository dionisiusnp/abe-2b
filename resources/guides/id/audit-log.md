# Membaca audit log

**Ringkasan.** Audit log mencatat aksi sensitif beserta pelaku, waktu, dan detail perubahannya. Halaman ini hanya untuk membaca, tidak bisa mengubah atau menghapus catatan.

**Siapa yang bisa:** superadmin (permission `settings.manage`).

## Langkah-langkah

1. Buka **Pengaturan**, pilih tab **Audit Log**.
2. Isi **Cari** dengan deskripsi atau jenis log, misalnya pembuatan kasus atau perubahan pengaturan.
3. Pilih **Jenis log** pada filter untuk mempersempit hasil, lalu tekan **Terapkan filter**.
4. Baca kolom **Waktu**, **Jenis**, **Aksi**, **Pelaku**, dan **Detail**. Waktu memakai zona tampil pilihan Anda.
5. Perluas **Detail** untuk melihat pasangan kunci-nilai perubahan. Nilai rahasia seperti API key dan kata sandi tidak pernah dicatat.
6. Gunakan navigasi halaman di bawah tabel untuk melihat catatan lebih lama, 25 baris per halaman.

## Hasil yang diharapkan

Anda menemukan jejak aksi yang dicari lengkap dengan nama pelaku dan waktunya. Catatan tetap utuh; audit log tidak menyediakan tombol hapus atau ubah.

## Masalah umum

- **Gejala:** tabel kosong. **Solusi:** longgarkan filter **Jenis log** ke **Semua jenis** dan kosongkan kata pencarian.
- **Gejala:** aksi terbaru tidak muncul. **Solusi:** urutan tabel dari yang terbaru ke terlama di halaman pertama; periksa filter yang sedang aktif.
- **Gejala:** nilai perubahan tidak terlihat. **Solusi:** hanya field yang berubah yang dicatat. Field rahasia memang sengaja tidak pernah masuk log.

## Lihat juga

- [Integrasi LLM (opsi AI)](guide:integrasi-llm)
- [Mengelola pengguna](guide:pengguna)
- [Bantuan dan dukungan](guide:bantuan)
