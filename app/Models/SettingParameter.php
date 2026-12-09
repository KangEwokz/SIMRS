<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Enum kelompok parameter (langkah 13.2)
use App\Enums\KelompokParameter;
// Enum tipe nilai parameter
use App\Enums\TipeParameter;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Fitur soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Facade cache
use Illuminate\Support\Facades\Cache;

// Setting Parameter (R10 6 Des 2026): parameter rujukan kode → value, mis. direktur_rsbh2pwk.
// Dibaca sangat sering (setiap PDF / dokumen), jadi semua value disimpan di cache FILE dan cache dibuang setiap ada perubahan.
class SettingParameter extends Model
{
    // Aktifkan soft delete (kolom deleted_at)
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'setting_parameter';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['kode', 'value', 'tipe', 'kelompok', 'keterangan', 'is_sistem', 'diubah_oleh'];

    // Konversi tipe kolom otomatis
    protected function casts(): array
    {
        // Daftar konversi
        return [
            // Tipe menjadi enum
            'tipe' => TipeParameter::class,
            // Kelompok menjadi enum (langkah 13.2)
            'kelompok' => KelompokParameter::class,
            // Bawaan sistem menjadi true/false
            'is_sistem' => 'boolean',
        ];
    }

    // Kunci cache semua parameter
    private const KUNCI_CACHE = 'setting_parameter:semua';

    // Tempat cache: file (tanpa query database). Saat test memakai array supaya tidak terbawa antar test
    private static function cache(): \Illuminate\Contracts\Cache\Repository
    {
        // Pilih store
        return Cache::store(app()->runningUnitTests() ? 'array' : 'file');
    }

    // Kunci salinan di memori selama satu request (container aplikasi)
    private const KUNCI_MEMORI = 'setting_parameter.memori';

    // Semua value aktif [kode huruf kecil => value]. Urutan baca: memori request → cache file → database (1× query saat cache kosong).
    // Salinan memori membuat file cache cukup dibaca SEKALI per halaman, walau parameter dipanggil berkali-kali (nama aplikasi, logo, dll.)
    public static function semua(): array
    {
        // Container aplikasi (dibuat baru setiap request / setiap test)
        $app = app();
        // Sudah dibaca di request ini → pakai salinan memori
        if ($app->bound(self::KUNCI_MEMORI)) {
            // Salinan memori
            return $app->make(self::KUNCI_MEMORI);
        }
        // Ambil dari cache atau database
        $semua = self::cache()->rememberForever(self::KUNCI_CACHE, fn () => static::query()->pluck('value', 'kode')
            // Kode dibuat huruf kecil supaya pencarian tidak membedakan huruf besar/kecil
            ->mapWithKeys(fn ($value, $kode) => [mb_strtolower($kode) => (string) $value])->all());
        // Simpan salinan di memori untuk sisa request ini
        $app->instance(self::KUNCI_MEMORI, $semua);

        // Semua value
        return $semua;
    }

    // Buang cache (dipanggil setiap kali data berubah)
    public static function lupakanCache(): void
    {
        // Buang salinan memori request ini
        app()->forgetInstance(self::KUNCI_MEMORI);
        // Hapus cache
        self::cache()->forget(self::KUNCI_CACHE);
    }

    // Setiap simpan / hapus / pulihkan otomatis membuang cache
    protected static function booted(): void
    {
        // Setelah disimpan
        static::saved(fn () => self::lupakanCache());
        // Setelah dihapus
        static::deleted(fn () => self::lupakanCache());
    }

    // Akun yang terakhir mengubah
    public function pengubah(): BelongsTo
    {
        // diubah_oleh → users.id
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
