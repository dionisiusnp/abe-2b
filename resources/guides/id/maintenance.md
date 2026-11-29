# Mode maintenance

**Ringkasan.** Maintenance mode menutup panel bagi pengguna biasa selama perawatan, sementara superadmin tetap bisa masuk untuk mematikan mode itu.

**Siapa yang bisa:** superadmin (permission `settings.manage`).

## Langkah-langkah

1. Buka **Pengaturan**, pilih tab **Maintenance**.
2. Pada **Status layanan**, centang **Aktifkan maintenance mode**.
3. Isi **Pesan untuk pengguna** bila perlu, maksimal 500 karakter. Bila kosong, pesan bawaan yang dipakai.
4. Tekan **Simpan status**. Halaman konfirmasi tidak muncul, tetapi perubahan langsung berlaku pada request berikutnya.
5. Pastikan Anda masih bisa membuka panel. Superadmin selalu lolos dari pemblokiran.
6. Untuk membuka akses kembali, buka tab yang sama, hapus centang **Aktifkan maintenance mode**, lalu tekan **Simpan status**.
7. Beri tahu pengguna lewat kanal lain bila perawatan berlangsung lama.

## Hasil yang diharapkan

Pengguna non-superadmin melihat halaman pemeliharaan berisi pesan Anda. Halaman legal dan tombol keluar tetap bisa dibuka supaya mereka bisa membaca dokumen dan keluar dengan rapi.

## Masalah umum

- **Gejala:** pengguna melaporkan tidak bisa masuk. **Solusi:** pastikan maintenance mode memang disengaja. Superadmin tidak terpengaruh, jadi matikan mode dari akun superadmin.
- **Gejala:** pesan kustom tidak muncul. **Solusi:** simpan ulang setelah mengisi kolom pesan; kolom kosong berarti pesan bawaan.
- **Gejala:** perubahan tidak langsung terlihat. **Solusi:** muat ulang halaman; nilai maintenance dibaca dari cache pengaturan yang diperbarui saat disimpan.

## Lihat juga

- [Audit log](guide:audit-log)
- [Mengelola pengguna](guide:pengguna)
- [Bantuan dan dukungan](guide:bantuan)
