<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Pesan bawaan aturan validasi. Struktur kunci wajib sama persis dengan
    | lang/en/validation.php (dicek oleh `php artisan i18n:check`).
    |
    */

    'accepted' => 'Field :attribute harus diterima.',
    'accepted_if' => 'Field :attribute harus diterima bila :other adalah :value.',
    'active_url' => 'Field :attribute harus berupa URL yang valid.',
    'after' => 'Field :attribute harus tanggal setelah :date.',
    'after_or_equal' => 'Field :attribute harus tanggal setelah atau sama dengan :date.',
    'alpha' => 'Field :attribute hanya boleh berisi huruf.',
    'alpha_dash' => 'Field :attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
    'alpha_num' => 'Field :attribute hanya boleh berisi huruf dan angka.',
    'any_of' => 'Field :attribute tidak valid.',
    'array' => 'Field :attribute harus berupa larik.',
    'array_keys' => 'Field :attribute hanya boleh memuat kunci berikut: :values.',
    'ascii' => 'Field :attribute hanya boleh berisi karakter alfanumerik dan simbol satu byte.',
    'base64' => 'Field :attribute harus berupa string Base64 yang valid.',
    'before' => 'Field :attribute harus tanggal sebelum :date.',
    'before_or_equal' => 'Field :attribute harus tanggal sebelum atau sama dengan :date.',
    'between' => [
        'array' => 'Field :attribute harus memiliki antara :min dan :max item.',
        'file' => 'Field :attribute harus sebesar :min sampai :max kilobyte.',
        'numeric' => 'Field :attribute harus antara :min dan :max.',
        'string' => 'Field :attribute harus antara :min dan :max karakter.',
    ],
    'boolean' => 'Field :attribute harus bernilai benar atau salah.',
    'can' => 'Field :attribute berisi nilai yang tidak diizinkan.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'contains' => 'Field :attribute tidak memuat nilai yang diperlukan.',
    'current_password' => 'Kata sandi salah.',
    'date' => 'Field :attribute harus tanggal yang valid.',
    'date_equals' => 'Field :attribute harus tanggal sama dengan :date.',
    'date_format' => 'Field :attribute harus cocok dengan format :format.',
    'decimal' => 'Field :attribute harus memiliki :decimal angka desimal.',
    'declined' => 'Field :attribute harus ditolak.',
    'declined_if' => 'Field :attribute harus ditolak bila :other adalah :value.',
    'different' => 'Field :attribute dan :other harus berbeda.',
    'digits' => 'Field :attribute harus :digits digit.',
    'digits_between' => 'Field :attribute harus antara :min dan :max digit.',
    'dimensions' => 'Field :attribute memiliki dimensi gambar yang tidak valid.',
    'distinct' => 'Field :attribute memiliki nilai duplikat.',
    'doesnt_contain' => 'Field :attribute tidak boleh memuat salah satu dari: :values.',
    'doesnt_end_with' => 'Field :attribute tidak boleh diakhiri dengan salah satu dari: :values.',
    'doesnt_start_with' => 'Field :attribute tidak boleh diawali dengan salah satu dari: :values.',
    'email' => 'Field :attribute harus berupa alamat email yang valid.',
    'encoding' => 'Field :attribute harus dikodekan dalam :encoding.',
    'ends_with' => 'Field :attribute harus diakhiri dengan salah satu dari: :values.',
    'enum' => 'Nilai :attribute yang dipilih tidak valid.',
    'exists' => 'Nilai :attribute yang dipilih tidak valid.',
    'extensions' => 'Field :attribute harus memiliki ekstensi salah satu dari: :values.',
    'file' => 'Field :attribute harus berupa file.',
    'filled' => 'Field :attribute wajib diisi.',
    'gt' => [
        'array' => 'Field :attribute harus memiliki lebih dari :value item.',
        'file' => 'Field :attribute harus lebih besar dari :value kilobyte.',
        'numeric' => 'Field :attribute harus lebih besar dari :value.',
        'string' => 'Field :attribute harus lebih dari :value karakter.',
    ],
    'gte' => [
        'array' => 'Field :attribute harus memiliki minimal :value item.',
        'file' => 'Field :attribute harus lebih besar atau sama dengan :value kilobyte.',
        'numeric' => 'Field :attribute harus lebih besar atau sama dengan :value.',
        'string' => 'Field :attribute harus minimal :value karakter.',
    ],
    'hex_color' => 'Field :attribute harus berupa warna heksadesimal yang valid.',
    'image' => 'Field :attribute harus berupa gambar.',
    'in' => 'Nilai :attribute yang dipilih tidak valid.',
    'in_array' => 'Field :attribute tidak ada di :other.',
    'in_array_keys' => 'Field :attribute harus memuat minimal salah satu kunci berikut: :values.',
    'integer' => 'Field :attribute harus berupa bilangan bulat.',
    'ip' => 'Field :attribute harus berupa alamat IP yang valid.',
    'ipv4' => 'Field :attribute harus berupa alamat IPv4 yang valid.',
    'ipv6' => 'Field :attribute harus berupa alamat IPv6 yang valid.',
    'json' => 'Field :attribute harus berupa string JSON yang valid.',
    'list' => 'Field :attribute harus berupa daftar.',
    'lowercase' => 'Field :attribute harus huruf kecil.',
    'lt' => [
        'array' => 'Field :attribute harus memiliki kurang dari :value item.',
        'file' => 'Field :attribute harus lebih kecil dari :value kilobyte.',
        'numeric' => 'Field :attribute harus lebih kecil dari :value.',
        'string' => 'Field :attribute harus kurang dari :value karakter.',
    ],
    'lte' => [
        'array' => 'Field :attribute tidak boleh memiliki lebih dari :value item.',
        'file' => 'Field :attribute harus lebih kecil atau sama dengan :value kilobyte.',
        'numeric' => 'Field :attribute harus lebih kecil atau sama dengan :value.',
        'string' => 'Field :attribute harus maksimal :value karakter.',
    ],
    'mac_address' => 'Field :attribute harus berupa alamat MAC yang valid.',
    'max' => [
        'array' => 'Field :attribute tidak boleh memiliki lebih dari :max item.',
        'file' => 'Field :attribute tidak boleh lebih besar dari :max kilobyte.',
        'numeric' => 'Field :attribute tidak boleh lebih besar dari :max.',
        'string' => 'Field :attribute tidak boleh lebih dari :max karakter.',
    ],
    'max_digits' => 'Field :attribute tidak boleh memiliki lebih dari :max digit.',
    'mimes' => 'Field :attribute harus berupa file bertipe: :values.',
    'mimetypes' => 'Field :attribute harus berupa file bertipe: :values.',
    'min' => [
        'array' => 'Field :attribute harus memiliki minimal :min item.',
        'file' => 'Field :attribute harus minimal :min kilobyte.',
        'numeric' => 'Field :attribute harus minimal :min.',
        'string' => 'Field :attribute harus minimal :min karakter.',
    ],
    'min_digits' => 'Field :attribute harus memiliki minimal :min digit.',
    'missing' => 'Field :attribute harus kosong.',
    'missing_if' => 'Field :attribute harus kosong bila :other adalah :value.',
    'missing_unless' => 'Field :attribute harus kosong kecuali :other adalah :value.',
    'missing_with' => 'Field :attribute harus kosong bila :values ada.',
    'missing_with_all' => 'Field :attribute harus kosong bila :values ada.',
    'multiple_of' => 'Field :attribute harus kelipatan dari :value.',
    'not_in' => 'Nilai :attribute yang dipilih tidak valid.',
    'not_regex' => 'Format field :attribute tidak valid.',
    'numeric' => 'Field :attribute harus berupa angka.',
    'password' => [
        'letters' => 'Field :attribute harus memuat minimal satu huruf.',
        'mixed' => 'Field :attribute harus memuat minimal satu huruf besar dan satu huruf kecil.',
        'numbers' => 'Field :attribute harus memuat minimal satu angka.',
        'symbols' => 'Field :attribute harus memuat minimal satu simbol.',
        'uncompromised' => ':attribute yang diberikan pernah bocor. Silakan pilih :attribute yang berbeda.',
    ],
    'present' => 'Field :attribute harus ada.',
    'present_if' => 'Field :attribute harus ada bila :other adalah :value.',
    'present_unless' => 'Field :attribute harus ada kecuali :other adalah :value.',
    'present_with' => 'Field :attribute harus ada bila :values ada.',
    'present_with_all' => 'Field :attribute harus ada bila :values ada.',
    'prohibited' => 'Field :attribute dilarang diisi.',
    'prohibited_if' => 'Field :attribute dilarang diisi bila :other adalah :value.',
    'prohibited_if_accepted' => 'Field :attribute dilarang diisi bila :other diterima.',
    'prohibited_if_declined' => 'Field :attribute dilarang diisi bila :other ditolak.',
    'prohibited_unless' => 'Field :attribute dilarang diisi kecuali :other ada di :values.',
    'prohibits' => 'Field :attribute melarang :other untuk diisi.',
    'regex' => 'Format field :attribute tidak valid.',
    'required' => 'Field :attribute wajib diisi.',
    'required_array_keys' => 'Field :attribute harus memuat entri untuk: :values.',
    'required_if' => 'Field :attribute wajib diisi bila :other adalah :value.',
    'required_if_accepted' => 'Field :attribute wajib diisi bila :other diterima.',
    'required_if_declined' => 'Field :attribute wajib diisi bila :other ditolak.',
    'required_unless' => 'Field :attribute wajib diisi kecuali :other ada di :values.',
    'required_with' => 'Field :attribute wajib diisi bila :values ada.',
    'required_with_all' => 'Field :attribute wajib diisi bila :values ada.',
    'required_without' => 'Field :attribute wajib diisi bila :values tidak ada.',
    'required_without_all' => 'Field :attribute wajib diisi bila tidak ada satu pun dari :values.',
    'same' => 'Field :attribute harus sama dengan :other.',
    'size' => [
        'array' => 'Field :attribute harus memuat :size item.',
        'file' => 'Field :attribute harus sebesar :size kilobyte.',
        'numeric' => 'Field :attribute harus :size.',
        'string' => 'Field :attribute harus :size karakter.',
    ],
    'starts_with' => 'Field :attribute harus diawali dengan salah satu dari: :values.',
    'string' => 'Field :attribute harus berupa teks.',
    'timezone' => 'Field :attribute harus berupa zona waktu yang valid.',
    'unique' => ':attribute sudah dipakai.',
    'uploaded' => 'Unggahan :attribute gagal.',
    'uppercase' => 'Field :attribute harus huruf besar.',
    'url' => 'Field :attribute harus berupa URL yang valid.',
    'ulid' => 'Field :attribute harus berupa ULID yang valid.',
    'uuid' => 'Field :attribute harus berupa UUID yang valid.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'pesan-kustom',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | Nama field yang ramah, dipakai menggantikan placeholder :attribute.
    |
    */

    'attributes' => [
        'name' => 'nama',
        'username' => 'nama pengguna',
        'email' => 'email',
        'first_name' => 'nama depan',
        'last_name' => 'nama belakang',
        'password' => 'kata sandi',
        'password_confirmation' => 'konfirmasi kata sandi',
        'current_password' => 'kata sandi saat ini',
        'new_password' => 'kata sandi baru',
        'locale' => 'bahasa',
        'timezone' => 'zona waktu',
        'role' => 'peran',
        'terms' => 'syarat dan ketentuan',
        'photo' => 'foto',
        'file' => 'berkas',
        'url' => 'tautan',
        'phone' => 'nomor telepon',
        'address' => 'alamat',
        'description' => 'deskripsi',
        'notes' => 'catatan',
        'status' => 'status',
        'title' => 'judul',
        'subject' => 'subjek',
        'message' => 'pesan',
        'location' => 'lokasi',
        'date' => 'tanggal',
        'time' => 'waktu',
        'remember' => 'ingat saya',
        'accept' => 'persetujuan',
    ],

];
