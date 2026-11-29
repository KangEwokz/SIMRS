<?php

// Lokasi factory di dalam aplikasi
namespace Database\Factories;

// Model-model yang dirujuk tiket
use App\Models\KategoriPerbaikan;
use App\Models\Perangkat;
use App\Models\Petugas;
use Modules\Maintenance\Models\TiketMaintenance;
use App\Models\Unit;
use App\Models\User;
// Class dasar factory
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory data dummy tiket maintenance (dipakai test; seeder memakai data yang lebih realistis).
 *
 * @extends Factory<TiketMaintenance>
 */
class TiketMaintenanceFactory extends Factory
{
    // Model yang dibuat factory ini (ditulis eksplisit karena model ada di folder Modules)
    protected $model = TiketMaintenance::class;

    // Nilai bawaan setiap tiket dummy (status antri)
    public function definition(): array
    {
        // Daftar kolom dan nilai dummy-nya
        return [
            // Nomor registrasi acak, tidak kembar
            'no_reg' => 'MAINT'.fake()->unique()->numerify('2026##########'),
            // Waktu panggil acak dalam 30 hari terakhir
            'panggil_at' => fake()->dateTimeBetween('-30 days', 'now'),
            // Unit baru kalau tidak dikirim
            'unit_id' => Unit::factory(),
            // Nama pemanggil
            'nama_pemanggil' => fake()->firstName(),
            // Perangkat baru kalau tidak dikirim
            'perangkat_id' => Perangkat::factory(),
            // Kategori baru kalau tidak dikirim
            'kategori_perbaikan_id' => KategoriPerbaikan::factory(),
            // Uraian masalah
            'problem' => 'Komputer tidak bisa menyala',
            // Petugas baru kalau tidak dikirim
            'petugas_id' => Petugas::factory(),
            // Cara pengerjaan
            'jenis_proses' => 'on_site',
            // Dampak layanan bawaan
            'dampak_layanan' => 'perbaikan_biasa',
            // Status awal
            'status' => 'antri',
            // Akun penginput baru kalau tidak dikirim
            'created_by' => User::factory(),
        ];
    }

    // Variasi: sedang dikerjakan (mulai 10 menit setelah dipanggil)
    public function dikerjakan(): static
    {
        // Isi mulai_at dan status
        return $this->state(fn (array $a) => [
            // Mulai = panggil + 10 menit
            'mulai_at' => (clone $a['panggil_at'])->modify('+10 minutes'),
            // Status dikerjakan
            'status' => 'dikerjakan',
        ]);
    }

    // Variasi: selesai (mulai +10 menit, selesai +40 menit dari panggil)
    public function selesai(): static
    {
        // Isi mulai_at, selesai_at, detail, dan status
        return $this->state(fn (array $a) => [
            // Mulai = panggil + 10 menit
            'mulai_at' => (clone $a['panggil_at'])->modify('+10 minutes'),
            // Selesai = panggil + 40 menit
            'selesai_at' => (clone $a['panggil_at'])->modify('+40 minutes'),
            // Uraian perbaikan
            'detail_perbaikan' => 'Sudah diperbaiki',
            // Status selesai
            'status' => 'selesai',
        ]);
    }
}
