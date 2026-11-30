# Plan — Diagnosis Masalah Cat di Lapangan (PT. Avia Avian, Tbk)

Sumber: `docs/overview.md` (project 02b, Ide 2, PT. Avia Avian) + `docs/project_standard.md` Section 15 (keputusan project) dan seluruh Section [CORE FRAMEWORK] (1–14).

**Keputusan baku project** (jangan ganti tanpa update Section 15):
`project_type=single`, `monetization_model=free`, `hosting_target=shared_hosting`, `db_engine=mysql`, auth=Breeze, role=Spatie Permission, media=Spatie MediaLibrary, dialog=SweetAlert2, bahasa=id+en, queue=database+scheduler.

Status repo saat ini: skeleton Laravel polos (`app/Models/User.php` saja). Semua fase di bawah mulai dari nol.

---

## Fase 0 — Setup Dasar & Konvensi

1. `composer require laravel/breeze --dev` → `php artisan breeze:install blade` (atau stack yang dipilih), lalu **override total** styling Breeze (Section 4.5, 9.2) — dilarang tampilan default.
2. `composer require spatie/laravel-permission spatie/laravel-medialibrary spatie/laravel-activitylog`.
3. `npm install` + setup Tailwind/Vite, tambahkan SweetAlert2 ke bundle (bukan CDN), buat `resources/js/lib/dialog.js` (Section 8, 11.6.A).
4. `.env.example`: isi semua variabel wajib (Section 12): `APP_NAME`, `APP_VERSION=0.1.0`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`, `APP_TIMEZONE=UTC`, `DEFAULT_DISPLAY_TIMEZONE=Asia/Jakarta`, `SUPPORT_EMAIL`, `LEGAL_ENTITY_NAME`, `LEGAL_VERSION`, `LEGAL_EFFECTIVE_DATE`, `SLA_*`, `SUPERADMIN_EMAIL`, `SUPERADMIN_PASSWORD`, `QUEUE_RUNNER=scheduler`, `QUEUE_CONNECTION=database`, `DB_CONNECTION=mysql`.
5. `php artisan lang:publish`, siapkan `lang/id` dan `lang/en` sejak awal; semua teks lewat `__()`/`t()` (Section 8, 14).
6. Buat `config/guides.php` + `resources/guides/` kosong siap diisi topik (Section 13).
7. `.gitattributes` berisi `* text=auto eol=lf` (Section 8).
8. **Cek:** `php -v` (8.4.19 OK ≥8.3), `composer -V` OK. Kunci `config.platform.php` di `composer.json` ke versi PHP hosting target (bukan 8.4 lokal) supaya `composer install` di shared hosting tidak menarik paket tak kompatibel.

**Edge case fase ini:** jangan biarkan sisa referensi `tenant_id`/`BelongsToTenant`/menu "Tenant" dari boilerplate manapun — project ini `single`, dianggap bug kalau ada (Section 7, 9.3).

---

## Fase 1 — Role, Permission, Seeder

1. `RolesAndPermissionsSeeder`: buat role `superadmin`, `member`, `inspector`, `admin_teknis`; permission `diagnoses.view`, `diagnoses.manage`, `diagnoses.approve` (Section 15). Role custom **tidak** boleh dapat `users.manage`/`settings.manage`.
2. `SuperadminSeeder`: `firstOrCreate` by email dari `SUPERADMIN_EMAIL`, assign role `superadmin`. **Idempoten** — jalan 2x tidak boleh bikin duplikat atau timpa password yang sudah diganti (Section 6).
3. Tambahkan `must_change_password` flag di `users` + alur wajib ganti password & setuju syarat di login pertama (Section 12.4, 7).
4. **Tidak ada registrasi mandiri** — semua akun dibuat/diundang superadmin via invite token (bukan password plaintext di email).

**Positive:** superadmin login pertama → wajib ganti password & setuju T&C → masuk `/panel`.
**Negative:** invite kedaluwarsa/sudah dipakai/email sudah terdaftar → ditolak dengan pesan spesifik, token lama otomatis invalid.
**Edge:** superadmin terakhir tidak bisa dihapus/dinonaktifkan/di-demote (cek di backend, bukan cuma UI). Seeder dijalankan ulang di DB yang sudah ada data → tidak duplikat.

---

## Fase 2 — Modul Inti: Diagnosis Kasus

Model: `DiagnosisCase` (lokasi, jenis gejala — rembes/jamur/mengelupas, bisa lebih dari satu), `DiagnosisChecklistItem`/jawaban, `DiagnosisPhoto` (via Spatie Media), `PaintGuideline` (panduan teknis tersimpan + versi), `Recommendation` (status: draft/pending_approval/approved/sent, `guideline_version_id` terpakai).

1. Migration + model + Form Request (validasi, bukan inline di controller — Section 8).
2. Checklist multi-pilihan: gejala ganda (rembes + jamur) harus didukung sebagai array, bukan single enum.
3. Upload foto kasus + catatan lokasi via Spatie MediaLibrary, disk `public`.
4. `DiagnosesPolicy` untuk object-level authorization (role `inspector` isi, `admin_teknis` approve) — defense in depth selain middleware role (Section 8).
5. Rekomendasi sistem cat: dipilih manual dari `PaintGuideline` aktif.
6. Approval gate: tombol kirim ke tukang nonaktif sampai `admin_teknis` approve.
7. Generate PDF rekomendasi (pilih lib ringan, cek kompatibel shared hosting — tanpa daemon/ekstensi aneh, Section 9.3) dikirim via tautan WhatsApp biasa (bukan WA Business API, sesuai Section 15), dicatat oleh staf.
8. Soft delete untuk semua tabel bisnis (Section 7).
9. Audit log (`spatie/laravel-activitylog`): approval, perubahan status, ekspor, akses data kredensial/pribadi (Section 15, 8).

**Positive:**
- Kasus lengkap → disetujui admin_teknis → PDF terkirim ke tukang.
- Riwayat kasus per lokasi bisa dicari.
- Rekomendasi lama tetap simpan versi panduan yang dipakai saat itu, walau panduan diperbarui kemudian.

**Negative:**
- Checklist kosong → kasus tidak bisa disimpan sebagai "selesai" (hanya draft).
- Rekomendasi belum disetujui → tombol kirim disabled di UI **dan** ditolak di server jika dipaksa via request manual.

**Edge:**
- Gejala ganda dalam satu kasus → didukung.
- Panduan teknis diperbarui → kasus lama tidak berubah (snapshot versi), kasus baru pakai versi terbaru.
- Foto buram → warning saja, tidak blokir simpan.
- Upload melebihi `upload_max_filesize`/`post_max_size` shared hosting → pesan jelas sebelum submit (ditampilkan di form, bukan error 500 setelah submit, Section 7).
- `storage:link` gagal karena permission di shared hosting → punya fallback instruksi manual di README.

---

## Fase 3 — Opsi AI (Nonaktif Default)

1. Tabel `llm_settings` (`provider`, `mode=cloud` only — tidak ada `local` karena shared hosting tak jalankan LLM lokal, `api_key` terenkripsi, `base_url`, `model_name`, `is_active`) — Section 3.3, 15.
2. Fitur: baca foto kasus → usulkan rekomendasi dari panduan teknis, hasil **berstatus draft**, wajib approve staf sebelum dipakai/dikirim (sama gate seperti Fase 2).
3. Tombol "Test Connection" di Settings.
4. Timeout eksplisit untuk request ke LLM; gagal → fitur inti (checklist manual) tetap jalan, tidak nge-hang.

**Negative/Edge:**
- API key kosong/invalid → fitur AI dinonaktifkan dengan pesan jelas, bukan 500.
- `APP_KEY` hilang/berubah → API key terenkripsi tak terbaca → diperlakukan "belum dikonfigurasi", minta isi ulang (bukan crash).
- LLM nonaktif → checklist & rekomendasi manual tetap berfungsi penuh (fitur inti tidak boleh bergantung AI).

---

## Fase 4 — Settings, Akun, Audit Log (Section 3.1, 15)

1. Settings superadmin: branding aplikasi, Integrasi LLM (Fase 3), Manajemen User (buat/undang/nonaktifkan/reset password/kirim ulang undangan), Panduan toggle, Bahasa default, Zona waktu, Email/SMTP config, Keamanan (password policy, session timeout), Audit Log Viewer, Maintenance Mode.
2. Pengaturan Akun per user (bukan "Settings Tenant" — project `single`): profil, keamanan (ganti password, 2FA opsional), preferensi notifikasi, export data pribadi.
3. **Tidak ada** modul billing/plan/donasi sama sekali (`monetization_model=free`, Section 3.4.C) — jangan dibangun lalu disembunyikan.

**Edge:** superadmin terakhir tak bisa dihapus/nonaktif/demote. Maintenance mode tetap izinkan superadmin akses dan user `suspended` tetap bisa buka halaman legal + logout.

---

## Fase 5 — Landing Page & Auth Pages (Section 4, 15)

1. Landing `free` + `single`: profil PT. Avia Avian, tujuan aplikasi, fitur tersedia, FAQ, CTA "Masuk" + "Hubungi Admin". **Tanpa** section Pricing/Donasi/Testimoni palsu.
2. Login/register/forgot-password Breeze **didesain ulang total** sesuai brand (navy & maroon default Aliria Tech, Section 15 belum override).
3. Footer baku: kredit Aliria Tech, versi dari `.env`, tautan Terms/Privacy/SLA (Section 12).
4. Layout/CSS landing terpisah dari panel (Section 11.7) — tidak share JS/CSS.

**Edge:** karena `single` tak punya tenant demo, screenshot/demo data untuk landing diambil dari data demo realistis di staging (bukan Lorem Ipsum, Section 9.1).

---

## Fase 6 — Panel UI, Komponen, i18n

1. Template baku: Daftar, Detail, Form, Settings (Section 11.6) — komponen reusable `resources/views/components` (tombol/tabel/form/modal satu set, bukan duplikat per halaman).
2. `<x-ui.confirm-form>` + `dialog.js` untuk semua konfirmasi destruktif — **dilarang** `confirm()`/`alert()`/`prompt()` bawaan browser. Server tetap validasi ulang (`RequireConfirmation`) karena dialog browser hanya kenyamanan, bukan pengaman.
3. `<x-ui.field>` untuk error validasi di bawah field, input lama dipertahankan (kecuali password) — dilarang alert/toast/banner pengganti.
4. Font heading Plus Jakarta Sans (WOFF2 lokal, bukan Google Fonts CDN), body Inter. Dark mode: tidak dipakai.
5. Semua teks lewat `__()`/`t()`, kunci baru wajib ada di `id` dan `en` sejak awal (bukan ditambah belakangan) — jalankan `php artisan i18n:check` tiap fitur baru.
6. Panduan pengguna (floating button, default aktif): topik `diagnosis-kasus`, `rekomendasi-sistem-cat` + topik inti (`memulai`, `akun-keamanan`, `pengguna`, `audit-log`, `maintenance`, `ekspor-data`, `bantuan`, `integrasi-llm` hanya jika AI aktif). Topik `langganan`/`donasi`/`manajemen-tenant`/`workspace-demo` **tidak ditampilkan**.

---

## Fase 7 — Testing

1. Test di MySQL (bukan SQLite in-memory) — samakan dengan mesin produksi (Section 8).
2. Feature test per flow: invite user → set password → login pertama wajib ganti password; isi checklist → simpan draft vs selesai; approval gate rekomendasi; export PDF; akses AI nonaktif tetap jalan manual.
3. Policy test: role tanpa permission ditolak di level backend (bukan cuma disembunyikan di UI).
4. Test idempotensi seeder (jalankan 2x).
5. Test i18n lengkap (`id`/`en`) dan audit log tercatat untuk aksi sensitif.

---

## Fase 8 — Hardening & Checklist Pra-Deploy (Section 10.1)

Checklist wajib sebelum publikasi (shared hosting Niagahoster):

Legenda: `[x]` sudah disiapkan dan diverifikasi di repo, `[~]` sudah disiapkan tetapi **wajib diverifikasi ulang di server**, `[ ]` masih terbuka. Perintah `php artisan deploy:check --production` memeriksa hampir semua butir di bawah secara otomatis; langkah manualnya ada di `docs/deployment.md`.

- [x] Document root ke `public/`; `.env` dan `storage/` tidak bisa diakses dari web (cek `/.env` dan `/storage/logs/laravel.log` → 403/404). — Lokal terverifikasi 404/403; `.htaccess` root ditambahkan sebagai lapisan kedua bila document root salah setelan.
- [~] PHP 8.3+ di cPanel dengan ekstensi: bcmath, ctype, curl, fileinfo, gd/imagick, mbstring, openssl, pdo_mysql, tokenizer, xml, zip, intl. — `deploy:check` melaporkan ekstensi yang belum aktif; di mesin pengembang `zip` masih dikomentari di `php.ini` lokal, wajib diaktifkan di cPanel.
- [x] `APP_DEBUG=false`, `APP_ENV=production`, `APP_KEY` dicadangkan di luar repo. — Template `.env.production.example`; `deploy:check --production` gagal bila `APP_DEBUG` masih true.
- [x] `LOG_CHANNEL=daily` dengan masa simpan. — `daily` + `LOG_DAILY_DAYS=14`.
- [x] `storage:link` jalan + permission `storage`/`bootstrap/cache` 755. — Sudah jalan lokal; `deploy:check` memeriksa symlink dan folder yang dapat ditulis.
- [ ] Cron cPanel: `* * * * * php artisan schedule:run`. — **Belum bisa diuji dari lokal**; langkahnya di `docs/deployment.md` §2.6.
- [x] `SUPERADMIN_EMAIL`/`SUPERADMIN_PASSWORD` unik per deployment, API key/kredensial tidak di-commit. — `.env` di `.gitignore`; `deploy:check` menolak kata sandi contoh di mode produksi.
- [ ] SSL aktif sebelum publish. — **Belum bisa diuji dari lokal**; HSTS otomatis dikirim saat request HTTPS.
- [x] Font WOFF2 ada di `public/fonts/`; `npm run build` lokal, `public/build` ikut upload (termasuk `manifest.json`). — `deploy:check` memeriksa manifest, font, dan bundel SweetAlert2/Alpine.
- [x] Seeder produksi sekali, idempoten; password superadmin diganti di login pertama. — Diuji 2x di Fase 7 (`SeederIdempotencyTest`).
- [x] `lang:publish` sudah jalan, `i18n:check` bersih. — 998 kunci `id`/`en`, 10 panduan, 3 view legal.
- [x] `APP_TIMEZONE=UTC`, `DEFAULT_DISPLAY_TIMEZONE=Asia/Jakarta`, data uji dicek tampil benar untuk WIB/WITA. — `deploy:check` memeriksa keduanya; tampilan waktu diuji di Fase 7.
- [ ] `/terms`, `/privacy`, `/sla` terbuka tanpa login, **sudah ditinjau pihak berwenang** — Section 15 mencatat tinjauan legal **belum dilakukan**, jadi project **belum boleh dipublikasikan** sampai ini selesai. — Halaman sudah terbuka; tinjauan legal tetap blocker.
- [ ] `SUPPORT_EMAIL` dan `LEGAL_ENTITY_NAME` masih "belum ditentukan" di Section 15 — wajib dikonfirmasi PT. Avia Avian sebelum rilis. — `deploy:check` menandai nilai kosong sebagai kegagalan.

Tambahan hardening yang dikerjakan di fase ini (tidak ada di daftar asli, tetapi masuk Section 7 `project_standard.md`):

- [x] Header keamanan untuk semua respons web: CSP ber-nonce (Alpine butuh `'unsafe-eval'`), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS saat HTTPS, `X-Powered-By` dihapus. Diuji di `SecurityHeadersTest`.
- [x] Perintah preflight `php artisan deploy:check [--production]`.
- [x] Dokumen langkah deploy cPanel: `docs/deployment.md`.
- [x] Uji `config:cache` + `route:cache` + `view:cache` berhasil, lalu `optimize:clear`.
- [x] Halaman galat berdesain untuk 403, 404, 419, 429, 500, dan 503 (Section 11.7): satu layout `errors/layout.blade.php` dengan entry CSS sendiri (`errors.css`), judul dan saran tindakan per kode status, sakelar bahasa, `noindex`, serta tautan legal di footer. `EnsureNotInMaintenance` memakai view yang sama supaya mode pemeliharaan tidak lagi tampil berbeda. Diuji di `ErrorPageTest`.

---

## Hal yang Perlu Diputuskan/Dikonfirmasi Sebelum/Selama Build (dari Section 15)

Belum diputuskan di dokumen sumber — tentukan sebelum fase terkait dimulai, lalu catat balik ke `project_standard.md` Section 15:

1. **Validasi ide ke klien** (Fase 0, sebelum build serius): tanyakan ke PT. Avia Avian — "Sekarang dicatat di mana (Excel/WhatsApp/kertas)?" dan "Siapa yang paling repot, berapa kali per minggu?"
2. `SUPPORT_EMAIL`, `LEGAL_ENTITY_NAME` final (Fase 8).
3. Tinjauan legal oleh pihak berwenang (Fase 8, blocker rilis).
4. Pembuatan role custom lewat UI — belum diputuskan (Fase 4).
5. Arah visual panel & sumber visual — belum ditentukan (Fase 5–6), hanya template halaman yang baku.
