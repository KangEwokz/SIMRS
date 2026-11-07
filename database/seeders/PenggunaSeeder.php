<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model petugas
use App\Models\Petugas;
// Model akun pengguna
use App\Models\User;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder 3 akun (1 admin, 2 staf IT) + data petugasnya, ditambah petugas khusus "Belum diisi".
// Password semua akun dummy: "password"
class PenggunaSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed" (dipanggil dari DatabaseSeeder)
    public function run(): void
    {
        // Daftar akun: [kode petugas, nama, email, role]
        $daftar = [
            // Admin: akses penuh, master data, pengguna
            ['PTG-01', 'Andi Pratama', 'andi@rsbh.test', 'admin'],
            // Staf IT pertama
            ['PTG-02', 'Dedi Kurnia', 'dedi@rsbh.test', 'staf_it'],
            // Staf IT kedua
            ['PTG-03', 'Siti Rahma', 'siti@rsbh.test', 'staf_it'],
        ];

        // Buat akun dan petugas satu per satu
        foreach ($daftar as [$kode, $nama, $email, $role]) {
            // Buat akun login lewat factory
            $akun = User::factory()->create([
                // Nama akun
                'name' => $nama,
                // Email untuk login
                'email' => $email,
                // Role akun
                'role' => $role,
            ]);

            // Buat data petugas yang terhubung ke akun tadi (NIK, no HP, tgl masuk diacak Faker)
            Petugas::factory()->create([
                // Hubungkan ke akun
                'user_id' => $akun->id,
                // Kode petugas
                'kode' => $kode,
                // Nama sama dengan nama akun
                'nama' => $nama,
                // Email sama dengan email akun
                'email' => $email,
            ]);
        }

        // Petugas khusus "Belum diisi": dipakai data lama yang tidak punya petugas (lihat CLAUDE.md bagian 5 & 11).
        // Nonaktif supaya tidak muncul di pilihan form.
        Petugas::factory()->nonaktif()->create([
            // Kode khusus (konstanta di model Petugas)
            'kode' => Petugas::KODE_BELUM_DIISI,
            // Nama yang tampil di daftar
            'nama' => 'Belum diisi',
            // Tidak punya NIK
            'nik' => null,
            // Tidak punya no HP
            'no_hp' => null,
            // Tidak punya email
            'email' => null,
            // Tidak punya tanggal masuk
            'tgl_masuk' => null,
        ]);
    }
}
