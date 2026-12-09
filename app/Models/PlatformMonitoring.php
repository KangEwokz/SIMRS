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

// Master Kamus Platform Monitoring (langkah 13.8, menggantikan config monitoring.platform): domain → nama aplikasi/website.
// Dipakai Aktivitas web (Monitoring), Log DNS (per domain, bisa ribuan kali per halaman), Laporan DNS & Laporan Jaringan,
// jadi kamus aktif disimpan di cache file (berisi ARRAY biasa) + salinan memori per request, dibuang otomatis saat berubah.
class PlatformMonitoring extends Model
{
    // Pencarian, status aktif, soft delete
    use BisaDicari, PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'platform_monitoring';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nama', 'kategori', 'warna', 'kata_kunci', 'urutan', 'is_active'];

    // Pilihan warna badge => label. Oranye & merah dianggap BERISIKO (dipakai filter Log DNS & laporan)
    public const WARNA = [
        // Hijau
        'selesai' => 'Hijau — aman / prioritas RS',
        // Biru
        'dikerjakan' => 'Biru — kerja / komunikasi',
        // Oranye
        'antri' => 'Oranye — hiburan (berisiko)',
        // Merah
        'rusak' => 'Merah — risiko tinggi (berisiko)',
        // Abu
        'netral' => 'Abu — netral',
    ];

    // Pola satu kata kunci: huruf kecil, angka, titik, strip (mis. youtube.com, lk21, tiktokcdn)
    public const POLA_KATA = '/^[a-z0-9][a-z0-9.\-]*$/';

    // Kunci cache kamus aktif
    private const KUNCI_CACHE = 'platform_monitoring:aktif';

    // Kunci salinan di memori selama satu request
    private const KUNCI_MEMORI = 'platform_monitoring.memori';

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar konversi
        return [
            // Urutan sebagai angka
            'urutan' => 'integer',
            // Aktif sebagai true / false
            'is_active' => 'boolean',
        ];
    }

    // Tempat cache: file (tanpa query database). Saat test memakai array supaya tidak terbawa antar test
    private static function cache(): \Illuminate\Contracts\Cache\Repository
    {
        // Pilih store
        return Cache::store(app()->runningUnitTests() ? 'array' : 'file');
    }

    // Kamus aktif, urut cocok: [['nama', 'kategori', 'warna', 'kata' => [...]], ...] — bentuk sama dengan config lama.
    // Urutan baca: memori request → cache file → database (1× query saat cache kosong)
    public static function kamus(): array
    {
        // Container aplikasi (baru setiap request / test)
        $app = app();
        // Sudah dibaca di request ini
        if ($app->bound(self::KUNCI_MEMORI)) {
            // Salinan memori
            return $app->make(self::KUNCI_MEMORI);
        }
        // Dari cache file atau database (array biasa, karena cache menolak objek: 'serializable_classes' => false)
        $kamus = self::cache()->rememberForever(self::KUNCI_CACHE, fn () => static::query()->aktif()->orderBy('urutan')->orderBy('id')->get()
            // Ubah ke bentuk config lama
            ->map(fn (self $p) => ['nama' => $p->nama, 'kategori' => $p->kategori, 'warna' => $p->warna, 'kata' => $p->daftarKata()])->all());
        // Simpan salinan untuk sisa request
        $app->instance(self::KUNCI_MEMORI, $kamus);

        // Kamus aktif
        return $kamus;
    }

    // Buang cache (dipanggil setiap kali data berubah)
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

    // Kata kunci sebagai array (satu per baris, tanpa baris kosong)
    public function daftarKata(): array
    {
        // Pecah per baris lalu rapikan
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->kata_kunci)), fn ($k) => $k !== ''));
    }
}
