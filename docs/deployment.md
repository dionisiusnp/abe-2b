# Panduan Deploy — Diagnosis Masalah Cat di Lapangan

Panduan ini menutup checklist Fase 8 (`docs/plan.md`) dan Section 10.1
`docs/project_standard.md`. Butir yang bisa diperiksa dari dalam aplikasi
dijalankan oleh `php artisan deploy:check`; butir yang hanya bisa diperiksa di
cPanel dicatat di sini sebagai langkah manual.

> **Blocker rilis, belum selesai:**
>
> 1. Tinjauan legal oleh pihak berwenang untuk `/terms`, `/privacy`, dan `/sla`.
> 2. `SUPPORT_EMAIL` dan `LEGAL_ENTITY_NAME` final dari PT. Avia Avian.
>
> Selama keduanya belum selesai, aplikasi **belum boleh dipublikasikan**.

---

## 1. Ringkasan status

| Butir | Diperiksa oleh | Status di repo ini |
|---|---|---|
| Document root, `.env`/`storage` tidak dapat diakses | Manual cPanel + `deploy:check` | `.htaccess` root disiapkan sebagai lapisan kedua |
| Ekstensi PHP (`bcmath`, `ctype`, `curl`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`, `intl`) | `deploy:check` | Semua tersedia kecuali `zip` di mesin pengembang (dikomentari di `php.ini` lokal); wajib aktif di server |
| `APP_DEBUG=false`, `APP_ENV=production` | `deploy:check --production` | `.env.production.example` |
| `LOG_CHANNEL=daily` + masa simpan | `deploy:check` | `daily`, 14 hari |
| `storage:link` + permission 755 | `deploy:check` | Sudah jalan lokal |
| Cron `schedule:run` | Manual cPanel | `routes/console.php` memicu `queue:work --stop-when-empty` |
| Kredensial unik, tidak ter-commit | `deploy:check` | `.env` di `.gitignore` |
| SSL | Manual cPanel | HSTS dikirim otomatis saat request HTTPS |
| Font WOFF2 + `public/build` | `deploy:check` | Ada; `public/build` di-upload manual |
| Seeder sekali, idempoten | `deploy:check` + `SeederIdempotencyTest` | Idempoten, diuji 2x di Fase 7 |
| `i18n:check` bersih | `i18n:check` | 998 kunci `id`/`en` |
| `APP_TIMEZONE=UTC` + zona tampil | `deploy:check` | UTC + `Asia/Jakarta` |
| Halaman legal terbuka tanpa login | Manual | Terbuka, **menunggu tinjauan legal** |
| Header keamanan | `SecurityHeadersTest` | CSP ber-nonce, HSTS, `nosniff`, `DENY` |

---

## 2. Urutan deploy

### 2.1 Di komputer lokal (sebelum upload)

```sh
npm run build
vendor/bin/phpunit
vendor/bin/phpunit -c phpunit.mysql.xml
php artisan i18n:check
vendor/bin/pint --test
```

`public/build` (termasuk `manifest.json`) dan `public/fonts` ikut ter-upload.
Jangan menjalankan `npm` di server.

### 2.2 Upload ke hosting

1. Upload seluruh proyek ke folder di luar `public_html`, misalnya
   `~/abe-2b/`.
2. Arahkan document root domain ke `~/abe-2b/public` lewat cPanel
   (**Domains → Manage → Document Root**).
3. Bila hosting tidak mengizinkan document root diubah: pindahkan **isi**
   `public/` ke `public_html/`, lalu sesuaikan `index.php` agar menunjuk ke
   `../abe-2b/vendor/autoload.php` dan `../abe-2b/bootstrap/app.php`. Berkas
   `.htaccess` di root proyek menjadi lapisan pengaman tambahan, bukan
   pengganti setelan ini.

### 2.3 Konfigurasi

```sh
cp .env.production.example .env
php artisan key:generate
```

Isi seluruh nilai bertanda **WAJIB** di `.env.production.example`, lalu:

```sh
php artisan config:clear
php artisan deploy:check --production
```

Perintah itu **harus** selesai tanpa butir `gagal`. Butir `tinjau` perlu
keputusan sadar, bukan diabaikan.

### 2.4 Migrasi dan seeder

```sh
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
```

Seeder superadmin bersifat idempoten: menjalankannya ulang tidak menimpa kata
sandi yang sudah diganti pengguna.

### 2.5 Cache produksi

```sh
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Bila salah satu gagal, **jangan** lanjut. Galat paling umum adalah closure di
`routes/` yang tidak bisa di-cache.

### 2.6 Cron cPanel

Tambahkan satu cron job:

```
* * * * * php /home/USER/abe-2b/artisan schedule:run >> /dev/null 2>&1
```

Scheduler memicu `queue:work --stop-when-empty` tiap menit (`QUEUE_RUNNER=scheduler`).

### 2.7 Verifikasi setelah deploy

Buka berurutan dan pastikan tidak ada error 500:

1. `https://domain/` — landing page, aset dan font termuat.
2. `https://domain/login` — halaman masuk bergaya sendiri.
3. Login superadmin → wajib ganti kata sandi → panel terbuka.
4. Satu halaman panel memuat CSS/JS (sidebar bisa diciutkan).
5. `https://domain/terms`, `/privacy`, `/sla` terbuka tanpa login.
6. `https://domain/panel/guides` menerima semua topik sesuai peran.
7. `https://domain/.env` → 403/404, `https://domain/storage/logs/laravel.log` → 403/404.

Bila langkah 1 atau 4 gagal dengan error Vite, periksa `public/build/manifest.json`
lebih dulu sebelum mencari bug lain.

---

## 3. Header keamanan

Semua respons web melewati `App\Http\Middleware\SecurityHeaders`:

| Header | Nilai |
|---|---|
| `Content-Security-Policy` | `default-src 'self'`; `script-src` dengan nonce per respons + `'unsafe-eval'` (Alpine); `style-src 'unsafe-inline'`; `frame-ancestors 'none'` |
| `X-Frame-Options` | `DENY` |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | `geolocation=(), microphone=(), camera=(), payment=(), usb=()` |
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` — hanya saat request HTTPS |
| `X-Powered-By` | dihapus |

CSP memakai nonce, bukan `'unsafe-inline'` untuk script. `'unsafe-eval'` tetap
dibutuhkan karena evaluator ekspresi Alpine memakai `new Function`; menghapusnya
membuat seluruh panel berhenti bekerja. `style-src` mengizinkan `'unsafe-inline'`
karena warna tema dari Pengaturan dikirim sebagai blok `<style>` dan beberapa
view memakai atribut `style` untuk jarak kecil.

Saat `npm run dev`, origin server Vite ditambahkan otomatis ke CSP dari berkas
`public/hot`. Berkas itu tidak pernah ikut ter-upload ke produksi.

---

## 4. Setelah deploy: yang wajib dipantau

- `storage/logs/laravel-YYYY-MM-DD.log` — periksa beberapa hari pertama.
- Antrean: `php artisan queue:failed` bila ada email undangan yang tidak terkirim.
- Kuota disk: log harian dibatasi 14 berkas; foto kasus tumbuh sesuai pemakaian.
- Cadangkan `APP_KEY` di luar repo. Tanpa kunci ini, kata sandi SMTP dan API
  key LLM yang tersimpan terenkripsi tidak dapat dibaca.

---

## 5. Pindah ke VPS (bila diperlukan)

Perbedaan utama: `QUEUE_RUNNER=daemon` dengan Supervisor, bukan cron. Setelah
mengubah nilai itu, jalankan ulang `php artisan config:cache` dan pastikan
scheduler tidak lagi menjalankan worker (sudah dijaga di `routes/console.php`).
