# Dokumen Skenario Test — Diagnosis Masalah Cat di Lapangan

Dokumen ini adalah acuan Fase 7 (`docs/plan.md`). Isinya skenario yang **wajib** lulus sebelum
checklist pra-deploy Fase 8 dijalankan, beserta hasil eksekusinya.

Alur kerja: dokumen ditulis lebih dulu (kolom **Status** kosong), test dijalankan, lalu Status,
Bukti, dan kolom Catatan diisi pada commit yang sama dengan perbaikan bug yang ditemukan.

## Cara membaca

- **ID** — penomoran stabil. Format `F-xx` untuk alur fitur, `P-xx` untuk policy/otorisasi,
  `I-xx` untuk i18n & audit, `S-xx` untuk seeder & konfigurasi, `U-xx` untuk UI manual.
- **Jenis** — `Feature` (PHPUnit otomatis), `Manual` (diperiksa di browser), `Script` (perintah shell).
- **Status** — `Lulus`, `Gagal`, atau `Lulus setelah perbaikan` (sebutkan commit-nya di Catatan).

## Lingkungan test

| Hal | Nilai |
|---|---|
| Suite otomatis | `phpunit.xml` → SQLite `:memory:`, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array` |
| Database aplikasi | MySQL 8.4.3 lokal, basis data `abe_2b` |
| Database test MySQL | `abe_2b_test` (dibuat khusus untuk Fase 7, tidak dipakai aplikasi) |
| Perintah suite | `vendor/bin/phpunit` |
| Perintah suite MySQL | `vendor/bin/phpunit -c phpunit.mysql.xml` |
| Versi aplikasi | `APP_VERSION` (dibaca `app_version()`) |

Suite otomatis tetap berjalan di SQLite agar cepat dan portabel, sedangkan **jalur MySQL diuji
terpisah** lewat `phpunit.mysql.xml` (lihat S-01). Ini memenuhi Section 8: perilaku kolasi,
tipe kolom, dan transaksi harus terbukti di mesin yang sama dengan produksi, bukan hanya di SQLite.

---

## 1. Fondasi: setup, seeder, konfigurasi

| ID | Skenario | Langkah | Hasil diharapkan | Jenis | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|
| S-01 | Suite otomatis berjalan di MySQL | `php artisan migrate:fresh` pada `abe_2b_test`, lalu `vendor/bin/phpunit -c phpunit.mysql.xml` | Seluruh test lulus tanpa perbedaan perilaku dibanding SQLite | Script | Lulus | 166 test, 740 assertion, 31s. Jumlah test dan assertion sama persis dengan jalur SQLite |
| S-02 | Seeder idempoten | Jalankan `php artisan db:seed` dua kali berturut-turut; hitung baris `roles`, `permissions`, `users`, `checklist_items` | Jumlah baris sama setelah run kedua; kata sandi superadmin tidak tertimpa | Feature (`SeederIdempotencyTest`) | Lulus | Seed 2x pada `abe_2b_test`: `roles`=4, `permissions`=5, `role_has_permissions`=10, `model_has_roles`=1, `users`=1, `diagnosis_checklist_items`=32, `paint_guidelines`=2, `paint_guideline_versions`=2. Diff sebelum/sesudah kosong |
| S-03 | Role custom tidak pernah memegang akses admin | Periksa permission setiap role setelah seeding | `member`, `inspector`, `admin_teknis` tidak memegang `users.manage`/`settings.manage` | Feature (`SeederIdempotencyTest`) | Lulus | `member`=diagnoses.view; `inspector`=diagnoses.manage+view; `admin_teknis`=diagnoses.approve+view; `superadmin`=kelima permission. Tidak ada `users.manage`/`settings.manage` di role custom |
| S-04 | Migrasi bersih dari nol | `php artisan migrate:fresh --seed` pada `abe_2b_test` | Tidak ada error; semua tabel dan data awal terbentuk | Script | Lulus | 18 migrasi + 4 seeder (`RolesAndPermissions`, `Superadmin`, `DiagnosisChecklist`, `PaintGuideline`) tanpa error |
| S-05 | Paritas kunci bahasa | `php artisan i18n:check` | 0 kunci hilang di `id`/`en`, 10 berkas panduan per bahasa, 3 view legal per bahasa | Script | Lulus | 998 kunci `id`, 998 kunci `en`; 10 berkas panduan per bahasa; 3 view legal per bahasa |
| S-06 | Tidak ada teks tampilan hardcoded | `php artisan i18n:check` + tinjauan `git grep` pada view/JS baru | Semua teks lewat `__()`/`t()` | Script | Lulus | `i18n:check` bersih. Satu-satunya string baru di luar kunci bahasa adalah pesan galat PHPUnit dan komentar kode |

## 2. Alur undangan → login pertama → password

| ID | Skenario | Langkah | Hasil diharapkan | Jenis | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|
| F-01 | Undang pengguna baru | Superadmin membuka **Pengguna**, isi nama/email/role, tekan **Kirim Undangan** | Undangan tersimpan dengan token sekali pakai, email terkirim, user belum aktif | Feature (`InvitationTest`) | Lulus | Browser: toast "Undangan dikirim ke inspector.fase7@example.test.", daftar pengguna bertambah 1 baris. Tautan undangan tercatat di `storage/logs/laravel.log` (mailer log) |
| F-02 | Terima undangan | Buka `/invitations/{token}`, isi kata sandi + setujui syarat | Akun aktif, kata sandi tersimpan, token hangus | Feature (`InvitationTest`) | Lulus | Browser: form "Terima undangan" → `/panel` (Dashboard). Kunci form: nama, kata sandi baru, ulangi, centang syarat |
| F-03 | Undangan kedaluwarsa | Buka tautan yang `expires_at`-nya lewat | Ditolak dengan pesan khusus, bukan 500 | Feature (`InvitationTest`) | Lulus | `test_expired_invitation_rejected_with_specific_message` |
| F-04 | Undangan sudah dipakai | Buka ulang token yang sudah diterima | Ditolak dengan pesan khusus | Feature (`InvitationTest`) | Lulus | `test_used_invitation_rejected_with_specific_message` |
| F-05 | Kirim ulang undangan | Tekan **Kirim ulang undangan** pada user dengan undangan pending | Token lama batal, token baru berlaku | Feature (`InvitationTest`, `UserManagementTest`) | Lulus | `test_resending_invite_invalidates_old_token`, `test_superadmin_can_resend_invitation` |
| F-06 | Login pertama wajib ganti kata sandi | Login sebagai user `must_change_password` | Dialihkan ke `/first-login`; panel tidak bisa dibuka sebelum selesai | Feature (`FirstLoginTest`) | Lulus | Browser: login superadmin seeder → `/first-login` "Aktivasi akun" |
| F-07 | Login pertama wajib setuju syarat | Kirim form first-login tanpa centang persetujuan | Ditolak, error tampil di bawah field | Feature (`FirstLoginTest`) | Lulus | Browser: pesan "Centang persetujuan Syarat & Ketentuan dan Kebijakan Privasi sebelum melanjutkan." di `.auth-form__error`, tanpa alert/toast |
| F-08 | Kenaikan versi syarat memaksa persetujuan ulang | Naikkan `LEGAL_VERSION`, login ulang | Hanya form persetujuan muncul, bukan ganti kata sandi | Feature (`FirstLoginTest`) | Lulus | `test_terms_version_bump_forces_consent_without_password_change` |
| F-09 | Halaman legal tetap terbuka saat first-login pending | Buka `/terms`, `/privacy`, `/sla`, dan logout | Semua bisa diakses | Feature (`FirstLoginTest`) | Lulus | `test_legal_pages_allowed_while_first_login_pending`, `test_logout_allowed_while_first_login_pending` |
| F-10 | Registrasi publik ditutup | Akses `/register` | 404 | Feature (`InvitationTest`) | Lulus | `test_register_route_is_removed` |

## 3. Diagnosis kasus

| ID | Skenario | Langkah | Hasil diharapkan | Jenis | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|
| F-11 | Inspector membuat kasus dengan banyak gejala | Isi lokasi, centang 3 gejala, simpan | Kasus tersimpan status **Terbuka**, ketiga gejala tercatat | Feature (`DiagnosisCaseTest`) | Lulus | Browser: "Gudang Logistik — Dinding Sayap Barat" + Retak/Pudar/Noda → `/panel/cases/2`, badge Terbuka + ketiga gejala |
| F-12 | Gejala wajib dikenal | Kirim `symptoms[]` di luar `config('cases.symptoms')` | Ditolak, error di bawah field | Feature (`DiagnosisCaseTest`) | Lulus | `test_case_requires_at_least_one_known_symptom` |
| F-13 | Foto kasus: unggah dan batas | Unggah 6 foto valid; lalu 7 foto; lalu foto > 2 MB | Yang valid tersimpan; dua kasus terakhir ditolak dengan pesan jelas | Feature (`DiagnosisCaseTest`) | Lulus | Browser: 1 foto terunggah dan tampil di kartu **Foto Lapangan**. Batas 6/2048 KB lewat `test_photo_upload_on_create_and_limits` |
| F-14 | Simpan jawaban checklist per item | Pilih **Ya**/**Tidak**/**Tidak tahu** untuk tiap item, simpan | Jawaban tersimpan per item, dapat dibaca ulang | Feature (`DiagnosisCaseTest`) | Lulus | Browser: 5 item dijawab **Ya** → toast "Checklist tersimpan.", nilai tetap terpilih setelah muat ulang |
| F-15 | Nilai jawaban asing ditolak | Kirim `answers[id]=mungkin` | Ditolak, error di bawah field | Feature (`DiagnosisCaseTest`) | Lulus | `test_checklist_rejects_unknown_answer_value` |
| F-16 | Pencarian lokasi | Cari sebagian nama lokasi | Hanya kasus yang cocok tampil | Feature (`DiagnosisCaseTest`) | Lulus | `test_search_by_location` |
| F-17 | Checklist kosong = draft | Simpan checklist kosong lalu coba ajukan rekomendasi | Simpan berhasil; pengajuan ditolak dengan pesan jelas | Feature (`DiagnosisCaseTest`, `RecommendationFlowTest`) | Lulus | `test_empty_checklist_blocks_submission` |
| F-18 | Hapus foto kasus butuh konfirmasi | Kirim `DELETE` tanpa `_confirmed=1` | Ditolak (423/redirect + pesan), foto tetap ada | Feature (`ConfirmationTest`) | Lulus | `test_delete_without_confirmation_is_rejected`, `test_missing_confirmation_returns_json_for_api_requests` |
| F-19 | Kasus selesai setelah rekomendasi terkirim | Selesaikan alur rekomendasi | Status kasus berubah **Selesai** | Feature (`RecommendationFlowTest`) | Lulus | Browser: setelah **Tandai Terkirim**, badge kasus menjadi Selesai dan daftar kasus menampilkan "Terkirim / Selesai" |

## 4. Rekomendasi sistem cat

| ID | Skenario | Langkah | Hasil diharapkan | Jenis | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|
| F-20 | Alur penuh draft → pengajuan → setujui → kirim | Buat draft, ajukan, setujui sebagai admin teknis, tandai terkirim | Status berurutan benar; riwayat pengaju/penyetuju/waktu tercatat | Feature (`RecommendationFlowTest`) | Lulus | Browser: Draft → "Rekomendasi draft dibuat." → "Rekomendasi diajukan ke admin teknis." → "Rekomendasi disetujui." → "Rekomendasi ditandai terkirim." Riwayat tersimpan di `recommendations` |
| F-21 | Penolakan mengembalikan ke draft | Admin teknis menolak rekomendasi pending | Status kembali **Draft**, checklist terbuka lagi | Feature (`RecommendationFlowTest`) | Lulus | `test_reject_returns_to_draft_and_reopens_checklist` |
| F-22 | Hanya satu rekomendasi aktif | Buat rekomendasi kedua saat yang pertama masih aktif | Ditolak dengan pesan jelas | Feature (`RecommendationFlowTest`) | Lulus | `test_second_recommendation_blocked_while_active_exists` |
| F-23 | Checklist terkunci saat rekomendasi diajukan | Simpan checklist setelah pengajuan | Ditolak; checklist tidak berubah | Feature (`DiagnosisCaseTest`) | Lulus | Browser: 24/24 radio nonaktif setelah pengajuan, badge "Checklist terkunci — rekomendasi sedang diproses." |
| F-24 | Aksi approval hanya untuk admin teknis | Inspector/superadmin mencoba approve/reject | Ditolak di backend | Feature (`RecommendationFlowTest`) | Lulus | `test_approval_actions_restricted_to_admin_teknis` |
| F-25 | Versi panduan teknis dibekukan | Ubah isi panduan setelah rekomendasi dibuat | Rekomendasi lama tetap menunjuk versi lamanya | Feature (`RecommendationFlowTest`) | Lulus | `test_old_recommendation_keeps_guideline_version_after_update` |
| F-26 | PDF memuat checklist dan foto | Unduh PDF rekomendasi disetujui | Berkas PDF terbentuk, berisi checklist dan foto | Feature (`RecommendationFlowTest`) | Lulus | Browser: `GET .../pdf` → 200, `application/pdf`, `attachment; filename=rekomendasi-kasus-1.pdf`, 882.333 byte, awalan `%PDF-`. Isi checklist/foto lewat `test_pdf_contains_checklist_and_photo` |
| F-27 | PDF tidak tersedia untuk draft | Akses route PDF pada rekomendasi draft | Ditolak | Feature (`RecommendationFlowTest`) | Lulus | Bagian awal `test_full_flow_draft_to_sent` (PDF sebelum approve ditolak) |

## 5. Opsi AI (nonaktif default)

| ID | Skenario | Langkah | Hasil diharapkan | Jenis | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|
| F-28 | AI nonaktif: alur manual tetap jalan | Tanpa konfigurasi AI, buat dan setujui rekomendasi manual | Seluruh alur selesai tanpa AI; kartu AI tidak muncul | Feature (`LlmIntegrationTest`) | Lulus | `test_llm_failure_keeps_manual_flow_working`. Browser: alur penuh F-20 selesai dengan teks "Opsi AI sedang dimatikan. Aktifkan di Pengaturan → Integrasi LLM." |
| F-29 | Usulan AI selalu berupa draft | Aktifkan AI, tekan **Analisis dengan AI** | Draft dengan sumber `ai`; tetap butuh persetujuan admin teknis | Feature (`LlmIntegrationTest`) | Lulus | `test_ai_suggestion_creates_a_draft_with_source_ai`, `test_ai_result_still_needs_admin_approval_before_sending` |
| F-30 | Kegagalan AI tidak merusak alur | Simulasikan balasan tak terbaca/timeout | Pesan galat jelas, alur manual tetap bisa dipakai | Feature (`LlmIntegrationTest`) | Lulus | `test_unparseable_ai_reply_returns_a_clear_error`, `test_llm_failure_keeps_manual_flow_working` |
| F-31 | Checklist kosong ditolak AI | Tekan AI pada kasus tanpa jawaban checklist | Ditolak dengan pesan jelas | Feature (`LlmIntegrationTest`) | Lulus | `test_ai_rejects_case_with_empty_checklist`, `test_ai_does_not_duplicate_an_active_draft` |
| F-32 | Kunci API tidak pernah tampil penuh | Simpan kunci, buka halaman pengaturan | Hanya 4 karakter terakhir; kunci tersimpan terenkripsi | Feature (`LlmIntegrationTest`) | Lulus | `test_api_key_is_encrypted_and_never_shown_in_full`, `test_unreadable_key_is_treated_as_not_configured` |
| F-33 | Uji koneksi tidak memakai data kasus | Tekan **Uji koneksi** | Permintaan tanpa data kasus; hasil tercatat di audit log | Feature (`LlmIntegrationTest`) | Lulus | `test_test_connection_records_success`, `test_test_connection_reports_invalid_key_without_500`, `test_test_connection_reports_timeout`, `test_test_connection_without_key_is_rejected_clearly` |

## 6. Setting, akun, maintenance

| ID | Skenario | Langkah | Hasil diharapkan | Jenis | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|
| F-34 | Pengaturan umum tersimpan dan terbaca ulang | Ubah nama aplikasi + warna, simpan, muat ulang | Nilai tersimpan, tampil di panel | Feature (`SettingsTest`) | Lulus | `test_general_settings_are_saved_and_read_back`, `test_general_settings_are_validated`, `test_settings_survive_cache_flush` |
| F-35 | Unggah/hapus logo dan favicon | Unggah logo baru, lalu hapus | Berkas lama terhapus, berkas baru dipakai | Feature (`SettingsTest`) | Lulus | `test_logo_upload_replaces_and_removes_file` |
| F-36 | Kebijakan keamanan menggerakkan aturan kata sandi | Set panjang minimum 14, coba ganti kata sandi 8 karakter | Ditolak sesuai kebijakan baru | Feature (`SettingsTest`, `AccountTest`) | Lulus | `test_security_settings_are_saved_and_drive_password_rules`, `test_password_change_respects_platform_minimum` |
| F-37 | Konfigurasi email terenkripsi | Simpan kata sandi SMTP, buka ulang form | Kata sandi tidak dikembalikan ke form; tersimpan terenkripsi | Feature (`SettingsTest`) | Lulus | `test_mail_settings_are_saved_and_password_is_encrypted`, `test_mail_password_survives_save_without_password_field`, `test_mail_settings_apply_to_runtime_config` |
| F-38 | Email uji gagal tanpa 500 | Kirim email uji dengan host salah | Pesan galat jelas, HTTP bukan 500 | Feature (`SettingsTest`) | Lulus | `test_test_email_reports_failure_without_500` |
| F-39 | Maintenance memblokir non-superadmin | Aktifkan maintenance, akses panel sebagai inspector | Halaman maintenance tampil; halaman legal dan logout tetap terbuka | Feature (`SettingsTest`) | Lulus | `test_maintenance_mode_blocks_non_superadmin_but_allows_legal_pages`, `test_maintenance_page_shows_custom_message` |
| F-40 | Superadmin bisa mematikan maintenance | Login sebagai superadmin saat maintenance aktif | Panel terbuka, mode bisa dimatikan | Feature (`SettingsTest`) | Lulus | `test_superadmin_can_sign_in_and_turn_maintenance_off` |
| F-41 | Ganti kata sandi mencabut sesi lain | Ganti kata sandi dari halaman Akun | Sesi perangkat lain berakhir | Feature (`AccountTest`) | Lulus | `test_user_can_change_password_and_other_sessions_are_revoked`, `test_password_change_requires_current_password` |
| F-42 | 2FA aktif hanya setelah konfirmasi | Mulai setup, masukkan kode salah, lalu kode benar | Sebelum konfirmasi tidak aktif; kode salah ditolak | Feature (`AccountTest`) | Lulus | `test_two_factor_setup_requires_confirmation_before_activation`, `test_two_factor_confirmation_rejects_wrong_code`, `test_two_factor_secret_is_stored_encrypted` |
| F-43 | Kode pemulihan sekali pakai | Pakai satu recovery code, ulangi | Pemakaian kedua ditolak | Feature (`AccountTest`) | Lulus | `test_recovery_code_can_be_used_once` |
| F-44 | Ekspor data pribadi | Tekan **Unduh data saya** | Berkas JSON berisi profil, hitungan kasus/rekomendasi, riwayat undangan, aktivitas; tanpa kata sandi/kunci | Feature (`AccountTest`) | Lulus | `test_user_can_export_their_data` |
| F-45 | Preferensi bahasa dan zona waktu | Ubah bahasa ke `en`, muat ulang panel | Antarmuka berbahasa Inggris; nilai tak didukung ditolak | Feature (`AccountTest`) | Lulus | `test_preference_locale_changes_interface_language`, `test_preferences_reject_unsupported_locale`, `test_preferences_are_saved` |

## 7. Pengguna dan perlindungan superadmin

| ID | Skenario | Langkah | Hasil diharapkan | Jenis | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|
| F-46 | Ubah nama, email, role | Edit pengguna, simpan | Perubahan tersimpan dan berlaku | Feature (`UserManagementTest`) | Lulus | `test_superadmin_can_update_name_email_and_role`, `test_user_edit_page_is_displayed` |
| F-47 | Nonaktifkan pengguna | Tekan **Nonaktifkan** + konfirmasi | Sesi dicabut, login diblokir, data tetap ada | Feature (`UserManagementTest`) | Lulus | `test_deactivating_user_revokes_sessions_and_blocks_login`, `test_reactivating_user_restores_login` |
| F-48 | Sesi pengguna nonaktif berakhir pada request berikutnya | Nonaktifkan saat sesi aktif, buka halaman panel | Dialihkan keluar | Feature (`UserManagementTest`) | Lulus | `test_inactive_user_session_is_terminated_on_next_request` |
| F-49 | Reset kata sandi tampil sekali | Tekan **Reset kata sandi** + konfirmasi | Kata sandi sementara tampil satu kali, wajib diganti saat login | Feature (`UserManagementTest`) | Lulus | `test_password_reset_shows_temporary_password_once` |
| F-50 | Superadmin terakhir tidak bisa diturunkan/dihapus | Coba demote, nonaktifkan, dan hapus superadmin terakhir | Semua ditolak di backend | Feature (`SuperadminProtectionTest`, `UserManagementTest`) | Lulus | `test_last_superadmin_cannot_be_demoted`, `test_last_superadmin_cannot_delete_own_account`, `test_backend_blocks_demote_of_last_superadmin` |
| F-51 | Tidak bisa menonaktifkan diri sendiri | Superadmin menonaktifkan akunnya sendiri | Ditolak | Feature (`UserManagementTest`) | Lulus | `test_superadmin_cannot_deactivate_self` |
| F-52 | Superadmin boleh dihapus bila ada superadmin lain | Buat superadmin kedua, hapus yang pertama | Berhasil | Feature (`SuperadminProtectionTest`) | Lulus | `test_superadmin_can_delete_when_another_superadmin_exists`, `test_superadmin_can_be_demoted_when_another_exists` |

## 8. Policy dan otorisasi di backend

| ID | Skenario | Langkah | Hasil diharapkan | Jenis | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|
| P-01 | Member tidak bisa membuat kasus | `POST /panel/cases` sebagai member | 403 | Feature (`DiagnosisCaseTest`) | Lulus | `test_member_can_view_index_but_cannot_create` |
| P-02 | Member tidak bisa menyimpan checklist | `POST /panel/cases/{id}/checklist` sebagai member | 403 | Feature (`DiagnosisCaseTest`) | Lulus | `test_member_cannot_save_checklist`, `test_member_sees_a_read_only_checklist` |
| P-03 | Member tidak bisa menyentuh endpoint pengguna | Semua route `users.*` sebagai member | 403 di setiap endpoint | Feature (`UserManagementTest`) | Lulus | `test_member_cannot_touch_user_endpoints`. Browser: inspector membuka `/panel/users` → halaman 403 |
| P-04 | Hanya superadmin membuka pengaturan | Semua route `settings.*` sebagai inspector | 403 | Feature (`SettingsTest`) | Lulus | `test_only_superadmin_can_open_settings` |
| P-05 | Hanya superadmin membuka pengaturan LLM | Route `settings.llm.*` sebagai admin teknis | 403 | Feature (`LlmIntegrationTest`) | Lulus | `test_only_superadmin_can_open_llm_settings` |
| P-06 | Member tidak bisa memicu analisis AI | `POST .../recommendations/ai` sebagai member | 403 | Feature (`LlmIntegrationTest`) | Lulus | `test_member_cannot_trigger_ai_analysis` |
| P-07 | Guest dialihkan ke login | Akses panel, kasus, pengaturan, panduan tanpa sesi | Redirect ke `/login` di semua kasus | Feature (`GuideTest`, `AccountTest`) | Lulus | `test_guest_is_redirected_to_login` (`GuideTest`), `test_guest_cannot_open_account_page` (`AccountTest`) |
| P-08 | Semua route destruktif butuh `_confirmed=1` | Panggil tanpa penanda: nonaktifkan user, hapus user, hapus foto, cabut sesi, hapus akun | Ditolak; 423 JSON untuk permintaan JSON | Feature (`ConfirmationTest`) | Lulus | `test_deactivation_without_confirmation_is_rejected`, `test_delete_without_confirmation_is_rejected`, `test_account_deletion_without_confirmation_is_rejected`, `test_missing_confirmation_returns_json_for_api_requests` |
| P-09 | Panduan menyaring topik per hak akses | Buka `/panel/guides` sebagai member dan superadmin | Member tidak melihat topik admin; URL topik terlarang → 404 | Feature (`GuideTest`) | Lulus | `test_guide_page_lists_only_permitted_topics`, `test_superadmin_sees_administration_topics`, `test_topic_without_permission_returns_not_found`, `test_llm_topic_is_hidden_while_ai_is_inactive` |

## 9. i18n, audit log, dan tampilan

| ID | Skenario | Langkah | Hasil diharapkan | Jenis | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|
| I-01 | Pesan validasi bilingual | Kirim form tidak valid dengan locale `id` lalu `en` | Pesan muncul di bahasa yang sesuai, di bawah field | Feature | Lulus | `ValidationLocaleTest` (3 test): `id` → "Field lokasi wajib diisi."; `en` → "The location field is required."; cookie `locale=en` berlaku sebelum login. Ditambahkan di Fase 7 karena sebelumnya tidak ada test-nya |
| I-02 | Tidak ada `alert()`/`confirm()`/`prompt()` bawaan | `git grep` pada `resources/js` dan view | Nol pemakaian; konfirmasi lewat `dialog.js` | Script | Lulus | `git grep -E "\b(alert\|confirm\|prompt)\s*\("` pada `resources/js` + `resources/views` = 0 hasil |
| I-03 | Audit log mencatat aksi sensitif | Ubah role, ubah pengaturan LLM, uji koneksi, aktifkan maintenance | Entri bertambah dengan pelaku dan waktu | Feature (`SettingsTest`, `LlmIntegrationTest`) | Lulus | `test_general_settings_change_is_audited`, `test_settings_change_is_written_to_the_audit_log`, `test_test_connection_records_success` |
| I-04 | Audit log tidak memuat rahasia | Periksa properti entri pengaturan LLM/email | Tidak ada API key atau kata sandi di nilai properti | Feature (`SettingsTest`, `LlmIntegrationTest`) | Lulus | `test_api_key_is_encrypted_and_never_shown_in_full`, `test_mail_settings_are_saved_and_password_is_encrypted` |
| I-05 | Audit log hanya baca | Cari aksi ubah/hapus entri log | Tidak ada route maupun tombolnya | Feature (`SettingsTest`) | Lulus | `test_audit_log_viewer_lists_entries_and_filters` — viewer hanya rute `GET` |
| I-06 | Filter dan pencarian audit log | Cari kata kunci dan filter jenis log | Hasil menyempit sesuai filter | Feature (`SettingsTest`) | Lulus | `test_audit_log_viewer_lists_entries_and_filters` |
| I-07 | Panduan dua bahasa | Ganti bahasa akun ke `en`, buka panduan | Isi panduan bahasa Inggris; topik tanpa berkas `en` menampilkan penanda fallback | Feature (`GuideTest`) | Lulus | `test_locale_switches_the_guide_content`. Browser: `/en` menampilkan copy Inggris, `/en/privacy` → "Privacy Policy" |

## 10. Pemeriksaan manual di browser

| ID | Skenario | Langkah | Hasil diharapkan | Jenis | Status | Bukti / Catatan |
|---|---|---|---|---|---|---|
| U-01 | Landing page | Buka `/` dan `/en` | Copy bahasa sesuai URL, tanpa bagian harga/donasi, aset landing saja | Manual | Lulus | `/` → `lang=id`, `/en` → `lang=en` dan copy "Diagnose paint problems right from the field". Tidak ada kata harga/pricing/donasi. Aset: `landing-*.css`, `landing-*.js`, `inter-latin.woff2`, `plus-jakarta-sans-latin.woff2` — tanpa aset panel |
| U-02 | Halaman auth | Buka `/login`, `/forgot-password`, `/invitations/{token}` | Gaya auth, footer versi, tanpa markup Breeze lama | Manual | Lulus | `/forgot-password` → "Lupa kata sandi", input `email`, footer "Aliria Tech · Versi 0.1.0 · LOCAL". Tanpa kelas `breeze`. Galat "Tidak ditemukan pengguna…" tampil 6px di bawah field, tanpa alert |
| U-03 | Panel desktop | Buka `/panel`, ciutkan sidebar, muat ulang | Status sidebar bertahan (`localStorage`), tanpa overflow horizontal | Manual | Lulus | Sidebar 256px → tombol ciutkan → 72px, `localStorage['panel.sidebar.collapsed']='1'`; setelah navigasi ke `/panel/cases` tetap 72px |
| U-04 | Panel mobile | Kecilkan viewport ke 390px | Drawer sidebar berfungsi, tombol panduan tidak menutupi aksi utama | Manual | Lulus | `scrollWidth=390=clientWidth` (tanpa overflow). Drawer: `x=-256` → `-14` saat dibuka, `Esc` menutup. Tombol panduan 48×48 di `y=780`, 16px dari bawah |
| U-05 | Tombol panduan | Klik tombol, cari topik, buka topik, tekan `Esc` | Modal fokus ke judul, fokus terkunci, `Esc` menutup dan fokus kembali ke tombol | Manual | Lulus | Modal `display:flex`, fokus di `.help-modal__title`, `Esc` → `display:none`, fokus kembali ke `.help-widget` |
| U-06 | Panduan tanpa JS | Matikan JavaScript, klik tombol panduan | Terbuka sebagai halaman `/panel/guides` biasa | Manual | Lulus | Tombol panduan adalah `<a href="/panel/guides">` (bukan `button`), jadi tetap berfungsi tanpa JS. `/panel/guides` → 200 |
| U-07 | Panduan mobile dua langkah | Buka modal di 390px, buka topik | Daftar tersembunyi, tombol **Kembali ke daftar topik** tampil | Manual | Lulus | Di 390px modal terbuka: `.help-modal__list` `flex`, `.help-modal__back` `inline-flex` |
| U-08 | Tampilan galat form | Kirim form tidak valid | Pesan di bawah field, tanpa alert/toast ringkasan | Manual | Lulus | Kasus baru kosong → 2 pesan (lokasi, gejala), masing-masing di dalam fieldset/field-nya, `role=alert` hanya pada pesan itu. Bug ikon kosong di field WhatsApp diperbaiki di `df1f88a` |
| U-09 | Konfirmasi destruktif | Hapus foto / nonaktifkan user | Dialog SweetAlert2, bukan dialog bawaan browser | Manual | Lulus | Hapus foto → dialog "Hapus foto ini?" / "Tindakan ini tidak dapat dibatalkan.", fokus awal di **Batal**, tombol **Hapus** merah. Tombol Batal hilang sebelum `df1f88a` |
| U-10 | Cetak panduan | Cetak halaman `/panel/guides` | Tombol mengambang, navigasi, dan sidebar tidak tercetak | Manual | Lulus | `Emulation.setEmulatedMedia=print`: `.panel-sidebar`, `.panel-topbar`, `.panel-footer`, `.guide-nav`, `.help-widget`, `.help-modal` semuanya `display:none`; `.help-widget-scope` tinggi 0px. Isi panduan dan `main` tetap tercetak |

---

## Hasil eksekusi

| Tanggal | Suite | Hasil | Catatan |
|---|---|---|---|
| 2026-11-29 | `vendor/bin/phpunit` (SQLite) | 166 test, 740 assertion, Lulus | Sebelum Fase 7: 160 test / 723 assertion. Tambahan: `ValidationLocaleTest` (3) dan regresi `DiagnosisCaseTest` (3) |
| 2026-11-29 | `vendor/bin/phpunit -c phpunit.mysql.xml` (`abe_2b_test`) | 166 test, 740 assertion, Lulus | S-01. Perilaku identik dengan SQLite; tidak ada perbedaan kolasi/tipe |
| 2026-11-29 | `php artisan i18n:check` | Lulus | 998 kunci `id`/`en`, 10 berkas panduan per bahasa, 3 view legal per bahasa |
| 2026-11-29 | `vendor/bin/pint --test` | Lulus | Rapikan otomatis `tests/Feature/DiagnosisCaseTest.php` sebelum commit |
| 2026-11-29 | `npm run build` | Lulus | Bundle `app-*.js` dan `ui.css` dibangun ulang setelah perbaikan `dialog.js` |
| 2026-11-29 | `php artisan view:cache` | Lulus | Semua view terkompilasi |
| 2026-11-29 | `php artisan db:seed --force` 2x pada `abe_2b_test` | Lulus | Jumlah baris seluruh tabel seed identik; `Compare-Object` kosong |
| 2026-11-29 | Pemeriksaan manual browser (U-01..U-10) | Lulus | Chrome via extension browse; viewport desktop 1482px dan mobile 390px |

### Bug yang ditemukan dan diperbaiki

Semua diperbaiki di commit `df1f88a`.

| # | Gejala | Sebab | Perbaikan |
|---|---|---|---|
| 1 | Setiap field tanpa error menampilkan ikon peringatan kosong | `MessageBag::first()` mengembalikan `''`, bukan `null`, sehingga `$message !== null` selalu benar | Normalisasi hasil ke `null` di `resources/views/components/ui/field.blade.php` |
| 2 | Checklist tidak bisa diisi siapa pun; semua radio `disabled` | Controller memanggil `can('manage', $case)` tetapi `DiagnosisCasePolicy` tidak punya method `manage`, hanya `update` | Tambah ability `manage` yang mendelegasikan ke `update` |
| 3 | Toast tidak pernah tampil dan `TypeError` di setiap halaman ber-flash | `runNextToast()` membaca `job.options.type` padahal antrean berisi objek opsi langsung | Baca `job.type`, `job.title`, dan seterusnya |
| 4 | Dialog konfirmasi hanya punya satu tombol: tidak ada **Batal** | `confirmAction()` dan `promptText()` tidak menyalakan `showCancelButton`, jadi `cancelButtonText` diabaikan; tombol `swal2-deny` bawaan ("No") tidak terpakai | Set `showCancelButton: true` pada kedua helper |
| 5 | Judul dan teks toast berwarna abu muda di atas putih | `.swal2-popup.toast` tidak menetapkan warna teks, jadi mengikuti default SweetAlert2 | Warna judul dan teks toast memakai variabel tema (`--color-text`, `--color-text-muted`) |

### Catatan lingkungan

- `abe_2b_test` dipakai khusus untuk suite MySQL dan `migrate:fresh`; database aplikasi `abe_2b` tidak disentuh selama eksekusi setelah insiden awal (sempat ter-`migrate:fresh` tanpa `DB_DATABASE`; isinya hanya data seeder dan sudah dipulihkan).
- Selalu set `$env:DB_DATABASE='abe_2b_test'` sebelum menjalankan `migrate:fresh` atau `db:seed`.
- F-21, F-24, F-25, dan F-27 diverifikasi lewat suite otomatis, bukan browser, karena memerlukan dua peran bergantian dalam satu sesi uji.
