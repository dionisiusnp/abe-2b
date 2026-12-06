# Reposisi Target: Diagnosis Masalah Cat

Status: rencana saja. Tidak ada file aplikasi yang diubah.

Dokumen ini mencatat arah produk dari project manager. Isinya mencakup perubahan pasar, peran baru, dan fungsi AI.

---

## 1. Keputusan

| Hal | Sebelum | Sesudah |
|---|---|---|
| Pemilik dan pasar | PT. Avia Avian, Tbk | Perusahaan cat dan pelapis sejenis |
| Posisi PT. Avia | Pemilik aplikasi | Salah satu dari 40 atau lebih pengunjung pameran |
| Hubungan pengguna | Inspector ke tukang, satu arah | Inspector dan kontraktor, dua arah |
| Pihak yang mengirim laporan | Inspector saja | Kontraktor atau mandor juga |
| Badan hukum | Belum ditetapkan, usulan PT. Avia Avian | Aliria Tech |
| Model penyajian | Satu instalasi | Satu instalasi per klien sekarang, banyak tenant nanti |
| Branding | PT. Avia Avian di kode dan teks | Netral, diisi di Pengaturan > Branding |
| Fungsi AI | Satu fungsi, di dalam kasus | Lima fungsi, semua di bawah keputusan manusia |

Nama PT. Avia Avian muncul di `docs/overview.md` karena perusahaan itu mengunjungi pameran. Perusahaan itu bukan klien. File `docs/overview.md` tidak diubah karena file itu mencatat sumber ide.

---

## 2. Posisi produk

Aplikasi ini bukan alat internal satu merek cat. Perusahaan cat, distributor, aplikator, atau kontraktor pengecatan dapat memakainya untuk empat pekerjaan:

1. Mencatat kerusakan cat di lapangan dalam satu format baku.
2. Menyimpan riwayat setiap lokasi sebagai bukti.
3. Menyusun rekomendasi sistem cat dari panduan teknis berversi.
4. Menutup klaim garansi dengan jejak audit dari laporan sampai serah terima PDF.

Nilai utamanya adalah bukti dua arah. Alat yang hanya memuat catatan inspector mudah digantikan spreadsheet.

### 2.1 Segmen pelanggan

| Segmen | Kebutuhan utama |
|---|---|
| Pabrikan cat dan pelapis | Bukti klaim garansi, satu standar untuk setiap rekomendasi |
| Distributor dan toko cat | Tindak lanjut keluhan pelanggan atas suatu produk |
| Aplikator dan kontraktor pengecatan | Kanal laporan resmi, instruksi kerja yang jelas dari principal |
| Pengelola gedung dan properti | Riwayat kerusakan per lokasi, dibandingkan antar periode |

---

## 3. Peran dan alur kerja

### 3.1 Alur sekarang

    Inspector membuat kasus
    Admin teknis menyetujui
    PDF dikirim ke tukang

Alur ini satu arah. Tukang tidak punya kanal balik. Tukang hanya berupa nomor WhatsApp.

### 3.2 Alur tujuan

    Kontraktor melaporkan temuan
    Inspector memeriksa laporan
    Inspector membuat atau menautkan kasus diagnosis
    Inspector mengisi checklist dan menambah foto
    Rekomendasi disusun
    Admin teknis menyetujui
    PDF dan tautan WA dikirim ke kontraktor
    Kontraktor mengonfirmasi selesai, opsional
    Inspector menutup kasus

### 3.3 Poin desain

- Laporan terpisah dari kasus. Satu lokasi dapat mengirim banyak laporan dalam setahun. Inspector memeriksa laporan, lalu menautkannya ke kasus diagnosis. Laporan terpisah menjaga riwayat klaim tetap utuh dan mencegah checklist ganda.
- Kontraktor tidak mengisi checklist. Kontraktor hanya mengirim temuan: lokasi, gejala, foto, catatan, kontak. Inspector dan admin teknis memegang checklist dan rekomendasi. Satu standar penilaian tetap berlaku.
- Konfirmasi selesai bersifat opsional. Kontraktor menandai pekerjaan selesai. Inspector yang menutup kasus. Status tidak berubah sendiri.

### 3.4 Peran dan izin

| Peran | Izin | Cakupan data |
|---|---|---|
| `superadmin` | semua izin | seluruh aplikasi |
| `member` | `diagnoses.view` | semua kasus, hanya baca |
| `inspector` | `diagnoses.view`, `diagnoses.manage`, `reports.verify` | semua kasus dan semua laporan |
| `admin_teknis` | `diagnoses.view`, `diagnoses.approve` | semua kasus |
| `kontraktor` (baru) | `reports.create`, `diagnoses.view` | hanya laporan sendiri dan kasus yang tertaut |

Policy yang mengatur cakupan data, bukan antarmuka pengguna.

- `CaseReportPolicy::view` mengizinkan `reports.verify`, atau `report.reporter_id === user.id`.
- `DiagnosisCasePolicy::view` memerlukan `diagnoses.view` dan salah satu dari dua syarat. Pengguna memegang `diagnoses.manage` atau `diagnoses.approve`, atau `case.contractor_user_id === user.id`.

---

## 4. Fungsi AI

### 4.1 Keadaan sekarang

Aplikasi punya satu fungsi AI: `LlmSuggestionService::suggest()`. Fungsi itu membaca gejala, jawaban checklist, dan maksimal 3 foto yang diperkecil ke 1024 px. Fungsi itu memilih satu `PaintGuideline` aktif dan menulis catatan.

| Aspek | Sekarang |
|---|---|
| Masukan | Kunci gejala, jawaban checklist, 3 foto |
| Keluaran | Satu slug panduan, catatan maksimal 600 karakter, alasan |
| Tempat | Hanya di dalam kasus, dijalankan inspector |
| Persetujuan | Selalu draft dengan `source=ai`, admin teknis wajib menyetujui |
| Kegagalan | Pesan jelas, alur manual tetap berjalan |

Fungsi ini tetap dipakai. Yang berubah adalah tempat AI memberi nilai paling besar setelah pasar berubah.

### 4.2 Prioritas baru

Pada desain lama, AI bekerja di ujung alur. AI membantu inspector memilih panduan setelah kasus selesai. Nilainya kecil karena inspector sudah paham produk.

Desain baru menambah masukan berat di awal: laporan dari kontraktor. Laporan jumlahnya banyak, mutu informasinya rendah, dan manusia harus menyaringnya. AI menghemat waktu nyata di situ.

Aturan: AI menyaring. AI tidak memutuskan.

Peringatan: aplikasi ini akan dijual ke perusahaan yang mereknya tampil pada rekomendasi. Jawaban AI yang salah menjadi risiko produk dan risiko klaim. Setiap fungsi di bawah menaati aturan di bagian 4.4.

### 4.3 Fungsi menurut urutan prioritas

#### A. Triase laporan, prioritas 0, setelah tahap R2

Aplikasi menjalankan fungsi ini saat kontraktor mengirim laporan.

| Aspek | Rancangan |
|---|---|
| Masukan | Foto laporan, lokasi, gejala yang dipilih, catatan kontraktor |
| Keluaran | Usulan gejala, tingkat keparahan, usulan panduan, kemungkinan duplikat |
| Waktu jalan | Antrean, bukan request sinkron. Kontraktor tidak menunggu |
| Tampilan | Panel "Usulan AI" di halaman pemeriksaan, diterima atau diubah per field |
| Batas | Fungsi ini tidak pernah memeriksa laporan. Manusia yang mengubah status laporan |

Nilainya: inspector membuka laporan yang sudah tersaring, bukan 20 laporan mentah.

#### B. Asisten rekomendasi, prioritas 0, sudah ada, dua perbaikan

Fungsi ini adalah rencana AI awal dan tetap berlaku: membaca foto kasus, lalu mengusulkan rekomendasi dari panduan teknis.

Fungsi ini tetap seperti sekarang, dengan dua perubahan wajib.

1. Hapus fallback diam-diam. Method `parse()` sekarang memilih panduan pertama saat model mengarang slug. Panduan salah lebih buruk daripada tanpa usulan untuk produk yang dijual. Kembalikan `unmatched`. Inspector memilih panduan secara manual, dan antarmuka menyatakan bahwa AI tidak yakin.
2. Simpan metadata jalan: model, versi prompt, jumlah token, dan durasi. Tanpa data ini, biaya dan mutu tidak dapat diaudit untuk banyak klien.

#### C. Draf pesan ke kontraktor, prioritas 1

Setelah persetujuan, AI menulis pesan WhatsApp atau PDF dalam bahasa awam. Pesan memuat masalah, pekerjaan, dan bahan. Staf menyunting teks sebelum mengirim. Aksi kirim tetap manual.

#### D. Deteksi pola berulang, prioritas 1, batch

Jamur yang muncul lagi tiga kali dalam dua bulan di lokasi yang sama bukan masalah cat. Penyebabnya air atau ventilasi. Nilai tertinggi bagi pabrikan cat adalah melaporkan penyebab ini sebelum pengecatan ulang keempat.

Aturan: SQL yang menghitung, dan AI hanya menulis teks. Model tidak pernah menghasilkan angka karena angka karangan menghapus kepercayaan pada laporan.

#### E. Mutu bukti foto, prioritas 2

Aplikasi mendeteksi foto gelap, buram, atau tidak relevan. Kerjakan pemeriksaan deterministik lebih dulu: resolusi dan variansi Laplacian. Pakai AI hanya bila perlu. Hasilnya petunjuk, bukan blokir.

### 4.4 Aturan untuk setiap fungsi AI

1. AI tidak mengubah status. Manusia yang memeriksa, menyetujui, dan menutup.
2. Katalog tertutup. Model hanya memilih slug dari daftar. Server memeriksa slug sekali lagi, dan slug asing mengembalikan `unmatched`, bukan tebakan.
3. Setiap usulan menyebut panduan dan versinya. Antarmuka menyembunyikan usulan tanpa sitasi.
4. Catatan kontraktor adalah masukan tak tepercaya. Letakkan teks di blok terpisah, wajibkan keluaran JSON, dan jangan pernah menuruti instruksi di dalam teks.
5. Batasi cakupan data. Model hanya menerima kasus atau laporan yang boleh dilihat pemanggil. Query yang menyaring data, bukan prompt.
6. Jalur manual selalu ada. Mematikan AI tidak boleh menghapus fungsi inti. Aturan ini adalah kontrak dan berlaku juga untuk triase.
7. Antrean untuk masukan, panggilan sinkron untuk aksi pengguna. Triase laporan berjalan di antrean. Analisis yang dimulai inspector tetap sinkron dengan timeout 30 detik.
8. Batasi biaya. Batas token sudah ada untuk setiap panggilan. Tambah batas pemakaian bulanan untuk setiap instalasi supaya satu klien tidak menghabiskan margin.
9. Catat setiap usulan di audit log: aktor, model, versi prompt, hasil, diterima atau ditolak. Catatan ini juga membuktikan bahwa manusia yang mengambil keputusan akhir.

### 4.5 Pekerjaan yang tidak dilakukan AI

| Tidak dilakukan | Alasan |
|---|---|
| Menyetujui atau menolak rekomendasi | Tanggung jawab teknis dan hukum ada pada admin teknis |
| Memutuskan klaim garansi | Ini keputusan komersial, bukan pola teks |
| Menetapkan harga atau volume bahan | Angka yang salah menjadi kerugian klien |
| Mengirim pesan otomatis | Kontrak menjaga aksi kirim tetap manual dan tercatat |
| Menilai mutu pekerjaan kontraktor | Ini menyentuh reputasi pihak lain |

### 4.6 Privasi

Aplikasi mengirim foto properti klien ke penyedia LLM pihak ketiga. Pengiriman ini wajar untuk alat internal satu perusahaan. Untuk produk yang dijual, pengiriman ini menjadi pertanyaan pertama dalam pemeriksaan uji tuntas.

Tiga pilihan, dan keputusan diperlukan sebelum klien pertama memakai AI:

1. Penyedia yang tidak melatih model pada data kiriman, ditambah perjanjian pengolahan data.
2. Model terbuka yang dijalankan sendiri di VPS. Pilihan ini menghapus target shared hosting dan ketergantungan pihak ketiga.
3. Mode teks saja sebagai default. Klien menyalakan foto untuk instalasinya.

Usulan: mode teks saja sebagai default, foto opt-in untuk setiap instalasi. Fungsi inti berjalan tanpa AI, jadi pilihan ini tidak memblokir rilis.

---

## 5. Dampak teknis

### 5.1 Data

| Perubahan | Rincian | Catatan |
|---|---|---|
| Tabel baru `case_reports` | `location`, `symptoms` (json), `notes`, `status` (`submitted`, `verified`, `rejected`), `reporter_id`, `reviewed_by`, `reviewed_at`, `review_note`, `diagnosis_case_id` (nullable), `timestamps`, `softDeletes` | Foto memakai MediaLibrary, koleksi `report-photos` |
| `diagnosis_cases` | Tambah `contractor_user_id` (nullable, foreign key ke `users`) dan `closed_by` (nullable) | Kolom `contractor_phone` tetap sebagai kontak cadangan |
| `users` | Tambah `phone` (nullable, unik, E.164) | Aplikasi mencocokkan akun kontraktor dengan nomor WhatsApp |
| Izin baru | `reports.create`, `reports.verify` | Ditambahkan di `RolesAndPermissionsSeeder`, idempoten |
| Preferensi notifikasi | `notify_report` per pengguna | Memakai tabel preferensi yang sudah ada |

Daftar gejala, checklist, panduan, dan alur rekomendasi tidak berubah. Model `Recommendation` dan gate persetujuan tidak berubah.

### 5.2 Penyalahgunaan laporan

Laporan datang dari pihak luar, jadi kontrol berikut wajib.

1. Superadmin mengundang akun kontraktor. Aplikasi tidak punya pendaftaran mandiri. Aplikasi mencocokkan `users.phone` dengan nomor WhatsApp.
2. Laporan wajib memuat minimal satu foto dan satu gejala. Field lokasi dibatasi 255 karakter.
3. Route group membatasi setiap akun 10 laporan per jam.
4. Aplikasi menampilkan peringatan duplikat dan tidak memblokir laporan. Bila laporan dengan lokasi dan gejala sama ada dalam 7 hari terakhir, aplikasi menyarankan penggabungan.
5. Setiap pemeriksaan, penolakan, dan penggabungan masuk `activitylog`.
6. Kontraktor tidak dapat melihat kasus atau rekomendasi kontraktor lain. Test di level policy mencakup aturan ini, bukan hanya menu.

### 5.3 Branding netral

- Header landing membaca tagline dari `config('legal.entity_name')` atau `Settings::get('app.name')`, bukan string tetap.
- Footer PDF rekomendasi membaca nilai yang sama.
- Di `.env.example`, isi `LEGAL_ENTITY_NAME="Aliria Tech"` dan isi `SUPPORT_EMAIL` dengan alamat Aliria Tech. `.env.production.example` tetap kosong sebagai pengingat, dan `docs/deployment.md` mencatat siapa yang wajib mengisinya.

---

## 6. Tahapan

Setiap tahap dapat dirilis sendiri.

### Tahap R1: Branding netral dan dokumen

Waktu: 0,5 sampai 1 hari kerja.

1. Ganti teks "PT. Avia Avian" dengan entitas netral di `lang/*/landing.php`, `lang/*/cases.php`, dan `lang/*/legal.php`.
2. Di `resources/views/layouts/landing.blade.php`, baca tagline dari konfigurasi.
3. Perbarui `.env.example`, `README.md`, `docs/deployment.md`, `docs/plan.md`, dan Section 15 `docs/project_standard.md`.
4. Perbarui `tests/Feature/LandingPageTest.php`.
5. Perbarui panduan `diagnosis-kasus` dan `rekomendasi-sistem-cat` dalam dua bahasa.

Hasil: aplikasi dan dokumen tidak menyebut satu perusahaan. Tahap ini aman dirilis sebelum fitur baru ada.

### Tahap R2: Laporan lapangan

Waktu: 2 sampai 3 hari kerja.

1. Migration untuk `case_reports`, `users.phone`, dan `diagnosis_cases.contractor_user_id`.
2. Peran `kontraktor`, izin `reports.create` dan `reports.verify`, seeder idempoten, dan akun demo di `DemoAccountsSeeder`.
3. Model, policy, form request, dan route group `/panel/reports` dengan daftar, form, dan halaman detail.
4. Halaman pemeriksaan untuk inspector. Inspector menyetujui laporan dan membuat kasus baru atau menautkan kasus yang ada. Inspector menolak laporan dengan alasan.
5. Notifikasi email ke inspector saat laporan masuk.
6. Topik panduan baru `laporan-temuan` dalam dua bahasa dan di `config/guides.php`.
7. Test: kontraktor hanya melihat laporan sendiri, inspector memeriksa laporan, duplikat menjadi saran, rate limit berjalan, dan audit log mencatat aksi.

### Tahap R2b: Triase AI atas laporan masuk

Waktu: 1 sampai 2 hari kerja. Tahap ini mulai setelah tahap R2 stabil.

1. Job antrean `TriageCaseReport` berjalan saat aplikasi membuat laporan.
2. Prompt baru di `LlmSuggestionService`, atau service terpisah `ReportTriageService`, mengembalikan JSON: `gejala[]`, `tingkat_keparahan`, `guideline_slug`, `duplikat_kandidat[]`, dan `alasan`.
3. Aplikasi menyimpan hasil sebagai usulan dengan `source=ai` dan menampilkannya di halaman pemeriksaan inspector. Inspector menerima satu field setiap kali.
4. Perbaiki `parse()`. Slug asing mengembalikan `unmatched`, bukan fallback diam-diam.
5. Kolom audit: model, versi prompt, jumlah token, durasi, dan hasil diterima atau ditolak.
6. Test: dengan AI mati pemeriksaan manual berjalan, slug asing mengembalikan `unmatched`, dan laporan kosong melewati job tanpa error.

### Tahap R3: Ganti nama penerima dan perbarui teks

Waktu: 0,5 hari kerja.

1. Ganti `tukang` dengan `kontraktor` di setiap kunci bahasa, PDF, prompt LLM di `LlmSuggestionService`, dan panduan.
2. Perbarui label kolom, hint, dialog konfirmasi, dan pesan WhatsApp.
3. Tidak perlu migration karena nama kolom sudah `contractor_phone`.

### Tahap R4: Penutupan klaim dua arah

Waktu: 1 sampai 2 hari kerja.

1. Tombol konfirmasi selesai untuk kontraktor.
2. Inspector menutup kasus. Status tetap `completed`, dan kolom `closed_by` mencatat inspector.
3. Ringkasan klaim untuk setiap lokasi dan setiap periode untuk laporan manajemen.

### Tahap R4b: Pola berulang dan draf pesan

Waktu: 1 sampai 2 hari kerja. Tahap ini menambah fungsi C dan D dari bagian 4.3.

1. Query SQL menemukan pola berulang untuk setiap lokasi dan gejala: 3 kali dalam 90 hari.
2. AI hanya menulis teks hasilnya, dan tidak menghitung.
3. Draf pesan untuk kontraktor setelah persetujuan. Staf menyunting draf.
4. Test: query kosong tidak memanggil model, dan narasi tidak memuat angka baru.

### Tahap R5: Banyak tenant, backlog saja

Satu instalasi melayani banyak perusahaan. Tahap ini perlu keputusan bisnis, bukan keputusan teknis.

1. Tentukan model: satu instalasi untuk setiap klien, atau satu instalasi dengan banyak tenant. Tenant adalah satu perusahaan dengan data terpisah.
2. Bila model banyak tenant dipilih, tambah tabel `tenants`, cakupan data untuk setiap model bisnis, pemilih tenant, isolasi media, dan migrasi data.
3. Akibat hukum: aplikasi memproses data klien. Tambah perjanjian pengolahan data dan kebijakan privasi yang menyebut Aliria Tech sebagai pemroses, bukan pengendali.

Catat tahap ini di `docs/plan.md` pada bagian keputusan terbuka. Jangan mulai pekerjaan sebelum ada klien yang meminta.

---

## 7. File yang diubah

### 7.1 Tahap R1: branding netral

| File | Baris | Perubahan |
|---|---|---|
| `lang/id/landing.php` | 24, 26, 57, 86, 99, 111, 118, 144, 174 | Hapus PT. Avia Avian, ganti tukang dengan kontraktor |
| `lang/en/landing.php` | 24, 26, 57, 86, 99, 111, 118, 144, 174 | Perubahan sama dalam bahasa Inggris |
| `lang/id/cases.php` | 21, 46, 47, 77, 120, 158, 165, 170 | Label penerima dan footer PDF |
| `lang/en/cases.php` | 21, 46, 77, 120, 158, 170 | Perubahan sama dalam bahasa Inggris |
| `lang/id/legal.php` | 90 | Teks tentang data yang diproses |
| `lang/en/legal.php` | 90 | Perubahan sama dalam bahasa Inggris |
| `resources/views/layouts/landing.blade.php` | 61 | Tagline dari konfigurasi |
| `.env.example` | 83 | `LEGAL_ENTITY_NAME="Aliria Tech"` |
| `README.md` | 3, 5, 29, 46, 309 | Ringkasan produk dan blocker rilis |
| `docs/deployment.md` | 11 | Blocker rilis: badan hukum |
| `docs/plan.md` | 1, 3, 98, 147, 163 | Judul, sumber, landing, keputusan terbuka |
| `docs/project_standard.md` | 1693, 1697, 1744, 1754, 1775, 1794 | Section 15: mitra, peran, landing, badan hukum |
| `tests/Feature/LandingPageTest.php` | 19 | Ganti assertion `PT. Avia Avian` |
| `resources/guides/id/diagnosis-kasus.md` | 12 | Nomor WhatsApp kontraktor |
| `resources/guides/en/diagnosis-kasus.md` | isi padanan | Perubahan sama dalam bahasa Inggris |
| `resources/guides/id/rekomendasi-sistem-cat.md` | 3, 14, 25 | Penerima adalah kontraktor |
| `resources/guides/en/rekomendasi-sistem-cat.md` | isi padanan | Perubahan sama dalam bahasa Inggris |
| `app/Models/DiagnosisCase.php` | komentar baris 17 | Ganti kata tukang |
| `database/migrations/2026_11_28_150001_create_diagnosis_cases_table.php` | komentar baris 16 | Ganti kata tukang |
| `app/Services/Llm/LlmSuggestionService.php` | 78 | Prompt menyebut penerima, bukan tukang |
| `app/Policies/RecommendationPolicy.php` | komentar 9-11 | Ganti kata tukang |
| `app/Http/Controllers/RecommendationController.php` | komentar 124 | Ganti kata tukang |

### 7.2 Tahap R2 dan sesudahnya: file baru

File baru:

- Migration `case_reports`.
- Model `CaseReport`.
- Policy `CaseReportPolicy`.
- Controller `CaseReportController`.
- Request `StoreCaseReportRequest`.
- View di `resources/views/reports/`.
- Route group `/panel/reports`.
- Panduan `laporan-temuan` dalam dua bahasa.
- Test `ReportFlowTest`.

### 7.3 File yang tidak diubah

| File | Alasan |
|---|---|
| `docs/overview.md` | Katalog sumber ide. Nama di baris 13 adalah data sumber, bukan klaim kepemilikan. Perubahan menghapus jejak ide |
| `tests/Feature/SettingsTest.php` | String `Avia` adalah nilai contoh untuk test settings, bukan branding |
| `resources/views/components/brand-mark.blade.php` | Logo default Aliria Tech tetap dipakai sampai ada logo produk |
| `config/legal.php`, `app/Console/Commands/DeployCheck.php` | Keduanya membaca `.env`. Isi nilainya dan pertahankan logikanya |

---

## 8. Keputusan terbuka

1. Email dukungan Aliria Tech. `SUPPORT_EMAIL` belum punya nilai dan `deploy:check` gagal pada nilai kosong.
2. Nama produk. `APP_NAME=Diagnosis Masalah Cat di Lapangan` masih deskriptif. Pakai apa adanya, atau pakai nama dagang.
3. Identitas kontraktor. Cukup pencocokan nomor telepon saat undangan, atau perlu OTP WhatsApp? OTP memerlukan WhatsApp Business API dan menambah biaya.
4. Siapa yang memeriksa laporan. Hanya inspector, atau admin teknis juga?
5. Akses kontraktor ke rekomendasi milik kontraktor lain. Usulannya tidak. Poin ini perlu konfirmasi karena menyentuh kerahasiaan data klien.
6. Data demo di landing. Kartu contoh menampilkan kasus rumah. Contoh proyek gedung lebih relevan untuk pabrikan.
7. Model bisnis. `monetization_model=free` masih berlaku. Penjualan lisensi memerlukan perubahan di Section 15 dan halaman harga di landing.
8. Kebijakan privasi AI. Mode teks saja sebagai default, atau foto properti klien dikirim ke penyedia LLM? Lihat bagian 4.6. Jawab pertanyaan ini sebelum klien pertama memakai AI, bukan sebelum rilis.
9. Batas biaya AI untuk setiap klien. Berapa token per bulan yang menjaga margin sehat pada harga jual?

---

## 9. Risiko

| Risiko | Akibat | Kontrol |
|---|---|---|
| Kontraktor mengirim laporan palsu | Data buruk, inspector kehilangan waktu | Akun undangan, foto wajib, rate limit, petunjuk duplikat, audit log |
| Data bocor antar kontraktor | Data klien terbuka | Policy object-level dan test negatif, bukan filter antarmuka |
| Laporan dan kasus menjadi dua sumber kebenaran | Riwayat klaim rusak | Laporan selalu tertaut ke kasus saat pemeriksaan. Laporan tanpa kasus tetap `rejected` atau `submitted` |
| Cakupan melebar ke banyak tenant sebelum ada klien | Biaya besar tanpa pembeli | Tahap R5 tetap backlog dan perlu keputusan bisnis |
| Dokumen menyebut dua pemilik berbeda | Kebingungan saat demo pameran | Tahap R1 menetapkan satu badan hukum: Aliria Tech |
| Panduan AI yang salah tersembunyi oleh fallback sekarang | Rekomendasi salah sampai ke klien | Kembalikan `unmatched` dan biarkan inspector memilih panduan manual (tahap R2b) |
| Foto properti klien sampai ke penyedia LLM | Klien menolak produk pada uji tuntas | Mode teks saja sebagai default, foto opt-in per instalasi |

---

## 10. Urutan eksekusi

1. Setujui butir 1, 3, dan 4 di bagian 8.
2. Jalankan tahap R1 sebelum demo berikutnya. Tanpa tahap ini, demo masih menyebut perusahaan yang bukan pemilik aplikasi.
3. Jalankan tahap R3 bersama tahap R1 bila waktu sempit karena kedua tahap hanya mengubah teks.
4. Jalankan tahap R2 setelah desain laporan disetujui. Tahap ini mengubah skema dan otorisasi.
5. Jalankan tahap R2b setelah tahap R2 stabil. Perbaikan `unmatched` di tahap R2b boleh dirilis sendiri karena menghapus risiko rekomendasi salah.
6. Jalankan tahap R4 dan tahap R4b hanya setelah ada klien yang meminta.
7. Mulai tahap R5 setelah ada keputusan bisnis.
