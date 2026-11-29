<?php

return [

    'meta_entity' => 'Dikelola oleh :entity',
    'meta_version' => 'Versi :version',
    'meta_effective' => 'Berlaku sejak :date',
    'support_contact' => 'Pertanyaan: :email',

    'days' => [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ],

    'terms' => [
        'title' => 'Syarat & Ketentuan',
        'intro' => 'Syarat & Ketentuan ini mengatur akses dan penggunaan aplikasi oleh pengguna. Dengan masuk ke aplikasi, Anda menyatakan telah membaca dan menyetujui ketentuan ini.',
        'sections' => [
            [
                'title' => 'Pihak dan definisi',
                'paragraphs' => [
                    'Aplikasi dijalankan oleh :entity sebagai alat bantu internal untuk mencatat dan mendiagnosis masalah cat di lapangan.',
                    '“Pengguna” adalah orang yang memiliki akun dan menggunakan aplikasi. “Admin” adalah pengguna dengan hak mengelola akun, pengaturan, dan persetujuan rekomendasi.',
                ],
            ],
            [
                'title' => 'Ruang lingkup layanan',
                'paragraphs' => [
                    'Aplikasi membantu pencatatan kasus, pengisian checklist gejala, penyimpanan foto, dan penyusunan rekomendasi sistem cat dari panduan teknis.',
                    'Aplikasi bersifat pelengkap dan tidak menggantikan sistem inti perusahaan. Hasil diagnosis tetap dievaluasi staf teknis sebelum diterapkan.',
                ],
            ],
            [
                'title' => 'Akun dan keamanan',
                'paragraphs' => [
                    'Akun hanya dibuat atau diundang oleh admin. Tidak ada pendaftaran mandiri.',
                    'Pengguna menetapkan kata sandinya sendiri saat pertama masuk. Kata sandi tidak pernah dikirim lewat email.',
                    'Pengguna bertanggung jawab menjaga kerahasiaan kata sandi dan kode verifikasi, serta segera melaporkan penggunaan tidak sah kepada admin.',
                ],
            ],
            [
                'title' => 'Kewajiban pengguna',
                'paragraphs' => [
                    'Pengguna hanya mengisi data yang benar dan relevan dengan kasus yang ditangani, termasuk foto yang diambil pada lokasi yang bersangkutan.',
                    'Dilarang membagikan akses akun, menyalin data untuk keperluan di luar pekerjaan, atau menggunakan aplikasi untuk tujuan yang melanggar hukum.',
                ],
            ],
            [
                'title' => 'Data dan konten',
                'paragraphs' => [
                    'Data kasus, foto, dan rekomendasi disimpan untuk keperluan layanan dan audit internal. Rinciannya diatur dalam Kebijakan Privasi.',
                    'Rekomendasi tidak dikirim kepada pihak luar sebelum disetujui admin teknis.',
                ],
            ],
            [
                'title' => 'Ketersediaan dan perubahan',
                'paragraphs' => [
                    'Aplikasi disediakan dengan upaya terbaik. Pemeliharaan terjadwal diberitahukan melalui kanal internal.',
                    'Versi ketentuan hanya naik, tidak pernah diturunkan. Perubahan substansial meminta persetujuan ulang pengguna pada login berikutnya.',
                ],
            ],
            [
                'title' => 'Penghentian akses',
                'paragraphs' => [
                    'Admin dapat menonaktifkan akun yang tidak lagi digunakan atau yang melanggar ketentuan ini. Pengguna tetap dapat membuka halaman legal dan keluar dari akun.',
                ],
            ],
            [
                'title' => 'Hukum yang berlaku',
                'paragraphs' => [
                    'Ketentuan ini tunduk pada hukum yang berlaku di :country. Sengketa diselesaikan secara musyawarah terlebih dahulu.',
                ],
            ],
        ],
    ],

    'privacy' => [
        'title' => 'Kebijakan Privasi',
        'intro' => 'Kebijakan ini menjelaskan data yang dikumpulkan aplikasi, alasan pengumpulannya, dan cara pengguna menggunakan haknya.',
        'sections' => [
            [
                'title' => 'Data yang dikumpulkan',
                'paragraphs' => [
                    'Data akun: nama, alamat email, peran, dan preferensi bahasa serta zona waktu.',
                    'Data kasus: lokasi, gejala yang dipilih, catatan, nomor WhatsApp tukang, serta foto kasus yang diunggah.',
                    'Data teknis: waktu masuk terakhir, alamat IP sesi, dan log aktivitas untuk keperluan keamanan dan audit.',
                ],
            ],
            [
                'title' => 'Tujuan penggunaan',
                'paragraphs' => [
                    'Menjalankan layanan diagnosis, menyusun dan mengirim rekomendasi, menjaga keamanan akun, serta menelusuri perubahan data melalui audit log.',
                ],
            ],
            [
                'title' => 'Dasar dan batas penggunaan',
                'paragraphs' => [
                    'Data digunakan sebatas untuk keperluan layanan internal. Data tidak dijual dan tidak dipakai untuk iklan.',
                    'Data hanya dibagikan kepada pihak lain bila diperlukan untuk layanan, misalnya tautan WhatsApp yang dikirim manual oleh staf.',
                ],
            ],
            [
                'title' => 'Penyimpanan dan penghapusan',
                'paragraphs' => [
                    'Data disimpan selama akun aktif dan selama diperlukan untuk audit. Data bisnis dihapus secara lunak (soft delete) agar jejak audit tetap utuh.',
                    'Penghapusan permanen hanya dilakukan atas permintaan yang disetujui admin, kecuali data yang wajib disimpan untuk keperluan audit.',
                ],
            ],
            [
                'title' => 'Hak pengguna',
                'paragraphs' => [
                    'Pengguna dapat meminta salinan data pribadinya lewat fitur ekspor di halaman akun, serta meminta pembaruan atau penghapusan data melalui admin.',
                ],
            ],
            [
                'title' => 'Keamanan',
                'paragraphs' => [
                    'Kata sandi disimpan dalam bentuk hash. Kredensial tambahan, seperti kunci API dan kata sandi SMTP, disimpan terenkripsi.',
                    'Akses dibatasi berdasarkan peran. Setiap perubahan status dan persetujuan dicatat dalam audit log.',
                ],
            ],
            [
                'title' => 'Perubahan kebijakan',
                'paragraphs' => [
                    'Versi kebijakan hanya naik. Perubahan substansial meminta persetujuan ulang pengguna pada login berikutnya.',
                ],
            ],
        ],
    ],

    'sla' => [
        'title' => 'Service Level Agreement',
        'intro' => 'Komitmen ketersediaan dan dukungan aplikasi. Dokumen ini menjelaskan target layanan, bukan janji kompensasi.',
        'sections' => [
            [
                'title' => 'Ruang lingkup',
                'paragraphs' => [
                    'Layanan mencakup aplikasi web, penyimpanan data kasus, dan pengiriman email transaksional melalui konfigurasi yang ditetapkan admin.',
                ],
            ],
            [
                'title' => 'Ketersediaan',
                'paragraphs' => [
                    'Aplikasi disediakan dengan upaya terbaik. Pemeliharaan terjadwal diberitahukan minimal :notice hari sebelumnya.',
                ],
            ],
            [
                'title' => 'Dukungan',
                'paragraphs' => [
                    'Dukungan diberikan pada hari kerja :days, pukul :start sampai :end (:timezone).',
                    'Target waktu respons: gangguan kritis :critical jam, gangguan tinggi :high jam, permintaan biasa :normal jam kerja.',
                ],
            ],
            [
                'title' => 'Pelaporan gangguan',
                'paragraphs' => [
                    'Gangguan dilaporkan ke alamat bantuan disertai waktu kejadian, langkah yang dilakukan, dan tangkapan layar bila ada.',
                ],
            ],
            [
                'title' => 'Kompensasi',
                'paragraphs' => [
                    'Layanan ini disediakan tanpa biaya, sehingga tidak ada kompensasi finansial atas gangguan.',
                ],
            ],
            [
                'title' => 'Peninjauan',
                'paragraphs' => [
                    'Dokumen ini ditinjau ulang bila ada perubahan platform, penyedia hosting, atau kebutuhan operasional yang memengaruhinya.',
                ],
            ],
        ],
    ],

];
