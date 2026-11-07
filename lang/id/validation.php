<?php

// Pesan validasi form dalam bahasa Indonesia.
// :attribute = nama kolom (diterjemahkan di bagian 'attributes' paling bawah), :min/:max/:value = angka batas.
// Aturan yang tidak ada di sini memakai pesan bahasa Inggris bawaan Laravel.
return [

    // Kotak centang wajib dicentang
    'accepted' => ':Attribute harus disetujui.',
    // Tanggal harus setelah tanggal lain
    'after' => ':Attribute harus tanggal setelah :date.',
    // Tanggal harus sama atau setelah tanggal lain
    'after_or_equal' => ':Attribute harus tanggal yang sama atau setelah :date.',
    // Hanya huruf, angka, tanda hubung, garis bawah
    'alpha_dash' => ':Attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
    // Harus berupa daftar
    'array' => ':Attribute harus berupa daftar.',
    // Tanggal harus sebelum tanggal lain
    'before' => ':Attribute harus tanggal sebelum :date.',
    // Tanggal harus sama atau sebelum tanggal lain
    'before_or_equal' => ':Attribute harus tanggal yang sama atau sebelum :date.',
    // Nilai harus di antara dua batas
    'between' => [
        // Untuk daftar
        'array' => ':Attribute harus berisi :min sampai :max item.',
        // Untuk file (kilobyte)
        'file' => 'Ukuran :attribute harus :min sampai :max KB.',
        // Untuk angka
        'numeric' => ':Attribute harus di antara :min dan :max.',
        // Untuk teks
        'string' => ':Attribute harus :min sampai :max karakter.',
    ],
    // Harus ya/tidak
    'boolean' => ':Attribute harus bernilai ya atau tidak.',
    // Harus sama dengan kolom konfirmasinya
    'confirmed' => 'Konfirmasi :attribute tidak sama.',
    // Password saat ini salah
    'current_password' => 'Password salah.',
    // Harus tanggal yang valid
    'date' => ':Attribute bukan tanggal yang valid.',
    // Harus sesuai format tanggal tertentu
    'date_format' => ':Attribute harus berformat :format.',
    // Harus angka desimal dengan jumlah digit tertentu
    'decimal' => ':Attribute harus memiliki :decimal angka di belakang koma.',
    // Harus berbeda dari kolom lain
    'different' => ':Attribute dan :other harus berbeda.',
    // Harus angka dengan jumlah digit tepat
    'digits' => ':Attribute harus :digits digit.',
    // Harus angka dengan jumlah digit di antara dua batas
    'digits_between' => ':Attribute harus :min sampai :max digit.',
    // Harus format email
    'email' => ':Attribute harus berupa alamat email yang valid.',
    // Pilihan harus ada di data master
    'exists' => ':Attribute yang dipilih tidak ditemukan.',
    // Harus berupa file
    'file' => ':Attribute harus berupa file.',
    // Harus lebih besar dari nilai lain
    'gt' => [
        // Untuk angka
        'numeric' => ':Attribute harus lebih besar dari :value.',
    ],
    // Harus lebih besar atau sama dengan nilai lain
    'gte' => [
        // Untuk angka
        'numeric' => ':Attribute harus lebih besar dari atau sama dengan :value.',
    ],
    // Harus berupa gambar
    'image' => ':Attribute harus berupa gambar.',
    // Pilihan tidak termasuk daftar yang diizinkan
    'in' => ':Attribute yang dipilih tidak valid.',
    // Harus bilangan bulat
    'integer' => ':Attribute harus berupa bilangan bulat.',
    // Harus huruf kecil semua
    'lowercase' => ':Attribute harus huruf kecil semua.',
    // Harus lebih kecil dari nilai lain
    'lt' => [
        // Untuk angka
        'numeric' => ':Attribute harus lebih kecil dari :value.',
    ],
    // Harus lebih kecil atau sama dengan nilai lain
    'lte' => [
        // Untuk angka
        'numeric' => ':Attribute harus lebih kecil dari atau sama dengan :value.',
    ],
    // Batas maksimal
    'max' => [
        // Untuk daftar
        'array' => ':Attribute maksimal berisi :max item.',
        // Untuk file (kilobyte)
        'file' => 'Ukuran :attribute maksimal :max KB.',
        // Untuk angka
        'numeric' => ':Attribute maksimal :max.',
        // Untuk teks
        'string' => ':Attribute maksimal :max karakter.',
    ],
    // Jenis file yang diizinkan
    'mimes' => ':Attribute harus berupa file bertipe: :values.',
    // Batas minimal
    'min' => [
        // Untuk daftar
        'array' => ':Attribute minimal berisi :min item.',
        // Untuk file (kilobyte)
        'file' => 'Ukuran :attribute minimal :min KB.',
        // Untuk angka
        'numeric' => ':Attribute minimal :min.',
        // Untuk teks
        'string' => ':Attribute minimal :min karakter.',
    ],
    // Pilihan termasuk daftar yang dilarang
    'not_in' => ':Attribute yang dipilih tidak valid.',
    // Harus angka
    'numeric' => ':Attribute harus berupa angka.',
    // Aturan kekuatan password
    'password' => [
        // Wajib ada huruf
        'letters' => ':Attribute harus mengandung minimal satu huruf.',
        // Wajib ada huruf besar dan kecil
        'mixed' => ':Attribute harus mengandung huruf besar dan huruf kecil.',
        // Wajib ada angka
        'numbers' => ':Attribute harus mengandung minimal satu angka.',
        // Wajib ada simbol
        'symbols' => ':Attribute harus mengandung minimal satu simbol.',
        // Password pernah bocor di internet
        'uncompromised' => ':Attribute ini pernah bocor di internet. Pilih password lain.',
    ],
    // Format tidak sesuai pola
    'regex' => 'Format :attribute tidak valid.',
    // Wajib diisi
    'required' => ':Attribute wajib diisi.',
    // Wajib diisi kalau kolom lain bernilai tertentu
    'required_if' => ':Attribute wajib diisi kalau :other adalah :value.',
    // Wajib diisi kalau kolom lain diisi
    'required_with' => ':Attribute wajib diisi kalau :values diisi.',
    // Harus sama dengan kolom lain
    'same' => ':Attribute dan :other harus sama.',
    // Ukuran harus tepat
    'size' => [
        // Untuk teks
        'string' => ':Attribute harus :size karakter.',
        // Untuk angka
        'numeric' => ':Attribute harus :size.',
    ],
    // Harus teks
    'string' => ':Attribute harus berupa teks.',
    // Tidak boleh kembar dengan data lain
    'unique' => ':Attribute sudah dipakai.',
    // File gagal diunggah
    'uploaded' => ':Attribute gagal diunggah.',
    // Harus alamat web
    'url' => ':Attribute harus berupa alamat web yang valid.',
    // Nilai enum tidak valid
    'enum' => ':Attribute yang dipilih tidak valid.',

    // Nama tampilan kolom di pesan error (nama kolom database → teks yang mudah dibaca)
    'attributes' => [
        // Kolom akun
        'name' => 'nama',
        // Email
        'email' => 'email',
        // Password
        'password' => 'password',
        // Password lama
        'current_password' => 'password saat ini',
        // Konfirmasi password
        'password_confirmation' => 'konfirmasi password',
        // Kolom master umum
        'kode' => 'kode',
        // Nama di master
        'nama' => 'nama',
        // Nama titik lokasi
        'nama_lokasi' => 'nama lokasi',
        // Nomor HP petugas
        'no_hp' => 'nomor HP',
        // Tanggal masuk petugas
        'tgl_masuk' => 'tanggal masuk',
        // NIK petugas
        'nik' => 'NIK',
        // Akun login petugas
        'user_id' => 'akun login',
        // Urutan item checklist
        'urutan' => 'urutan',
        // Kolom tiket
        'panggil_at' => 'waktu panggil',
        // Unit pemanggil
        'unit_id' => 'unit',
        // Nama pemanggil
        'nama_pemanggil' => 'nama pemanggil',
        // Perangkat
        'perangkat_id' => 'perangkat',
        // Kategori perbaikan
        'kategori_perbaikan_id' => 'kategori perbaikan',
        // Petugas
        'petugas_id' => 'petugas',
        // Jenis proses
        'jenis_proses' => 'jenis proses',
    ],

];
