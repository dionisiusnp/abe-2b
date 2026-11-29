<?php

return [

    'meta' => [
        'title' => 'Diagnosis Masalah Cat di Lapangan',
        'description' => 'Alat bantu diagnosis masalah cat untuk inspector di lapangan: checklist gejala, foto kasus, dan rekomendasi sistem cat yang disetujui admin teknis.',
    ],

    'nav' => [
        'features' => 'Fitur',
        'how' => 'Cara kerja',
        'about' => 'Tentang',
        'faq' => 'FAQ',
        'login' => 'Masuk',
        'contact' => 'Hubungi Admin',
        'menu' => 'Buka menu',
        'menu_close' => 'Tutup menu',
        'label' => 'Navigasi utama',
        'skip' => 'Langsung ke konten',
    ],

    'hero' => [
        'eyebrow' => 'Alat internal PT. Avia Avian',
        'title' => 'Diagnosis masalah cat langsung dari lapangan',
        'lead' => 'Inspector mengisi checklist gejala, melampirkan foto, dan menerima rekomendasi sistem cat dari panduan teknis. Semua rekomendasi ditinjau admin teknis sebelum dikirim ke tukang.',
        'cta_primary' => 'Masuk ke aplikasi',
        'cta_secondary' => 'Hubungi Admin',
        'note' => 'Akun dibuat oleh admin. Tidak ada pendaftaran mandiri.',
        'card' => [
            'path' => 'panel/cases/kasus-0182',
            'title' => 'Rumah Bpk. Santoso, Bekasi',
            'badge' => 'Menunggu persetujuan',
            'location_label' => 'Lokasi',
            'location_value' => 'Dinding kamar mandi, lantai 1',
            'symptom_label' => 'Gejala',
            'symptom_value' => 'Rembes dan jamur',
            'guideline_label' => 'Panduan',
            'guideline_value' => 'Eksterior tembok lembap',
            'checklist' => [
                'Permukaan lembap saat disentuh',
                'Bercak hitam tersebar di sudut',
                'Cat lama menggelembung dan mengelupas',
            ],
            'footer' => 'Diperbarui 2 jam lalu',
        ],
        'trust' => [
            'Checklist baku untuk rembes, jamur, dan mengelupas',
            'Rekomendasi mengikuti panduan teknis yang berlaku',
            'Riwayat kasus tersimpan per lokasi',
        ],
    ],

    'features' => [
        'eyebrow' => 'Fitur',
        'title' => 'Yang bisa dikerjakan di aplikasi',
        'lead' => 'Empat pekerjaan utama, dari pengisian di lapangan sampai rekomendasi yang dikirim ke tukang.',
        'items' => [
            [
                'icon' => 'clipboard-check',
                'title' => 'Checklist diagnosis',
                'text' => 'Pilihan gejala untuk kasus rembes, jamur, dan cat mengelupas. Satu kasus boleh memuat lebih dari satu gejala.',
            ],
            [
                'icon' => 'camera',
                'title' => 'Foto dan catatan lokasi',
                'text' => 'Foto kasus disimpan bersama catatan lokasi, sehingga riwayat per rumah atau per gedung mudah ditelusuri.',
            ],
            [
                'icon' => 'document',
                'title' => 'Rekomendasi dari panduan',
                'text' => 'Rekomendasi sistem cat diambil dari panduan teknis berversi. Rekomendasi lama tetap menyimpan versi panduan yang dipakai.',
            ],
            [
                'icon' => 'shield-check',
                'title' => 'Persetujuan admin teknis',
                'text' => 'Rekomendasi tidak terkirim sebelum disetujui. Tombol kirim baru aktif setelah persetujuan tercatat.',
            ],
            [
                'icon' => 'sparkles',
                'title' => 'Bantuan AI opsional',
                'text' => 'Jika diaktifkan admin, AI membaca foto dan mengusulkan draf. Hasilnya tetap draf yang wajib disetujui staf.',
            ],
            [
                'icon' => 'chat',
                'title' => 'Pengiriman ke tukang',
                'text' => 'Rekomendasi yang disetujui diekspor sebagai PDF. Tautan dikirim staf lewat WhatsApp biasa, lalu dicatat di kasus.',
            ],
        ],
    ],

    'how' => [
        'eyebrow' => 'Cara kerja',
        'title' => 'Empat langkah per kasus',
        'lead' => 'Alur yang sama dipakai untuk semua kasus, sehingga hasilnya mudah dibandingkan antar lokasi.',
        'steps' => [
            [
                'title' => 'Catat kasus',
                'text' => 'Inspector mengisi lokasi, gejala, dan nomor WhatsApp tukang.',
            ],
            [
                'title' => 'Lengkapi bukti',
                'text' => 'Checklist diisi dan foto kasus diunggah langsung dari lapangan.',
            ],
            [
                'title' => 'Pilih rekomendasi',
                'text' => 'Sistem mengusulkan sistem cat dari panduan teknis; inspector memilih yang sesuai.',
            ],
            [
                'title' => 'Setujui dan kirim',
                'text' => 'Admin teknis menyetujui, lalu PDF dikirim ke tukang dan dicatat.',
            ],
        ],
    ],

    'about' => [
        'eyebrow' => 'Tentang',
        'title' => 'Dibuat untuk pekerjaan lapangan PT. Avia Avian',
        'p1' => 'Aplikasi ini membantu tim teknis mencatat masalah cat di lapangan dengan cara yang sama setiap kali. Sebelumnya catatan tersebar di pesan WhatsApp, buku, dan berkas spreadsheet yang berbeda-beda.',
        'p2' => 'Aplikasi ini pelengkap, bukan pengganti sistem inti perusahaan. Tugasnya sempit: mencatat kasus, menyusun rekomendasi, dan menyimpan riwayat yang bisa ditelusuri.',
        'p3' => 'Karena dipakai internal, tidak ada paket berbayar maupun pendaftaran mandiri. Akun dibuat oleh admin dan setiap pengguna menetapkan kata sandinya sendiri saat pertama masuk.',
        'panel_title' => 'Batasan yang disengaja',
        'panel_items' => [
            'Tidak menggantikan ERP atau sistem penjualan.',
            'Tidak mengirim pesan otomatis; pengiriman tetap dilakukan staf.',
            'Hasil AI selalu draf dan tidak pernah terkirim tanpa persetujuan.',
        ],
        'cta' => 'Minta akses ke admin',
    ],

    'faq' => [
        'eyebrow' => 'FAQ',
        'title' => 'Pertanyaan yang sering muncul',
        'items' => [
            [
                'q' => 'Bagaimana cara mendapatkan akun?',
                'a' => 'Akun dibuat atau diundang oleh admin. Setelah undangan diterima, Anda menetapkan kata sandi sendiri dan menyetujui Syarat & Ketentuan pada saat masuk pertama.',
            ],
            [
                'q' => 'Apakah aplikasi ini bisa dipakai tanpa koneksi?',
                'a' => 'Tidak. Pengisian checklist dan unggah foto memerlukan koneksi internet. Simpan draf sebelum meninggalkan lokasi bila sinyal tidak stabil.',
            ],
            [
                'q' => 'Apakah rekomendasi bisa langsung dikirim ke tukang?',
                'a' => 'Belum. Rekomendasi harus disetujui admin teknis lebih dulu. Setelah disetujui, PDF dapat diunduh dan tautannya dikirim staf lewat WhatsApp.',
            ],
            [
                'q' => 'Apa yang terjadi bila AI dimatikan?',
                'a' => 'Semua fitur inti tetap berjalan. Checklist, foto, dan rekomendasi manual dari panduan teknis tidak bergantung pada AI.',
            ],
            [
                'q' => 'Bagaimana bila satu kasus punya dua gejala sekaligus?',
                'a' => 'Checklist mendukung lebih dari satu pilihan. Kasus rembes dan jamur dapat dicatat dalam satu kasus yang sama.',
            ],
            [
                'q' => 'Apakah riwayat kasus bisa dicari?',
                'a' => 'Bisa. Daftar kasus dapat disaring berdasarkan lokasi dan status, sehingga riwayat per rumah atau per gedung mudah ditemukan.',
            ],
            [
                'q' => 'Data saya disimpan di mana?',
                'a' => 'Data disimpan di server aplikasi milik perusahaan. Rincian pengumpulan dan penggunaan data ada di Kebijakan Privasi.',
            ],
        ],
    ],

    'cta' => [
        'title' => 'Sudah punya akun?',
        'text' => 'Masuk untuk melanjutkan kasus yang sedang berjalan. Belum punya akun? Hubungi admin untuk diundang.',
        'primary' => 'Masuk',
        'secondary' => 'Hubungi Admin',
    ],

    'footer' => [
        'description' => 'Alat bantu diagnosis masalah cat untuk inspector lapangan PT. Avia Avian.',
        'product' => 'Produk',
        'legal' => 'Legal',
        'contact' => 'Kontak',
        'contact_note' => 'Kanal bantuan untuk pertanyaan teknis dan permintaan akses akun.',
    ],

    'legal' => [
        'terms' => 'Syarat & Ketentuan',
        'privacy' => 'Kebijakan Privasi',
        'sla' => 'SLA',
        'toc' => 'Isi dokumen',
        'version' => 'Versi :version',
        'effective' => 'Berlaku sejak :date',
        'entity' => 'Dikelola oleh :entity',
        'contact_title' => 'Pertanyaan tentang dokumen ini',
        'contact_text' => 'Hubungi :email bila ada bagian yang perlu dijelaskan.',
        'back_home' => 'Kembali ke beranda',
        'not_reviewed' => 'Dokumen ini belum ditinjau penasihat hukum dan belum berlaku untuk publikasi.',
    ],

];
