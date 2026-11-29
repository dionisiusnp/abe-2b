# Integrasi LLM (opsi AI)

**Ringkasan.** Integrasi LLM menambahkan usulan rekomendasi otomatis dari foto dan jawaban checklist. Hasil AI selalu berupa draf yang wajib diperiksa dan disetujui admin teknis.

**Siapa yang bisa:** superadmin (permission `settings.manage`). Topik ini hanya tampil selama AI aktif tersedia.

## Langkah-langkah

1. Buka **Pengaturan** lalu pilih tab **Integrasi LLM**.
2. Pada **Koneksi penyedia**, pilih **Penyedia** (OpenAI, OpenRouter, Groq, atau endpoint kustom yang kompatibel), lalu sesuaikan **Base URL** bila perlu.
3. Isi **Nama model**, misalnya `gpt-4o-mini`. Model wajib mendukung masukan gambar.
4. Pada **Kunci API**, tempel kunci dari penyedia. Kunci disimpan terenkripsi dan hanya 4 karakter terakhir yang ditampilkan.
5. Centang **Aktifkan opsi AI**, lalu tekan **Simpan pengaturan**.
6. Tekan **Uji koneksi**. Sistem mengirim satu permintaan kecil tanpa data kasus dan menyimpan hasilnya di audit log.
7. Buka kasus yang checklist-nya sudah terisi. Bila AI aktif, kartu **Analisis dengan AI** muncul dengan tombol **Analisis dengan AI**.

## Hasil yang dihasilkan

Status di bagian **Status** menampilkan waktu uji terakhir. Usulan AI tersimpan sebagai draf dengan penanda **Usulan AI**, lengkap dengan panduan yang dipilih dan catatan. Fitur inti tetap berjalan tanpa AI.

## Masalah umum

- **Gejala:** pengaturan AI tidak aktif walau sudah disimpan. **Solusi:** pastikan **Kunci API** terbaca, **Nama model** terisi, dan penyedia termasuk yang didukung.
- **Gejala:** **Uji koneksi** gagal. **Solusi:** periksa **Base URL** tanpa akhiran `/chat/completions`, lalu periksa status kunci di dasbor penyedia.
- **Gejala:** kartu **Analisis dengan AI** tidak muncul di kasus. **Solusi:** AI harus aktif dan checklist kasus sudah berisi jawaban.
- **Gejala:** analisis gagal di tengah proses. **Solusi:** ulangi sekali lagi; bila tetap gagal, isi rekomendasi secara manual karena alur utama tidak bergantung pada AI.

## Lihat juga

- [Rekomendasi sistem cat](guide:rekomendasi-sistem-cat)
- [Audit log](guide:audit-log)
- [Bantuan dan dukungan](guide:bantuan)
