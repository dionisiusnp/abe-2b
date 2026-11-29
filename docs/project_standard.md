# Aliria Tech — Project Standard Template (Init Framework)

> **Tujuan dokumen ini:** menjadi "kerangka baku" yang dipakai setiap kali generate project baru di bawah Aliria Tech, supaya struktur, konvensi, dan arsitektur **selalu konsisten** walau fitur & proses bisnis tiap project berbeda-beda. File ini bersifat **general & dinamis** — bagian "Core Framework" wajib tetap, bagian "Project-Specific" diisi ulang per project.
>
> Branding acuan: logo Aliria Tech (siluet dua figur biru navy & merah maroon membentuk simbol komunitas/kolaborasi dalam bentuk tetesan). Palet warna default landing page & dashboard mengikuti dua warna ini kecuali project punya brand sendiri.

---

## 0. Cara Pakai Dokumen Ini

1. Copy file ini sebagai `PROJECT_STANDARD.md` / jadikan system prompt / CLAUDE.md di root project baru.
2. Putuskan dulu **dua keputusan level project** di Section 0.1 dan **target hosting** di Section 0.2, lalu isi bagian **[PROJECT-SPECIFIC]** (Section 15, paling bawah) dengan nama project, domain bisnis, arah style, dan fitur uniknya.
3. Jangan ubah bagian **[CORE FRAMEWORK]** kecuali memang ada keputusan arsitektur baru yang disepakati — kalau berubah, update juga dokumen standar ini (bukan cuma di satu project).

### 0.1 Dua Keputusan Level Project (Wajib Diputuskan Sebelum Generate)

Dua keputusan ini menentukan skema database, halaman settings, seeder, dan landing page sejak awal. Keduanya dipilih **satu kali per project** dan berlaku seragam untuk seluruh project — bukan toggle yang diganti-ganti saat runtime.

| Keputusan | Pilihan | Dijelaskan di |
|---|---|---|
| `project_type` | `multi_tenant` / `single` (tanpa tenant) | Section 2 |
| `monetization_model` | `subscription` / `donation` / `free` | Section 3.4 |

**Apa yang berubah menurut `project_type`:**

| Aspek | `multi_tenant` | `single` (tanpa tenant) |
|---|---|---|
| Tabel `tenants` & kolom `tenant_id` | Ada | Tidak ada |
| Trait `BelongsToTenant` / tenant isolation | Wajib | Tidak dipakai |
| Superadmin | User pertama di seeder, **punya tenant demo sendiri** yang diakses langsung | User pertama di seeder, tanpa tenant demo |
| Impersonation | Superadmin → tenant **non-demo** saja | Tidak ada (tidak ada tenant untuk di-impersonate) |
| Pengelolaan user | **User pertama yang mendaftarkan tenant otomatis menjadi `admin` tenant itu** (register pertama). Admin menambah dan mengelola semua user lain di tenant-nya; superadmin tidak mengelola user tenant | Semua user dibuat dan dikelola **superadmin**; tidak ada registrasi mandiri dan tidak ada role `admin` baku |
| Settings | Global (superadmin) + Tenant (admin tenant) | Global (superadmin) + Pengaturan Akun pengguna |
| Tipe tenant `personal`/`company` | Ada (Section 5) | Tidak berlaku |
| Slug di URL | `/t/{slug}`, dibentuk otomatis dari nama perusahaan (`company`) atau nama admin (`personal`), Section 2.5 | Tidak ada slug; panel di `/panel` |
| Subjek monetisasi | Tenant | `subscription`: akun pengguna; `donation`: satu halaman donasi untuk seluruh aplikasi |

**Kedua tipe project mendukung ketiga `monetization_model`**, sehingga ada enam kombinasi. Tabel ini adalah ringkasan acuan untuk generate:

| Kombinasi | Alur masuk user | Subjek monetisasi | CTA utama landing |
|---|---|---|---|
| `multi_tenant` + `subscription` | Tenant mendaftar sendiri (register pertama = admin), memilih plan; admin menambah user | Tenant | "Coba Gratis" / "Daftar" |
| `multi_tenant` + `donation` | Tenant mendaftar sendiri (register pertama = admin); tiap tenant punya halaman donasi | Tenant | "Dukung Kami" / "Daftar" |
| `multi_tenant` + `free` | Tenant dibuat lewat registrasi (jika dibuka) atau oleh superadmin; tanpa billing | – | "Masuk" / "Hubungi Admin" |
| `single` + `subscription` | Superadmin membuat akun user dan menetapkan plan; tidak ada registrasi mandiri | Akun pengguna | "Hubungi Kami" / "Masuk" |
| `single` + `donation` | Superadmin membuat akun user; satu halaman donasi untuk seluruh aplikasi | Aplikasi | "Dukung Kami" / "Masuk" |
| `single` + `free` | Superadmin membuat akun user; tanpa billing | – | "Masuk" / "Hubungi Admin" |

Sisa dokumen memakai tanda **(hanya `multi_tenant`)** pada bagian yang tidak dibangun untuk project `single`.

### 0.2 Target Hosting (`hosting_target`)

Satu keputusan tambahan yang **tidak mengubah skema database atau fitur**, hanya cara deploy dan opsi infrastruktur:

| Nilai | Artinya | Dijelaskan di |
|---|---|---|
| `shared_hosting` (**default dan prioritas**) | Niagahoster/cPanel: tanpa root, tanpa daemon, queue lewat cron | Section 10.1 |
| `vps` | Server sendiri (mis. Ubuntu LTS) dengan akses root: Nginx, PHP-FPM, Supervisor | Section 10.2 |

**Pilihan database (`db_engine`) mengikuti target hosting:**

| `hosting_target` | Database yang diperbolehkan | Catatan |
|---|---|---|
| `shared_hosting` | **MySQL / MariaDB saja** (`DB_CONNECTION=mysql`) | Itulah yang disediakan Niagahoster/cPanel. PostgreSQL tidak menjadi standar di shared hosting dan tidak didukung di jalur ini |
| `vps` | `mysql` (**default**), `mariadb`, atau `postgresql` (`DB_CONNECTION=pgsql`) | Dipilih satu kali per project di Section 15. Database lain (mis. SQL Server) di luar standar dan harus diputuskan eksplisit, termasuk uji penuh migrasinya |

SQLite hanya untuk pengembangan lokal cepat, **tidak** untuk produksi. Detail perbedaan perilaku database ada di Section 10.5.

- **Kode aplikasi yang sama harus bisa berjalan di keduanya.** Kerangka inti tetap kompatibel dengan shared hosting. Project `vps` hanya boleh memakai kemampuan tambahan VPS (Redis, daemon queue, build aset di server, wildcard subdomain) bila dicatat di Section 15, dan fitur itu tidak menjadi syarat agar aplikasi dapat berjalan.
- Perpindahan dari satu target ke target lain setelah live **bukan perubahan arsitektur**, tetapi prosesnya punya langkah dan risiko sendiri (Section 10.3).
- Setiap project, apa pun targetnya, wajib punya `README.md` yang menjelaskan cara menjalankan di Windows, macOS, dan VPS (Section 10.4).

---

## 1. [CORE FRAMEWORK] Tech Stack Baku

| Layer | Pilihan | Catatan |
|---|---|---|
| Backend Framework | Laravel 13 (PHP ^8.3) | Jangan downgrade kecuali hosting benar-benar tidak support |
| Database | MySQL/MariaDB (shared hosting Niagahoster, default). Pada `vps`: MySQL (default), MariaDB, atau PostgreSQL (`db_engine`, Section 0.2) | Kerangka hanya memakai fitur yang portabel antar-mesin (Eloquent dan Schema Builder). Fitur khusus satu mesin (tipe, fungsi, atau ekstensi eksklusif) hanya boleh dipakai bila dicatat di Section 15 dan dibungkus agar mesin lain tidak rusak (Section 10.5) |
| Auth Scaffolding | Laravel Breeze | **Wajib override styling default** — Breeze hanya dipakai untuk struktur route/controller/request, bukan tampilannya |
| Role & Permission | `spatie/laravel-permission` | Guard: `web` untuk semua (single guard, dibedakan lewat role, bukan guard terpisah) |
| Media | `spatie/laravel-medialibrary` | Simpan di disk `public` (bukan S3) karena shared hosting; wajib set `php artisan storage:link` di deployment checklist |
| Frontend | Blade + Tailwind via Vite (atau stack yang dipilih per project) | Komponen UI reusable dan dipisah per permukaan (landing / auth / panel) — lihat Section 11. Aset **di-build lokal** (`npm run build`) lalu `public/build` ikut di-deploy, karena shared hosting umumnya tidak menyediakan Node |
| Dialog & notifikasi | SweetAlert2 (dibungkus satu helper `lib/dialog.js`) | Semua konfirmasi, prompt, dan toast memakai ini. `confirm()`/`alert()`/`prompt()` bawaan browser dilarang (Section 11.6.A). Di-bundle lewat Vite, bukan CDN |
| Bahasa | Laravel lang `id` (default) dan `en` | Dua bahasa baku di semua permukaan, tanpa package tambahan (Section 14) |
| Queue | Database driver (`QUEUE_CONNECTION=database`) | Shared hosting umumnya tidak punya Supervisor/Redis — queue worker dijalankan via Cron (`php artisan schedule:run`) tiap menit, job dieksekusi lewat `queue:work --stop-when-empty` yang dipanggil scheduler, bukan proses daemon. Diatur lewat `QUEUE_RUNNER=scheduler` (default). Pada VPS: `QUEUE_RUNNER=daemon` dengan Supervisor (Section 10.2) |
| Cache | File/Database driver | Jangan asumsikan Redis/Memcached tersedia |
| Hosting | Shared hosting (Niagahoster / cPanel) sebagai default; VPS sebagai opsi (`hosting_target`, Section 0.2 dan 10.2) | Tidak ada akses root, tidak ada SSH daemon permanen (kadang ada SSH command-only), deploy manual via Git deploy/FTP/zip |

---

## 2. [CORE FRAMEWORK] Tipe Project & Arsitektur Tenant

### 2.0 Tipe Project: `multi_tenant` atau `single` (Tanpa Tenant)

Setiap project Aliria Tech dibuat dalam **salah satu** dari dua tipe, ditentukan satu kali di Section 15 (`project_type`):

- **`multi_tenant`** — satu aplikasi melayani banyak tenant (personal/perusahaan) yang datanya saling terisolasi. Seluruh Section 2.1–2.5, 3.2, dan 5 berlaku penuh.
- **`single`** — satu aplikasi untuk satu organisasi/pemilik, **tanpa tabel `tenants`**. Cocok untuk tool internal atau aplikasi satu-pemilik. Yang tetap berlaku: superadmin sebagai user pertama, Spatie Permission, settings global (termasuk LLM), landing page, dan semua aturan keamanan umum. Yang **tidak dibangun**: tabel/kolom tenant, `BelongsToTenant`, tenant demo, impersonation, settings tenant, tipe tenant `personal`/`company`.

Aturan untuk project `single`:
- `superadmin` tetap user pertama di seeder dan memegang settings global, audit log, maintenance mode, dan **seluruh pengelolaan user**.
- **Semua user dibuat dan diatur oleh superadmin** (undangan email atau pembuatan akun). Tidak ada registrasi mandiri, dan tidak ada role `admin` baku. Role custom boleh ditambahkan di Section 15, tetapi tidak boleh memberi hak mengelola user.
- Pengguna yang diundang menetapkan password sendiri dan menyetujui syarat pada login pertama (Section 12.4); password tidak pernah dikirim lewat email.
- Jangan membangun struktur tenant "untuk jaga-jaga" — mengubah `single` menjadi `multi_tenant` setelah live adalah migrasi arsitektur besar (tambah `tenant_id` ke semua tabel bisnis + backfill), dan harus dicatat sebagai perubahan versi besar.

### 2.1 Model Data Inti **(hanya `multi_tenant`)**
- `tenants` — entitas inti multi-tenancy.
  - `type`: enum `personal` | `company`
  - `name`, `slug` (unik global, dipakai di URL, aturan di Section 2.5), `status` (`active`, `suspended`, `pending`, `demo`)
  - `timezone` (Section 14.9), dan tabel pendamping `tenant_slug_history` (slug lama untuk redirect, Section 2.5)
  - `owner_user_id` → user admin tenant tersebut (nullable pada saat insert; diisi segera setelah user pemilik dibuat, lihat urutan seeder di Section 6)
  - Relasi 1 tenant → banyak user
- `users` — field tambahan: `tenant_id` (nullable hanya sesaat saat seeding superadmin; setelah seeder selesai, **semua user termasuk superadmin punya `tenant_id`** karena superadmin selalu punya tenant demo), plus role via Spatie.
- Mekanisme monetisasi (`subscription`, `donation`, atau `free`) adalah **keputusan satu kali di level project** (`monetization_model` di config, bukan kolom per-tenant) — lihat Section 3.4. Tenant tetap punya data status individual sesuai mekanisme yang dipakai project (mis. `tenant_subscriptions.status` atau `donation_settings`), dan tenant demo milik superadmin selalu dikecualikan (`is_billing_exempt = true`).
- Semua tabel data bisnis **wajib** punya kolom `tenant_id` dan **Global Scope** otomatis (`BelongsToTenant` trait) supaya query otomatis ter-filter per tenant. Tidak boleh ada query bisnis yang lupa scope tenant — ini sumber kebocoran data paling berbahaya di sistem multi-tenant.

### 2.2 Role Baku (Spatie Permission)
| Role | Scope | Deskripsi |
|---|---|---|
| `superadmin` | Global (lintas tenant pada `multi_tenant`; seluruh aplikasi pada `single`) | Mengelola seluruh platform, billing, monitoring, settings global, LLM provider. Pada `multi_tenant`, **punya tenant demo sendiri** yang diakses langsung (bukan via impersonation) |
| `admin` | 1 tenant (**hanya `multi_tenant`**) | User pertama di tiap tenant. Mengelola user lain dalam tenant-nya (undang, ubah role, nonaktifkan). Tidak ada pada `single` |
| `member` / role custom lain | 1 tenant (`multi_tenant`); seluruh aplikasi (`single`) | Role tambahan sesuai kebutuhan bisnis project — **ini bagian dinamis**, didefinisikan ulang per project di seeder masing-masing. Pada `single`, dibuat dan diatur oleh superadmin |

Aturan baku:
- Pada `multi_tenant`, **user pertama yang mendaftarkan tenant (register pertama) otomatis menjadi `admin` tenant itu**. Tenant dan admin dibuat dalam satu transaksi, sehingga tidak pernah ada tenant tanpa admin atau dua orang yang sama-sama "register pertama".
- Jika tenant dibuat oleh superadmin (bukan registrasi mandiri), admin pertamanya ditunjuk lewat undangan email dan baru berstatus admin setelah undangan diterima. Selama belum diterima, tenant berstatus `pending`.
- Pada `multi_tenant`, 1 tenant **selalu** punya tepat 1 `admin`. Semua user lain dalam tenant **hanya bisa ditambahkan dan dikelola oleh admin tenant tersebut**, bukan oleh superadmin (kecuali saat dukungan teknis lewat impersonation, Section 2.4) dan bukan lewat self-register.
- Pada kedua tipe project, **superadmin terakhir tidak boleh dihapus, dinonaktifkan, atau di-demote** (lihat Section 7).
- Permission dikelompokkan per modul (`users.manage`, `settings.manage`, `billing.manage`, dst) supaya gampang di-assign ulang per role custom project.

### 2.3 Superadmin & Tenant Demo **(tenant demo hanya `multi_tenant`)**
- Superadmin **selalu** menjadi baris pertama di `UserSeeder`/`DatabaseSeeder` (berlaku untuk kedua `project_type`).
- Pada `multi_tenant`, superadmin otomatis **memiliki tenant demo sendiri** (`status = demo`, `owner_user_id` = superadmin, dan `users.tenant_id` superadmin menunjuk ke tenant ini). Tenant demo berfungsi sebagai:
  - Data contoh/demo untuk testing & showcase fitur ke calon klien.
  - Sandbox internal tim dev (tidak dihitung sebagai tenant produksi/berbayar).
- **Tenant demo diakses langsung oleh pemiliknya, bukan lewat impersonation**, lewat URL slug-nya sendiri (`/t/demo/panel`; slug dari `DEMO_TENANT_SLUG`, Section 2.5). Superadmin bekerja di dua konteks yang jelas terpisah dan selalu ditandai di UI:
  1. **Konteks Platform** — panel superadmin lintas tenant (kelola tenant, settings global, audit log). Query di konteks ini sengaja melewati tenant scope lewat jalur eksplisit (mis. `withoutTenantScope()` di service khusus superadmin), bukan dengan mengosongkan `tenant_id`.
  2. **Konteks Workspace Demo** — workspace tenant miliknya sendiri, memakai tenant scope normal dengan `tenant_id` = tenant demo. Tidak ada banner impersonation dan tidak ada `performed_via_impersonation` di audit log, karena ini memang data miliknya sendiri.
- Tenant demo **tidak boleh** ikut terhitung di kuota billing/statistik tenant aktif di dashboard superadmin (harus di-exclude secara eksplisit lewat `status = demo` / `is_billing_exempt`, bukan cuma disembunyikan di UI).
- Tenant demo **dilindungi**: tidak bisa di-suspend, dihapus, atau diubah tipenya dari UI manajemen tenant — hanya lewat seeder/migrasi.
- Jika ada superadmin tambahan di kemudian hari, masing-masing mendapat tenant demo miliknya sendiri saat dibuat (tidak berbagi), dan satu superadmin tidak punya akses ke tenant demo superadmin lain.

### 2.4 Impersonation **(hanya `multi_tenant`)**
- Impersonation hanya untuk **tenant selain demo**. Superadmin masuk sebagai admin tenant target untuk keperluan support/debug. Tenant demo milik sendiri tidak pernah lewat jalur ini (lihat Section 2.3).
- Gunakan pendekatan session-based impersonation (mis. via package `lab404/laravel-impersonate` atau implementasi custom dengan menyimpan `impersonator_id` di session).
- Aturan keamanan impersonation (edge case wajib dihandle):
  - Ada banner/indikator jelas di UI "Sedang impersonate sebagai [Tenant X] — Kembali ke Superadmin" selama sesi impersonation aktif.
  - Semua aksi yang dilakukan saat impersonation **tercatat di audit log** dengan flag `performed_via_impersonation = true` dan `actor_id` = superadmin asli.
  - Target impersonation hanya **admin tenant non-demo**. Backend (bukan cuma tombol di UI) menolak jika target adalah user dengan role `superadmin`, tenant berstatus `demo`, atau superadmin itu sendiri — dengan pesan yang jelas (mis. "Tenant demo diakses langsung dari Workspace Demo Anda").
  - Impersonation **tidak bisa** dipakai untuk mengubah billing/subscription tenant tanpa konfirmasi tambahan.
  - Impersonate otomatis berakhir saat logout atau timeout sesi; tidak boleh nested impersonation (superadmin impersonate tenant A lalu impersonate tenant B dari dalam sesi A → harus exit dulu).
  - Jika tenant yang di-impersonate berstatus `suspended`, superadmin tetap bisa masuk (untuk investigasi) tapi UI harus menampilkan warning status tenant.
  - Jika admin tenant target sudah dinonaktifkan/dihapus, impersonation gagal dengan pesan jelas, bukan error 500 atau masuk sebagai user kosong.

### 2.5 Akses Tenant lewat Slug **(hanya `multi_tenant`)**

Setiap tenant, **termasuk tenant demo milik superadmin**, diakses lewat URL yang memuat `slug`-nya. Default Aliria Tech adalah **berbasis path**, bukan subdomain, karena subdomain wildcard (DNS dan SSL) umumnya tidak tersedia atau merepotkan di shared hosting.

| Konteks | URL dasar (`{panel}`) | Catatan |
|---|---|---|
| Workspace tenant (termasuk demo) | `/t/{slug}/panel` | Contoh: `/t/acme/panel`, `/t/demo/panel` |
| Konteks Platform (superadmin lintas tenant) | `/platform` | Bukan tenant, tidak punya slug |
| Halaman donasi publik tenant (`donation`) | `/d/{slug}` | Publik, tanpa login (Section 3.4.B) |
| Project `single` | `/panel` | Tidak ada slug |

Semua rute panel tenant di dokumen ini (mis. `{panel}/guides`, Section 13.7) memakai awalan `{panel}` sesuai tabel di atas.

**Aturan slug**
- Format: huruf kecil `a-z`, angka, dan tanda hubung; 3–40 karakter; diawali huruf; tidak diakhiri atau mengandung dua tanda hubung berturut-turut. Dinormalkan di server (huruf besar diubah, spasi dan aksara non-ASCII ditransliterasi), bukan hanya di JS. Slug dibentuk otomatis dari nama saat tenant dibuat (lihat "Pembuatan slug" di bawah).
- **Unik secara global**, termasuk terhadap tenant yang sudah di-soft delete. Slug tenant yang dihapus tetap tercadangkan dan tidak bisa dipakai tenant lain (mencegah pengambilalihan URL lama). Dijaga oleh unique constraint, bukan hanya validasi.
- **Daftar slug tercadangkan** di `config/tenancy.php`: setidaknya `platform`, `panel`, `t`, `d`, `api`, `admin`, `login`, `logout`, `register`, `password`, `invitation`, `terms`, `privacy`, `sla`, `guides`, `settings`, `storage`, `build`, `fonts`, `en`, `id`, `www`, serta slug tenant demo. Daftar ini dites otomatis terhadap seluruh route yang terdaftar supaya rute baru tidak bentrok dengan slug.
- **Slug tenant demo** diambil dari `DEMO_TENANT_SLUG` (default `demo`), dibuat oleh seeder (Section 6), tidak bisa diklaim lewat registrasi, dan tidak bisa diubah dari UI (tenant demo dilindungi, Section 2.3).
- **Perubahan slug**: tenant admin tidak bisa mengubahnya sendiri (hanya tampil, baca-saja, di Profil Tenant). Superadmin dapat mengubahnya untuk tenant non-demo; slug lama dicatat di `tenant_slug_history` dan tetap dialihkan (redirect 301) ke slug baru, serta tercadangkan agar tidak dipakai tenant lain. Perubahan dicatat di audit log.

**Resolusi dan keamanan**
- Rute memakai route model binding `{tenant:slug}`. Middleware `ResolveTenant` menetapkan tenant aktif dari slug, lalu memeriksa bahwa **pengguna yang sedang dilayani** (`users.tenant_id`) memang anggota tenant itu.
- **Slug hanya untuk pemilihan rute, bukan sumber isolasi.** Isolasi data tetap dari `tenant_id` milik pengguna yang login (Section 2.1 dan 7); `tenant_id` tidak pernah dibaca dari URL atau input. Salah memeriksa slug tidak boleh membuka data tenant lain.
- Pengguna membuka slug tenant lain → **404** (bukan 403), dengan halaman yang didesain dan tautan "Kembali ke workspace Anda". Keberadaan tenant lain tidak dibocorkan.
- Slug tidak ada, salah ketik, atau tenant sudah dihapus → **404** yang sama. Huruf besar di URL dialihkan ke bentuk huruf kecil.
- Tenant `suspended`/`pending` → slug tetap dikenali, tetapi anggotanya melihat halaman status (Section 7), bukan 404.
- **Tenant demo diakses langsung** lewat `/t/{DEMO_TENANT_SLUG}/panel` oleh superadmin pemiliknya, karena `users.tenant_id` superadmin menunjuk ke tenant ini. Tidak ada impersonation dan tidak ada banner.
- **Tenant non-demo**: superadmin yang membuka `/t/{slug}/panel` secara langsung (tanpa sesi impersonation) → ditolak (404) dan diarahkan ke Konteks Platform. Satu-satunya jalan masuk adalah impersonation (Section 2.4), yang menjadikan admin tenant target sebagai pengguna efektif, sehingga pemeriksaan keanggotaan di atas terpenuhi secara sah dan tercatat.
- Saat impersonation, URL tetap `/t/{slug-target}/panel`. Mengganti slug di URL ke tenant lain ketika impersonation aktif → 404 (tidak ada nested atau lompat tenant); superadmin harus keluar dulu.
- Setelah login, pengguna dialihkan ke `/t/{slug}/panel` miliknya. Superadmin dialihkan ke `/platform`, dengan tautan cepat ke Workspace Demo.
- Slug tenant dikirim ke browser dan muncul di URL, sehingga **dianggap publik**. Karena slug berasal dari nama perusahaan atau nama admin, slug **tidak boleh dijadikan rahasia** dan tidak boleh dipakai sebagai pengaman akses; akses tetap dijaga oleh login dan pemeriksaan keanggotaan di atas.

**Pembuatan URL**
- `URL::defaults(['tenant' => $slugAktif])` diatur di `ResolveTenant`, sehingga `route('...')` di panel otomatis terisi.
- **Job, listener, email, dan notifikasi tidak punya tenant aktif.** Slug wajib diberikan eksplisit (`route('...', ['tenant' => $tenant])`), dan tautan di email (undangan, reset password) memuat slug yang benar. Tautan dibuat saat email dikirim, memakai slug saat itu (dan tetap berfungsi lewat redirect bila slug berubah).
- Audit log, kunci cache, dan relasi memakai `tenant_id`, bukan slug, karena slug dapat berubah.

**Pembuatan slug (otomatis saat tenant dibuat)**

Slug **tidak diketik pengguna**; sistem membentuknya dari nama saat tenant dibuat:

| Tipe tenant | Sumber slug | Contoh |
|---|---|---|
| `company` | **Nama perusahaan** | "CV Maju Jaya Abadi" → `cv-maju-jaya-abadi` |
| `personal` | **Nama admin** (pendaftar pertama) | "Budi Santoso" → `budi-santoso` |

Langkah pembentukan (satu service, dipakai juga oleh pembuatan tenant oleh superadmin):
1. Normalisasi: huruf kecil, transliterasi aksen ke ASCII ("Étienne" → `etienne`), simbol dan tanda baca diganti tanda hubung, tanda hubung berulang dan di ujung dipangkas. Dipotong maksimal 34 karakter agar masih ada ruang untuk akhiran.
2. Hasil kosong (nama hanya emoji atau aksara non-Latin) atau kurang dari 3 karakter → diberi dasar `tenant` (mis. `tenant`, lalu `tenant-2`), dan pengguna tetap dapat melanjutkan registrasi tanpa error.
3. Diawali angka → diberi awalan `t-` (aturan diawali huruf, mis. `7-eleven` → `t-7-eleven`).
4. Dicek terhadap daftar slug tercadangkan, slug yang sudah dipakai (termasuk tenant yang dihapus), dan `tenant_slug_history`. Jika bentrok, ditambah akhiran numerik berurutan: `budi-santoso`, `budi-santoso-2`, `budi-santoso-3`, dan seterusnya.
5. Pemilihan slug dan pembuatan tenant + admin terjadi dalam **satu transaksi**. Jika unique constraint tetap menolak karena pendaftar lain mengambil slug yang sama pada detik yang sama, transaksi diulang dengan akhiran berikutnya (maksimal 5 kali), lalu memakai akhiran acak 4 karakter. Pendaftar **tidak pernah mendapat error 500** dan tidak kehilangan data yang sudah diisi.

Tampilan dan komunikasi ke pengguna:
- Form registrasi menampilkan **pratinjau alamat** ("Alamat workspace Anda: domain.id/t/budi-santoso") yang diperbarui saat nama diketik. Pratinjau hanya perkiraan; slug final ditetapkan server saat kirim.
- Jika slug final berbeda dari pratinjau karena bentrok, layar sukses dan email selamat datang menyebut alamat final dengan jelas ("Nama sudah dipakai, alamat Anda menjadi .../budi-santoso-2"), bukan diam-diam.
- Slug **tidak berubah** ketika nama perusahaan atau nama admin diganti kemudian (URL yang sudah dibagikan tidak boleh rusak). Hanya superadmin yang dapat mengubahnya (aturan di atas).
- Pada tenant yang dibuat oleh superadmin, slug dibentuk dengan cara yang sama dari nama yang diisi superadmin (nama perusahaan, atau nama calon admin untuk `personal`). Superadmin dapat menyesuaikannya sebelum menyimpan, dan tetap divalidasi serta dijaga unik di server.
- **Nama pribadi muncul di URL pada tenant `personal`.** Form registrasi tenant `personal` memberi tahu hal ini dengan jelas sebelum dikirim, dan pengguna dapat memakai nama panggilan alih-alih nama lengkap.

**Alternatif subdomain.** Jika hosting mendukung wildcard DNS dan SSL (pada VPS: sertifikat wildcard lewat DNS-01), project boleh memakai `{slug}.domain` sebagai pengganti `/t/{slug}`. Ini keputusan level project yang dicatat di Section 15. Aturan slug, daftar tercadangkan (ditambah `www`, `mail`, `ftp`, dan sejenisnya), resolusi, dan keamanan di atas tetap berlaku. Cookie sesi tidak boleh dibagi lintas subdomain tenant.

---

## 3. [CORE FRAMEWORK] Settings Module (Wajib Ada di Semua Project)

Setiap project wajib punya modul **Settings** minimal dua level. Pada `multi_tenant`: **Superadmin (platform-wide)** dan **Tenant (per-tenant)**. Pada `single`: **Superadmin (aplikasi-wide)** dan **Pengaturan Akun** tiap pengguna (lihat akhir Section 3.2). Daftar di bawah ini adalah *baseline minimal* — boleh ditambah sesuai kebutuhan project, tidak boleh dikurangi tanpa alasan eksplisit yang dicatat di [PROJECT-SPECIFIC].

### 3.1 Settings Minimal untuk Superadmin (Platform-wide)

| Kategori | Item Minimal | Catatan |
|---|---|---|
| **Branding Platform** | Nama platform, logo, favicon, warna tema default | Dipakai di landing page & email template default |
| **Integrasi LLM** | Lihat detail di 3.3 | Wajib ada sebagai kapabilitas standar platform |
| **Kebijakan Tenant** *(hanya `multi_tenant`)* | Boleh self-register tenant baru? Butuh approval manual atau auto-active? Limit jumlah tenant (jika ada tier) | Menentukan alur onboarding. Pada `single` tidak ada baris ini, karena tidak ada registrasi mandiri |
| **Manajemen Tenant** *(hanya `multi_tenant`)* | List semua tenant + filter status (`active`/`suspended`/`pending`/`demo`), aksi suspend/aktifkan/hapus, tombol **Impersonate**, ubah slug (non-demo, dengan riwayat redirect, Section 2.5) | Tenant demo milik superadmin **tidak** muncul sebagai tenant "biasa" dan **tidak punya tombol Impersonate** — diakses langsung lewat Workspace Demo (Section 2.3). Tombol Impersonate hanya muncul untuk tenant non-demo |
| **Manajemen User** *(hanya `single`)* | Buat/undang user, ubah role, nonaktifkan, kirim ulang undangan, reset password | Satu-satunya jalur menambah user pada `single`. Superadmin terakhir tidak bisa dihapus/dinonaktifkan/di-demote (Section 7). Pada `multi_tenant`, user dikelola admin tenant (Section 3.2), bukan di sini |
| **Panduan & Bantuan** | Toggle tombol panduan mengambang (default aktif), tampilan versi aplikasi dan `SUPPORT_EMAIL` | Lihat Section 13. Versi dan kontak dibaca dari `.env` (Section 12.2), bukan diketik di UI |
| **Bahasa** | Bahasa default platform (`id`/`en`) untuk pengunjung baru dan pengguna yang belum memilih | Urutan penentuan bahasa di Section 14.2. Hanya dua bahasa tersedia |
| **Zona Waktu** | Zona tampil default platform (nilai awal dari `DEFAULT_DISPLAY_TIMEZONE`) | Penyimpanan tetap UTC. Pengguna boleh memilih zonanya sendiri (Section 14.9) |
| **Email/Notifikasi Sistem** | Konfigurasi SMTP/mail driver, template email transaksional (welcome, invite, reset password) | Shared hosting biasanya pakai SMTP cPanel atau layanan eksternal (mis. Mailgun/SES) — buat jadi configurable, jangan hardcode |
| **Keamanan Platform** | Kebijakan password minimum, durasi session/timeout, wajib verifikasi email on/off | Berlaku default untuk semua tenant kecuali di-override |
| **Audit Log Viewer** | Halaman untuk superadmin melihat activity log lintas tenant (termasuk aksi impersonation) | Lihat Section 2.4 & 7 |
| **Maintenance Mode** | Toggle maintenance mode platform (dengan whitelist IP/superadmin tetap bisa akses) | Berguna saat deploy di shared hosting tanpa zero-downtime deployment |
| **Billing/Monetisasi** | Jika project bermodel `subscription`: kelola daftar paket/plan. Jika bermodel `donation`: kelola pengaturan donasi global (payment gateway, mata uang default). Jika bermodel `free`: **modul ini tidak dibangun** | Mekanisme (`subscription` / `donation` / `free`) ditentukan satu kali di level project saat setup awal — lihat Section 3.4. Superadmin tidak memilih ulang per tenant, karena ini keputusan arsitektur project |
| **Backup Reminder** | Bukan fitur in-app (shared hosting jarang kasih akses cron backup leluasa) — minimal catat di dokumentasi deployment cara backup manual via cPanel | Jangan diasumsikan ada backup otomatis kecuali dicek dulu ke paket hosting |

### 3.2 Settings Minimal untuk Tenant (Admin Tenant) **(hanya `multi_tenant`)**

| Kategori | Item Minimal | Catatan |
|---|---|---|
| **Profil Tenant** | Nama tenant, tipe (`personal`/`company`), logo tenant, info kontak, zona waktu tenant (batas hari laporan, Section 14.9), slug (hanya tampil, tidak dapat diubah sendiri; Section 2.5) | Field conditional sesuai tipe (lihat Section 5) |
| **Manajemen User Internal** | Invite user baru, ubah role user dalam tenant, nonaktifkan/hapus user, **tidak bisa hapus admin terakhir** | Lihat edge case Section 7 |
| **Integrasi LLM (jika diizinkan override)** | Tenant boleh pakai API key/endpoint sendiri, atau ikut default platform | Toggle "gunakan pengaturan platform" vs "custom" |
| **Preferensi Notifikasi** | Bahasa tampilan dan bahasa email (`users.locale`), zona waktu pengguna (`users.timezone`), email notifikasi on/off per jenis event (invite user, laporan mingguan, dll), dan tampil/sembunyikan tombol panduan mengambang | Minimal ada, detail event menyesuaikan fitur project |
| **Keamanan Akun** | Ganti password, (opsional) 2FA, daftar sesi aktif/device login | 2FA opsional tapi strukturnya baik disiapkan dari awal (kolom `two_factor_secret` dsb mengikuti standar Laravel Fortify/Breeze) |
| **Data & Privasi** | Minimal: tombol export data tenant (CSV/JSON) — penting untuk kepercayaan user SaaS dan kepatuhan privasi | Hapus akun/tenant = soft delete dulu (lihat Section 7) |
| **Billing/Monetisasi Tenant** | Mengikuti mekanisme yang sudah ditentukan di level project: `subscription` → tenant lihat/pilih plan, invoice, metode pembayaran; `donation` → tenant atur nominal sugestif, target, tombol donasi publik; `free` → section ini tidak ada di halaman settings tenant | Tenant **tidak** bisa ganti mekanisme sendiri — lihat Section 3.4 |

**Pengaturan Akun untuk project `single` (pengganti 3.2):** tiap pengguna punya halaman pengaturan akun dengan minimal: profil (nama, foto via Spatie Media), keamanan akun (ganti password, 2FA opsional, sesi aktif), preferensi notifikasi dan tombol panduan, dan export data pribadi. Pengguna tidak mengelola user lain; itu hanya dilakukan superadmin (Section 3.1). Tidak ada profil tenant, manajemen user internal per tenant, maupun override LLM per tenant — LLM hanya diatur di settings global superadmin.

### 3.3 Integrasi LLM (Detail — Wajib Ada di Setiap Project)
- Tabel `llm_settings` atau `integration_settings` dengan field:
  - `provider` (`openai`, `anthropic`, `local` / self-hosted, custom endpoint, dll — dibuat extensible, bukan hardcoded enum tertutup)
  - `mode`: `cloud` (pakai API key ke provider cloud) atau `local` (endpoint self-hosted, mis. Ollama/LM Studio/vLLM di server sendiri)
  - `api_key` (**wajib dienkripsi** — gunakan Laravel encrypted cast, jangan simpan plaintext)
  - `base_url` (untuk mode local / custom endpoint)
  - `model_name` (default model yang dipakai)
  - `is_active`
- Setting ini bisa diset di level **global** (default platform) dan/atau **per-tenant** (tenant bisa pakai API key sendiri) — tentukan di awal project mana yang berlaku, tapi strukturnya harus siap untuk dua-duanya.
- Edge case wajib dihandle:
  - API key kosong/invalid → fitur AI di-nonaktifkan dengan pesan jelas, bukan error 500.
  - Mode `local` dipilih tapi `base_url` tidak reachable → fallback graceful + log, jangan bikin request hang lama (set timeout eksplisit).
  - `APP_KEY` berubah atau hilang (mis. saat pindah server) → API key terenkripsi tidak bisa didekripsi. Aplikasi memperlakukannya sebagai "belum dikonfigurasi" dan meminta key diisi ulang, bukan error 500 (Section 10.3).
  - Jangan pernah tampilkan API key penuh di UI setelah tersimpan (mask, tampilkan beberapa karakter terakhir saja, tombol "ganti key").
  - Sediakan tombol "Test Connection" di UI settings supaya admin tahu integrasi valid sebelum dipakai di fitur produksi, tanpa harus trial-error di fitur utama.

### 3.4 Mekanisme Monetisasi: Subscription, Donasi, atau Internal/Gratis (Keputusan Level Project, Diterapkan Seragam)

**Konsep dasar:** mekanisme monetisasi **ditentukan satu kali di level project** saat setup awal — bukan pilihan yang bisa diganti-ganti tenant sendiri, dan bukan lebih dari satu model aktif bersamaan. Tiap project memilih salah satu dari **tiga** model berikut, lalu model itu berlaku **seragam untuk seluruh tenant** di project tersebut (per tenant tetap punya data/status masing-masing sesuai model yang dipakai, tapi mekanismenya sama satu project):

- **Model A — `subscription`**: setiap tenant berlangganan paket/plan (bulanan/tahunan) ke platform. Cocok untuk project SaaS komersial standar.
- **Model B — `donation`**: setiap tenant punya halaman/pengaturan donasi sendiri untuk menggalang dana dari publik/anggotanya. Cocok untuk project berbasis komunitas/nonprofit.
- **Model C — `free`**: project kebutuhan internal, tidak ada mekanisme berbayar sama sekali. Semua tenant otomatis `is_billing_exempt = true`, tidak ada plan, invoice, maupun halaman donasi. Cocok untuk tool internal organisasi/perusahaan sendiri yang tidak dijual ke pihak luar.

Keputusan ini wajib diisi di **Section 15 [PROJECT-SPECIFIC]** sebelum development dimulai (`monetization_model: subscription` / `donation` / `free`), karena memengaruhi skema database, halaman settings, dan alur onboarding tenant sejak awal. Modul billing (Section 3.1/3.2 baris "Billing/Monetisasi") **tidak perlu dibangun sama sekali** kalau project memilih `free` — cukup dihapus dari scope, bukan dibangun lalu disembunyikan.

**Subjek monetisasi mengikuti `project_type`:**
- `multi_tenant`: subjeknya **tenant** — seperti yang ditulis di 3.4.A/3.4.B (`tenant_id` di tabel plan/subscription/donasi).
- `single`: tidak ada tenant, jadi `subscription` berlaku per **akun pengguna** (ganti `tenant_id` dengan `user_id` di `tenant_subscriptions` → `user_subscriptions`, `invoices`), dan `donation` berupa **satu halaman donasi untuk seluruh aplikasi** (satu baris `donation_settings`, tanpa FK tenant). Karena user pada `single` dibuat superadmin, plan `subscription` ditetapkan superadmin saat membuat akun (atau diubah kemudian), dan pembayarannya dilakukan pengguna setelah login. Ini adalah asumsi default; kalau project `single` punya subjek lain (mis. per organisasi atau per grup), catat di Section 15.

#### 3.4.A Jika Project Memilih Model `subscription`

**Desain data:**
- `plans` (`name`, `price`, `billing_cycle` — bulanan/tahunan, `features`/limit per plan).
- `tenant_subscriptions` (`tenant_id`, `plan_id`, `status`: `trialing` / `active` / `past_due` / `canceled`, `current_period_end`).
- `invoices` (riwayat tagihan & status pembayaran per tenant).
- Superadmin mengelola master daftar `plans`; tenant hanya memilih dari daftar yang tersedia.

**Positive case**
- Tenant baru mendaftar → otomatis masuk `trialing` (jika project pakai trial) atau langsung pilih plan saat onboarding.
- Pembayaran berhasil → `status = active`, `current_period_end` terupdate, invoice tercatat `paid`.

**Negative case**
- Pembayaran gagal di gateway → invoice `failed`, tenant tetap di status sebelumnya (tidak naik ke `active`), notifikasi dikirim ke admin tenant.
- Tenant mencoba akses fitur di luar limit plan-nya → ditolak di level backend (bukan cuma disembunyikan di UI), dengan pesan jelas arah upgrade plan.

**Edge case**
- Subscription jatuh tempo tanpa pembayaran (`past_due`) → beri masa tenggang/grace period (mis. 3–7 hari, nilai dikonfigurasi) dengan notifikasi email sebelum downgrade/suspend — jangan langsung suspend di hari H.
- Tenant upgrade/downgrade plan di tengah periode aktif → tentukan kebijakan proration di [PROJECT-SPECIFIC] (prorata otomatis, atau berlaku di periode berikutnya saja) — jangan dibiarkan ambigu di kode.
- Tenant cancel lalu subscribe ulang → riwayat invoice lama tetap tersimpan (tidak dihapus), status lama diarsipkan.
- Plan yang sedang dipakai tenant dihapus/di-nonaktifkan superadmin → tenant eksisting tetap jalan dengan plan lama ("grandfathered") sampai masa aktif habis, tidak tiba-tiba error karena referensi plan hilang.

#### 3.4.B Jika Project Memilih Model `donation`

**Desain data:**
- `donation_settings` per tenant (`suggested_amounts` — array nominal, `min_amount`, `is_recurring_allowed`, `currency`, `goal_amount` nullable, `goal_label` nullable, `show_progress_publicly` boolean).
- `donations` (`tenant_id`, `donor_name` nullable untuk donasi anonim, `amount`, `is_recurring`, `status`: `pending` / `completed` / `failed` / `refunded`, `payment_reference`).
- Halaman donasi publik per tenant di `/d/{slug}` (toggle on/off; saat nonaktif atau tenant `suspended`, URL menampilkan halaman "tidak tersedia", bukan 500), menampilkan progress bar jika `show_progress_publicly = true`.

**Positive case**
- Donatur memilih nominal sugestif atau isi manual (≥ `min_amount`) → redirect ke payment gateway → status `completed` setelah terkonfirmasi, progress bar tenant terupdate.
- Tenant membuat target donasi baru per periode (mis. target bulanan) → riwayat target sebelumnya tetap tersimpan sebagai arsip.

**Negative case**
- Pembayaran donasi gagal/dibatalkan di gateway → status `failed`, tidak masuk hitungan progress bar, donatur bisa coba lagi.
- Nominal donasi di bawah `min_amount` atau nol/negatif → ditolak di validasi **backend**, bukan hanya di frontend.

**Edge case**
- Status `pending` dari gateway (belum dikonfirmasi) → **tidak** dihitung sebagai donasi sukses di progress bar sampai dikonfirmasi `completed` (hindari race condition, pakai webhook atau polling status, bukan asumsi optimis).
- Tenant tidak mencapai target donasi → **tidak** otomatis menyebabkan tenant disuspend atau fitur dibatasi; donasi bersifat suportif, bukan syarat akses, kecuali [PROJECT-SPECIFIC] secara eksplisit mendefinisikan lain.
- Refund donasi → status diubah jadi `refunded`, baris data **tidak dihapus** (jaga jejak audit & laporan keuangan), dan progress bar dikurangi sesuai.
- Donasi recurring (jika `is_recurring_allowed`) gagal ditagih ulang → donatur dinotifikasi, status donasi recurring tersebut jadi `failed` tanpa mempengaruhi donasi lain yang sudah `completed`.
- Tenant menonaktifkan halaman donasi publik saat masih ada donasi berjalan → riwayat donasi lama tetap bisa dilihat admin tenant walau halaman publiknya sudah tidak tampil.

#### 3.4.C Jika Project Memilih Model `free` (Internal, Tanpa Monetisasi)

**Desain data:**
- Tidak ada tabel `plans`, `tenant_subscriptions`, `invoices`, `donation_settings`, maupun `donations`. Tidak perlu integrasi payment gateway sama sekali.
- Semua tenant dianggap `is_billing_exempt = true` secara default (bukan dicek satu-satu).
- Jika project butuh batasan pemakaian (mis. kuota tenant/user, limit storage) untuk alasan operasional internal (bukan monetisasi), gunakan tabel `usage_limits`/`quotas` terpisah yang **tidak terkait status pembayaran** — karena memang tidak ada pembayaran.

**Positive case**
- Tenant baru dibuat → langsung aktif penuh tanpa alur pilih plan/trial/donasi apa pun, onboarding jadi lebih singkat.
- Superadmin menambah tenant baru untuk divisi/tim internal lain → tidak ada langkah billing yang menghambat.

**Negative case**
- Tidak relevan dari sisi pembayaran (tidak ada kegagalan transaksi) — fokus negative case bergeser ke kontrol akses biasa (role/permission), bukan status billing.

**Edge case**
- Jangan sampai ada sisa-sisa UI billing (halaman "Upgrade Plan", "Donasi", tombol pembayaran) yang ketinggalan ter-generate dari boilerplate — kalau project `free`, modul ini harus benar-benar absen, bukan ada tapi tidak berfungsi (ini termasuk pelanggaran Section 9 Anti AI-Slop: fitur kosong yang dibiarkan).
- Jika suatu saat project `free` ini ingin dimonetisasi (berubah jadi `subscription`/`donation`), perlakukan sebagai pengembangan modul baru dari nol, bukan "mengaktifkan kembali" sesuatu yang memang sejak awal tidak dibangun.

#### 3.4.D Hal yang Berlaku untuk Semua Model
- Khusus model `subscription`/`donation`: payment gateway disiapkan lewat integrasi generik (interface `PaymentGatewayInterface`) supaya provider bisa diganti (mis. Midtrans/Xendit untuk lokal, atau fallback manual transfer + konfirmasi manual admin — opsi ramah shared-hosting tanpa webhook kompleks). Jangan hardcode ke satu provider.
- Khusus model `subscription`/`donation`: kredensial payment gateway (API key/secret) **wajib dienkripsi**, sama seperti aturan API key LLM di Section 3.3, dan tidak pernah ditampilkan penuh di UI setelah tersimpan.
- Pada `multi_tenant`, tenant demo milik superadmin (Section 2.3) selalu dikecualikan dari mekanisme monetisasi apa pun (`is_billing_exempt = true`), terlepas dari model mana yang dipilih project — termasuk pada project `free` di mana ini berlaku untuk semua tenant. Pada `single`, akun superadmin dikecualikan dari tagihan `subscription` dengan cara yang sama.
- Mengganti model monetisasi project (`subscription` / `donation` / `free`) **setelah project live** adalah perubahan arsitektur besar (migrasi skema + migrasi data historis, atau membangun modul baru dari nol untuk kasus `free` → berbayar), bukan toggle setting biasa — kalau benar-benar dibutuhkan, dokumentasikan sebagai perubahan versi besar, bukan diam-diam diubah di tengah jalan.

---

## 4. [CORE FRAMEWORK] Landing Page

Setiap project **wajib** punya landing page publik yang profesional dan responsif (meta tag, OG image, semantic HTML untuk SEO). **Struktur section-nya mengikuti `monetization_model` yang dipilih di Section 3.4/15** — bukan satu struktur kaku untuk semua project, karena tujuan landing page beda antara project yang menjual sesuatu dan project yang murni informasional. **Style visual landing page punya aturan sendiri, terpisah dari admin panel** — lihat Section 11.

### 4.1 Section Baku (Selalu Ada, Berlaku untuk Semua `monetization_model`)
1. Hero (value proposition + CTA utama — "Daftar/Coba Gratis" untuk `subscription`, "Dukung Kami"/"Donasi" untuk `donation`, atau "Pelajari Lebih Lanjut"/"Hubungi Kami" untuk `free`)
2. Fitur unggulan / layanan utama (grid/list, ikon)
3. Cara kerja / How it works (khususnya kalau ada fitur AI, jelaskan alurnya)
4. FAQ
5. CTA akhir + Footer default (Section 12): kredit Aliria Tech, versi dari `.env`, dan tautan Syarat & Ketentuan, Kebijakan Privasi, serta SLA — wajib ada di semua project, karena platform tetap menyimpan data user meski tidak monetized

### 4.2 Section Tambahan Jika `monetization_model: subscription`
- **Pricing** — wajib ada, menampilkan daftar plan & harga (boleh placeholder "Hubungi kami untuk harga custom" di awal, tapi struktur section harga tetap harus ada, bukan dihilangkan).
- Testimoni/Social proof — **hanya tampil jika ada testimoni nyata**; jika belum ada, section dihilangkan, bukan diisi kutipan rekaan (Section 9.1 dan 11.5).

### 4.3 Section Tambahan Jika `monetization_model: donation`
- **Dukungan/Donasi** — section yang menampilkan cara berdonasi, nominal sugestif, dan (jika diaktifkan di Section 3.4.B) progress bar target donasi. Ini menggantikan posisi section Pricing, bukan ditambah di luar itu.
- Kisah dampak (siapa yang terbantu dari donasi) sebagai pengganti "testimoni pelanggan" — hanya yang nyata dan berizin; jika belum ada, dihilangkan.

### 4.4 Jika `monetization_model: free` (Project Internal)
- **Tidak ada section Pricing maupun Donasi sama sekali** — menampilkannya adalah kesalahan (lihat Section 9 Anti AI-Slop: elemen UI tanpa fungsi nyata).
- Landing page berfungsi murni sebagai **profil/informasi** untuk pengunjung: siapa pemilik/organisasi di balik aplikasi ini, apa tujuan aplikasi ini dibuat, fitur/layanan yang tersedia, dan cara menghubungi/mengakses (mis. "Hubungi admin untuk akses akun" alih-alih "Daftar Sekarang").
- CTA diarahkan ke hal yang relevan untuk konteks internal (mis. "Login" untuk user yang sudah terdaftar, "Hubungi Admin" untuk minta akses baru) — bukan CTA konversi penjualan.

### 4.5 Berlaku untuk Semua Model
- **Tidak boleh pakai tampilan default Breeze** — landing page dan seluruh auth page (login/register/forgot password) harus didesain ulang sesuai brand, bukan template bawaan.
- Warna/branding default mengacu ke logo Aliria Tech (navy & maroon) kecuali project sudah punya brand guideline sendiri di bagian [PROJECT-SPECIFIC].
- Layout, komponen, dan file CSS landing page **terpisah** dari admin panel (Section 11.7) — landing page tidak boleh memuat JS/CSS panel.
- Pada `project_type: single`, struktur section tetap sama, tetapi **tidak ada registrasi mandiri** (user dibuat superadmin). CTA berupa "Masuk" dan "Hubungi Kami"/"Minta Akses"/"Hubungi Admin" (sesuai `monetization_model`, lihat tabel kombinasi di Section 0.1), bukan "Daftar".
- Pada `multi_tenant`, CTA "Daftar" mengarah ke registrasi tenant; orang pertama yang menyelesaikannya menjadi admin tenant tersebut (Section 2.2). Jika registrasi tenant ditutup oleh superadmin, CTA berganti menjadi "Hubungi Kami".

---

## 5. [CORE FRAMEWORK] Tenant Type: Personal vs Company **(hanya `multi_tenant`)**

- `personal`: pemilik tenant adalah individu. Field tambahan opsional: NIK/no identitas (jika relevan ke bisnis), tanpa struktur organisasi berjenjang.
- `company`: pemilik tenant adalah entitas perusahaan. Field tambahan: nama perusahaan, NPWP/legal number (jika relevan), alamat, dan boleh ada struktur departemen/jabatan jika fitur project membutuhkan.
- Slug tenant dibentuk **otomatis** dari nama perusahaan (`company`) atau nama admin (`personal`), bukan field input, dan bentrok ditangani dengan akhiran berurutan (Section 2.5).
- Form registrasi/onboarding tenant harus **dinamis** menyesuaikan tipe yang dipilih (conditional fields), bukan satu form kaku untuk keduanya.
- Validasi harus beda sesuai tipe (mis. company wajib isi nama perusahaan, personal tidak).

---

## 6. [CORE FRAMEWORK] Alur Seeder Baku

Urutan wajib di `DatabaseSeeder`:
1. `RolesAndPermissionsSeeder` — buat semua role & permission dasar (`superadmin`, `admin` jika dipakai, + role lain sesuai project).
2. `SuperadminSeeder` — buat user superadmin pertama (dari `.env` atau kredensial default yang **wajib diganti saat production**) + assign role `superadmin`.
   - **`multi_tenant`:** lanjutkan dengan membuat tenant demo (`status = demo`, `is_billing_exempt = true`), isi `tenants.owner_user_id` dengan superadmin, lalu set `users.tenant_id` superadmin ke tenant demo tersebut. Slug tenant demo berasal dari `DEMO_TENANT_SLUG` (default `demo`, Section 2.5) dan menjadi kunci `firstOrCreate`. Urutan ini (user → tenant → tautkan balik) menghindari ketergantungan melingkar antara dua foreign key; jalankan dalam satu transaksi supaya tidak tertinggal superadmin tanpa tenant.
   - **`single`:** selesai di sini, tidak ada tenant demo.
3. `DemoTenantContentSeeder` (opsional per project, hanya `multi_tenant`) — isi data contoh di tenant demo supaya landing page/demo login punya data untuk ditunjukkan ke calon klien. Data harus realistis sesuai domain bisnis (Section 9.1).
4. Seeder lain sesuai modul project ([PROJECT-SPECIFIC]).

**Seeder wajib idempoten:** menjalankan `db:seed` dua kali (atau saat re-deploy) tidak boleh membuat superadmin ganda, tenant demo ganda, atau mereset password superadmin yang sudah diganti. Gunakan `firstOrCreate`/`updateOrCreate` dengan kunci unik (email superadmin, slug tenant demo), dan jangan menimpa password jika user sudah ada.

Catatan keamanan: password default superadmin di seeder **tidak boleh** sama persis di semua environment produksi — gunakan `.env` variable (`SUPERADMIN_EMAIL`, `SUPERADMIN_PASSWORD`) dan paksa ganti password di login pertama kali (`must_change_password` flag) sebagai best practice.

---

## 7. [CORE FRAMEWORK] Error, Edge Case, & Security Checklist

Wajib dihandle di semua project (checklist, centang ulang tiap generate project baru). Butir yang menyebut tenant, demo, atau impersonation hanya berlaku untuk `multi_tenant`; untuk `single`, padanannya adalah user/akun.

**Positive case**
- Registrasi tenant baru (`multi_tenant`) → admin pertama otomatis dibuat & login otomatis / verifikasi email dulu (tentukan per project, tapi default: verifikasi email aktif). Pada `single`: tidak ada registrasi mandiri; superadmin membuat/mengundang user, lalu user menetapkan password sendiri dan menyetujui syarat pada login pertama (Section 12.4).
- Admin tenant invite user baru → user menerima email invite dengan token, bukan password default yang dikirim plaintext di email.
- Superadmin membuka Workspace Demo miliknya → masuk langsung tanpa banner impersonation, dengan data demo tenant itu saja yang tampil.
- Superadmin impersonate tenant non-demo → banner tampil, aksi tercatat dengan `performed_via_impersonation`, dan tombol "Kembali ke Superadmin" mengembalikan ke konteks Platform.

**Negative case**
- Superadmin mencoba impersonate tenant demo, user superadmin lain, atau dirinya sendiri (lewat manipulasi URL/request, bukan tombol) → ditolak di backend dengan pesan jelas, tanpa memulai sesi impersonation.
- Tenant `suspended`/`pending` → semua user di tenant tersebut tidak bisa login normal (redirect ke halaman status, bukan dashboard kosong/error).
- Tenant dihapus (soft delete) → data user & data bisnis ikut ter-scope soft delete, tidak langsung hard delete (jaga jejak audit & billing).
- Login gagal berkali-kali → rate limiting bawaan Laravel (`throttle`) wajib aktif.
- Aksi destruktif (hapus, suspend, cabut akses, reset) dikirim tanpa konfirmasi, misalnya lewat request manual atau JS gagal dimuat → ditolak di server oleh `RequireConfirmation` (Section 11.6.A); dialog di browser hanya lapisan kenyamanan, bukan satu-satunya pengaman.
- Waktu dibaca dan ditulis tanpa konversi zona (mis. input jam pengguna WITA disimpan apa adanya, atau batas hari dihitung di zona server) → jadwal, laporan harian, dan kedaluwarsa bergeser. Penyimpanan wajib UTC dan konversi hanya di helper (Section 14.9).
- Validasi gagal → pesan tampil di bawah field yang salah dan input lama dipertahankan (kecuali password). Tidak ada `alert()`, toast, atau banner pengganti (Section 11.6.B).

**Edge case**
- User dengan email yang sama **tidak boleh** dipakai lintas tenant jika sistem pakai 1 tabel `users` global (gunakan unique constraint per `email` global, atau per `tenant_id + email` jika desain memang mengizinkan 1 email dipakai di tenant berbeda — putuskan sejak awal project dan dokumentasikan di [PROJECT-SPECIFIC]).
- Admin tenant terakhir tidak boleh dihapus/didemote tanpa menunjuk admin pengganti dulu (tenant tidak boleh "headless").
- **Superadmin terakhir** tidak boleh dihapus, dinonaktifkan, atau di-demote (di kedua tipe project); aksi ditolak di backend dengan pesan jelas, karena tanpa superadmin tidak ada yang bisa mengelola platform.
- Dua orang mendaftarkan tenant dengan nama yang sama pada saat bersamaan → keduanya berhasil sebagai **tenant terpisah**, masing-masing menjadi admin tenantnya. Slug yang bentrok diselesaikan otomatis dalam satu transaksi tenant+admin dengan akhiran berurutan, dijaga unique constraint (Section 2.5), jadi tidak ada error 500 atau tenant setengah jadi. Orang yang ingin bergabung ke tenant yang sudah ada hanya bisa lewat undangan admin tenant itu.
- Undangan user kedaluwarsa, sudah dipakai, atau ditujukan ke email yang sudah terdaftar → ditolak dengan pesan spesifik, dan admin (atau superadmin pada `single`) bisa mengirim ulang undangan baru; token lama otomatis tidak berlaku.
- User yang akun/tenant-nya `suspended` tetap bisa membuka halaman legal (Section 12) dan logout.
- Upload media (Spatie Media Library) di shared hosting: validasi ukuran file ketat (shared hosting biasanya limit `upload_max_filesize`/`post_max_size` kecil di `php.ini` dan sulit diubah) — tampilkan pesan error yang jelas, jangan biarkan user dapat error 500 generik.
- Storage symlink (`php artisan storage:link`) sering gagal di shared hosting karena permission — sediakan fallback instruksi manual di deployment checklist.
- Job queue menumpuk karena cron tidak jalan (shared hosting kadang cron minimal interval 5 menit, bukan 1 menit) → desain job agar tidak time-sensitive ketat, atau pakai `sync` driver untuk job kritis-cepat.
- Mass assignment & tenant isolation: pastikan setiap `Request`/`FormRequest` tidak membiarkan `tenant_id` dikirim dari client (selalu di-set dari context auth, bukan input user) — ini mencegah user "pindah tenant" via manipulasi request.
- Pengguna membuka `/t/{slug}/panel` milik tenant lain, atau slug yang tidak ada → 404 yang sama (tanpa membocorkan keberadaan tenant); superadmin membuka slug tenant non-demo tanpa impersonation → ditolak dan diarahkan ke Platform (Section 2.5).
- Dua tenant memiliki nama perusahaan atau nama admin yang sama (mis. dua "Budi Santoso") → keduanya berhasil mendaftar; yang kedua mendapat `budi-santoso-2` dan diberi tahu alamat finalnya, bukan error (Section 2.5). Nama yang menghasilkan slug kosong atau terlalu pendek tetap dapat mendaftar dengan dasar `tenant`.
- Slug diubah superadmin → URL lama dialihkan 301 dan slug lama tetap tercadangkan; slug tenant yang dihapus tidak bisa dipakai tenant baru.
- Tenant demo dicoba di-suspend/dihapus/diubah tipenya lewat UI atau request manual → ditolak (tenant demo dilindungi, Section 2.3).
- Superadmin berada di Konteks Platform lalu membuka halaman yang butuh tenant scope → arahkan ke pemilihan konteks (Workspace Demo atau impersonate tenant), jangan menampilkan data kosong atau data campuran lintas tenant.
- Email dan slug bernilai sama tetapi beda huruf (`Budi@x.id` vs `budi@x.id`) → dianggap duplikat di semua mesin database. Aplikasi menormalkan ke huruf kecil sebelum disimpan dan memeriksa keunikan, tidak mengandalkan kolasi database (MySQL tidak peka huruf besar-kecil, PostgreSQL peka; Section 10.5).
- Seeder dijalankan ulang di environment yang sudah berisi data → tidak ada duplikasi superadmin/tenant demo dan password yang sudah diganti tidak tertimpa (Section 6).
- Project `single` yang secara tidak sengaja menyisakan referensi `tenant_id`, `BelongsToTenant`, atau menu "Tenant" dari boilerplate → dianggap bug (fitur kosong, lihat Section 9.3), bukan "dibiarkan saja".

---

## 8. [CORE FRAMEWORK] Konvensi Kode & Struktur

- Penamaan tabel: snake_case jamak (`tenants`, `tenant_users` kalau butuh pivot).
- Penamaan class: PascalCase sesuai standar Laravel (`TenantPolicy`, `TenantObserver`).
- Setiap model tenant-scoped pakai trait `BelongsToTenant` (global scope otomatis + auto-fill `tenant_id` saat create) — **hanya `multi_tenant`**; project `single` tidak memakai trait ini sama sekali.
- Struktur view, layout, komponen, dan file CSS/JS dipisah per permukaan UI (landing, auth, panel) sesuai Section 11.7. Nilai desain hanya dari `tokens.css` (Section 11.2).
- Nilai yang berubah per deployment (versi, kontak, data legal, angka SLA) hanya dibaca lewat `config/` dan helper (`app_version()`, `config('legal.*')`), tidak ditulis langsung di view dan tidak memanggil `env()` di luar file config (Section 12.2).
- Isi panduan pengguna dikelola di `config/guides.php` dan `resources/guides/` (Section 13.4); setiap fitur baru menambah topiknya sendiri.
- Tenant dikenali dari slug di URL hanya untuk routing (`ResolveTenant`); `tenant_id` selalu dari pengguna yang login. Job/email membuat URL dengan slug eksplisit (Section 2.5).
- Waktu disimpan dalam UTC dan diformat hanya lewat helper zona waktu; tidak ada `Carbon::now('Asia/Jakarta')`, penambahan jam manual, atau format tanggal manual di view (Section 14.9).
- Dialog (konfirmasi, prompt, toast) hanya lewat `lib/dialog.js` dan komponen `<x-ui.confirm-form>`; error field hanya lewat `<x-ui.field>` (Section 11.6.A–B).
- Semua teks tampilan lewat `__()` di PHP/Blade dan `t()` di JS dengan kunci terstruktur di `lang/{id,en}` (Section 14). Tidak ada teks tampilan yang ditulis langsung di view, controller, atau JS. Kunci baru wajib ada di kedua bahasa.
- Query dan migrasi memakai Eloquent dan Schema Builder. `DB::raw`/`whereRaw` yang khusus satu mesin dihindari; bila tak terhindarkan, dibungkus satu helper yang memilih sintaks sesuai driver (Section 10.5). Pencarian teks tidak peka huruf besar-kecil juga lewat satu helper, bukan `LIKE` mentah.
- Tes dijalankan pada **mesin database yang sama dengan produksi**, bukan SQLite in-memory bila produksi MySQL/PostgreSQL, karena kolasi, tipe, dan perilaku transaksi berbeda.
- Nama file dan class memakai huruf besar-kecil yang **persis sama** dengan referensinya (view, komponen Blade, class, `use`). Windows dan macOS tidak membedakan huruf besar-kecil, tetapi server Linux (shared hosting dan VPS) membedakannya, sehingga kesalahan baru muncul setelah deploy (Section 10.4).
- `.gitattributes` memuat `* text=auto eol=lf` agar skrip shell dan berkas lain tidak rusak oleh akhiran baris Windows.
- `README.md` selalu mutakhir dengan kode: perubahan variabel `.env`, perintah, atau langkah deploy memperbarui README di commit yang sama (Section 10.4).
- Policy wajib dibuat untuk setiap resource penting (bukan hanya middleware role) — defense in depth antara role check & object-level authorization.
- Gunakan Form Request untuk validasi, jangan validasi inline di controller.
- Audit log (minimal untuk aksi sensitif: impersonation, perubahan role, perubahan settings LLM/API key) dicatat di tabel `activity_log` (bisa pakai `spatie/laravel-activitylog` agar konsisten dengan ekosistem Spatie yang sudah dipakai).

---

## 9. [CORE FRAMEWORK] Panduan Anti "AI Slop" (Kualitas Output Generate)

Dokumen ini dipakai berulang untuk generate project dengan bantuan AI, jadi harus ada pagar eksplisit supaya hasilnya tidak terasa generik/template kosong ("AI slop"). Checklist ini wajib dicek tiap kali fitur baru digenerate, bukan cuma sekali di awal project.

### 9.1 Copywriting & Konten
- **Dilarang** memakai copy generik ala-ala AI tanpa konteks bisnis nyata, misalnya "Empower your business with the power of AI", "Revolutionize the way you work", "Lorem Ipsum" di landing page final. Copy harus spesifik ke domain bisnis project ([PROJECT-SPECIFIC] wajib diisi dulu sebelum menulis copy landing page).
- Data demo/seed di tenant demo harus **realistis sesuai domain bisnis** (nama, angka, skenario yang masuk akal), bukan `"Test User"`, `"asdf@test.com"`, `"Lorem ipsum dolor sit amet"` berulang.
- Pesan error/empty state ditulis spesifik ke konteks ("Belum ada tenant yang mendaftar bulan ini" bukan "No data available").

### 9.2 Desain & UI
- Tidak boleh tampilan default framework/library yang tidak disentuh (Bootstrap default blue, Breeze default layout, placeholder favicon bawaan Laravel) — setiap halaman yang user-facing harus melalui keputusan desain sadar (warna, spacing, tipografi konsisten mengikuti brand).
- Tidak menambah elemen UI "karena AI biasa menaruhnya" tanpa fungsi nyata (badge/ikon dekoratif berlebihan, animasi tanpa tujuan, kartu statistik dummy yang tidak terhubung data asli).
- State wajib didesain sengaja, bukan dibiarkan kosong: loading state, empty state, error state, dan success state masing-masing punya tampilan yang jelas — bukan `var_dump`/blank putih/`alert()`, `confirm()`, atau `prompt()` bawaan browser.
- Konsistensi komponen: tombol, tabel, form, modal harus pakai satu set komponen reusable (`resources/views/components`), bukan markup di-duplikasi dan sedikit berbeda-beda tiap halaman.
- Landing page dan admin panel **sengaja berbeda gaya** (landing: ekspresif dan berorientasi konten; panel: padat dan berorientasi produktivitas) tetapi berbagi design tokens brand yang sama. Jangan menyalin komponen landing ke panel atau sebaliknya — aturan lengkap di Section 11.

### 9.3 Kode
- Tidak ada kode "boilerplate kosong" yang ditinggal: controller/method yang isinya cuma `// TODO` dibiarkan tanpa dicatat di task tracker/issue.
- Tidak menambah dependency/package baru hanya karena "biasanya dipakai" — setiap package tambahan harus punya alasan konkret dan dicek kompatibilitasnya dengan shared hosting (butuh extension PHP aneh? butuh daemon process? dsb).
- Nama variabel/fungsi deskriptif sesuai domain bisnis, bukan generik (`$data1`, `$temp`, `handleStuff()`).
- Tidak menduplikasi logic yang sudah ada di helper/service lain — cek dulu sebelum menulis ulang (mis. logic tenant-scoping, logic permission check).
- Komentar kode menjelaskan **kenapa**, bukan menerjemahkan baris kode kata-per-kata ke bahasa natural (komentar seperti ini biasanya tanda output belum ditinjau ulang).
- Tidak ada teks tampilan yang ditulis langsung (hardcode) di view, controller, atau JS; semuanya lewat file bahasa (Section 14).
- Tidak ada zona waktu yang ditulis langsung di kode; zona hanya dari `config`, `users.timezone`, atau `tenants.timezone` (Section 14.9).
- Validasi pesan yang ditampilkan ke user harus jelas dan actionable, bukan pesan generik `"Something went wrong"`/`"Terjadi kesalahan"` tanpa konteks apa yang salah.

### 9.4 Review Sebelum "Selesai"
Sebelum fitur dianggap selesai digenerate, cek ulang:
- [ ] Apakah ini terasa seperti dibuat khusus untuk bisnis project ini, atau bisa ditempel ke project lain tanpa ubah apa-apa?
- [ ] Apakah ada bagian yang "kelihatan AI-generated" karena terlalu generik/berlebihan?
- [ ] Apakah semua state UI (kosong/loading/error) sudah didesain, bukan dibiarkan default?
- [ ] Apakah ada dependency/kode yang ditambahkan tanpa dipakai benar-benar?
- [ ] Apakah fitur ini punya topik panduan yang akurat di tombol panduan (Section 13.10)?
- [ ] Apakah halaman ini memakai token, template halaman, dan komponen baku (Section 11.10)?
- [ ] Apakah ada testimoni, angka, atau klaim di halaman legal/landing yang tidak nyata atau tidak sesuai konfigurasi project?
- [ ] Apakah semua konfirmasi memakai SweetAlert2 (tanpa `confirm()`/`alert()`/`prompt()`) dan aksi destruktif juga dijaga di server?
- [ ] Apakah error validasi tampil di bawah field yang salah, bukan di alert, toast, atau banner?
- [ ] Apakah semua teks tersedia dalam `id` dan `en`, dan `php artisan i18n:check` bersih?
- [ ] Apakah `README.md` sudah sesuai kode (perintah, variabel `.env`, langkah deploy) dan bebas teks bawaan Laravel (Section 10.4)?
- [ ] Apakah waktu disimpan UTC dan ditampilkan lewat helper dengan zona pengguna (Section 14.9)?

## 10. [CORE FRAMEWORK] Deployment (Shared Hosting Default dan VPS) dan README Project

### 10.1 Checklist Shared Hosting (Niagahoster) — Default

Butir yang tidak khusus shared hosting (konfigurasi `.env`, bahasa, zona waktu, slug demo, seeder, legal, panduan, footer) berlaku juga untuk VPS. Butir khusus VPS ada di Section 10.2.

- [ ] **Document root menunjuk ke folder `public/`** (setelan domain di cPanel), atau aplikasi diletakkan satu tingkat di atas `public_html` dan isi `public/` ditempatkan di `public_html`. Folder aplikasi, `.env`, dan `storage/` **tidak boleh dapat diakses dari web**. Cek dengan membuka `https://domain/.env` dan `https://domain/storage/logs/laravel.log`; keduanya harus 403/404. Jika terbuka, hentikan publikasi dan perbaiki dulu.
- [ ] Versi PHP di cPanel (Select PHP Version) diatur ke 8.3 atau lebih baru, dengan ekstensi: `bcmath`, `ctype`, `curl`, `fileinfo`, `gd` (atau `imagick`), `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip` (dan `intl` bila ada). `composer.json` mengunci `config.platform.php` ke versi PHP hosting supaya `composer install` lokal tidak menarik paket yang tidak kompatibel dengan server.
- [ ] `APP_KEY` dicadangkan di tempat aman (di luar repo). Kehilangan `APP_KEY` membuat API key LLM dan kredensial gateway terenkripsi tidak bisa dibaca (Section 3.3 dan 10.3).
- [ ] `LOG_CHANNEL=daily` dengan masa simpan terbatas, supaya `laravel.log` tidak membesar tanpa batas dan menghabiskan kuota disk hosting.
- [ ] `.env` production: `APP_DEBUG=false`, `APP_ENV=production`.
- [ ] `php artisan storage:link` dijalankan & permission folder `storage`/`bootstrap/cache` benar (biasanya 755).
- [ ] `DEMO_TENANT_SLUG` terisi (`multi_tenant`), `/t/{slug}/panel` untuk tenant demo terbuka, dan tes daftar slug tercadangkan terhadap seluruh route lulus (Section 2.5).
- [ ] Cron job cPanel: `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1`.
- [ ] Queue dijalankan via scheduler (`schedule:run` memicu `queue:work --stop-when-empty`), bukan proses daemon manual.
- [ ] Set `SUPERADMIN_EMAIL`/`SUPERADMIN_PASSWORD` unik per deployment sebelum seeding produksi.
- [ ] API key LLM & kredensial sensitif lain **tidak** di-commit ke repo (cek `.env` masuk `.gitignore`).
- [ ] SSL aktif (Let's Encrypt via cPanel) sebelum publish landing page.
- [ ] `public/fonts/` berisi file WOFF2 Plus Jakarta Sans (minimal Regular 400 dan Bold 700) dan Inter (minimal Regular 400, Medium 500, SemiBold 600). Tanpa ini font fallback ke sistem dan QA tampilan tidak mewakili produksi (Section 11.3).
- [ ] `npm run build` dijalankan **di komputer lokal**, lalu folder `public/build` (termasuk `manifest.json`) ikut ter-upload. Jangan mengandalkan `npm` di server.
- [ ] Setelah deploy, buka landing page, halaman login, dan satu halaman panel untuk memastikan aset ter-load. Jika `manifest.json` hilang atau tidak sinkron dengan `public/build`, Laravel melempar error Vite (500) — periksa ini lebih dulu sebelum mencari bug lain.
- [ ] Seeder produksi dijalankan **sekali** dan terbukti idempoten (Section 6); password superadmin diganti pada login pertama.
- [ ] `.env` memuat `APP_LOCALE=id` dan `APP_FALLBACK_LOCALE=id`; `lang/` sudah dipublikasikan (`php artisan lang:publish`) dan berisi `id` dan `en`; `php artisan i18n:check` bersih (Section 14).
- [ ] `APP_TIMEZONE=UTC` dan `DEFAULT_DISPLAY_TIMEZONE` terisi; koneksi database memakai UTC (MySQL/MariaDB: `timezone` `+00:00`; PostgreSQL: `UTC`); setelah satu data uji dibuat, jamnya dicek tampil benar untuk pengguna WIB dan WITA.
- [ ] Ekstensi PHP `intl` dicek lewat `php -m` (cPanel: Select PHP Version). Jika tidak ada, helper format memakai fallback tanpa `intl` (Section 14.6).
- [ ] SweetAlert2 ikut ter-bundle di `public/build` hasil `npm run build` lokal; tidak memuat dari CDN.
- [ ] `.env` memuat nilai berikut dan **tidak ada yang kosong** untuk yang wajib: `APP_NAME`, `APP_VERSION` (format `MAJOR.MINOR.PATCH`), `SUPPORT_EMAIL`, `LEGAL_ENTITY_NAME`, `LEGAL_VERSION`, `LEGAL_EFFECTIVE_DATE`, `SLA_VERSION`, `SLA_EFFECTIVE_DATE`, `LEGAL_GOVERNING_COUNTRY`, serta nilai `SLA_*` yang dipilih (Section 12.3). `ALIRIA_CREDIT_URL` opsional.
- [ ] `APP_VERSION` dinaikkan untuk rilis ini. Setelah mengubah `.env`, cache config dibersihkan (`php artisan config:clear`, atau hapus `bootstrap/cache/config.php` lewat File Manager jika tidak ada SSH), lalu footer dicek menampilkan versi yang benar di landing, login, dan panel.
- [ ] Halaman `/terms`, `/privacy`, `/sla` dapat dibuka tanpa login dan tidak memuat placeholder mentah; isinya sudah ditinjau pihak berwenang sebelum project dipublikasikan (Section 12).
- [ ] Tombol panduan tampil di panel, topik panduan sesuai peran terbuka, dan `{panel}/guides` bekerja dengan JS dimatikan (Section 13).


### 10.2 Deployment VPS (`hosting_target: vps`)

Prioritas dokumen ini tetap shared hosting. Bagian ini dipakai bila project memang direncanakan di VPS sejak awal, atau saat pindah dari shared hosting. Contoh di bawah mengasumsikan **Ubuntu LTS** dengan **Nginx + PHP-FPM + MySQL** (varian PostgreSQL ada di bawahnya); nama project, domain, dan versi disesuaikan per project.

**Perbedaan dengan shared hosting**

| Aspek | Shared hosting (default) | VPS |
|---|---|---|
| Web server | Apache (cPanel), document root diatur di panel | Nginx + PHP-FPM, `root` ke `.../current/public` |
| Queue | Cron memicu `queue:work --stop-when-empty` (`QUEUE_RUNNER=scheduler`) | Supervisor menjalankan `queue:work` terus-menerus (`QUEUE_RUNNER=daemon`) |
| Scheduler | Cron cPanel | Cron milik user web (`www-data`), satu baris yang sama |
| Cache/session | File/database | File/database; Redis **opsional**, hanya bila dicatat di Section 15 |
| Aset frontend | Build lokal, unggah `public/build` | Build di CI/lokal lalu kirim `public/build`, atau `npm ci && npm run build` di server dengan Node yang dikunci lewat `.nvmrc` |
| SSL | Let's Encrypt via cPanel | Certbot dengan pembaruan otomatis (timer `certbot`), tidak dikerjakan manual |
| Database | MySQL/MariaDB disediakan hosting | Pilihan `db_engine` (MySQL 8 default, MariaDB, atau PostgreSQL), dipasang sendiri: user khusus aplikasi dengan hak hanya pada database-nya, hanya mendengarkan `localhost`, aplikasi **tidak pernah memakai `root`** |
| Backup | Fitur hosting / manual via cPanel | **Tanggung jawab sendiri**: dump terjadwal (`mysqldump` untuk MySQL/MariaDB, `pg_dump` untuk PostgreSQL), salinan `storage/app/public`, dan salinan di luar server |
| Keamanan server | Dikelola penyedia | Login SSH dengan kunci (password dimatikan), user deploy non-root, firewall (`ufw`: hanya 22, 80, 443), pembaruan keamanan otomatis |
| Monitoring | Terbatas | Monitor uptime eksternal dan pemeriksaan `GET /up`; syarat bila `SLA_UPTIME_TARGET` diisi (Section 12.3) |

**Persiapan server (sekali)**

```
sudo apt update && sudo apt install -y nginx mysql-server git unzip supervisor certbot python3-certbot-nginx
# PHP 8.3 (dari repositori PHP resmi distribusi atau ppa:ondrej/php) beserta ekstensi
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
# Composer dari getcomposer.org; Node sesuai .nvmrc hanya bila aset dibuild di server
sudo adduser --disabled-password deploy
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable   # izinkan SSH SEBELUM enable
sudo timedatectl set-timezone UTC && timedatectl status                     # NTP aktif; waktu server UTC (Section 14.9)
```

```
-- MySQL: database dan user khusus aplikasi
CREATE DATABASE namaproject CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'namaproject'@'localhost' IDENTIFIED BY '<password-kuat>';
GRANT ALL PRIVILEGES ON namaproject.* TO 'namaproject'@'localhost';
```

Varian PostgreSQL (`db_engine: postgresql`, `DB_CONNECTION=pgsql`):

```
sudo apt install -y postgresql php8.3-pgsql        # gantikan mysql-server dan php8.3-mysql
sudo -u postgres psql -c "CREATE USER namaproject WITH PASSWORD '<password-kuat>';"
sudo -u postgres psql -c "CREATE DATABASE namaproject OWNER namaproject ENCODING 'UTF8';"
# pastikan listen_addresses = 'localhost' di postgresql.conf, dan pg_hba.conf hanya mengizinkan koneksi lokal
```

**Struktur direktori** (rilis berversi dengan tautan simbolik, supaya deploy tidak mengganti berkas yang sedang dilayani)

```
/var/www/namaproject/
  releases/20261123103000/     # satu folder per rilis
  current -> releases/...      # tautan ke rilis aktif (dilayani Nginx)
  shared/
    .env                       # satu-satunya .env, izin 640, di luar repo
    storage/                   # logs, cache, app/public, dibagi antar rilis
```

**Nginx (ringkas)**

```
server {
    server_name domain.id;
    root /var/www/namaproject/current/public;
    index index.php;
    client_max_body_size 10M;   # selaras dengan upload_max_filesize dan post_max_size di php.ini
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ { include snippets/fastcgi-php.conf; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
    location ~ /\.(?!well-known) { deny all; }   # .env dan berkas tersembunyi tidak pernah terlayani
}
```

**Queue (Supervisor)**, dengan `QUEUE_RUNNER=daemon` di `.env` agar scheduler tidak ikut memulai worker (mencegah job diproses dobel):

```
[program:namaproject-queue]
command=php /var/www/namaproject/current/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/www/namaproject/shared/storage/logs/queue.log
```

Scheduler tetap satu baris cron untuk `www-data`: `* * * * * cd /var/www/namaproject/current && php artisan schedule:run >> /dev/null 2>&1`.

**Skrip deploy (`deploy/deploy.sh`, kerangka; dibuat saat init project dan disesuaikan)**

```
#!/usr/bin/env bash
set -euo pipefail
APP=/var/www/namaproject
REL=$APP/releases/$(date -u +%Y%m%d%H%M%S)
PREV=$(readlink -f "$APP/current" || true)
exec 9>"$APP/.deploy.lock"; flock -n 9 || { echo "Deploy lain sedang berjalan."; exit 1; }
[ -f "$APP/shared/.env" ] || { echo ".env belum ada di shared/."; exit 1; }
git clone --depth 1 --branch "${1:-main}" "$REPO_URL" "$REL"
ln -s "$APP/shared/.env" "$REL/.env"
rm -rf "$REL/storage" && ln -s "$APP/shared/storage" "$REL/storage"
cd "$REL"
composer install --no-dev --optimize-autoloader --no-interaction
composer check-platform-reqs
# aset: salin public/build dari CI/lokal, atau: npm ci && npm run build
php artisan migrate --force          # gagal -> skrip berhenti, tautan 'current' belum berpindah
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
ln -sfn "$REL" "$APP/current"
sudo systemctl reload php8.3-fpm
php artisan queue:restart
curl -fsS "https://domain.id/up" >/dev/null || {
  echo "Health check gagal, kembali ke rilis sebelumnya.";
  [ -n "$PREV" ] && ln -sfn "$PREV" "$APP/current" && sudo systemctl reload php8.3-fpm && php artisan queue:restart; exit 1; }
ls -1dt "$APP"/releases/* | tail -n +6 | xargs -r rm -rf   # simpan 5 rilis terakhir
```

Aturan skrip deploy:
- **Migrasi harus kompatibel mundur** (tambah kolom/tabel dulu, hapus di rilis berikutnya), karena migrasi berjalan sebelum tautan berpindah dan rollback kode **tidak** membatalkan migrasi. `migrate:rollback` tidak dijalankan otomatis.
- Perintah destruktif (`migrate:fresh`, `db:wipe`) tidak pernah ada di skrip deploy.
- Setelah pergantian rilis: `php-fpm` di-reload (membersihkan opcache) dan `queue:restart` dijalankan, supaya worker tidak memakai kode lama.
- Deploy pertama menjalankan seeder **sekali** (Section 6) dan mengganti password superadmin; deploy berikutnya tidak menjalankan seeder kecuali seeder idempoten yang memang diperlukan.

**Positive**
- Deploy berhasil: rilis baru aktif, `GET /up` merespons, worker queue ter-restart, rilis lama tetap tersimpan untuk rollback cepat.
- Server reboot → Nginx, PHP-FPM, MySQL, dan Supervisor aktif kembali sendiri (`systemctl enable`), dan cron tetap berjalan.

**Negative**
- Migrasi gagal → skrip berhenti sebelum tautan `current` berpindah; situs tetap melayani rilis lama dan pesan galat jelas ditampilkan, bukan setengah-deploy.
- `.env` tidak ada, versi PHP/ekstensi tidak memenuhi (`check-platform-reqs`), atau `composer install` gagal → deploy berhenti sebelum apa pun berpindah.
- Health check setelah deploy gagal → tautan dikembalikan ke rilis sebelumnya otomatis, dan kegagalan dilaporkan.
- Izin salah pada `storage` atau `bootstrap/cache` → error 500 yang tercatat jelas; diperbaiki dengan memberi `www-data` hak tulis (grup dan mode `775`), bukan `777`.
- Sertifikat gagal diperbarui → monitor memperingatkan sebelum kedaluwarsa; pemeriksaan `certbot renew --dry-run` masuk checklist.

**Edge case**
- Dua deploy berjalan bersamaan → ditolak oleh kunci `flock`; yang kedua keluar dengan pesan jelas.
- Worker queue masih memakai kode lama setelah deploy → dicegah oleh `queue:restart`; `--max-time` memastikan worker tetap diganti berkala walau restart terlewat.
- Setelah mengubah `.env` di VPS, cache config lama masih dipakai → jalankan ulang `config:cache` (atau lewat deploy); jangan hanya mengedit `.env`.
- Disk penuh karena log, rilis lama, atau antrean → log memakai `daily` dengan masa simpan, rilis dibatasi 5, dan ada peringatan penggunaan disk.
- VPS kecil (RAM 1 GB) gagal saat `composer install` atau `npm run build` → tambahkan swap atau build di CI/lokal lalu kirim hasilnya.
- Scheduler dan Supervisor sama-sama menjalankan worker → job ganda; karena itu `QUEUE_RUNNER` hanya `scheduler` **atau** `daemon`, tidak keduanya.
- Satu VPS adalah satu titik kegagalan. Jika kelak dipasang lebih dari satu server, session, cache, dan berkas unggahan tidak boleh lagi di disk lokal; ini perubahan arsitektur yang dicatat sebagai versi besar.

### 10.3 Pindah Hosting (Shared Hosting ↔ VPS)

- **Cadangkan dulu:** dump database, isi `storage/app/public` (media), dan `.env`, termasuk **`APP_KEY` yang sama**. `APP_KEY` baru membuat semua nilai terenkripsi (API key LLM, kredensial gateway) tidak terbaca (Section 3.3).
- Samakan versi PHP dan ekstensi; untuk MySQL/MariaDB cek versi dan kolasi (`utf8mb4_unicode_ci`) sebelum impor.
- **Mesin database sebaiknya tetap sama** saat pindah hosting (MySQL ke MySQL). Berpindah mesin (MySQL ↔ PostgreSQL) **bukan salin-impor dump**, melainkan migrasi data tersendiri: skema dibuat ulang lewat migrasi Laravel di mesin baru, data dipindahkan dengan alat khusus (mis. `pgloader`), lalu urutan auto-increment/sequence direset, dan seluruh tes dijalankan pada mesin baru sebelum dialihkan. Perlakukan sebagai perubahan versi besar.
- Turunkan TTL DNS beberapa hari sebelumnya. Uji server baru lebih dulu (mis. lewat berkas `hosts`) sebelum DNS dialihkan.
- **Hanya satu server yang boleh menjalankan scheduler dan queue.** Matikan cron dan worker di server lama saat server baru aktif, supaya email dan job tidak terkirim dobel.
- Selama jendela perpindahan, aktifkan maintenance mode di server lama agar tidak ada data baru yang tertulis ke database yang sudah disalin.
- Setelah beralih: periksa landing, login, satu halaman panel, upload media, kirim satu email uji, dan satu job queue. Server lama dibiarkan (read-only) minimal 7 hari sebelum dihapus.
- Ubah `QUEUE_RUNNER` dan variabel terkait sesuai target baru, perbarui `README.md` dan Section 15, lalu catat perpindahan di changelog.
- Edge case: media tidak tampil setelah pindah (`storage:link` belum dibuat atau izin salah), sesi semua pengguna hilang bila `APP_KEY` berubah, dan jam email/jadwal bergeser bila zona server berbeda (server memakai UTC, tampilan memakai zona pengguna, Section 14.9).

### 10.4 README.md Project (Wajib di Setiap Project)

Setiap project **wajib** punya `README.md` di root yang ditulis untuk orang yang baru meng-clone repo dan harus bisa menjalankan project **sendiri** di Windows, macOS, atau VPS. README bawaan Laravel (promosi framework, daftar sponsor) **dihapus dan diganti**. README ditulis dalam bahasa Indonesia; `README.en.md` hanya dibuat bila project memang dipakai pihak berbahasa Inggris.

**Bagian wajib (berurutan)**

| # | Bagian | Isi |
|---|---|---|
| 1 | Ringkasan | Nama, satu paragraf tujuan project, `project_type`, `monetization_model`, `hosting_target`, versi (`APP_VERSION`) |
| 2 | Prasyarat | PHP ^8.3 dan ekstensinya, Composer 2, Node (versi di `.nvmrc`), database sesuai `db_engine` (MySQL 8/MariaDB, atau PostgreSQL pada `vps`), Git |
| 3 | Menjalankan di lokal | Satu subbagian per sistem: **Windows**, **macOS**, **VPS** (perintah baku di bawah) |
| 4 | Konfigurasi `.env` | Tabel variabel penting dengan fungsi dan contoh nilai aman (tanpa rahasia) |
| 5 | Akun awal | Cara masuk sebagai superadmin (`SUPERADMIN_EMAIL`), URL tenant demo `/t/demo/panel` (`multi_tenant`), ganti password pertama |
| 6 | Perintah umum | Migrasi, seeding, test, `i18n:check`, build aset, queue dan scheduler lokal |
| 7 | Deploy | Ringkasan shared hosting (Section 10.1) dan VPS (Section 10.2), sesuai `hosting_target` |
| 8 | Troubleshooting | Tabel gejala dan solusi (di bawah) |
| 9 | Struktur folder, versi, dan kontak | Struktur singkat, tautan changelog, `SUPPORT_EMAIL`, kredit Aliria Tech |

**Perintah baku menjalankan di lokal.** Diisi dengan nama project, alamat repo, dan nama database yang nyata (README final tidak boleh berisi placeholder mentah). Isi `.env` (termasuk `SUPERADMIN_EMAIL` dan `SUPERADMIN_PASSWORD`) **sebelum** menjalankan seeder.

*Windows (disarankan Laragon; alternatif WSL2 Ubuntu dengan langkah macOS/Linux). PowerShell:*

```
git clone <alamat-repo> namaproject
cd namaproject
composer install
Copy-Item .env.example .env
php artisan key:generate
# buat database kosong lewat HeidiSQL/phpMyAdmin bawaan Laragon, lalu isi DB_* di .env
php artisan migrate --seed
php artisan storage:link
npm install
npm run dev
```

Buka `http://namaproject.test` (virtual host otomatis Laragon) atau jalankan `php artisan serve`. Aktifkan ekstensi PHP yang dibutuhkan di `php.ini` (`zip`, `gd`, `fileinfo`, `mbstring`, `openssl`, `curl`, `intl`, serta `pdo_mysql` atau `pdo_pgsql` sesuai database). `storage:link` di Windows membutuhkan terminal Administrator atau Developer Mode aktif.

*Jika `db_engine` PostgreSQL:* di Windows pasang PostgreSQL (installer resmi atau paket Laragon), di macOS `brew install postgresql@16 && brew services start postgresql@16` lalu `createdb namaproject`; `DB_CONNECTION=pgsql`, `DB_PORT=5432`. README hanya memuat varian database yang dipakai project.

*macOS (Laravel Herd, atau Homebrew seperti di bawah):*

```
brew install php@8.3 composer node mysql
brew services start mysql
mysql -u root -e "CREATE DATABASE namaproject CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
git clone <alamat-repo> namaproject && cd namaproject
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install && npm run dev
php artisan serve
```

Pastikan `php -v` menampilkan 8.3 (jalankan `brew link php@8.3` bila perlu). Jika port 3306 sudah dipakai layanan lain, ubah `DB_PORT`.

*VPS:* README memuat **langkah Section 10.2 dengan nilai nyata project** (persiapan server sekali, `deploy/deploy.sh`, konfigurasi Nginx dan Supervisor dari `deploy/*.example`) dan perintah pembaruan: `./deploy/deploy.sh main`. Pada shared hosting, README memuat langkah Section 10.1 (build lokal, unggah `public/build`, setelan cPanel).

Untuk pengembangan harian, jalankan antrean dan scheduler secara lokal bila fitur membutuhkannya: `php artisan queue:listen` dan `php artisan schedule:work`.

**Troubleshooting minimum di README**

| Gejala | Penyebab dan solusi |
|---|---|
| Error Vite "manifest not found" | Aset belum dibuild; jalankan `npm run build` (server) atau `npm run dev` (lokal) |
| `419 Page Expired` | Cookie sesi/`APP_URL` tidak cocok dengan alamat yang dibuka |
| Gambar/media tidak tampil | `php artisan storage:link` belum dijalankan atau gagal (Windows: butuh Administrator) |
| `SQLSTATE ... Access denied / Connection refused` | `DB_*` (termasuk `DB_CONNECTION` dan port) salah, atau layanan database belum berjalan |
| `could not find driver` | Ekstensi `pdo_mysql` atau `pdo_pgsql` belum aktif di PHP |
| `Class ... not found` setelah `git pull` | `composer install`; periksa huruf besar-kecil nama file (Linux membedakannya) |
| Perubahan `.env` tidak berlaku | `php artisan config:clear` (atau hapus `bootstrap/cache/config.php`) |
| `intl` tidak tersedia | Aktifkan ekstensi, atau biarkan helper memakai fallback (Section 14.6) |
| Antrean tidak jalan | Lokal: jalankan `queue:listen`; server: periksa cron (shared hosting) atau Supervisor (VPS) |

**Aturan**
- Hanya perintah yang **benar-benar dijalankan** yang boleh masuk README. Setiap subbagian OS diberi tanda "Diverifikasi di: [OS, versi PHP, tanggal]". OS yang belum diuji ditandai "Belum diverifikasi", bukan dibiarkan seolah sudah teruji.
- README tidak memuat rahasia (password, API key, `APP_KEY`). `.env.example` selalu lengkap dan berisi nilai aman; satu pemeriksaan (skrip atau tes) memastikan setiap variabel yang dibaca `config/` ada di `.env.example`.
- Versi di README (PHP, Node, database) sama dengan `composer.json`, `.nvmrc`, dan `config.platform.php`.
- README diperbarui di commit yang sama dengan perubahan perintah, variabel `.env`, atau langkah deploy.

**Positive**
- Orang yang baru meng-clone mengikuti README di salah satu OS dan berhasil masuk sebagai superadmin tanpa bertanya.

**Negative**
- Satu langkah gagal → gejalanya ada di tabel troubleshooting dengan solusi spesifik, bukan buntu.
- Variabel `.env` baru dipakai kode tetapi tidak ada di `.env.example` → ditangkap oleh pemeriksaan di atas sebelum rilis.

**Edge case**
- Versi PHP lokal berbeda dari hosting → `config.platform.php` mengunci resolusi Composer ke versi hosting.
- Windows tanpa hak Administrator → `storage:link` gagal; README memberi jalan lain (Developer Mode atau salin manual).
- Apple Silicon dan Intel, atau MySQL vs MariaDB vs PostgreSQL, berperilaku sedikit berbeda → README menyebut versi yang diuji.
- Sistem berkas Windows/macOS tidak peka huruf besar-kecil, Linux peka → masalah penamaan baru muncul di server; ditangkap lewat konvensi di Section 8 dan uji di Linux (CI atau WSL2) sebelum rilis.
- Akhiran baris CRLF merusak skrip shell di server → `.gitattributes` memaksa `eol=lf`.


### 10.5 Pilihan Database dan Perbedaan Perilaku

**Aturan pemilihan.** `shared_hosting` memakai MySQL/MariaDB. `vps` boleh memakai MySQL (default), MariaDB, atau PostgreSQL, dipilih **satu kali** di awal dan dicatat di Section 15. Mengganti mesin setelah live adalah migrasi data, bukan toggle (Section 10.3).

**Perbedaan yang harus ditangani kerangka (portabilitas)**

| Hal | MySQL/MariaDB | PostgreSQL | Cara kerangka menanganinya |
|---|---|---|---|
| Kolasi dan keunikan | Default tidak peka huruf besar-kecil | Peka huruf besar-kecil | Email dan slug dinormalkan ke huruf kecil di aplikasi sebelum disimpan dan dicek (Section 7); tidak mengandalkan kolasi |
| Pencarian teks | `LIKE` tidak peka huruf besar-kecil | `LIKE` peka, perlu `ILIKE` | Satu helper pencarian yang memilih sintaks per driver |
| Pengurutan teks Indonesia | Mengikuti kolasi `utf8mb4_unicode_ci` | Mengikuti locale/kolasi database | Urutan yang bergantung locale tidak dijadikan syarat bisnis; bila perlu, kolasi ditetapkan eksplisit di migrasi |
| DDL dalam transaksi | Tidak transaksional: migrasi yang gagal di tengah bisa meninggalkan sebagian perubahan | Transaksional: migrasi gagal dibatalkan utuh | Migrasi dibuat kecil dan satu tujuan (Section 10.2); jangan berasumsi rollback otomatis pada MySQL |
| Waktu | `timestamp`/`datetime` mengikuti zona sesi | `timestamptz` dan zona sesi | Koneksi selalu UTC (Section 14.9) |
| Tipe `enum` | Tipe `ENUM` | Dibuat sebagai batasan `CHECK` | Gunakan string dengan validasi di aplikasi, bukan `enum` bawaan DB, agar mudah dipindah |
| JSON | `json` | `json`/`jsonb` | Akses lewat Eloquent (cast `array`), bukan operator JSON mentah |
| Auto-increment | `AUTO_INCREMENT` | Sequence | Setelah impor data, sequence direset (Section 10.3) |
| Backup | `mysqldump` | `pg_dump` | Sesuai Section 10.2 |

**Aturan tambahan**
- Fitur khusus satu mesin (mis. `jsonb` dengan indeks GIN, pencarian teks penuh PostgreSQL, `FULLTEXT` MySQL) hanya dipakai bila project memang butuh, dicatat di Section 15, dan modul yang memakainya punya fallback atau ditandai tidak berjalan di mesin lain. Kerangka inti tidak bergantung padanya.
- Tabel `jobs`, `cache`, dan `sessions` memakai driver `database` di semua mesin; perilaku antrean (penguncian baris) diuji pada mesin yang dipakai.
- Versi minimum mesin dicantumkan di README dan dicek saat deploy (mis. MySQL 8, PostgreSQL 15 ke atas).

**Positive**
- Seluruh migrasi dan seeder berjalan bersih di mesin target; tes lulus pada mesin yang sama dengan produksi.

**Negative**
- Driver PHP tidak terpasang (`could not find driver`) → deploy berhenti dengan pesan jelas, bukan error samar di runtime.
- Query khusus satu mesin dijalankan di mesin lain → ditangkap oleh tes pada mesin target dan oleh aturan helper di Section 8.

**Edge case**
- Dua pengguna mendaftar dengan email yang hanya beda huruf besar-kecil → ditolak sebagai duplikat di semua mesin.
- Pencarian "budi" tidak menemukan "Budi" di PostgreSQL karena `LIKE` peka huruf → dicegah oleh helper pencarian.
- Migrasi gagal di tengah pada MySQL → perubahan sebagian tetap ada; pulihkan dari cadangan sebelum deploy dan perbaiki migrasi, jangan menjalankan ulang secara membabi buta.
- Proyek `shared_hosting` yang kelak pindah ke VPS dan ingin memakai PostgreSQL → dua langkah terpisah: pindah hosting dulu dengan MySQL (Section 10.3), lalu migrasi mesin sebagai proyek tersendiri.

---

## 11. [CORE FRAMEWORK] Panduan Desain: Landing Page dan Admin Panel

Tujuan bagian ini: setiap project Aliria Tech, apa pun domain bisnisnya, harus terlihat dan terasa sebagai satu keluarga produk, dan konsisten di setiap halamannya. Caranya adalah **Kontrak Desain**: nilai dan pola di bawah ini berlaku apa adanya, dan project hanya boleh mengubah hal yang tercantum di 11.9. Jika ada keputusan desain yang belum tercakup di sini, putuskan, lalu **tambahkan ke dokumen ini** supaya project berikutnya ikut konsisten.

Semua angka (px, hex, ukuran) di bawah adalah nilai default yang dipakai langsung saat generate. Jangan diganti dengan nilai "yang kira-kira mirip".

### 11.1 Tiga Permukaan UI

Project dibagi menjadi tiga permukaan. Masing-masing punya layout, komponen, dan file CSS/JS sendiri, tetapi semuanya mengambil nilai dari satu set design tokens (11.2).

| Permukaan | Pengguna | Tujuan | Karakter | Layout |
|---|---|---|---|---|
| **Landing** (publik) | Pengunjung | Memperkenalkan produk/profil dan mendorong aksi sesuai `monetization_model` | Ekspresif, lega, tipografi besar, visual kuat, konten mengalir vertikal | `layouts/landing.blade.php` |
| **Auth** | Calon user / user | Login, lupa/reset password, terima undangan, registrasi (jika dibuka) | Ringkas, satu tugas per layar, brand terasa tapi tidak ramai | `layouts/auth.blade.php` |
| **Panel** | Superadmin, admin, anggota | Bekerja: melihat data dan mengelola | Padat, jelas, efisien; tabel dan form sebagai komponen utama | `layouts/panel.blade.php` |

Panel dipakai bersama oleh superadmin dan pengguna tenant (satu design system). Bedanya hanya pada navigasi berbasis permission dan penanda konteks (11.6), bukan dua tampilan yang berbeda total. Tenant **tidak** bisa mengubah tema panel; yang bisa diganti tenant hanya nama dan logo.

### 11.2 Design Tokens Default

Sumber tunggal nilai desain adalah `resources/css/tokens.css`. Tidak ada hex, px, atau font yang ditulis langsung di Blade; semuanya lewat token atau utility yang dipetakan dari token (Tailwind `@theme` pada v4, atau `theme.extend` pada v3, sesuai versi yang terpasang).

```css
/* resources/css/tokens.css — default Aliria Tech (warna diturunkan dari logo) */
:root {
  /* Brand: navy (primary) dan maroon (aksen) */
  --navy-50:#F1F4FA;  --navy-100:#E2E8F4; --navy-200:#C5D0E7; --navy-500:#3F5A94;
  --navy-600:#2C4577; --navy-700:#1F2F5C; --navy-800:#16234A; --navy-900:#121C38;
  --maroon-50:#FBF1F1; --maroon-100:#F4DADA; --maroon-600:#9B1C1C; --maroon-700:#800000;

  /* Netral */
  --gray-0:#FFFFFF;   --gray-50:#F7F8FA;  --gray-100:#EEF0F4; --gray-200:#E0E4EB;
  --gray-300:#C8CED9; --gray-400:#8791A3; --gray-600:#525A6B; --gray-700:#3A4152;
  --gray-900:#151A27;

  /* Semantik (teks/ikon -700 di atas latar -50) */
  --success-700:#146C43; --success-50:#E8F5EE;
  --warning-700:#8A5300; --warning-50:#FFF3DC;
  --danger-700:#B42318;  --danger-50:#FDECEA;
  --info-700:#1D4F9F;    --info-50:#E7F0FD;

  /* Peran: inilah yang dipakai komponen, bukan skala di atas */
  --color-primary:#1F2F5C;        --color-primary-hover:#16234A;
  --color-accent:#800000;
  --color-bg:#FFFFFF;             --color-surface:#FFFFFF;     --color-surface-muted:#F7F8FA;
  --color-text:#151A27;           --color-text-muted:#525A6B;
  --color-border:#E0E4EB;         /* pembatas dekoratif: kartu, divider */
  --color-border-strong:#8791A3;  /* batas input/kontrol: wajib terlihat (>= 3:1) */
  --color-focus:#3F5A94;

  /* Bentuk dan bayangan */
  --radius-sm:6px; --radius-md:8px; --radius-lg:12px; --radius-xl:16px; --radius-full:9999px;
  --shadow-sm:0 1px 2px rgba(21,26,39,.06);
  --shadow-md:0 4px 12px rgba(21,26,39,.08);
  --shadow-lg:0 12px 32px rgba(21,26,39,.12);

  /* Tipografi */
  --font-heading:"Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
  --font-body:"Inter", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;

  /* Motion */
  --duration-fast:150ms; --duration-base:200ms; --ease-out:cubic-bezier(.2,.8,.2,1);

  /* Layout */
  --container-landing:1200px; --container-prose:720px; --container-form:720px;
  --header-h-landing:72px; --header-h-landing-mobile:64px;
  --topbar-h:56px; --sidebar-w:256px; --sidebar-w-collapsed:72px;
  --help-size:48px; --help-offset:24px;

  /* Urutan lapisan (z-index) */
  --z-dropdown:10; --z-sticky:20; --z-help:30; --z-drawer:40; --z-modal:50; --z-toast:60;
}
@media (max-width: 767px) { :root { --help-offset:16px; } }
```

**Aturan pemakaian warna**
- **Navy (`--color-primary`)**: tombol utama, tautan, state aktif, fokus, dan latar band CTA/footer landing.
- **Maroon (`--color-accent`)**: aksen brand yang kecil saja. Contoh: lencana "Paling populer", garis aksen judul, indikator item aktif di sidebar, elemen ilustrasi. **Dilarang** untuk status, error, atau aksi destruktif (terlalu mirip warna `danger`), dan tidak dipakai sebagai latar yang luas.
- Takaran landing: sekitar 70% putih/netral, 20% navy, tidak lebih dari 10% maroon.
- Status selalu ditulis dengan ikon atau teks, tidak pernah mengandalkan warna saja.
- Tautan di dalam paragraf memakai warna primary **dan** garis bawah.
- Warna `-700` hanya untuk teks/ikon di atas latar `-50` atau putih; jangan dibalik.

**Hasil verifikasi kontras** (dihitung dengan rumus WCAG 2.x pada 23 Nov 2026). Teks normal wajib minimal 4,5:1; batas kontrol dan fokus minimal 3:1.

| Pasangan | Rasio |
|---|---|
| Putih di atas `--color-primary` / primary di atas putih | 12,97 |
| Putih di atas `--color-primary-hover` | 15,29 |
| `--color-text` di atas putih / di atas `--gray-50` | 17,37 / 16,35 |
| `--color-text-muted` di atas putih / `--gray-50` / `--gray-100` | 6,92 / 6,51 / 6,07 |
| Putih di atas `--maroon-700` | 10,95 |
| Success / warning / danger / info (-700 di atas -50) | 5,75 / 5,76 / 5,75 / 6,84 |
| Putih di atas `--danger-700` (tombol danger) | 6,57 |
| `--color-border-strong` di atas putih (batas input) | 3,18 |
| `--color-focus` di atas putih / `--gray-50` | 6,77 / 6,37 |
| Teks `--navy-200` di atas `--navy-900` (teks sekunder footer) | 10,85 |

Jika warna brand diganti di project (11.9), **ulangi pengukuran untuk setiap pasangan di atas** dan perbarui tabel ini di Section 15. Warna yang tidak lolos tidak dipakai.

Dark mode adalah keputusan per project (Section 15). Jika dipakai, tokens punya set terang dan gelap lewat `[data-theme="dark"]`, dan semua pasangan di atas diukur ulang untuk set gelap.

### 11.3 Tipografi

- **Heading** (`h1`–`h3`, judul halaman, angka besar): Plus Jakarta Sans, berat 600/700/800.
- **Isi dan UI** (paragraf, form, tabel, tombol, menu): Inter, berat 400/500/600.
- Font di-host sendiri sebagai WOFF2 di `public/fonts/` (tanpa CDN, supaya tidak bergantung pihak ketiga dan aman untuk privasi). Keduanya berlisensi open source (SIL OFL); periksa ulang lisensi saat mengunduh. Gunakan `font-display: swap`, dan preload hanya dua file yang paling sering dipakai. **Wajib tersedia sejak Fase generate (bukan hanya saat deploy)** agar QA tampilan lokal akurat — `public/fonts/` yang kosong membuat browser fallback ke sistem font dan tampilan tidak mewakili produksi.
- Angka di tabel dan kartu statistik memakai `font-variant-numeric: tabular-nums`.

| Peran | Landing | Panel |
|---|---|---|
| Judul besar | Hero H1: `clamp(36px, 5vw, 56px)` / 1,1 · 800 · letter-spacing -0,02em | Judul halaman H1: 24/32 · 700 |
| Judul bagian | H2: `clamp(28px, 3.5vw, 40px)` / 1,15 · 700 | Judul seksi: 18/28 · 600 |
| Judul kartu | H3: 20/28 · 600 | Judul kartu: 16/24 · 600 |
| Subjudul (lead) | 18–20 / 1,6 · 400 · muted | Deskripsi halaman: 14/20 · muted |
| Isi | 16/26 · 400 | 14/20 · 400 |
| Label kecil / caption | 14/20 | 12/16 |
| Tombol | 16/24 · 600 | 14/20 · 600 |
| Header tabel | – | 12/16 · 600 · muted |

Aturan:
- Lebar baris teks isi maksimal 75 karakter (`--container-prose`).
- Teks `muted` dipakai untuk keterangan sekunder, bukan untuk informasi yang wajib dibaca.
- Huruf kapital semua (all caps) tidak dipakai di UI; gunakan sentence case.

### 11.4 Grid, Ruang, dan Breakpoint

- **Skala spacing (kelipatan 4px)**, hanya nilai ini yang dipakai: 4, 8, 12, 16, 20, 24, 32, 40, 48, 64, 80, 96.
- **Breakpoint**: `sm` 640 · `md` 768 · `lg` 1024 · `xl` 1280 · `2xl` 1536. Pendekatan mobile-first.
- **Landing**: kontainer maksimal 1200px, padding samping 16 (mobile) / 24 (`md`) / 32 (`xl`). Padding vertikal tiap section 64 (mobile) / 96 (`lg` ke atas). Jarak blok judul ke isi 48; antar kartu 24; judul ke subjudul 16.
- **Panel**: padding area konten 16 (mobile) / 24 (`md`) / 32 (`xl`). Halaman dashboard/daftar selebar penuh sampai 1280px; halaman form dan settings maksimal 720px. Jarak antar kartu 16 (mobile) / 24 (`md` ke atas).
- **Ukuran sentuh**: semua elemen interaktif minimal 40×40px (area klik, boleh lebih besar dari tampilannya). Di mobile, elemen navigasi dan CTA utama minimal 44px tingginya.

### 11.5 Panduan Desain Landing Page

**Urutan dan latar section.** Hero (putih) → Fitur (`--gray-50`) → Cara kerja (putih) → Pricing/Donasi/Tentang (`--gray-50`) → FAQ (putih) → CTA band (navy) → Footer (navy gelap). Latar bergantian putih dan abu muda supaya ritme jelas. **Maksimal satu band navy sebelum footer.** Daftar section mengikuti Section 4 sesuai `monetization_model`.

| Section | Spesifikasi |
|---|---|
| **Header** | Tinggi 72 (desktop) / 64 (mobile), sticky, latar putih. Muncul `--shadow-sm` setelah scroll. Kiri: logo (tinggi 32). Kanan: tautan anchor (15/16 · 500), pemilih bahasa "ID" dan "EN" (tautan biasa ke URL bahasa lain, Section 14.3), tombol "Masuk" (ghost) dan satu CTA primary sesuai `monetization_model`. Mobile: hamburger yang membuka panel penuh, item minimal 44px, `Esc` menutup. |
| **Hero** | Dua kolom di `lg` ke atas (teks 6/12, visual 6/12); di mobile teks lebih dulu. Satu H1 (maksimal 12 kata), satu lead, **maksimal dua CTA** (primary ukuran 48px + secondary outline). Baris kepercayaan kecil hanya jika benar adanya. Visual: screenshot produk nyata (misalnya dari tenant demo) dalam bingkai browser (`--radius-lg`, `--shadow-lg`), rasio 16:10, `width`/`height` diisi agar layout tidak bergeser. |
| **Fitur** | Grid 3 kolom (`lg`), 2 kolom (`md`), 1 kolom (mobile). Kartu: padding 24, `--radius-lg`, border `--color-border`, latar putih. Ikon 24px di dalam lingkaran 48px berlatar `--navy-50` berwarna primary. Judul H3, deskripsi maksimal 3–4 baris. Maksimal 6 kartu (9 jika dikelompokkan). |
| **Cara kerja** | 3–4 langkah. Horizontal di `md` ke atas, vertikal di mobile. Nomor dalam lingkaran 40px (latar primary, teks putih). Tiap langkah: judul dan 1–2 kalimat. |
| **Pricing** (`subscription`) | 3 kartu plan (boleh 2–4). Plan unggulan: border 2px primary dan lencana "Paling populer" (latar `--maroon-50`, teks `--maroon-700`). Harga 36/40 · 700, periode muted, daftar fitur berikon centang, satu tombol per kartu. Toggle bulanan/tahunan hanya jika kedua periode memang ada. Kartu ketiga boleh "Hubungi kami". |
| **Donasi** (`donation`) | Kiri: cerita dampak (maksimal 3 paragraf pendek). Kanan: kartu donasi berisi 3–4 pilihan nominal (radio group berbentuk chip), input nominal bebas, progress bar jika diaktifkan (tinggi 8, `--radius-full`, isi primary, teks "Rp X terkumpul dari Rp Y"), tombol "Donasi Sekarang". Hanya angka nyata yang boleh tampil. |
| **Tentang** (`free`) | Siapa penyelenggara, tujuan aplikasi, layanan/fitur yang tersedia, dan cara akses/kontak. Tanpa elemen konversi. CTA: "Masuk" dan "Hubungi Admin". |
| **Testimoni** | Hanya tampil bila ada testimoni nyata dengan izin. Jika belum ada, section **dihilangkan**, bukan diisi kutipan rekaan. |
| **FAQ** | Memakai `<details>`/`<summary>` bawaan HTML (berfungsi tanpa JS). 6–10 pertanyaan, lebar maksimal 720 dan di tengah. Pertanyaan 16/24 · 600. Semua tertutup secara default. |
| **CTA band** | Latar `--color-primary`, teks putih, H2, satu tombol terbalik (latar putih, teks primary), tombol kedua opsional berbentuk ghost putih. Padding vertikal 64. |
| **Footer** | Mengikuti Section 12. |

**Citra dan ikon**
- Screenshot nyata dengan data demo yang realistis (tanpa lorem), dalam format WebP dengan dua ukuran (`srcset`), `alt` deskriptif dalam bahasa halaman (dari file bahasa), `loading="lazy"` untuk yang di bawah layar pertama.
- Ilustrasi (jika ada): gaya flat, hanya warna palet brand, garis 1,5px. Tidak memakai gradient blob generik.
- Satu set ikon saja: Heroicons outline sebagai komponen Blade inline SVG (`<x-icon name="..."/>`), stroke 1,5, ukuran 24 di landing dan 20 di panel. Emoji tidak dipakai sebagai ikon.

**Gerak.** Reveal sederhana (fade dan geser 8px, 200ms, sekali per elemen) lewat `IntersectionObserver`. Tanpa parallax dan carousel otomatis. Semua gerak dimatikan pada `prefers-reduced-motion`.

**Copy.** Bahasa Indonesia, sapaan "Anda", kalimat aktif, manfaat lebih dulu daripada fitur. Tombol berupa kata kerja ("Mulai Coba", "Hubungi Kami", "Masuk"). Tidak memakai superlatif yang tidak bisa dibuktikan ("terbaik", "nomor 1"), dan angka hanya yang nyata (Section 9.1).

### 11.6 Panduan Desain Admin Panel

**Shell**
- **Sidebar**: lebar 256px (`--sidebar-w`) pada `lg` ke atas, boleh diciutkan pengguna menjadi 72px; di bawah `lg` menjadi drawer (maksimal 85vw, dengan backdrop). Latar putih dengan border kanan. Item 40px tinggi, ikon 20px, teks 14/20 · 500. Item aktif: latar `--navy-50`, teks primary, penanda maroon 3px di kiri. Grup memakai label 12/16 · 600 muted. Menu yang tidak boleh diakses user **tidak dirender**, bukan sekadar dinonaktifkan. **Sidebar harus fully-implemented di `layouts/panel.blade.php` sejak Fase generate — dilarang meninggalkan placeholder seperti `<nav>Panel</nav>`.** Navigasi dirender langsung di layout (bukan komponen terpisah yang belum dibuat) agar setiap halaman panel langsung dapat navigasi yang berfungsi.
- **Topbar**: tinggi 56px. Kiri: hamburger (mobile) dan breadcrumb. Kanan: penanda konteks dan menu akun (avatar 32px dengan Profil, Keamanan, Bahasa dan Zona Waktu, Panduan Penggunaan, Keluar). Pencarian global hanya jika project memang punya. **Setiap view panel wajib mendefinisikan `@section('breadcrumb')` dengan nama halaman yang sesuai**; layout menyediakan fallback "Dashboard" hanya sebagai jaring pengaman, bukan sebagai teks default yang dibiarkan.
- **Penanda konteks (`multi_tenant`)**, wajib terlihat di topbar: `Platform` (superadmin lintas tenant), `Workspace Demo` (tenant demo milik superadmin), `[Nama Tenant]` (workspace tenant biasa). Nama tenant menjadi tautan yang mengarah ke URL `/t/{slug}/panel` miliknya, dan slug tampil sebagai teks kecil muted di menu konteks. Saat impersonation, tampil **banner** tinggi 40px di atas topbar (latar `--warning-50`, teks dan border bawah `--warning-700`, ikon, teks "Anda sedang impersonate sebagai [Tenant X]", tombol "Kembali ke Superadmin"). Banner bersifat sticky (Section 2.4).
- **Footer panel**: strip tipis di dasar area konten, mengikuti Section 12.

**Anatomi header halaman.** Breadcrumb (opsional), judul H1, deskripsi muted (opsional), dan di kanan **satu** tombol primary dengan aksi sekunder di menu overflow. Jarak header ke konten 24.

**Filter bar (template Daftar).** Form filter memakai class `.filter-bar` pada elemen `<form>`-nya. Kelas ini wajib ada di `panel.css` dan menstandarkan `<input>` dan `<select>` di dalamnya ke tinggi 40px, border `1px --color-border-strong`, `--radius-md`, padding-x 12, font 14px — sama dengan komponen `<x-ui.field>`. Tanpa class ini, browser merender input dengan style default yang tidak konsisten dengan design system. Contoh: `<form method="GET" class="filter-bar">...</form>`.

**Lima template halaman.** Semua halaman panel harus memakai salah satu.

| Template | Susunan |
|---|---|
| **Dashboard** | Baris kartu statistik (4 kolom `lg`, 2 kolom `md`, 1 kolom mobile), lalu dua kolom konten (2/3 dan 1/3). Kartu statistik: label 14 muted, nilai 30/36 · 700 tabular, hanya data nyata, skeleton saat memuat. |
| **Daftar** | Bar filter (pencarian, filter, tombol reset) → tabel dalam kartu → pagination. Aksi massal muncul saat ada baris terpilih. |
| **Detail** | Header dengan badge status, tab bila perlu, lalu dua kolom: daftar informasi dan kartu samping. |
| **Form** | Satu kolom maksimal 720px. Bagian ber-judul H2 dan deskripsi. Field pendek boleh dua kolom di `md` ke atas. **Action bar** menempel di dasar (latar putih, border atas, `--shadow-md`): "Batal" (ghost) dan "Simpan Perubahan" (primary) di kanan. Peringatan jika meninggalkan halaman dengan perubahan belum disimpan. |
| **Settings** | Tab vertikal di kiri (lebar 220) pada `md` ke atas, tab horizontal yang bisa digulir di mobile. Setiap bagian berupa kartu dengan tombol simpan sendiri. Aksi berbahaya (hapus, reset, ganti API key) di kartu "Zona berbahaya" paling bawah berborder `--danger-700`. |

**Komponen baku**

| Komponen | Spesifikasi |
|---|---|
| **Tombol** | Tinggi 32 (sm) / **40 (md, default)** / 48 (lg, hanya CTA landing). `--radius-md`. Varian: *primary* (latar primary, teks putih), *secondary* (putih, border `--color-border-strong`, teks primary), *ghost* (transparan, teks primary, hover `--gray-100`), *danger* (latar `--danger-700`, teks putih, hanya untuk konfirmasi aksi destruktif), *link*. Satu tombol primary per area. Loading: spinner, tombol dinonaktifkan, lebar tetap, `aria-busy`. Disabled: latar `--gray-100`, teks `--gray-400`, alasannya dijelaskan lewat tooltip bila tidak jelas. Tombol hanya-ikon wajib punya `aria-label`. |
| **Input / select / textarea** | Tinggi 40, `--radius-md`, border 1px `--color-border-strong`, padding-x 12, teks 14. Fokus: ring 2px `--color-focus` dengan offset 2. Error: border `--danger-700`, pesan di bawah field berikon dan berwarna `--danger-700` (aturan lengkap di 11.6.B). Disabled: latar `--gray-100`. Label di atas (14/20 · 500), penanda wajib "*" plus `aria-required`, teks bantuan 12/16 muted (digantikan pesan error saat error). Textarea minimal tinggi 96. |
| **Checkbox / radio / switch** | Checkbox dan radio 16px, switch 40×24. Label bisa diklik. Fokus terlihat jelas. |
| **Badge** | Tinggi 24, padding-x 8, `--radius-full`, 12/16 · 500, latar `-50` dan teks `-700`, dengan titik/ikon di depan. Pemetaan status baku di bawah tabel ini. |
| **Tabel** | Di dalam kartu. Header baris 40 (latar `--gray-50`, teks 12/16 · 600 muted), baris 48 (mode padat 40), hover `--gray-50`, pembatas `--color-border`. Kolom angka rata kanan dan tabular. Kolom aksi rata kanan; jika tiga aksi atau lebih, gunakan menu overflow. Header sticky untuk tabel panjang. Ukuran halaman default 25 (opsi 10/25/50/100). Loading: 5 baris skeleton. Mobile: gulir horizontal di dalam kontainer dengan kolom pertama menempel. |
| **Kartu** | Latar putih, border `--color-border`, `--radius-lg`, padding 24 (16 di mobile). Tanpa bayangan kecuali kartu yang bisa diklik (`--shadow-sm` saat hover). Header kartu: judul 16/24 · 600 dan aksi di kanan. |
| **Modal** | Lebar sm 400 / md 560 / lg 720 (maksimal `100vw - 32px`), `--radius-lg`, padding 24. Backdrop `--gray-900` 50%. Tombol aksi di kanan bawah (primary paling kanan). Fokus terkunci di dalam modal, `Esc` menutup. Modal ini untuk konten dan form; **konfirmasi dan prompt singkat memakai SweetAlert2** (11.6.A), bukan modal ini. |
| **Toast** | Posisi **kanan atas** (kanan bawah dicadangkan untuk tombol panduan, Section 13). Lebar 360, tertutup otomatis 5 detik (error bertahan sampai ditutup), memakai SweetAlert2 mode toast dengan satu toast pada satu waktu dan antrian untuk berikutnya (11.6.A). |
| **Tab** | Tinggi 40, tab aktif bergaris bawah 2px primary dan berteks primary, tab nonaktif muted. |
| **Pagination** | Ringkasan "Menampilkan 1–25 dari 130", tombol sebelumnya/berikutnya, maksimal 7 nomor halaman, pemilih ukuran halaman. |
| **Empty state** | Ikon 48 muted, judul 16/24 · 600, deskripsi 14 muted maksimal 2 baris, maksimal satu aksi. Dua varian: "belum ada data" (ajak membuat) dan "tidak ada hasil" (ajak mengubah filter). |
| **Skeleton** | `--gray-100` bergerak ke `--gray-200` (1,2 detik); statis pada `prefers-reduced-motion`. |
| **Avatar** | 32 atau 40. Foto, atau inisial dengan latar `--navy-100` dan teks primary sebagai fallback (juga untuk logo tenant yang belum diunggah). |
| **Tooltip** | Latar `--gray-900`, teks putih 12/16, `--radius-sm`, muncul setelah 300ms dan juga saat fokus keyboard. Bukan satu-satunya tempat informasi penting. |

**Pemetaan badge status (baku untuk semua project)**

| Objek | Status → warna |
|---|---|
| Tenant | `active` success · `pending` warning · `suspended` danger · `demo` info |
| Subscription | `trialing` info · `active` success · `past_due` warning · `canceled` netral |
| Donasi | `pending` warning · `completed` success · `failed` danger · `refunded` netral |
| User | aktif success · belum menerima undangan warning · nonaktif netral |

**Pola umpan balik**
- Aksi berhasil → toast success (11.6.A). Validasi gagal → pesan **di bawah tiap field yang salah** dan fokus pindah ke field pertama yang salah (11.6.B), **tanpa** alert atau toast ringkasan.
- Aksi destruktif → dialog konfirmasi SweetAlert2 (11.6.A), tidak pernah `confirm()` bawaan browser. Proses lama (misalnya panggilan LLM) → indikator memuat inline dengan pesan jelas saat timeout, bukan layar kosong.
- Format: tanggal `dd MMM yyyy, HH:mm` dalam zona waktu pengguna dengan singkatan zona (default Asia/Jakarta, Section 14.9); mata uang `Rp 1.250.000`; angka berpemisah titik ribuan dan koma desimal (contoh untuk `id`; mengikuti bahasa aktif, Section 14.6). Semua lewat satu helper (Section 11.8).
- Tombol memakai kata kerja ("Simpan Perubahan", "Tambah Pengguna", "Undang Pengguna", "Hapus", "Batal"); istilah yang sama dipakai konsisten di seluruh aplikasi dan di panduan (Section 13).

#### 11.6.A Dialog, Konfirmasi, dan Toast (SweetAlert2)

**Dilarang** memakai `confirm()`, `alert()`, dan `prompt()` bawaan browser, termasuk lewat atribut inline seperti `onclick="return confirm('...')"`. Dialog bawaan browser tampil sebagai "localhost says…" atau "namadomain says…", tidak bisa di-style, dan tidak bisa diterjemahkan. Semua konfirmasi, prompt singkat, dan toast memakai **SweetAlert2** lewat satu helper.

- **Instalasi:** `npm i sweetalert2`, di-bundle Vite ke `panel.js` dan `auth.js` (bukan CDN; di-build lokal, Section 10). Landing tidak memuatnya; jika landing butuh dialog, dimuat lewat `import()` dinamis.
- **Satu helper:** `resources/js/lib/dialog.js` mengekspor `confirmAction()`, `promptText()`, `toast()`, dan `errorDialog()`. Tidak ada `Swal.fire` yang dipanggil langsung dari Blade atau komponen lain. Semua teks default (Batal, Hapus, Ya, Tutup) diambil dari file bahasa lewat `t()` (Section 14), tidak ditulis di JS.
- **Tema:** `buttonsStyling: false` dan `customClass` dipetakan ke kelas tombol baku (11.6): konfirmasi memakai *primary* atau *danger*, batal memakai *secondary*. Popup memakai `--radius-lg`, `--font-body`, padding 24, dan warna dari tokens. Ikon bawaan SweetAlert diganti warna semantik token. `reverseButtons: true` agar tombol utama di kanan, sama seperti modal baku. Lebar popup `min(92vw, 420px)`. `z-index` container diset ke `--z-toast` sehingga selalu di atas modal biasa dan tombol panduan.
- **Teks, bukan HTML:** judul dan isi dialog diisi lewat `title`/`text`. Nama objek dari pengguna tidak pernah dimasukkan lewat `html` tanpa di-escape (cegah XSS).
- **Pemakaian dari Blade:** komponen `<x-ui.confirm-form>` (atau atribut `data-confirm`, `data-confirm-title`, `data-confirm-text`, `data-confirm-danger` pada `<form>`/tombol). Teksnya dikirim dari `__()` di Blade, bukan ditulis mentah.

| Kasus | Pola |
|---|---|
| Hapus, suspend, nonaktifkan, demote, cabut akses, mulai impersonation | `confirmAction({ danger: true })`. Judul "Hapus {nama objek}?", satu kalimat akibatnya, tombol "Hapus" (danger) dan "Batal". **Fokus awal pada Batal** (`focusCancel: true`). Pada impersonation, teks menyebut nama tenant dan bahwa aksi akan dicatat di audit log. |
| Aksi sangat berbahaya dan tidak bisa dibatalkan (hapus tenant, hapus semua data) | Ditambah **konfirmasi dengan mengetik** nama objek (`input: 'text'` dengan `inputValidator`). Tombol konfirmasi baru lolos bila teks cocok; pesan tidak cocok muncul di bawah input (`showValidationMessage`). |
| Aksi non-destruktif berdampak luas (mis. kirim undangan massal) | `confirmAction()` dengan tombol primary. Aksi sepele (Simpan biasa) **tidak** perlu konfirmasi, karena konfirmasi berlebihan membuat pengguna menekan "Ya" tanpa membaca. |
| Proses async setelah konfirmasi | `showLoaderOnConfirm` dan `preConfirm`; `allowOutsideClick` dan `allowEscapeKey` dimatikan selama loading (`Swal.isLoading()`); tombol tidak bisa ditekan dua kali. |
| Hasil aksi | Toast sukses. Kegagalan sistemik (500, jaringan putus, 403, throttle) → toast error yang bertahan sampai ditutup. |
| Pesan dari server (`session('success')` / `session('error')`) | Satu komponen layout `<x-flash/>` mengubahnya menjadi toast. Tidak ada banner flash buatan sendiri di tiap halaman. |

**Toast:** SweetAlert2 mode toast, posisi kanan atas, lebar 360, tombol tutup, menutup otomatis 5 detik (error tidak). SweetAlert2 menampilkan **satu popup pada satu waktu**, jadi helper `toast()` mengelola antrian sederhana (FIFO), dan toast error langsung menggantikan toast non-error yang sedang tampil. **Toast tidak boleh menggantikan dialog konfirmasi yang sedang terbuka**; helper menahannya sampai dialog tertutup.

**Konfirmasi yang dipaksa di server.** Jika JS gagal dimuat, aksi destruktif tidak boleh berjalan tanpa konfirmasi. Form destruktif memuat input tersembunyi `_confirmed=0`; helper mengubahnya menjadi `1` hanya setelah pengguna menyetujui (untuk request `fetch`, memakai header `X-Confirmed: 1`). Route destruktif dilindungi middleware `RequireConfirmation` yang menolak request jika nilainya bukan `1` dan mengembalikan toast "Konfirmasi diperlukan".

**Edge case dialog**
- Klik ganda atau tekan Enter berulang → hanya satu dialog yang terbuka (`Swal.isVisible()`).
- Nama objek sangat panjang → teks dibungkus (`word-break`), dialog tidak melebar melewati layar.
- Fokus kembali ke tombol pemicu setelah dialog ditutup (`returnFocus`); `Esc` dan klik di luar membatalkan kecuali sedang loading.
- `prefers-reduced-motion` → animasi dialog dan toast dimatikan (`showClass`/`hideClass` dikosongkan).
- Dialog dibuka dari dalam modal panduan atau modal form → tampil di atas modal itu, dan modal di bawahnya tetap utuh setelah dialog ditutup.

#### 11.6.B Validasi Form: Error di Bawah Field

**Prinsip:** pesan error validasi tampil **tepat di bawah field yang salah**. Bukan di SweetAlert/`alert()`, bukan di toast, bukan di banner atas form, bukan gelembung validasi bawaan browser, dan bukan ringkasan terpisah. Setiap `<form>` memakai `novalidate` supaya gelembung HTML5 seperti "Please fill out this field" tidak muncul.

- **Sumber kebenaran adalah validasi server** (Form Request). Validasi client bersifat opsional untuk mempercepat umpan balik, memakai aturan dan pesan yang sama dari file bahasa.
- **Satu komponen untuk semua form:** `<x-ui.field name="..." label="..." hint="..." required>` merender label, kontrol, teks bantuan, dan pesan error (`@error`) di bawah kontrol. Kontrol mendapat `aria-invalid="true"` dan `aria-describedby="{name}-error"`; pesan memakai `id="{name}-error"` dan `aria-live="polite"`. Tidak boleh ada `@error` atau markup error buatan sendiri di luar komponen ini.
- **Tampilan:** sesuai komponen Input (11.6): border `--danger-700`, ikon dan teks 12/16 · 500 berwarna `--danger-700` tepat di bawah field (jarak 4), menggantikan teks bantuan. Satu pesan (yang pertama) per field; pesan berikutnya muncul setelah yang pertama diperbaiki.
- **Setelah submit gagal:** nilai yang diisi dipertahankan (`old()`), **kecuali password dan field rahasia** yang selalu dikosongkan. Fokus dan gulir pindah ke field pertama yang salah, dengan offset untuk topbar (56px), banner impersonation (40px), dan action bar sticky. Tidak ada alert atau toast ringkasan.
- **Saat mengetik:** pesan hilang begitu pengguna mengubah field itu. Pesan "wajib diisi" tidak ditampilkan sebelum field disentuh atau form disubmit; validasi format (mis. email) boleh dijalankan saat blur.

| Kasus | Perlakuan |
|---|---|
| Error tanpa field (403, throttle global, 500, konfirmasi hilang) | Toast error (11.6.A), bukan inline |
| Login salah, akun nonaktif, atau terkena throttle | Di bawah field `email`. Pesan generik yang tidak membocorkan apakah email terdaftar; untuk throttle, "Coba lagi dalam :seconds detik" |
| Radio, checkbox group, fieldset | Di bawah grup. Checkbox persetujuan (Section 12.4) → di bawah checkbox |
| Upload file | Di bawah field file. Request yang melebihi `post_max_size` (Laravel menerima request kosong) tetap menghasilkan pesan "Ukuran file melebihi batas server (maks. X MB)" di bawah field file, bukan halaman error |
| Field array/nested (`items.0.name`) | Di bawah input pada baris yang bersangkutan |
| Form AJAX (`fetch`) | Respons 422 dipetakan ke field lewat nama (`items.0.name` ↔ `items[0][name]`) dan dirender dengan komponen yang sama |
| Error untuk key yang tidak ada di form (mis. `tenant_id` dimanipulasi) | Tampil di area kesalahan form (`<x-ui.form-error>`, satu baris di atas tombol aksi) dengan pesan generik "Data tidak valid. Muat ulang halaman lalu coba lagi." dan dicatat di log; nama field internal tidak dibocorkan |
| Field salah berada di tab/accordion tersembunyi | Tab atau accordion dibuka otomatis, tab diberi penanda error (titik `--danger-700` dengan `aria-label`), lalu fokus ke field |
| Form di dalam modal | Modal tetap terbuka; error di bawah field di dalam modal |
| Konfirmasi dengan mengetik (SweetAlert2) | `showValidationMessage`, yang tampil di bawah input |

**Teks pesan:** dari `lang/{id,en}/validation.php` dengan nama atribut yang ramah (`attributes`), spesifik dan bisa ditindaklanjuti ("Email wajib diisi", "Password minimal 8 karakter", "Format email belum benar"), bukan "Input tidak valid" (Section 14).

### 11.7 Struktur File dan Aturan Teknis

```
resources/
  css/
    tokens.css          # design tokens (11.2)
    ui.css              # primitif bersama (button, input, badge) — hanya memakai tokens
    landing.css         # entry CSS landing
    auth.css            # entry CSS auth
    panel.css           # entry CSS panel
  js/
    landing.js
    auth.js
    panel.js
    lib/
      dialog.js         # satu-satunya pintu SweetAlert2 (11.6.A)
      i18n.js           # t() membaca window.i18n (Section 14)
  views/
    layouts/            # landing / auth / panel
    landing/            # home, dan legal/{id,en}/ (terms, privacy, sla)
    auth/               # login, lupa/reset password, terima undangan, registrasi
    panel/
      platform/         # multi_tenant: konteks Platform (superadmin lintas tenant)
      workspace/        # multi_tenant: workspace tenant; single: halaman utama panel
      settings/
    components/
      ui/               # primitif bersama: field, form-error, confirm-form, locale-switcher, dll
      landing/          # hero, feature-grid, pricing/donasi, faq, footer
      panel/            # sidebar, topbar, data-table, stat-card, empty-state, help-widget, flash
  guides/{id,en}/       # isi panduan pengguna per bahasa (Section 13)
lang/
  id/                   # bahasa sumber (default)
  en/                   # terjemahan; kunci harus sama dengan id
```

- Vite punya entry terpisah per permukaan. **Landing tidak memuat `panel.css`/`panel.js`, dan sebaliknya**, demi kecepatan landing (SEO) dan agar gaya tidak saling bocor.
- Komponen `ui/*` tidak tahu konteks halaman. Komponen `landing/*` tidak dipakai di panel, dan `panel/*` tidak dipakai di landing.
- Hasil scaffold Breeze **semuanya diganti atau dihapus** — ini mencakup: `layouts/app.blade.php`, `layouts/guest.blade.php`, `layouts/navigation.blade.php`, dan **seluruh view `auth/*` bawaan beserta komponen Breeze-nya** (`<x-guest-layout>`, `<x-auth-session-status>`, `<x-input-label>`, `<x-text-input>`, `<x-primary-button>`, dll.). Tidak boleh ada satupun penggunaan komponen Breeze yang tersisa di view auth manapun.
- Aset di-build lokal (`npm run build`), bukan di server (Section 10).

**Konten wajib setiap file CSS entry.** Tiga file entry (`landing.css`, `auth.css`, `panel.css`) **tidak boleh kosong**. Minimal harus berisi:
```css
@import './tokens.css';
@import './ui.css';
/* ... gaya permukaan ... */
```
File kosong dikompilasi Vite menjadi output nol byte — halaman akan tampil tanpa styling sama sekali. Verifikasi ukuran output `public/build/assets/` setelah `npm run build`; jika salah satu kurang dari 1 KB, ada file entry yang kosong.

**Struktur HTML wajib permukaan Auth.** `layouts/auth.blade.php` harus merender `.auth-wrapper` yang berisi `<x-ui.locale-switcher />` dan `@yield('content')`. Setiap view auth (`login`, `forgot-password`, `reset-password`, `confirm-password`, `verify-email`, `consent`, `account-disabled`, `change-password`, `accept-invitation`) harus membungkus kontennya dalam:
```html
<div class="auth-card">
    <div class="auth-card__logo"><!-- tautan ke / dengan nama app --></div>
    <h1 class="auth-card__title"><!-- judul halaman --></h1>
    <p class="auth-card__subtitle"><!-- deskripsi singkat --></p>
    <form class="auth-form" ...><!-- field dan tombol --></form>
</div>
```
Tanpa struktur ini, auth CSS tidak teraplikasi dan halaman tampil tanpa card terpusat.

**Struktur HTML wajib permukaan Landing.** Header navigasi (logo, nav anchor, locale switcher, tombol Masuk) harus ada di `layouts/landing.blade.php` — **bukan** di komponen terpisah atau di view `landing/index.blade.php`. Ini memastikan header muncul di semua halaman yang memakai layout landing (home, legal) tanpa duplikasi.

### 11.8 Positive, Negative, dan Edge Case Desain

**Positive**
- Mengganti nilai brand di `tokens.css` mengubah landing, auth, dan panel sekaligus tanpa menyentuh komponen.
- Landing dan panel hanya memuat aset miliknya masing-masing.

**Negative**
- Request tanpa permission menampilkan halaman 403 yang didesain dengan layout panel, bukan halaman error default Laravel. Halaman 404, 419, 500, dan 503 tersedia untuk landing, auth, dan panel dengan layout masing-masing.
- Aset Vite gagal dimuat (manifest hilang/tidak sinkron) → halaman produksi tetap terbaca dengan font sistem sebagai fallback, dan penyebabnya mudah dikenali (Section 10).
- Warna brand baru tidak lolos kontras → tidak dipakai; pilih nilai lain sampai lolos (11.2).

**Edge case**
- Nama tenant/user sangat panjang → dipotong dengan tooltip di sidebar, topbar, dan tabel; layout tidak rusak.
- Logo tenant belum diunggah atau rasio tidak lazim → fallback inisial; logo ditampung di kotak berukuran tetap dengan `object-fit: contain`.
- Tabel kosong berbeda dari hasil filter kosong → pesan dan ajakan aksinya berbeda ("Belum ada data" vs "Tidak ada hasil untuk filter ini").
- Label dan tombol dalam satu bahasa yang lebih panjang dari bahasa lainnya → layout tidak boleh bergantung pada panjang teks tertentu.
- Konfirmasi dibatalkan (Batal, `Esc`, klik di luar) → tidak ada request terkirim dan fokus kembali ke tombol pemicu. Klik ganda pada tombol konfirmasi → hanya satu request (`showLoaderOnConfirm`).
- Error validasi untuk field di tab tersembunyi → tab terbuka otomatis dan fokus pindah ke field pertama yang salah. Key error yang tidak punya field → `<x-ui.form-error>` di atas form, bukan hilang.
- Jam yang sama tampil berbeda untuk pengguna di zona berbeda, tetapi selalu dengan singkatan zona (WIB/WITA/WIT) sehingga tidak ambigu; di tabel, tooltip pada waktu relatif ("3 jam lalu") menampilkan waktu lengkap beserta zona.
- Teks tanpa terjemahan di `en` → fallback ke `id` dan tercatat di log, bukan kunci mentah seperti `panel.users.title` yang tampil ke pengguna.
- Angka, tanggal, dan mata uang diformat lewat satu helper yang mengikuti bahasa aktif (Rp, `dd MMM yyyy`, zona waktu pengguna, Section 14.9), bukan format manual di tiap halaman.
- Screenshot landing belum tersedia → pakai ilustrasi berpalet brand, bukan gambar placeholder kosong atau stok generik.
- JS dinonaktifkan atau lambat → landing tetap menampilkan konten inti (FAQ bekerja lewat `<details>`).
- Dark mode (jika dipakai) → semua badge, status, dan banner tetap terbaca.
- Maintenance mode (503) tampil dengan style brand, dan superadmin tetap bisa masuk (Section 3.1).
- Bottom action bar (form) atau footer panel tidak boleh tertutup tombol panduan: area konten panel diberi `padding-bottom` yang cukup (Section 13.6).

### 11.9 Kontrak Desain: Apa yang Boleh dan Tidak Boleh Diubah

| Boleh diubah per project | Tidak boleh diubah (standar Aliria Tech) |
|---|---|
| Nilai warna brand di `tokens.css` (setelah verifikasi kontras 11.2), logo, nama produk | Struktur layout: header landing, sidebar, topbar, lima template halaman panel |
| Font heading (dengan alasan tertulis di Section 15); body tetap Inter | Skala spacing, radius, bayangan, dan breakpoint |
| Copy, ilustrasi, dan screenshot landing | Ukuran dan anatomi komponen (11.6) |
| Pemilihan dan urutan section landing, selama masih dari daftar baku Section 4 | Aturan aksesibilitas: kontras, fokus, ukuran sentuh, label form |
| Isi menu sidebar (modul project) dan label bahasa | Pemisahan landing / auth / panel dan entry Vite masing-masing |
| | SweetAlert2 untuk semua dialog dan toast; error validasi di bawah field; bahasa `id` dan `en`; waktu disimpan UTC dan tampil di zona pengguna |
| Dark mode aktif/tidak | Pemetaan warna badge status, posisi toast (kanan atas), tombol panduan (kanan bawah) |
| Logo dan nama tenant (diganti oleh tenant itu sendiri, tanpa mengubah tema) | Satu set ikon (Heroicons) serta footer default dan kredit Aliria Tech (Section 12) |

### 11.10 Checklist Desain dan Keputusan Per Project

Sebelum sebuah halaman dianggap selesai:
- [ ] Hanya memakai token (tidak ada hex/px/font tertulis langsung di Blade).
- [ ] Memakai salah satu template halaman (panel) atau susunan section baku (landing).
- [ ] Semua state ada: memuat, kosong, error, sukses, disabled.
- [ ] Teks lolos kontras; fokus keyboard terlihat; bisa dioperasikan tanpa mouse.
- [ ] Tampil benar di 360px, 768px, dan 1280px tanpa overflow horizontal pada halaman.
- [ ] Badge status memakai pemetaan baku; tombol memakai kata kerja baku.
- [ ] Footer default hadir (Section 12) dan tombol panduan hadir di panel (Section 13).
- [ ] Aksi destruktif memakai `<x-ui.confirm-form>` (SweetAlert2); tidak ada `confirm()`/`alert()`/`prompt()`.
- [ ] Setiap input memakai `<x-ui.field>`; error muncul tepat di bawah field dan fokus pindah ke field pertama yang salah.
- [ ] Waktu memakai helper zona (UTC → zona pengguna) dan menampilkan singkatan zona.
- [ ] Teks lewat `__()`/`t()`, ada di `id` dan `en`, dan halaman diperiksa dalam kedua bahasa (panjang teks, format tanggal/angka).

Arah visual landing, arah visual panel, dark mode, font, override brand, dan sumber visual ditentukan di Section 15 **sebelum halaman pertama dibuat**. Selama kolom itu masih kosong, jangan mulai menulis view.

---

## 12. [CORE FRAMEWORK] Footer Default, Terms of Service (TOS), Kebijakan Privasi, dan SLA

Footer dan tiga halaman legal ini **wajib ada di setiap project** (`multi_tenant` maupun `single`, semua `monetization_model`). Isinya default yang siap pakai dan dikonfigurasi lewat `.env`/config, bukan ditulis ulang tiap project.

> **Catatan penting:** template legal di bagian ini adalah titik awal yang masuk akal, **bukan nasihat hukum**. Sebelum project dipublikasikan, TOS, Kebijakan Privasi, dan SLA harus ditinjau oleh orang yang berwenang (idealnya penasihat hukum), terutama bila project memproses data pribadi atau menerima pembayaran.

### 12.1 Footer Default

Footer tampil di tiga permukaan dengan bentuk berbeda, tetapi isi wajibnya sama.

**Isi wajib di setiap bentuk footer**
- **Kredit**: "Dikembangkan oleh **Aliria Tech**" (English: "Developed by **Aliria Tech**"; seluruh teks footer lewat file bahasa, Section 14). Wajib, tidak bisa dimatikan lewat UI mana pun. Jika `ALIRIA_CREDIT_URL` diisi, teks "Aliria Tech" menjadi tautan (`target="_blank"`, `rel="noopener"`); jika kosong, tampil sebagai teks biasa. Menghapus kredit hanya boleh lewat keputusan eksplisit yang dicatat di Section 15.
- **Versi**: "Versi {APP_VERSION}" dari `.env` (12.2).
- **Hak cipta**: "© {tahun} {APP_NAME}". Tahun diambil dari waktu saat ini dalam zona tampil default platform (Section 14.9), bukan diketik manual.
- **Tautan legal**: Syarat & Ketentuan (`/terms`), Kebijakan Privasi (`/privacy`), SLA (`/sla`).
- **Kontak**: `SUPPORT_EMAIL` sebagai tautan `mailto:`.

| Bentuk | Dipakai di | Susunan |
|---|---|---|
| **Penuh** | Landing | Latar `--navy-900`, teks `--navy-100`/`--navy-200`, tautan putih dengan garis bawah saat hover. Baris atas: kolom brand (logo versi putih dan deskripsi maksimal 240 karakter), kolom "Produk" (tautan anchor ke section yang ada), kolom "Legal", kolom "Kontak". Bar bawah (border atas `--navy-700`): kiri "© {tahun} {APP_NAME}. Dikembangkan oleh Aliria Tech.", kanan "Versi {APP_VERSION}". Mobile: kolom bertumpuk, bar bawah bertumpuk dan di tengah. |
| **Ringkas** | Auth | Di bawah kartu form, di tengah: baris pertama tautan "Syarat & Ketentuan · Kebijakan Privasi · SLA", baris kedua kecil (12/16, muted) "Dikembangkan oleh Aliria Tech · Versi {APP_VERSION}". |
| **Strip** | Panel | Strip tipis di dasar area konten (tinggi 40): kiri "© {tahun} {APP_NAME}", kanan "Aliria Tech · Versi {APP_VERSION} · Syarat · Privasi · SLA". Di mobile membungkus menjadi dua baris. Area konten panel diberi ruang bawah agar tidak tertutup tombol panduan (Section 13.6). |

### 12.2 Versi Dinamis dari `.env`

```
APP_NAME="Nama Project"
APP_VERSION=1.0.0
ALIRIA_CREDIT_URL=            # opsional: alamat situs Aliria Tech
SUPPORT_EMAIL=support@contoh.id
```

- `config/app.php` berisi `'version' => env('APP_VERSION', '0.0.0')`. `env()` hanya dipanggil di file config, tidak langsung di view atau controller, supaya tetap bekerja saat config di-cache.
- Satu helper `app_version()` yang dipakai semua footer. Helper memvalidasi format (`MAJOR.MINOR.PATCH` dengan akhiran pra-rilis opsional, mis. `1.2.0-beta.1`). Nilai kosong atau tidak valid → fallback `0.0.0` dan tercatat satu kali di log; footer tidak pernah menampilkan "Versi " yang kosong atau teks aneh. Nilai selalu di-escape (`{{ }}`).
- Di environment selain `production`, footer menambah label kecil `staging`/`local` di samping versi agar environment tidak tertukar.
- Format versi mengikuti semantic versioning: naikkan `PATCH` untuk perbaikan, `MINOR` untuk fitur baru yang kompatibel, `MAJOR` untuk perubahan besar (termasuk perubahan arsitektur seperti di Section 2.0 dan 3.4.D). `APP_VERSION` dinaikkan di setiap rilis.
- **Shared hosting:** setelah mengubah `.env` di server, versi baru baru tampil jika cache config dibersihkan (`php artisan config:clear`, lalu `config:cache` bila dipakai). Jika tidak ada akses SSH, hapus berkas `bootstrap/cache/config.php` lewat File Manager cPanel.

### 12.3 Halaman Legal Default

Tiga halaman publik (bisa dibuka tanpa login, memakai layout landing, dan tetap bisa dibuka oleh user yang tenant-nya `suspended`):

| Halaman | Route (id / en) | View (per bahasa, fallback ke `id`) |
|---|---|---|
| Syarat & Ketentuan (TOS) | `/terms` · `/en/terms` | `landing/legal/{id,en}/terms.blade.php` |
| Kebijakan Privasi | `/privacy` · `/en/privacy` | `landing/legal/{id,en}/privacy.blade.php` |
| SLA (Service Level Agreement) | `/sla` · `/en/sla` | `landing/legal/{id,en}/sla.blade.php` |

Setiap halaman tersedia dalam dua bahasa (Section 14) dan menampilkan judul, **versi** dan **tanggal berlaku**, daftar isi (anchor), isi dengan heading bernomor, dan kontak. Lebar teks `--container-prose`.

**Konfigurasi (`config/legal.php`, nilainya dari `.env`)**

```
LEGAL_ENTITY_NAME="Aliria Tech"          # pihak penyelenggara layanan
LEGAL_ENTITY_ADDRESS=                    # opsional
LEGAL_GOVERNING_COUNTRY=ID               # kode negara; nama hukumnya diambil dari lang/*/legal.php
LEGAL_JURISDICTION_CITY=                 # kota domisili pengadilan (nama diri); kosong = klausul tanpa kota
LEGAL_VERSION=1.0                        # versi TOS + Kebijakan Privasi (dasar persetujuan)
LEGAL_EFFECTIVE_DATE=2026-01-01          # format YYYY-MM-DD, tampil sesuai bahasa aktif
SLA_VERSION=1.0
SLA_EFFECTIVE_DATE=2026-01-01
SLA_UPTIME_TARGET=                       # kosong = upaya terbaik tanpa persentase; contoh: 99.5
SLA_SUPPORT_DAYS=1-5                     # hari dukungan, ISO (1 = Senin ... 7 = Minggu)
SLA_SUPPORT_TIMEZONE=Asia/Jakarta        # zona jam dukungan; tampil dikonversi ke zona pembaca, dengan zona asli tertulis
SLA_SUPPORT_START=09:00                  # jam mulai dukungan (dalam SLA_SUPPORT_TIMEZONE)
SLA_SUPPORT_END=17:00                    # jam selesai dukungan
SLA_RESPONSE_CRITICAL_HOURS=4            # waktu respons dalam jam kerja
SLA_RESPONSE_HIGH_HOURS=8
SLA_RESPONSE_NORMAL_HOURS=24
SLA_MAINTENANCE_NOTICE_DAYS=2
SLA_CREDIT_ENABLED=false
```

**Isi minimal Syarat & Ketentuan**
1. Pihak, definisi, dan penerimaan ketentuan.
2. Akun dan keamanan (menjaga kredensial, kebenaran data, satu orang satu akun).
3. Penggunaan yang diizinkan dan dilarang (penyalahgunaan, akses tidak sah, pelanggaran hukum).
4. Konten dan data pengguna (kepemilikan tetap pada pengguna, izin terbatas agar layanan berjalan).
5. **Fitur AI/LLM**: keluaran AI bisa keliru dan harus diperiksa pengguna; isi permintaan diproses oleh penyedia LLM sesuai konfigurasi (cloud atau lokal); pengguna yang memakai API key sendiri tunduk juga pada ketentuan penyedia tersebut; hindari memasukkan data sensitif yang tidak diperlukan.
6. Ketentuan pembayaran sesuai `monetization_model` (tabel di bawah).
7. Penangguhan dan penghentian (kapan akun/tenant dapat disuspend, dan apa yang terjadi pada data).
8. Batasan tanggung jawab dan jaminan layanan (layanan disediakan "sebagaimana adanya", tunduk pada SLA).
9. Perubahan ketentuan dan pemberitahuannya (mengacu pada `LEGAL_VERSION`).
10. Hukum yang berlaku, penyelesaian sengketa, dan kontak.

**Isi minimal Kebijakan Privasi**
1. Data yang dikumpulkan (data akun, data penggunaan, konten yang dimasukkan, data pembayaran bila ada, log teknis).
2. Tujuan dan dasar pemrosesan.
3. Pihak ketiga yang menerima data: penyedia LLM (bila mode cloud), payment gateway (bila berbayar/donasi), layanan email, penyedia hosting.
4. **Akses oleh tim pengelola:** pada `multi_tenant`, jelaskan bahwa superadmin dapat mengakses akun admin tenant untuk dukungan teknis lewat fitur impersonation dan setiap akses **tercatat di audit log** (Section 2.4). Pada `single`, jelaskan bahwa akun dikelola oleh superadmin.
5. Penyimpanan dan penghapusan data (mengacu pada soft delete, Section 7) serta lama penyimpanan.
6. Hak pengguna (akses, perbaikan, ekspor data, penghapusan) dan cara mengajukannya.
7. Keamanan data secara umum, cookie/sesi yang dipakai, dan kontak untuk pertanyaan privasi.

**Isi minimal SLA**
1. Cakupan layanan.
2. **Ketersediaan**: bila `SLA_UPTIME_TARGET` terisi, tampilkan target dan cara pengukurannya; bila kosong, tulis bahwa layanan disediakan dengan upaya terbaik tanpa target persentase.
3. Pemeliharaan terencana (diumumkan minimal `SLA_MAINTENANCE_NOTICE_DAYS` hari sebelumnya) dan pemeliharaan darurat.
4. Dukungan: jam layanan (dirangkai dari `SLA_SUPPORT_DAYS/START/END` menjadi teks sesuai bahasa aktif, mis. "Senin–Jumat, 09.00–17.00 WIB" atau "Monday–Friday, 09:00–17:00 WIB"), kanal (email `SUPPORT_EMAIL`), dan **tabel waktu respons** menurut tingkat keparahan (Kritis, Tinggi, Normal) dari `SLA_RESPONSE_*_HOURS` (ditampilkan sebagai "jam kerja"/"business hours").
5. Pengecualian: gangguan penyedia pihak ketiga (hosting, LLM, payment gateway, email), force majeure, pemeliharaan terencana, serta penyalahgunaan oleh pengguna.
6. Kompensasi: hanya tampil bila `SLA_CREDIT_ENABLED=true` dan project bermodel `subscription`; selain itu tidak ada kompensasi.

**Penyesuaian per `monetization_model` dan `project_type`**

| Klausul | `subscription` | `donation` | `free` (internal) |
|---|---|---|---|
| Pembayaran (TOS) | Plan, siklus tagihan, perpanjangan, pembatalan, masa tenggang `past_due` (Section 3.4.A), pajak bila berlaku | Donasi bersifat sukarela; kebijakan pengembalian dana ditentukan project (default: hanya untuk kesalahan transaksi); donasi tidak membeli fitur atau akses | Tidak ada klausul pembayaran |
| Siapa yang boleh memakai | Pemegang akun yang berlangganan | Pemegang akun terdaftar | Hanya anggota organisasi yang diberi akses; tidak untuk didistribusikan ke pihak luar |
| Tingkat SLA | Sesuai konfigurasi, kompensasi opsional | Upaya terbaik, tanpa kompensasi | Upaya terbaik, dukungan lewat kanal internal, tanpa kompensasi |

| Klausul | `multi_tenant` | `single` |
|---|---|---|
| Tanggung jawab akun | Admin tenant bertanggung jawab atas user dan konten di tenant-nya; data antar tenant terisolasi | Superadmin mengelola seluruh akun; pengguna bertanggung jawab atas akunnya sendiri |
| Penghentian | Suspend/hapus pada tingkat tenant (Section 7) | Nonaktifkan/hapus pada tingkat akun |

**Aturan realistis untuk SLA.** Jangan menuliskan target ketersediaan yang lebih tinggi daripada yang dijamin penyedia hosting, dan isi `SLA_UPTIME_TARGET` hanya bila ada cara mengukurnya (mis. monitor uptime eksternal). Pada shared hosting, nilai default yang jujur adalah "upaya terbaik" tanpa persentase.

### 12.4 Persetujuan (Consent) dan Versi Legal

- Tabel `users` punya kolom `terms_accepted_at` dan `terms_version` (mengikuti `LEGAL_VERSION`).
- **Form registrasi dan form terima undangan** memuat checkbox wajib: "Saya menyetujui Syarat & Ketentuan dan Kebijakan Privasi", dengan tautan yang dibuka di tab baru. Validasi dilakukan di **server**, bukan hanya di JS; tidak dicentang → ditolak dengan pesan yang jelas.
- Alur menurut tipe project:
  - `multi_tenant`: user pertama yang mendaftarkan tenant (calon admin) menyetujui saat registrasi; user lain menyetujui saat menerima undangan dari admin tenant.
  - `single`: akun dibuat oleh superadmin, jadi persetujuan diminta pada **login pertama**, bersamaan dengan penetapan password.
- **Kenaikan `LEGAL_VERSION`**: middleware `EnsureLegalAccepted` menampilkan layar persetujuan sebelum user bisa memakai panel. Selama layar itu tampil, user tetap boleh membaca dokumen, mengekspor data, dan keluar (logout). Kenaikan versi hanya untuk perubahan yang substansial; perbaikan salah ketik cukup mengubah teks tanpa menaikkan versi. Versi hanya naik, tidak pernah diturunkan.
- Saat superadmin sedang **impersonate**, layar persetujuan **tidak** ditampilkan dan tidak ada persetujuan yang dicatat atas nama user target (superadmin tidak boleh menyetujui untuk orang lain); banner impersonation tetap tampil.

### 12.5 Positive, Negative, dan Edge Case

**Positive**
- Footer tampil di landing, auth, dan panel dengan kredit Aliria Tech dan versi yang sama dengan `.env`.
- Setelah `APP_VERSION` diubah dan cache config dibersihkan, semua footer menampilkan versi baru.
- Halaman `/terms`, `/privacy`, `/sla` dapat dibuka tanpa login dan memuat versi serta tanggal berlaku yang benar.
- User baru mencentang persetujuan → `terms_accepted_at` dan `terms_version` tercatat.

**Negative**
- `APP_VERSION` kosong atau berformat salah → fallback `0.0.0` dan log peringatan; footer tidak rusak.
- Nilai di `config/legal.php` belum diisi (mis. `SUPPORT_EMAIL` kosong) → halaman legal tetap tampil dengan teks aman, tidak pernah menampilkan placeholder mentah seperti `{{ }}`, `TODO`, atau `[isi di sini]`. Kekosongan ini menjadi temuan di checklist deployment (Section 10).
- Checkbox persetujuan tidak dicentang, atau request dikirim tanpa field tersebut → ditolak di server.
- Route legal tidak ditemukan (404) → dianggap bug, karena footer menautkannya.

**Edge case**
- Cache config basi di shared hosting → versi lama masih tampil; langkah penyegaran ada di 12.2 dan checklist deployment.
- `APP_NAME` sangat panjang → footer memotong dengan elipsis dan tidak merusak layout.
- Tenant `suspended` atau user yang belum menyetujui versi terbaru tetap bisa membuka halaman legal dan logout.
- Kenaikan `LEGAL_VERSION` saat banyak user sedang aktif → mereka diminta menyetujui pada request berikutnya, bukan dikeluarkan paksa dari sesi.
- Klausul AI/LLM dan pembayaran hanya tampil bila relevan dengan konfigurasi project; halaman legal tidak boleh menjanjikan fitur yang tidak ada (misalnya klausul donasi pada project `free`).
- `LEGAL_EFFECTIVE_DATE`/`SLA_EFFECTIVE_DATE` diisi dengan tanggal rilis versi tersebut. Format salah → baris tanggal disembunyikan dan peringatan dicatat di log (halaman tetap tampil), bukan error 500.

---

## 13. [CORE FRAMEWORK] Tombol Panduan Mengambang (Floating Help)

Setiap project **wajib** punya tombol panduan mengambang di **kanan bawah** panel. Saat diklik, tombol membuka modal berisi panduan menggunakan fitur-fitur aplikasi. Tujuannya agar pengguna baru bisa mandiri tanpa harus bertanya ke admin atau tim pengembang.

### 13.1 Perilaku Dasar
- **Tampil di**: semua halaman panel (`platform`, `workspace`, `settings`). **Tidak tampil di**: landing (sudah ada FAQ), auth, halaman error, dan saat cetak (`@media print`).
- Klik tombol → modal panduan terbuka. Jika halaman saat ini punya topik terkait (lewat pemetaan route di 13.4), modal langsung menampilkan topik itu; jika tidak, modal menampilkan daftar semua topik.
- Panduan **kontekstual dan terfilter**: pengguna hanya melihat topik untuk fitur yang boleh ia akses (permission/role), sesuai `project_type` dan `monetization_model` project.
- Tombol bisa dimatikan lewat **settings global** (superadmin, default aktif) dan lewat **preferensi akun** masing-masing pengguna (default aktif). Menu akun di topbar selalu punya item "Panduan Penggunaan" yang membuka halaman panduan penuh (13.7), sehingga bantuan tetap terjangkau walau tombol mengambang dimatikan.

### 13.2 Spesifikasi Tombol
- Lingkaran `--help-size` (48px), latar `--color-primary`, ikon `question-mark-circle` (Heroicons outline, 24px) berwarna putih, `--shadow-md`. Hover: `--color-primary-hover`. Fokus: ring 2px `--color-focus` dengan offset 2.
- Posisi: `fixed`, `right` dan `bottom` sebesar `--help-offset` (24px; **16px di bawah `md`**) ditambah `env(safe-area-inset-bottom)` agar tidak tertutup bar sistem di perangkat mobile. Lapisan `--z-help`.
- Tooltip "Panduan" muncul saat hover dan saat fokus keyboard.
- Implementasi sebagai tautan (`<a href="{panel}/guides?from={route}">`) yang ditingkatkan oleh JS menjadi pembuka modal (progressive enhancement). Atribut: `aria-label="Buka panduan penggunaan"`, `aria-haspopup="dialog"`, `aria-expanded`.
- Tombol **tidak memuat isi panduan** saat halaman dimuat; konten baru diambil setelah diklik (13.7).

### 13.3 Spesifikasi Modal
- Memakai komponen modal baku (11.6), ukuran lg (lebar 720; di desktop memakai dua panel).
- **Header**: judul "Panduan Penggunaan", tombol tutup, dan kolom pencarian topik.
- **Desktop (`md` ke atas)**: panel kiri daftar topik yang dikelompokkan per modul (bisa dilipat), panel kanan isi topik. Hanya panel isi yang menggulir; header tetap terlihat.
- **Mobile**: layar penuh (`100dvh`) dengan dua langkah, yaitu daftar topik lalu isi topik dengan tombol "Kembali".
- **Footer**: "Versi {APP_VERSION}" dan "Butuh bantuan? {SUPPORT_EMAIL}" (Section 12), supaya pengguna bisa menyebut versi saat menghubungi dukungan.
- Pencarian memfilter judul dan kata kunci topik secara lokal di browser (tanpa request baru), tidak peka huruf besar/kecil.

### 13.4 Registri Topik dan Sumber Konten

Isi panduan disimpan sebagai berkas Markdown, dan daftar topiknya dikelola di satu registri. Tidak perlu package tambahan: Laravel sudah menyertakan parser Markdown (`Str::markdown()`).

```
config/guides.php          # registri topik
resources/guides/id/*.md   # isi per topik (bahasa Indonesia = default dan sumber)
resources/guides/en/*.md   # padanan English; nama berkas sama dengan id
public/guides/{key}/       # gambar pendukung (opsional)
```

Setiap entri registri berisi:

| Field | Fungsi |
|---|---|
| `key` | ID stabil (kebab-case). Tidak diganti-ganti karena dipakai sebagai tautan. |
| `title`, `group`, `order` | Kunci bahasa untuk judul (mis. `guides.topics.memulai`) dan kelompok modul, serta urutan tampil. Judul tidak ditulis langsung. |
| `file` | Nama berkas Markdown di `resources/guides/{locale}/`. |
| `keywords` | Kata kunci tambahan untuk pencarian. |
| `routes` | Daftar pola nama route yang memicu topik ini saat tombol diklik (mis. `settings.llm.*`). |
| `can` | Permission atau role yang dibutuhkan untuk melihat topik. |
| `project_type`, `monetization` | Kondisi tampil (`*` untuk semua). |

**Topik inti bawaan** (dikirim bersama kerangka; konten tiap topik hanya boleh menjelaskan fitur yang benar-benar ada di project itu):

| Key | Topik | Untuk | Tampil jika |
|---|---|---|---|
| `memulai` | Login pertama, ganti password, menyetujui syarat, mengenal menu | Semua | Selalu |
| `akun-keamanan` | Profil, ganti password, 2FA (jika ada), sesi aktif | Semua | Selalu |
| `pengguna` | Menambah/mengundang, mengubah role, menonaktifkan pengguna | Admin tenant (`multi_tenant`) atau superadmin (`single`) | Selalu |
| `integrasi-llm` | Memilih mode cloud/lokal, mengisi API key atau base URL, memakai "Test Connection" | Yang berhak mengatur LLM | Selalu |
| `langganan` | Memilih/mengubah plan, melihat invoice, arti status `past_due` | Pemegang langganan | `monetization: subscription` |
| `donasi` | Mengatur nominal sugestif dan target, melihat donasi masuk, halaman donasi publik | Pengelola donasi | `monetization: donation` |
| `manajemen-tenant` | Melihat tenant, suspend/aktifkan, memakai impersonation dan cara kembali | Superadmin | `project_type: multi_tenant` |
| `workspace-demo` | Memakai tenant demo milik sendiri untuk showcase | Superadmin | `project_type: multi_tenant` |
| `audit-log` | Membaca dan memfilter log aktivitas | Superadmin | Selalu |
| `maintenance` | Mengaktifkan maintenance mode dan arti whitelist | Superadmin | Selalu |
| `ekspor-data` | Mengekspor data (tenant atau akun) | Admin tenant / pengguna | Selalu |
| `bantuan` | Menghubungi dukungan, versi aplikasi, tautan TOS/Privasi/SLA | Semua | Selalu |

Setiap fitur khusus project menambah topiknya sendiri di registri yang sama.

**Aturan filter (dijalankan di server pada setiap request)**
- Pengguna efektif adalah **pengguna yang sedang dilayani**. Saat impersonation, panduan mengikuti peran admin tenant target, bukan superadmin.
- Topik yang `can`-nya tidak terpenuhi, atau yang kondisi `project_type`/`monetization`-nya tidak cocok, **tidak dikirim** ke browser dan tidak bisa dibuka lewat URL.
- Topik tanpa berkas Markdown di locale aktif memakai fallback ke bahasa Indonesia; bila tetap tidak ada, topik disembunyikan dari daftar dan kejadian dicatat di log.

### 13.5 Format dan Aturan Menulis Panduan

Struktur tiap berkas Markdown:

```
# Judul topik

**Ringkasan.** Satu sampai dua kalimat tentang apa yang bisa dilakukan.
**Siapa yang bisa:** peran yang berhak.

## Langkah-langkah
1. Buka menu **Pengaturan** lalu pilih **Integrasi LLM**.
2. ...

## Hasil yang diharapkan
Apa yang tampil setelah langkah selesai.

## Masalah umum
- **Gejala:** ... **Solusi:** ...

## Lihat juga
Tautan ke topik terkait.
```

Aturan:
- Bahasa Indonesia, sapaan "Anda", kalimat aktif, satu langkah satu tindakan, **maksimal 7 langkah** dan sekitar 400 kata per topik. Topik yang lebih panjang dipecah.
- Nama menu dan tombol ditulis persis seperti di UI dan dicetak tebal. Jika label di UI berubah, panduan diubah di commit yang sama.
- Hanya menjelaskan fitur yang benar-benar ada dan berfungsi. Tidak ada contoh dengan lorem ipsum atau data rekaan yang tidak masuk akal; contoh memakai data realistis dari domain project (Section 9.1).
- Gambar bersifat opsional: WebP, maksimal 150 KB, `alt` deskriptif, disimpan di `public/guides/{key}/`.
- Tidak ada HTML mentah di dalam berkas Markdown.

### 13.6 Penempatan, Lapisan, dan Bentrok Layout

- **Toast ada di kanan atas** (Section 11.6) supaya pojok kanan bawah khusus untuk tombol panduan.
- **Lapisan**: tombol berada di bawah drawer, modal, dan toast (`--z-help` 30 < drawer 40 < modal 50 < toast 60), tetapi di atas konten dan bar sticky (`--z-sticky` 20). Saat drawer sidebar atau modal lain terbuka, overlay menutupi tombol.
- **Action bar form** (menempel di dasar): pada halaman yang memilikinya, tombol panduan naik ke atas action bar (`bottom` = tinggi action bar + `--help-offset`), agar tidak menutupi tombol "Simpan Perubahan" yang rata kanan.
- **Footer strip panel** diberi `padding-right: calc(var(--help-size) + var(--help-offset) * 2)` agar tautan kanan tidak tertutup tombol.
- **Area konten panel** memakai `padding-bottom` minimal 88px (`--help-size` + `--help-offset` + 16) supaya baris terakhir tabel atau pagination tidak tersembunyi di belakang tombol.
- Dropdown atau popover yang terbuka dekat pojok kanan bawah harus mengubah posisi otomatis (flip ke atas/kiri), tidak tersembunyi di belakang tombol.

### 13.7 Endpoint, Rendering, dan Keamanan

- `{panel}` adalah awalan rute panel menurut tipe project (`/t/{slug}/panel` untuk tenant, `/platform` untuk Konteks Platform, `/panel` untuk `single`; Section 2.5). Panduan dilayani di bawah awalan yang sama.
- `GET {panel}/guides`: **halaman panduan penuh** (daftar dan isi dalam satu halaman). Dipakai sebagai fallback tanpa JS, sebagai tujuan item menu akun "Panduan Penggunaan", dan sebagai tautan yang bisa dibagikan.
- `GET {panel}/guides?format=json`: daftar topik yang sudah terfilter (dipanggil sekali saat modal pertama dibuka).
- `GET {panel}/guides/{key}`: isi satu topik (partial HTML untuk modal, atau halaman penuh bila dibuka langsung).
- Semua endpoint berada di belakang middleware auth dan `throttle` (mis. 60 permintaan per menit per user).
- Markdown dirender di server dengan `Str::markdown($teks, ['html_input' => 'strip', 'allow_unsafe_links' => false])`.
- Hasil render di-cache dengan kunci yang memuat `key`, locale, dan waktu modifikasi berkas (cache driver file, sesuai shared hosting), sehingga panduan yang diperbarui otomatis ter-refresh setelah deploy.
- Tombol dan modal tidak menambah dependency JS berat: cukup JS ringan yang sudah ada di `panel.js` (Alpine atau vanilla).

### 13.8 Aksesibilitas

- Modal: `role="dialog"`, `aria-modal="true"`, `aria-labelledby` ke judul. Saat dibuka, fokus pindah ke judul modal; fokus **terkunci** di dalam modal; `Esc` menutup; setelah ditutup fokus kembali ke tombol panduan.
- Klik pada backdrop menutup modal. Gulir halaman di belakang modal dikunci.
- Daftar topik dan hasil pencarian bisa dioperasikan dengan keyboard; hasil pencarian diumumkan lewat `aria-live="polite"` ("3 topik ditemukan" / "Tidak ada topik yang cocok").
- Animasi buka-tutup dimatikan pada `prefers-reduced-motion`.

### 13.9 Positive, Negative, dan Edge Case

**Positive**
- Klik tombol di halaman yang punya topik terkait → modal terbuka langsung pada topik itu; pencarian memfilter daftar; `Esc` menutup dan fokus kembali ke tombol.
- Pengguna hanya melihat topik sesuai peran dan konfigurasi project-nya.

**Negative**
- Berkas Markdown hilang atau gagal dirender → modal menampilkan "Panduan untuk fitur ini belum tersedia" dengan tautan ke daftar topik; kejadian dicatat di log; halaman di belakangnya tidak terganggu.
- Request ke endpoint gagal (jaringan putus atau 5xx) → state error di dalam modal dengan tombol "Coba lagi", bukan modal kosong.
- Pengguna membuka `key` yang bukan haknya lewat URL → **404** (bukan 403), supaya keberadaan fitur tidak bocor.
- Pencarian tanpa hasil → pesan "Tidak ada topik yang cocok" disertai tautan kontak dukungan.
- Pengguna tidak terautentikasi → diarahkan ke login; tidak ada isi panduan yang terkirim.

**Edge case**
- Topik sangat panjang → menggulir di dalam modal dengan header tetap terlihat.
- Layar kecil → modal layar penuh dengan navigasi dua langkah; tombol tidak menutupi tombol aksi utama halaman (13.6).
- Peran pengguna berubah, atau impersonation dimulai/diakhiri saat modal terbuka → modal ditutup/dimuat ulang mengikuti halaman, dan server memfilter ulang pada request berikutnya.
- JS dinonaktifkan → tombol berfungsi sebagai tautan biasa ke `{panel}/guides`.
- Tombol dimatikan secara global atau oleh pengguna → tombol tidak dirender, tetapi item menu "Panduan Penggunaan" tetap ada.
- Berkas panduan `en` belum ada → topik tampil dalam bahasa Indonesia dengan penanda "Hanya tersedia dalam Bahasa Indonesia", bukan kosong. Pengguna mengganti bahasa saat modal terbuka → daftar dan isi topik dimuat ulang dalam bahasa baru pada topik yang sama.
- Panduan lama setelah deploy → cache ikut diperbarui lewat waktu modifikasi berkas; tidak perlu membersihkan cache manual.
- Project `free`/`single` → topik yang tidak relevan (langganan, donasi, manajemen tenant, workspace demo) tidak muncul sama sekali, bukan tampil lalu kosong.

### 13.10 Definition of Done Panduan
Sebuah fitur baru belum dianggap selesai sebelum:
- [ ] Ada topik di `config/guides.php` dengan `can`, `routes`, dan kondisi project yang benar.
- [ ] Berkas Markdown-nya ditulis sesuai 13.5 dalam **dua bahasa** (`resources/guides/id/` dan `en/`), dan label di dalamnya sama dengan label di UI bahasa tersebut.
- [ ] Topik diuji dengan peran yang berhak dan peran yang tidak berhak (yang tidak berhak tidak melihatnya).
- [ ] Topik lama yang terdampak perubahan fitur sudah diperbarui.

---

## 14. [CORE FRAMEWORK] Lokalisasi: Bahasa (Indonesia dan English) dan Zona Waktu

### 14.1 Prinsip
- Setiap project mendukung **dua bahasa: Indonesia (`id`, default dan bahasa sumber) dan English (`en`)**. Bahasa lain tidak didukung secara default.
- **Tidak ada teks yang tampil ke pengguna ditulis langsung** (hardcode) di Blade, JS, PHP, email, atau validasi. Semuanya lewat file bahasa.
- `id` adalah bahasa sumber yang lengkap; `en` wajib memiliki kunci yang sama sebelum rilis.

### 14.2 Konfigurasi dan Struktur File

```
.env
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

lang/
  id/
    auth.php  passwords.php  pagination.php  validation.php   # bawaan Laravel, diterjemahkan
    ui.php          # tombol, label umum, menu, empty state, teks dialog
    landing.php     # copy landing
    panel.php       # teks khusus panel
    settings.php
    status.php      # label badge status (tenant, langganan, donasi, user)
    roles.php       # label role dan permission
    emails.php      # subjek dan isi email
    footer.php
    legal.php       # label halaman legal dan peta negara hukum
  en/               # struktur dan kunci identik dengan id/
```

- `lang/` dipublikasikan dengan `php artisan lang:publish`. Pakai file PHP berkunci terstruktur (`__('ui.save')`), bukan kalimat sebagai kunci.
- Kunci huruf kecil dengan titik dan dikelompokkan per modul. Placeholder memakai `:nama`; bentuk jamak memakai `trans_choice`.
- **Jangan menyusun kalimat dari potongan terjemahan** (urutan kata berbeda antar bahasa). Satu kalimat penuh adalah satu kunci dengan placeholder.
- Terjemahan validasi Laravel untuk `id` ditulis di `lang/id/validation.php`, termasuk `attributes` yang ramah. Paket terjemahan komunitas boleh dipakai jika kompatibel dengan versi Laravel yang terpasang dan lolos pemeriksaan dependency (Section 9.3).
- **Teks untuk JavaScript** (SweetAlert2, toast, validasi klien) dikirim server sebagai JSON (`window.i18n`, subset kunci `ui.*`) dan dibaca lewat `t('ui.cancel')` di `resources/js/lib/i18n.js`. Tidak ada string Indonesia atau Inggris yang ditulis di JS.
- Nilai mentah dari DB seperti `superadmin` atau `past_due` **tidak pernah** ditampilkan apa adanya; label role, permission, dan status selalu dipetakan lewat file bahasa.

### 14.3 Penentuan Bahasa Aktif (middleware `SetLocale`)

Urutan prioritas:
1. Pengguna yang login: `users.locale`.
2. Pengunjung: bahasa dari URL (awalan `/en` pada landing dan halaman legal, lihat 14.4), atau cookie `locale` dari pengalih bahasa.
3. Kunjungan pertama tanpa pilihan: header `Accept-Language`, hanya jika cocok dengan `id` atau `en`.
4. Default platform: pengaturan superadmin "Bahasa default" (Section 3.1), lalu `APP_LOCALE`.

Aturan:
- Hanya `id` dan `en` yang diterima. Nilai lain (query, cookie, header, atau kolom yang dimanipulasi) diabaikan dan jatuh ke default. Cookie `locale` berlaku 1 tahun.
- Saat pengguna login mengganti bahasa, pilihan disimpan ke `users.locale`. **Saat impersonation**, pergantian bahasa hanya berlaku di sesi dan tidak mengubah `users.locale` milik user target.
- Atribut `<html lang>` selalu sesuai bahasa aktif.

### 14.4 Pengalih Bahasa dan URL
- Komponen `<x-ui.locale-switcher>` menampilkan teks **ID | EN**, dengan nama penuh ("Bahasa Indonesia", "English") pada tooltip dan `aria-label`. Tidak memakai bendera, karena bendera mewakili negara, bukan bahasa.
- Lokasi: header landing (kanan, sebelum tombol Masuk), halaman auth (pojok kanan atas), dan panel (menu akun serta halaman preferensi akun).
- **Landing dan halaman legal** memakai awalan URL untuk English: Indonesia tanpa awalan (`/`, `/terms`), English dengan `/en` (`/en`, `/en/terms`). Pengalih membawa pengunjung ke halaman yang setara di bahasa lain. Setiap halaman punya `<link rel="alternate" hreflang="id|en|x-default">` dan `canonical`. Awalan selain `id`/`en` → 404.
- **Auth dan panel** tidak memakai awalan URL; bahasanya mengikuti 14.3.

### 14.5 Cakupan Terjemahan

**Wajib dua bahasa:** label UI, menu, tombol, pesan validasi dan error, toast dan dialog (SweetAlert2), email (subjek dan isi), copy landing, footer, halaman legal (TOS, Privasi, SLA), topik panduan (Section 13), label badge status, label role/permission, dan empty state.

**Tidak diterjemahkan:** data buatan pengguna (nama tenant, isi catatan), nama merek ("Aliria Tech"), dan nilai teknis.

- **Audit log** menyimpan **kunci event dan parameternya** (mis. `tenant.suspended` beserta `tenant_id`), bukan kalimat jadi, supaya dirender sesuai bahasa pembaca.
- **Halaman legal:** satu view per bahasa (`landing/legal/{id,en}/terms.blade.php`, dan seterusnya), fallback ke `id`. Bahasa acuan yang berlaku bila ada perbedaan makna harus dinyatakan di tiap versi; defaultnya Indonesia, dan keputusan akhirnya bagian dari tinjauan legal (Section 12). `LEGAL_VERSION` berlaku untuk kedua bahasa; perbaikan terjemahan tanpa perubahan substansi tidak menaikkan versi.
- **Konfigurasi legal dan SLA di `.env`** hanya berisi nilai terstruktur (angka, kode, nama), bukan kalimat berbahasa tertentu (Section 12.3), supaya halaman dapat dirender dalam dua bahasa.

### 14.6 Format Sesuai Bahasa
- Satu helper format (Section 11.6) mengikuti bahasa aktif. Tanggal memakai `translatedFormat` dengan nama bulan sesuai bahasa. Mata uang tetap Rupiah di kedua bahasa dengan pemisah mengikuti bahasa (id: `Rp 1.250.000`, en: `Rp 1,250,000`). Zona waktu tampilan mengikuti pengguna (Section 14.9); default platform Asia/Jakarta (WIB).
- Ekstensi PHP `intl` tidak dijamin ada di shared hosting, jadi helper punya fallback tanpa `intl` (`number_format` dan nama bulan dari file bahasa). Ketersediaan `intl` dicek saat deploy (Section 10).
- Input angka memakai `inputmode="decimal"`. Server menormalkan input sesuai bahasa aktif (id: koma desimal, en: titik desimal) dan menolak input yang ambigu dengan pesan di bawah field (11.6.B). Nilai disimpan sebagai angka mentah.

### 14.7 Positive, Negative, dan Edge Case

**Positive**
- Mengganti ID ↔ EN mengubah seluruh halaman, pesan validasi, dialog, dan toast, dan pilihan tersimpan (akun atau cookie).
- Email dikirim dalam bahasa penerima. Landing English punya URL `/en` dan `hreflang`.

**Negative**
- Kunci terjemahan hilang di `en` → fallback ke `id`. Kunci mentah (mis. `ui.save`) **tidak pernah** tampil ke pengguna; kejadian dicatat di log.
- Locale tak dikenal (query, cookie, header) → diabaikan. Awalan URL tak dikenal → 404.

**Edge case**
- **Email dan notifikasi lewat queue** (dijalankan cron di shared hosting) berjalan tanpa konteks request, sehingga bahasa harus dibawa eksplisit: model `User` mengimplementasikan `HasLocalePreference` dan email memakai `->locale()`. Undangan ke orang yang belum punya akun memakai bahasa pengundang; penerima bisa menggantinya setelah login.
- Teks Indonesia umumnya lebih panjang daripada English → layout tidak boleh bergantung pada panjang teks (Section 11.8).
- Mengganti bahasa saat form berisi perubahan yang belum disimpan → pengalih memberi peringatan sebelum memuat ulang halaman, supaya input tidak hilang diam-diam.
- Topik panduan atau halaman legal belum punya terjemahan English → fallback ke `id`. Ini dianggap utang yang harus dilunasi sebelum rilis, bukan kondisi normal.
- Nama role yang tampil ("Superadmin", "Admin") konsisten di dua bahasa dan sama dengan yang dipakai di panduan.
- Menambah bahasa ketiga di luar `id`/`en` adalah perubahan standar dan harus dicatat di Section 15 beserta pemeriksaan penuh (file lang, legal, panduan, email, format).

### 14.8 Pemeriksaan Sebelum Rilis
- Perintah Artisan `i18n:check` (dibuat saat init project) membandingkan kunci `lang/id` dan `lang/en`, berkas `resources/guides/{id,en}`, dan view legal per bahasa. Perintah melaporkan yang hilang dan keluar dengan kode ≠ 0 bila ada. Dijalankan sebelum setiap deploy.
- Pemeriksaan teks hardcode: telusuri `resources/views`, `resources/js`, dan `app/` untuk teks tampilan yang tidak lewat `__()`/`t()` (atribut `placeholder=`, `title=`, `aria-label=`, node teks di Blade, `Swal.fire`, `confirm(`, `alert(`). Temuan diperbaiki sebelum rilis.

### 14.9 Zona Waktu

**Prinsip:** waktu **disimpan dalam UTC** dan **ditampilkan dalam zona waktu pengguna**. Tidak ada tanggal yang diformat dengan zona yang ditulis langsung di kode.

**Konfigurasi**

```
.env
APP_TIMEZONE=UTC                         # zona Laravel dan penyimpanan; jangan diganti ke WIB
DEFAULT_DISPLAY_TIMEZONE=Asia/Jakarta    # zona tampil bila pengguna belum memilih
```

- `config/app.php`: `'timezone' => env('APP_TIMEZONE', 'UTC')` dan `'display_timezone' => env('DEFAULT_DISPLAY_TIMEZONE', 'Asia/Jakarta')`. `env()` tidak dipanggil di luar config (Section 12.2).
- Kolom `users.timezone` (nullable, string zona IANA). Kosong berarti memakai zona tampil default platform.
- Superadmin mengatur **zona tampil default platform** di settings (Section 3.1). Nilai ini menimpa `DEFAULT_DISPLAY_TIMEZONE`; `.env` hanya nilai awal.
- Pilihan zona di UI: tiga zona Indonesia (WIB `Asia/Jakarta`, WITA `Asia/Makassar`, WIT `Asia/Jayapura`) ditampilkan paling atas dengan label "WIB/WITA/WIT" beserta selisih UTC. Zona IANA lain tersedia di daftar yang bisa dicari. Nilai selalu divalidasi terhadap daftar zona PHP (`DateTimeZone::listIdentifiers()`), bukan teks bebas.

**Penentuan zona tampil (middleware `SetTimezone`, setelah `SetLocale`)**
1. Pengguna login: `users.timezone`.
2. Pengunjung (landing, legal, auth): zona tampil default platform. Browser tidak dipakai untuk menebak zona di sisi server.
3. Pengguna login yang belum memilih dan punya zona browser berbeda dari default → tampil satu kali saran "Zona waktu perangkat Anda tampaknya X. Gunakan zona ini?" lewat dialog SweetAlert2. Jawaban apa pun disimpan, dan saran tidak muncul lagi. Zona tidak pernah berganti diam-diam.
4. Saat **impersonation**, zona tampil mengikuti pengguna target untuk tampilan, tetapi superadmin tidak mengubah `users.timezone` milik target. Audit log tetap dirender dalam zona pembaca yang sebenarnya (superadmin).

**Aturan penggunaan**
- Satu helper (Section 11.6/14.6) menerima nilai UTC dan menghasilkan teks sesuai zona dan bahasa aktif. Format tanggal tidak ditulis manual di Blade, dan JS memakai `Intl.DateTimeFormat` dengan zona yang dikirim server (`window.i18n.timezone`), bukan zona browser.
- Tampilan waktu yang berisi jam menyertakan singkatan zona (mis. "14.30 WIB", "14:30 WITA") atau `GMT+x` untuk zona non-Indonesia, supaya tidak ambigu.
- Input `datetime-local` dan field tanggal diinterpretasikan **di zona tampil pengguna**, lalu dikonversi ke UTC di server sebelum disimpan. Kebalikannya saat ditampilkan kembali di form.
- Email, ekspor (CSV/JSON), dan PDF memakai zona **penerima** (atau pengguna yang meminta ekspor), dengan zona dituliskan di header atau baris tanggal. Ekspor JSON memuat stempel waktu ISO 8601 dengan offset.
- Audit log menyimpan UTC. Tampilannya mengikuti zona pembaca.
- **Hitungan berbasis tanggal** (batas hari laporan harian, "hari ini" di dashboard) memakai zona **tenant** pada `multi_tenant` (kolom `tenants.timezone`, default diambil dari zona tampil platform; diatur admin tenant di Profil Tenant, Section 3.2) dan zona platform pada `single`. Anggota tenant di zona lain tetap melihat jam sesuai zonanya, tetapi batas hari mengikuti tenant, supaya laporan tidak berbeda antar anggota.
- **Waktu teknis** (kedaluwarsa token dan undangan, masa tenggang `past_due`, jadwal scheduler, `current_period_end`) dihitung dan dibandingkan dalam UTC, sebagai instan waktu absolut, tidak bergantung pada zona siapa pun.
- Tanggal tanpa jam (mis. `LEGAL_EFFECTIVE_DATE`, tanggal lahir) disimpan sebagai tipe `date` dan **tidak** dikonversi zona.
- Indonesia tidak memakai waktu musim panas; zona non-Indonesia yang memakainya ditangani oleh data zona PHP, bukan perhitungan manual (tidak ada "tambah 7 jam" di kode).

**Positive**
- Pengguna WITA mengganti zona ke WITA → semua jam di panel, email, dan ekspor bergeser +1 jam dari WIB, sedangkan data di database tidak berubah.
- Dua anggota tenant di WIB dan WIT melihat jam berbeda untuk kejadian yang sama, tetapi laporan harian tenant memotong hari di zona tenant.
- Form jadwal diisi "09:00" oleh pengguna WITA → tersimpan sebagai 01:00 UTC dan tampil kembali sebagai 09:00 WITA.

**Negative**
- Nilai zona tidak ada di daftar zona PHP (manipulasi request) → ditolak di server dengan pesan di bawah field (11.6.B), zona sebelumnya tetap.
- `users.timezone` berisi zona yang sudah tidak valid (data lama) → fallback ke default platform dan satu entri log, bukan error 500.
- `APP_TIMEZONE` diisi selain `UTC` → pemeriksaan boot menulis peringatan di log dan checklist deployment menandainya sebagai temuan (Section 10).

**Edge case**
- Perangkat pengguna berzona berbeda dari zona profilnya → jam tetap mengikuti zona profil; hanya saran satu kali di atas yang muncul.
- Pergantian zona saat ada jadwal berjalan → instan absolut tidak berubah, hanya cara tampilnya.
- Tenant mengganti zona tenant → laporan lama tidak dihitung ulang; batas hari baru berlaku mulai periode berikutnya, dan perubahan dicatat di audit log.
- Zona non-Indonesia dengan waktu musim panas → jam yang tidak ada atau terjadi dua kali pada hari pergantian ditangani oleh pustaka tanggal, dan form penjadwalan menampilkan peringatan bila waktu yang dipilih ambigu.
- Pengguna yang belum login melihat jam (mis. halaman status, pengumuman maintenance) → memakai zona tampil default platform dengan singkatan zona tertulis.
- Database memakai zona sesi selain UTC → kolom waktu bisa bergeser. Karena itu koneksi diatur memakai UTC (MySQL/MariaDB: `+00:00`; PostgreSQL: `UTC`; opsi `timezone` di `config/database.php`) dan hal ini dicek di checklist deployment.

---

## 15. [PROJECT-SPECIFIC] — Diagnosis Masalah Cat di Lapangan

> Project ini dibuat dari **Ide Aplikasi per Industri – Daftar Mitra CASC**, No. 2 (Ide 2). Mitra: PT. Avia Avian, Tbk. Bidang usaha: Industri cat dan pelapis (merek AVIA). Bagian [CORE FRAMEWORK] di atas tidak diubah.

**Keputusan level project (Section 0.1)**
- **Nama Project:** Diagnosis Masalah Cat di Lapangan
- **Mitra / pemilik aplikasi:** PT. Avia Avian, Tbk
- **Tipe project (`project_type`):** `single`. Tidak ada tabel `tenants`, `BelongsToTenant`, tenant demo, impersonation, slug, atau menu Tenant (Section 2.0). Panel di `/panel`.
- **Mekanisme monetisasi (`monetization_model`):** `free` (internal). Tidak ada plan, invoice, donasi, atau payment gateway (Section 3.4.C). Jika ide ini mencatat DP atau pembayaran, nilainya hanya dicatat sebagai data, tidak diproses aplikasi.
- **Payment gateway:** –

**Hosting dan deployment (Section 0.2 dan 10.1)**
- **Target hosting (`hosting_target`):** `shared_hosting` (Niagahoster/cPanel). Checklist Section 10.1 berlaku penuh.
- **Database (`db_engine`):** MySQL/MariaDB (`DB_CONNECTION=mysql`), kolasi `utf8mb4_unicode_ci`. Tidak memakai fitur khusus satu mesin.
- **Queue:** `QUEUE_RUNNER=scheduler`. Cron `schedule:run` tiap menit memicu `queue:work --stop-when-empty`. Pengingat dan job tidak dibuat time-sensitive; keterlambatan beberapa menit dianggap wajar (Section 7).
- **Cache dan session:** driver file atau database. Redis tidak dipakai.
- **Aset frontend:** `npm run build` di komputer lokal, lalu `public/build` diunggah. Node tidak dipakai di server.
- **Versi:** PHP 8.3 (`config.platform.php`). Versi Node untuk build lokal dikunci saat init lewat `.nvmrc`.
- **Upload file:** batas mengikuti `upload_max_filesize` dan `post_max_size` hosting. Batas ini ditampilkan di form sebelum unggah (Section 7).
- **Email:** SMTP cPanel atau layanan eksternal, dikonfigurasi lewat `.env`, tidak di-hardcode.
- **Verifikasi OS README:** belum ada. Semua subbagian ditandai "Belum diverifikasi" (Section 10.4).

**Domain dan fitur**
- **Domain bisnis:** Diagnosis kasus cat (rembes, jamur, mengelupas).
- **Modul inti** (fitur utama dari ide, tanpa AI):
  - Checklist diagnosis untuk kasus rembes, jamur, dan mengelupas, dengan pilihan ganda.
  - Foto kasus dan catatan lokasi.
  - Rekomendasi sistem cat dari panduan teknis yang disimpan di aplikasi.
  - Persetujuan admin sebelum rekomendasi dikirim sebagai PDF ke tukang.
- **Opsi AI** (lapisan tambahan, nonaktif secara default): membaca foto kasus dan mengusulkan rekomendasi dari panduan teknis. Rekomendasi tidak keluar sebelum disetujui admin. Syarat: LLM dikonfigurasi di Settings global (Section 3.3) dengan `mode: cloud`, karena shared hosting tidak menjalankan LLM lokal. Jika LLM nonaktif atau tidak terjangkau, fitur inti tetap berjalan. Langkah AI gagal dengan pesan jelas dan tidak menggantung. Hasil AI berstatus draf dan wajib disetujui staf sebelum dipakai atau dikirim.
  - **Keputusan implementasi (Fase 3):** satu driver HTTP OpenAI-compatible (`POST {base_url}/chat/completions`, bearer token). `provider` tetap string di database (`openai`, `openrouter`, `groq`, dst) supaya provider baru bisa ditambah tanpa mengubah skema. `mode=local` tidak dibangun.
  - Halaman `Pengaturan → Integrasi LLM` dibuat lebih awal di Fase 3 (hanya bagian LLM + tombol "Test Connection"); settings lain tetap Fase 4.
  - Foto yang dikirim ke penyedia: maksimal 3, diperkecil ke lebar 1024 px dan JPEG kualitas 75, sebagai data URL base64. Jika GD tidak tersedia atau berkas tidak terbaca, analisis tetap jalan memakai teks.
  - Pemanggilan sinkron dengan timeout 30 detik (`LLM_TIMEOUT`) dan connect timeout 10 detik. Panggilan tidak masuk queue.
  - Rekomendasi hasil AI menyimpan `source=ai`; hasil manual `source=manual`. Keduanya memakai gate approval yang sama (Fase 2).
  - **Keputusan implementasi (Fase 4):**
    - Settings global disimpan di tabel key-value `settings` (`key` unik, `value` teks, `type`), dibaca lewat `App\Support\Settings` dengan cache `settings.all` + memo. Urutan nilai: default kode ← `config`/`.env` ← database. Kosong berarti kembali ke config.
    - SMTP disimpan di database (password bertipe `secret`, dienkripsi `Crypt`) dan diterapkan runtime oleh `AppServiceProvider::boot()`: `mail.default=smtp`, host/port/username/password/scheme, `mail.from`, serta `session.lifetime`. `.env` tidak ditulis — shared hosting tidak perlu izin tulis berkas.
    - 2FA memakai TOTP penuh (`pragmarx/google2fa` + `bacon/bacon-qr-code`): QR SVG dirender lokal, `two_factor_secret` dan `two_factor_recovery_codes` dienkripsi lewat cast model, 8 kode pemulihan sekali pakai. Login berhenti di `/two-factor-challenge` selama sesi belum diverifikasi.
    - Branding aktif: nama aplikasi, logo, dan favicon (disk `public`, folder `branding`). Warna primer/aksen disimpan sebagai nilai tetapi belum diterapkan; penerapan menunggu redesain Fase 5.
    - Nonaktifkan user: kolom `is_active` + baris `sessions` pengguna dihapus + middleware `EnsureAccountIsActive` mengakhiri sesi yang masih hidup. Login akun nonaktif ditolak dengan pesan `auth.account_inactive`.
    - Halaman akun `/panel/account` (profil, keamanan, 2FA, sesi, preferensi, ekspor JSON, hapus akun). `/profile` hanya mengalihkan ke halaman akun.
    - Preferensi notifikasi (`notify_invitation`, `notify_recommendation`) disimpan dan dipakai pada pengiriman email yang sudah ada; tidak ada jenis email baru.
    - Maintenance mode dari UI: `maintenance.enabled` + `maintenance.message`, middleware `EnsureNotInMaintenance` mengembalikan 503 kecuali superadmin, halaman legal, dan logout.
    - Audit Log Viewer hanya baca (filter teks + jenis log, 25 baris per halaman) untuk pemegang `settings.manage`.
    - Ditunda: CRUD master checklist/panduan, CRUD role lewat UI, dan foto profil (avatar inisial sampai redesain Fase 5).
- **Role dan permission** (Section 2.2; role custom tidak boleh memuat `users.manage`, `settings.manage`, atau permission platform, Section 2.0):

| Role | Scope | Deskripsi |
|---|---|---|
| `superadmin` | Seluruh aplikasi | Pengelola akun, settings global, LLM, audit log, dan maintenance. Akun pertama dari seeder. |
| `member` | Seluruh aplikasi | Role dasar dari `RolesAndPermissionsSeeder` dengan permission minimal `diagnoses.view`. |
| `inspector` | 1 aplikasi | Mengisi checklist dan foto dari lapangan. |
| `admin_teknis` | 1 aplikasi | Menyetujui rekomendasi sebelum dikirim ke tukang. |

  Permission modul: `diagnoses.view`, `diagnoses.manage`, `diagnoses.approve`. Pembuatan role lewat UI belum diputuskan.
- **Akses dan akun:** semua akun dibuat atau diundang oleh superadmin. Pengguna menetapkan password sendiri dan menyetujui syarat pada login pertama (Section 12.4). Password tidak dikirim lewat email.
- **Audit log:** aksi sensitif tercatat, yaitu persetujuan, perubahan status, ekspor, dan akses ke data kredensial atau data pribadi (Section 8).
- **Penghapusan data:** soft delete untuk data bisnis, agar jejak audit tidak hilang (Section 7).

**Fitur, kasus positif, negatif, dan edge** (khusus ide ini; kerangka umum tetap berlaku)

*Positive*
  - Kasus lengkap, rekomendasi disetujui admin, dan PDF dikirim ke tukang.
  - Riwayat kasus per lokasi bisa dicari.
  - Rekomendasi lama tetap tersimpan dengan versi panduan yang dipakai.

*Negative*
  - Checklist kosong: kasus tidak bisa disimpan sebagai selesai.
  - Rekomendasi belum disetujui admin: tombol kirim tidak aktif.
  - AI nonaktif: checklist tetap bisa diisi dan rekomendasi dipilih manual dari daftar.

*Edge case*
  - Satu kasus punya gejala ganda (rembes dan jamur): checklist mendukung pilihan lebih dari satu.
  - Panduan teknis diperbarui: rekomendasi yang sudah dikirim tidak berubah, tetapi kasus baru memakai panduan terbaru.
  - Foto buram: aplikasi memberi peringatan, tetapi tidak memblokir penyimpanan.

**Catatan dari ide dan validasi**
- Pelengkap ringan: perusahaan ini kemungkinan sudah punya ERP. Aplikasi tidak menggantikan sistem inti.
- Ide ini belum divalidasi ke klien. Sebelum build, tanyakan dua hal: "Sekarang dicatat di mana (Excel, WhatsApp, kertas)?" dan "Siapa yang paling repot, dan berapa kali per minggu?" (Sumber: catatan validasi di dokumen ide.)
- Pesan ke pihak luar lewat tautan WhatsApp biasa dan dicatat staf. Tidak memakai WhatsApp Business API.

**Style (Section 11)**
- **Brand/warna:** default navy dan maroon Aliria Tech. Verifikasi kontras tidak perlu diulang.
- **Landing (Section 4.4, `free`):** profil penyelenggara (PT. Avia Avian, Tbk), tujuan aplikasi, fitur yang tersedia, FAQ, dan CTA "Masuk" serta "Hubungi Admin". Tanpa Pricing dan Donasi. Karena `single` tidak punya tenant demo, screenshot diambil dari data demo realistis di staging.
- **Panel:** arah visual belum ditentukan. Halaman memakai template Daftar, Detail, Form, dan Settings (Section 11.6).
- **Dark mode:** tidak. **Font heading:** Plus Jakarta Sans. **Sumber visual:** belum ditentukan.
- **Keputusan implementasi (Fase 5):**
  - Font dimuat lokal dari `public/fonts/*.woff2` (paket npm `@fontsource-variable/plus-jakarta-sans` dan `@fontsource-variable/inter`), disalin oleh `scripts/copy-fonts.mjs` saat `npm run fonts|build|dev`. Tidak ada permintaan ke Google Fonts atau `fonts.bunny.net`.
  - Tiga entry Vite terpisah: `landing.css`+`landing.js`, `auth.css`+`auth.js`, dan `panel.css`+`app.js`. Halaman publik tidak memuat aset panel; `app.css` dihapus.
  - Header landing ada di `layouts/landing.blade.php` supaya muncul juga di halaman legal. Halaman legal dibuat per bahasa: `resources/views/landing/legal/{id,en}/{terms,privacy,sla}.blade.php` (6 berkas), isi dari `lang/*/legal.php` dan nilai deployment dari `config/legal.php`.
  - Landing membaca teks dari `lang/*/landing.php`; semua view auth memakai `layouts/auth.blade.php` (`@extends`) dengan komponen `x-ui.auth-field`, `x-ui.auth-alert`, dan `x-ui.locale-switcher`.
  - `SetLocale` kini berurutan: `users.locale` → awalan URL `/en` → cookie `locale` → `app.locale`. Pengalih bahasa landing memakai peta rute di `App\Support\Landing`; auth/panel memakai `/locale/{locale}`.
  - Versi di footer dibaca dari `config('app.version')` lewat `app_version()`; nilai tidak valid jatuh ke `0.0.0` dan dicatat sekali di log.
  - Warna `app.theme_primary`/`app.theme_accent` diterapkan sebagai override CSS variable di `layouts/partials/theme.blade.php` (hanya nilai HEX yang diterima).

**Bahasa dan zona waktu (Section 14)**
- `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`. Rujukan dokumen legal: `id`. Bahasa yang didukung: `id` dan `en`.
- `DEFAULT_DISPLAY_TIMEZONE=Asia/Jakarta`. Batas hari laporan memakai zona platform.

**Legal, footer, dan dukungan (Section 12)**
- `APP_VERSION` awal: `0.1.0`.
- `SUPPORT_EMAIL`: belum ditentukan (wajib sebelum publikasi).
- `LEGAL_ENTITY_NAME`: belum ditentukan. Usulan PT. Avia Avian, Tbk, dikonfirmasi dulu.
- SLA: upaya terbaik tanpa target persentase (`SLA_UPTIME_TARGET` kosong), tanpa kompensasi (`SLA_CREDIT_ENABLED=false`), dukungan lewat kanal internal.
- Tinjauan legal oleh pihak berwenang: belum. Project belum boleh dipublikasikan. Ide ini memproses data bisnis klien, jadi tinjauan wajib dilakukan sebelum rilis.
- Kredit Aliria Tech tetap tampil di footer. `ALIRIA_CREDIT_URL` kosong.

**Panduan pengguna (Section 13)**
- Topik khusus project: `diagnosis-kasus` (Mengisi checklist diagnosis), `rekomendasi-sistem-cat` (Menyetujui dan mengirim rekomendasi).
- Topik inti yang tampil: `memulai`, `akun-keamanan`, `pengguna`, `integrasi-llm`, `audit-log`, `maintenance`, `ekspor-data`, `bantuan`. `integrasi-llm` hanya tampil bila Opsi AI diaktifkan.
- Topik `langganan`, `donasi`, `manajemen-tenant`, dan `workspace-demo` **tidak tampil**.
- Tombol panduan aktif secara default.
