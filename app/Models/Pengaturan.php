<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Facade cache
use Illuminate\Support\Facades\Cache;

// Pengaturan aplikasi kunci → nilai (tabel pengaturan). Dibaca sangat sering (mis. API agent tiap 3 detik per PC),
// jadi semua nilai disimpan di cache FILE (tanpa query database) dan cache dibuang setiap kali ada perubahan.
class Pengaturan extends Model
{
    // Nama tabel di database
    protected $table = 'pengaturan';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['kunci', 'nilai', 'diubah_oleh'];

    // Kunci cache semua pengaturan
    private const KUNCI_CACHE = 'pengaturan:semua';

    // Tempat cache: file (tanpa query database). Saat test memakai array supaya tidak terbawa antar test
    private static function cache(): \Illuminate\Contracts\Cache\Repository
    {
        // Pilih store
        return Cache::store(app()->runningUnitTests() ? 'array' : 'file');
    }

    // Ambil satu nilai pengaturan (bawaan kalau belum diisi)
    public static function ambil(string $kunci, mixed $bawaan = null): mixed
    {
        // Semua pengaturan dari cache (1× query saat cache kosong)
        $semua = self::cache()->rememberForever(self::KUNCI_CACHE, fn () => static::query()->pluck('nilai', 'kunci')->all());

        // Nilai kosong / belum ada → bawaan
        return isset($semua[$kunci]) && $semua[$kunci] !== '' ? $semua[$kunci] : $bawaan;
    }

    // Simpan beberapa pengaturan sekaligus lalu buang cache
    public static function simpan(array $nilai, ?int $idPengguna = null): void
    {
        // Setiap kunci
        foreach ($nilai as $kunci => $isi) {
            // Buat atau perbarui
            static::updateOrCreate(['kunci' => $kunci], ['nilai' => $isi, 'diubah_oleh' => $idPengguna]);
        }
        // Cache lama tidak berlaku
        self::cache()->forget(self::KUNCI_CACHE);
    }
}
