<?php

return [

    'meta_entity' => 'Dikelola oleh :entity',
    'meta_version' => 'Versi :version',
    'meta_effective' => 'Berlaku sejak :date',
    'support_contact' => 'Pertanyaan: :email',

    'terms' => [
        'title' => 'Syarat & Ketentuan',
        'intro' => 'Syarat & Ketentuan ini mengatur akses dan penggunaan aplikasi oleh pengguna.',
        'c1' => 'Aplikasi disediakan sebagaimana adanya untuk membantu diagnosis masalah cat di lapangan. Hasil diagnosis dan rekomendasi tetap dievaluasi oleh staf teknis sebelum diterapkan.',
        'c2' => 'Akun hanya dibuat atau diundang oleh superadmin. Pengguna bertanggung jawab menjaga kerahasiaan password dan segera melaporkan penggunaan tidak sah.',
        'c3' => 'Data kasus, foto, dan rekomendasi hanya digunakan untuk keperluan layanan ini dan tidak dibagikan ke pihak ketiga di luar kebutuhan tersebut.',
        'c4' => 'Versi syarat hanya naik. Perubahan substansial meminta persetujuan ulang pengguna pada login berikutnya.',
    ],

    'privacy' => [
        'title' => 'Kebijakan Privasi',
        'intro' => 'Kebijakan ini menjelaskan data yang dikumpulkan dan cara aplikasi memakainya.',
        'c1' => 'Data yang dikumpulkan: data akun (nama, email, role), data kasus diagnosis (lokasi, gejala, catatan), foto kasus, dan log aktivitas.',
        'c2' => 'Tujuan penggunaan: menjalankan layanan diagnosis, mengirim rekomendasi, menjaga keamanan, dan audit internal.',
        'c3' => 'Data tidak dijual. Data hanya dibagikan untuk keperluan layanan, misalnya tautan WhatsApp yang dikirim manual oleh staf.',
        'c4' => 'Pengguna dapat meminta salinan atau penghapusan data pribadi melalui superadmin.',
    ],

    'sla' => [
        'title' => 'Service Level Agreement',
        'intro' => 'Komitmen ketersediaan dan dukungan aplikasi.',
        'c1' => 'Aplikasi disediakan dengan upaya terbaik. Pemeliharaan terjadwal diberitahukan minimal 2 hari sebelumnya.',
        'c2' => 'Project ini disediakan gratis, sehingga tidak ada kompensasi biaya atas gangguan layanan.',
        'c3' => 'Gangguan dapat dilaporkan ke email bantuan disertai bukti tangkapan layar.',
        'uptime' => 'Target ketersediaan bulanan: :target.',
        'support' => 'Jam dukungan: :days pukul :start–:end (:timezone).',
        'response' => 'Waktu respons target: kritis ≤ :critical jam, tinggi ≤ :high jam, normal ≤ :normal jam.',
    ],

];
