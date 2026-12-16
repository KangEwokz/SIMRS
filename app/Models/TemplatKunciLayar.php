<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Facade cache
use Illuminate\Support\Facades\Cache;

// Model master Templat Kunci Layar (tabel templat_kunci_layar, 16 Des 2026).
// Daftar templat aktif disimpan di cache file (berisi array biasa) + salinan memori per request,
// dibuang otomatis saat data berubah, supaya halaman Monitoring tetap ringan tanpa query tambahan.
class TemplatKunciLayar extends Model
{
    // Pencarian, status aktif, soft delete
    use BisaDicari, PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'templat_kunci_layar';

    // Nama kolom kunci utama (sesuai permintaan Mas Rahman)
    protected $primaryKey = 'id_templat_kunci_layar';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nm_templat', 'is_active'];

    // Kunci cache daftar templat aktif
    private const KUNCI_CACHE = 'templat_kunci_layar:aktif';

    // Kunci salinan di memori selama satu request
    private const KUNCI_MEMORI = 'templat_kunci_layar.memori';

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // is_active dibaca sebagai true / false
        return ['is_active' => 'boolean'];
    }

    // Tempat cache: file (tanpa query database). Saat test memakai array supaya tidak terbawa antar test
    private static function cache(): \Illuminate\Contracts\Cache\Repository
    {
        // Pilih store cache
        return Cache::store(app()->runningUnitTests() ? 'array' : 'file');
    }

    // Daftar templat aktif untuk dropdown "Templat cepat" di pop-up Kunci Layar: [['id_templat_kunci_layar', 'nm_templat'], ...]
    public static function daftarAktif(): array
    {
        // Container aplikasi (baru setiap request / test)
        $app = app();
        // Sudah dibaca di request ini
        if ($app->bound(self::KUNCI_MEMORI)) {
            // Salinan memori
            return $app->make(self::KUNCI_MEMORI);
        }
        // Dari cache file atau database (array biasa, karena cache menolak objek)
        $daftar = self::cache()->rememberForever(
            self::KUNCI_CACHE,
            fn () => static::query()
                // Hanya templat aktif
                ->aktif()
                // Urut berdasarkan ID (urutan tambah)
                ->orderBy('id_templat_kunci_layar')
                // Ambil kolom inti saja
                ->get(['id_templat_kunci_layar', 'nm_templat'])
                // Ubah ke array sederhana
                ->map(fn (self $t) => ['id_templat_kunci_layar' => (int) $t->id_templat_kunci_layar, 'nm_templat' => (string) $t->nm_templat])
                ->all()
        );
        // Simpan salinan untuk sisa request
        $app->instance(self::KUNCI_MEMORI, $daftar);

        // Kembalikan daftar aktif
        return $daftar;
    }

    // Buang cache (dipanggil otomatis setiap kali data berubah)
    public static function lupakanCache(): void
    {
        // Buang salinan memori
        app()->forgetInstance(self::KUNCI_MEMORI);
        // Buang cache file
        self::cache()->forget(self::KUNCI_CACHE);
    }

    // Setiap simpan / hapus otomatis membuang cache
    protected static function booted(): void
    {
        // Setelah disimpan
        static::saved(fn () => self::lupakanCache());
        // Setelah dihapus
        static::deleted(fn () => self::lupakanCache());
    }
}
