# Diagnosis Masalah Cat di Lapangan

Aplikasi web internal untuk mencatat dan menangani kasus masalah cat di lapangan (rembes, jamur, mengelupas) milik **PT. Avia Avian, Tbk** (merek AVIA). Inspector mengisi checklist diagnosis lengkap dengan foto lokasi, admin teknis menyetujui rekomendasi sistem cat, lalu rekomendasi dikirim ke tukang sebagai PDF.

> **Status build:** Fase 0 sampai Fase 8 (`docs/plan.md`) selesai — modul diagnosis kasus berjalan: kasus multi-gejala + nomor WA tukang, foto via MediaLibrary (disk `public`), checklist baku per gejala, alur rekomendasi `draft → pending_approval → approved → sent` dengan gate approval di server, snapshot checklist + versi panduan pada saat pengajuan, ekspor PDF (dompdf) + tautan wa.me + tandai terkirim, audit log activitylog untuk perubahan status & ekspor, route `/panel/cases`, policy object-level. Opsi AI (nonaktif default): `Pengaturan → Integrasi LLM` (API key terenkripsi, tombol Test Connection, timeout eksplisit), analisis foto kasus menghasilkan draf rekomendasi `source=ai` yang tetap wajib disetujui admin teknis. Fase 4 menambah: pengaturan global key-value (umum/branding, keamanan, email SMTP terenkripsi + email uji, maintenance mode ber-whitelist superadmin), Pengaturan Akun `/panel/account` (profil, ganti password, 2FA TOTP + kode pemulihan, sesi aktif, preferensi bahasa/zona/notifikasi, ekspor data JSON), manajemen pengguna lengkap (ubah, nonaktifkan + cabut sesi, kirim ulang undangan, reset password sementara sekali tampil, hapus dengan proteksi superadmin terakhir), dan Audit Log Viewer. Fase 5 menambah: landing page publik dua bahasa (`/`, `/en`) dengan profil PT. Avia Avian, fitur, cara kerja, FAQ, dan CTA Masuk/Hubungi Admin; halaman legal terms/privacy/SLA per bahasa (`/terms`, `/en/terms`, dst); redesain total 9 layar auth; footer baku dengan kredit Aliria Tech dan versi aplikasi; serta font lokal WOFF2 tanpa CDN. Fase 6 menambah: redesain penuh panel (`/panel`, kasus, pengguna, pengaturan, akun) dengan sidebar ciut + drawer mobile, serta widget panduan pengguna (registri 10 topik dua bahasa, modal dengan pencarian dan focus trap, fallback halaman penuh tanpa JS). Fase 7 menutup cakupan test: 166 test / 740 assertion lulus di SQLite **dan** MySQL (`phpunit.mysql.xml`, `abe_2b_test`), 52 alur fitur + 9 policy + 7 i18n/audit + 6 konfigurasi + 10 pemeriksaan manual terverifikasi di `docs/test_scenarios.md`. Lima bug ditemukan saat uji manual dan diperbaiki (`df1f88a`): ikon error kosong di field opsional, checklist yang selalu nonaktif karena ability `manage` tidak ada, toast yang gagal tampil karena salah baca antrean, dialog konfirmasi tanpa tombol Batal, dan kontras teks toast. `i18n:check` bersih 998 kunci. Fase 8 menambahkan hardening pra-deploy: middleware header keamanan (CSP ber-nonce, HSTS, `nosniff`, `DENY`, `X-Powered-By` dihapus), perintah preflight `php artisan deploy:check [--production]` yang memeriksa env, kredensial, nilai legal, aset (`public/build`, font WOFF2, bundel SweetAlert2/Alpine), ekstensi PHP, symlink storage, dan antrean, template `.env.production.example`, `.htaccess` root sebagai lapisan kedua bila document root salah setelan, serta `docs/deployment.md` berisi urutan deploy cPanel, cron, cache produksi, dan verifikasi pasca-deploy. Halaman galat 403/404/419/429/500/503 kini berdesain dengan satu layout dan entry CSS sendiri (Section 11.7), termasuk mode pemeliharaan. Suite naik ke 184 test / 832 assertion di SQLite dan MySQL. **Aplikasi masih belum boleh dipublikasikan**: tinjauan legal, `SUPPORT_EMAIL`, dan `LEGAL_ENTITY_NAME` tetap blocker rilis. Baca `docs/plan.md` untuk daftar fase pengerjaan.

## Daftar Isi

- [Apa yang Dilakukan Aplikasi](#apa-yang-dilakukan-aplikasi)
- [Role Pengguna](#role-pengguna)
- [Fitur Utama](#fitur-utama)
- [Teknologi](#teknologi)
- [Prasyarat](#prasyarat)
- [Setup: Windows](#setup-windows)
- [Setup: macOS](#setup-macos)
- [Setup: Linux](#setup-linux)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Perintah Berguna](#perintah-berguna)
- [Struktur Dokumen](#struktur-dokumen)
- [Catatan Rilis](#catatan-rilis)

## Apa yang Dilakukan Aplikasi

Alur inti aplikasi:

1. **Inspector** di lapangan membuat kasus diagnosis: memilih lokasi, gejala (boleh lebih dari satu: rembes, jamur, mengelupas), mengisi checklist diagnosis, dan mengunggah foto kasus.
2. Sistem menyimpan kasus sebagai **draft** atau **selesai** (checklist kosong tidak bisa disimpan sebagai selesai).
3. **Admin teknis** meninjau kasus lalu menyetujui **rekomendasi sistem cat** yang dipilih dari panduan teknis tersimpan.
4. Rekomendasi yang sudah disetujui di-**PDF**-kan dan dikirim ke tukang lewat tautan WhatsApp biasa (tanpa WhatsApp Business API), dicatat oleh staf.
5. Setiap perubahan penting (persetujuan, perubahan status, ekspor) tercatat di **audit log**. Data bisnis memakai **soft delete** agar jejak audit tidak hilang.

Sifat penting:

- **Tanpa pendaftaran mandiri.** Semua akun dibuat atau diundang oleh superadmin. Pengguna menetapkan password sendiri dan menyetujui syarat pada login pertama.
- **Tanpa monetisasi.** Tidak ada plan, invoice, donasi, atau payment gateway.
- **Satu aplikasi (single).** Tidak ada konsep tenant.
- **Opsi AI nonaktif secara default.** Lapisan tambahan membaca foto kasus lalu mengusulkan rekomendasi. Hasil AI selalu berstatus draf dan wajib disetujui admin sebelum dipakai. Jika AI nonaktif atau gagal, fitur inti (checklist manual) tetap berfungsi penuh.

## Role Pengguna

| Role | Deskripsi |
|---|---|
| `superadmin` | Kelola akun, settings global, integrasi LLM, audit log, maintenance. Akun pertama dibuat oleh seeder. |
| `member` | Role dasar, permission minimal `diagnoses.view`. |
| `inspector` | Mengisi checklist dan foto dari lapangan. |
| `admin_teknis` | Menyetujui rekomendasi sebelum dikirim ke tukang. |

Permission modul: `diagnoses.view`, `diagnoses.manage`, `diagnoses.approve`.

## Fitur Utama

Rencana fitur lengkap ada di `docs/plan.md` (Fase 0–8):

- Checklist diagnosis multi-pilihan (gejala ganda didukung).
- Unggah foto kasus dan catatan lokasi (Spatie MediaLibrary, disk `public`).
- Panduan teknis (`PaintGuideline`) berversi — rekomendasi lama menyimpan snapshot versi panduan yang dipakai saat itu.
- Approval gate: rekomendasi belum disetujui = tombol kirim nonaktif **dan** ditolak di server.
- Generate PDF rekomendasi, dikirim via tautan WhatsApp.
- Pengaturan superadmin: branding, integrasi LLM, manajemen user (undang/reset/nonaktifkan), bahasa, zona waktu, SMTP, audit log viewer, maintenance mode.
- Dua bahasa: `id` (default) dan `en`.
- Landing page publik + halaman auth, tanpa section pricing/donasi.

## Teknologi

- **Backend:** PHP ^8.3, Laravel ^13.17
- **Database:** MySQL/MariaDB (`utf8mb4_unicode_ci`) — keputusan baku project, berlaku untuk lokal maupun produksi
- **Auth:** Laravel Breeze (blade) — terpasang (Fase 0); tampilan masih default, redesain di Fase 5
- **Role:** Spatie Laravel Permission — terpasang (Fase 0); seeder role/permission + superadmin selesai (Fase 1)
- **Media:** Spatie MediaLibrary — terpasang (Fase 0); dipakai untuk foto kasus (Fase 2)
- **Audit:** Spatie Activitylog — terpasang (Fase 0); mencatat perubahan status rekomendasi + ekspor PDF (Fase 2)
- **PDF:** barryvdh/laravel-dompdf — ekspor rekomendasi (Fase 2)
- **Opsi AI:** HTTP client Laravel ke endpoint OpenAI-compatible (Fase 3); API key terenkripsi di `llm_settings`, nonaktif default, timeout 30 detik
- **Pengaturan global:** tabel key-value `settings` + `App\Support\Settings` (cache `settings.all`), nilai default ← `config` ← database (Fase 4)
- **SMTP:** disimpan di database, password terenkripsi, diterapkan runtime di `AppServiceProvider` — `.env` tidak ditulis (Fase 4)
- **2FA:** TOTP `pragmarx/google2fa` + QR SVG `bacon/bacon-qr-code`, secret & kode pemulihan terenkripsi (Fase 4)
- **Dialog:** SweetAlert2 (dibundel via Vite, bukan CDN) — terpasang lewat `resources/js/lib/dialog.js`
- **Frontend:** Vite 8, Tailwind CSS 3 (jalur scaffold Breeze), Laravel Vite Plugin, design tokens di `resources/css/tokens.css`
- **Queue:** driver `database`, dijalankan lewat scheduler (`QUEUE_RUNNER=scheduler`)
- **Target hosting:** shared hosting (cPanel), build aset dilakukan di komputer lokal

## Prasyarat

Untuk ketiga sistem operasi:

| Komponen | Versi | Cek |
|---|---|---|
| PHP | 8.3+ | `php -v` |
| Composer | 2.x | `composer -V` |
| Node.js | 26 (dikunci di `.nvmrc`) | `node -v` |
| npm | ikut Node | `npm -v` |
| MySQL atau MariaDB | 8.x / 10.4+ | `mysql --version` |

Ekstensi PHP wajib aktif: `bcmath`, `ctype`, `curl`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`, `intl`.

Cek cepat seluruh ekstensi (jalankan di folder proyek setelah `composer install`):

```bash
php -m | grep -Ei "bcmath|ctype|curl|fileinfo|gd|mbstring|openssl|pdo_mysql|tokenizer|xml|zip|intl"
```

## Setup Windows

1. **PHP + Composer + MySQL via Laragon** (dipakai untuk pengembangan proyek ini):
   - Unduh dan pasang [Laragon](https://laragon.org/) (sudah membundel PHP, Composer, dan MySQL).
   - Buka Laragon, klik **Start All**.
   - Pastikan versi PHP di Laragon 8.3+: **Menu → PHP → Version**, lalu `php -v` di terminal.
2. **Alternatif tanpa Laragon:** pasang [PHP for Windows](https://windows.php.net/download/), [Composer](https://getcomposer.org/download/), dan [MySQL Installer](https://dev.mysql.com/downloads/installer/) secara terpisah.
3. **Node.js:** pasang [LTS dari nodejs.org](https://nodejs.org/) (Installer, sudah membundel npm).
4. Buka **PowerShell** lalu cek:

   ```powershell
   php -v
   composer -V
   node -v
   mysql --version
   ```

5. Buat database (MySQL default Laragon: user `root`, tanpa password):

   ```powershell
   mysql -u root -e "CREATE DATABASE abe_2b CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

6. Lanjut ke [Menjalankan Aplikasi](#menjalankan-aplikasi).

## Setup macOS

1. **Homebrew** (kalau belum ada):

   ```bash
   /bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
   ```

2. **PHP, Composer, MySQL, Node:**

   ```bash
   brew install php composer mysql node
   ```

3. **Nyalakan MySQL** (otomatis start saat login):

   ```bash
   brew services start mysql
   ```

4. **Cek versi:** `php -v` (8.3+), `composer -V`, `node -v`, `mysql --version`.

5. **Buat database:**

   ```bash
   mysql -u root -e "CREATE DATABASE abe_2b CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

   MySQL Homebrew default belum punya password root. Kalau sudah diset: `mysql -u root -p`.

6. Lanjut ke [Menjalankan Aplikasi](#menjalankan-aplikasi).

## Setup Linux

Contoh untuk **Debian/Ubuntu** (24.04 menyediakan `php8.3`; untuk versi lain sesuaikan nomor paketnya):

```bash
sudo apt update
sudo apt install -y php8.3-cli php8.3-mysql php8.3-xml php8.3-mbstring \
  php8.3-curl php8.3-gd php8.3-zip php8.3-bcmath php8.3-intl php8.3-sqlite3 \
  mysql-server unzip
```

**Composer** (pasang via installer resmi, versi apt sering terlalu lama):

```bash
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm composer-setup.php
```

**Node.js** (via NodeSource LTS):

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
```

**Nyalakan MySQL dan buat database:**

```bash
sudo systemctl enable --now mysql
sudo mysql -e "CREATE DATABASE abe_2b CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "ALTER USER 'root'@'localhost' IDENTIFIED WITH mysql_native_password BY 'isi_password_anda';"
```

Catat password root tersebut untuk diisi di `.env`.

Distro lain (Fedora/Arch): paket setara `php php-mysqlnd php-xml php-mbstring php-curl php-gd php-bcmath php-intl composer nodejs mysql-server`. Selalu cek `php -v` ≥ 8.3 dan `php -m` memuat seluruh ekstensi wajib.

Lanjut ke [Menjalankan Aplikasi](#menjalankan-aplikasi).

## Menjalankan Aplikasi

Semua perintah di bawah dijalankan dari **root folder proyek**.

### 1. Install dependensi

```bash
composer install
npm install
```

### 2. Buat dan konfigurasi `.env`

```bash
cp .env.example .env      # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

`.env.example` sudah lengkap (MySQL, `APP_LOCALE=id`, versi, legal, SLA, `SUPERADMIN_*`) — tinggal salin lalu sesuaikan `DB_*` dengan MySQL lokal kamu:

```env
APP_NAME="Diagnosis Masalah Cat di Lapangan"
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=abe_2b
DB_USERNAME=root
DB_PASSWORD=            # Linux: isi password root yang dibuat di Setup
```

### 3. Migrasi database

> `APP_TIMEZONE=UTC`, `DEFAULT_DISPLAY_TIMEZONE=Asia/Jakarta`, dan seluruh variabel legal/SLA sudah dibaca lewat `config/app.php` dan `config/legal.php` (nilai default mengikuti `.env.example`).

```bash
php artisan migrate
```

Seeder superadmin (`SuperadminSeeder`, membaca `SUPERADMIN_EMAIL`/`SUPERADMIN_PASSWORD`), seeder role/permission, seeder checklist baku, dan seeder panduan teknis sudah ada — dijalankan otomatis lewat `php artisan migrate --seed` dan idempoten (aman dijalankan ulang).

### 3a. Akun uji untuk pengembangan

`DatabaseSeeder` sengaja tidak membuat akun contoh (project `single` tanpa registrasi mandiri, dan produksi tidak boleh punya akun berkata sandi yang tertulis di repo). Untuk menguji alur per role, jalankan seeder akun demo secara terpisah:

```bash
php artisan db:seed --class=DemoAccountsSeeder
```

| Peran | Email | Kata sandi | Bisa |
|---|---|---|---|
| `inspector` | `inspector@example.test` | `Inspektur-Kuat-2026!` | buat/isi kasus dan checklist, susun draf rekomendasi |
| `admin_teknis` | `admin.teknis@example.test` | `Teknis-Kuat-2026!` | lihat kasus, setujui/tolak rekomendasi yang diajukan |
| `member` | `member@example.test` | `Member-Kuat-2026!` | hanya membaca kasus dan rekomendasi; tidak dapat membuat atau mengubah apa pun |

Akun ini **tidak** memegang `users.manage` maupun `settings.manage` — keduanya hanya untuk superadmin. `member` sengaja hanya memegang `diagnoses.view`, sehingga tombol tambah/ubah kasus tidak dirender dan rute tulis tetap menolak di server (403), bukan sekadar disembunyikan. Seeder menolak berjalan bila `APP_ENV=production`, dan kata sandinya bisa ditimpa lewat `DEMO_INSPECTOR_PASSWORD` / `DEMO_ADMIN_TEKNIS_PASSWORD` / `DEMO_MEMBER_PASSWORD` di `.env`. Akun superadmin tetap dibuat oleh `SuperadminSeeder` dari `SUPERADMIN_*`.

### 3b. Data prototipe untuk demo

Untuk mengisi panel dengan kasus dan rekomendasi contoh (semua gejala, semua status: `draft`, `pending_approval`, `approved`, `sent`, plus satu draft hasil penolakan dengan catatan review), jalankan:

```bash
php artisan db:seed --class=PrototypeDataSeeder
```

Seeder ini menjalankan seeder dasar lebih dulu (`RolesAndPermissionsSeeder`, `SuperadminSeeder`, `DemoAccountsSeeder`, `DiagnosisChecklistSeeder`, `PaintGuidelineSeeder`), lalu menambah 10 kasus dengan tanggal tersebar, jawaban checklist, dan satu undangan yang masih menggantung (`/invitations/prototipe-undangan-2026`).

Sifatnya **aditif dan idempoten**: baris dicari lewat kunci alami (`location` + `created_by`, `diagnosis_case_id` + `checklist_item_id`), jadi menjalankan ulang tidak menggandakan data dan tidak menghapus kasus buatan tangan. Rekomendasi hanya dibuat bila kasus belum punya rekomendasi. Tidak ada foto contoh (tidak ada berkas biner di repo). Seeder menolak berjalan bila `APP_ENV=production`, dan tidak dipanggil dari `DatabaseSeeder`.

### 4. Build aset frontend

```bash
npm run build
```

Untuk pengembangan dengan reload otomatis, pakai `npm run dev` di terminal terpisah.

### 5. Jalankan server

```bash
php artisan serve
```

Buka <http://localhost:8000>.

Atau satu perintah (serve + queue worker + log tail): `composer dev`.

## Perintah Berguna

| Perintah | Fungsi |
|---|---|
| `composer setup` | Setup awal sekali jalan: install, salin `.env`, `key:generate`, `migrate`, `npm install`, `npm run build` |
| `composer dev` | `php artisan dev` — server + queue worker + log |
| `composer test` | Jalankan test PHPUnit |
| `php artisan migrate` | Jalankan migrasi |
| `php artisan test` | Jalankan test |
| `vendor/bin/phpunit -c phpunit.mysql.xml` | Jalankan seluruh test di MySQL (`abe_2b_test`), meniru mesin produksi — lihat S-01 di `docs/test_scenarios.md` |
| `php artisan i18n:check` | Cek paritas kunci bahasa `id`/`en`, berkas panduan, dan view legal |
| `php artisan deploy:check` | Preflight pra-deploy: env, kredensial, nilai legal, aset, ekstensi PHP, storage, antrean. Tambahkan `--production` untuk pemeriksaan ketat (gagal bila `APP_DEBUG=true`, `APP_URL` bukan HTTPS, atau kata sandi superadmin masih nilai contoh) |
| `php artisan deploy:check --production` | Pemeriksaan ketat sebelum membuka domain; semua butir wajib `lulus` |
| `php artisan view:clear` | Hapus cache Blade setelah mengubah view (dipakai saat menguji halaman galat) |
| `php artisan queue:work --stop-when-empty` | Proses satu batch antrian (otomatis dipicu scheduler) |
| `php artisan schedule:run` | Jalankan scheduler (di produksi dipanggil cron tiap menit) |
| `php artisan storage:link` | Buat symlink storage publik (wajib untuk foto kasus — sudah dijalankan lokal) |
| `php artisan db:seed --class=DemoAccountsSeeder` | Buat akun uji `inspector` dan `admin_teknis` (hanya non-produksi) |
| `php artisan db:seed --class=PrototypeDataSeeder` | Isi data prototipe: 10 kasus, semua status rekomendasi, undangan contoh (hanya non-produksi, aditif/idempoten) |

## Struktur Dokumen

| File | Isi |
|---|---|
| `docs/overview.md` | Daftar 46 ide aplikasi per industri dari 23 perusahaan mitra CASC |
| `docs/plan.md` | Rencana build aplikasi ini per fase (Fase 0–8), termasuk positive/negative/edge case |
| `docs/project_standard.md` | Standar proyek Aliria Tech (Section 1–14 = core framework) + **Section 15** = keputusan khusus aplikasi ini |
| `docs/test_scenarios.md` | Skenario test Fase 7 (52 alur fitur, 9 policy, 7 i18n/audit, 6 konfigurasi, 10 manual) beserta status dan bukti eksekusi |
| `docs/deployment.md` | Panduan deploy shared hosting: document root, `.env` produksi, migrasi + seeder, cache produksi, cron cPanel, verifikasi pasca-deploy, header keamanan |
| `.env.production.example` | Template `.env` untuk server produksi (setiap nilai WAJIB ditandai) |
| `AGENTS.md` / `CLAUDE.md` | Panduan untuk coding agent |

## Catatan Rilis

- **Belum boleh dipublikasikan** sebelum tinjauan legal oleh pihak berwenang selesai (blocker di `docs/plan.md` Fase 8).
- `SUPPORT_EMAIL` dan `LEGAL_ENTITY_NAME` masih "belum ditentukan" — wajib dikonfirmasi ke PT. Avia Avian sebelum rilis.
- Checklist pra-deploy shared hosting lengkap di `docs/plan.md` Fase 8.
- Instruksi setup per-OS di README ini **belum diverifikasi** lintas OS (sesuai catatan `project_standard.md` Section 10.4). Laporkan kendala saat mencobanya.
