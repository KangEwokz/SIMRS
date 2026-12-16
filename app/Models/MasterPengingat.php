<?php

// Lokasi model di dalam inti aplikasi
namespace App\Models;

// Trait pencarian teks (ilike PostgreSQL)
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Facade cache
use Illuminate\Support\Facades\Cache;
// Facade database untuk transaksi penetapan default
use Illuminate\Support\Facades\DB;
// Model riwayat/antrean Peringatan Pertama di modul Monitoring
use Modules\Monitoring\Models\PengingatKlien;

// Model Master Pengingat / Alert Peringatan Pertama (tabel master_pengingat, Tahap 14).
// Menggabungkan fleksibilitas banyak templat dengan 1 templat Default yang otomatis terisi saat klik Peringatkan.
// Daftar templat aktif disimpan di cache file (array biasa) + salinan memori per request agar ringan di Monitoring.
class MasterPengingat extends Model
{
    // Pencarian teks, status aktif, dan hapus lunak
    use BisaDicari, PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'master_pengingat';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        // Judul header Peringatan Pertama
        'judul',
        // Isi narasi peringatan
        'narasi',
        // Durasi tampil dalam detik
        'durasi_detik',
        // Penanda 1 templat Default
        'is_default',
        // Status aktif / nonaktif
        'is_active',
    ];

    // Batas minimal durasi tampil (detik)
    public const DURASI_MIN = 5;

    // Batas maksimal durasi tampil (detik = 1 jam)
    public const DURASI_MAKS = 3600;

    // Kunci cache daftar templat aktif
    private const KUNCI_CACHE = 'master_pengingat:aktif';

    // Kunci salinan memori selama satu request
    private const KUNCI_MEMORI = 'master_pengingat.memori';

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar konversi tipe
        return [
            // Durasi sebagai bilangan bulat
            'durasi_detik' => 'integer',
            // Default sebagai true / false
            'is_default' => 'boolean',
            // Aktif sebagai true / false
            'is_active' => 'boolean',
        ];
    }

    // Relasi: riwayat Peringatan Pertama yang memakai templat ini
    public function pengingatKlien(): HasMany
    {
        // pengingat_klien.master_pengingat_id → master_pengingat.id
        return $this->hasMany(PengingatKlien::class, 'master_pengingat_id');
    }

    // Tempat cache: file (tanpa query database). Saat test memakai array supaya tidak terbawa antar test
    private static function cache(): \Illuminate\Contracts\Cache\Repository
    {
        // Pilih store cache sesuai lingkungan
        return Cache::store(app()->runningUnitTests() ? 'array' : 'file');
    }

    // Daftar templat pengingat aktif untuk modal Peringatkan di Monitoring:
    // [['id', 'judul', 'narasi', 'durasi_detik', 'is_default'], ...], templat Default tampil paling atas.
    public static function daftarAktif(): array
    {
        // Container aplikasi (baru setiap request / test)
        $app = app();
        // Jika sudah dibaca pada request ini, langsung kembalikan salinan memori
        if ($app->bound(self::KUNCI_MEMORI)) {
            // Kembalikan salinan memori
            return $app->make(self::KUNCI_MEMORI);
        }

        // Ambil dari cache file atau query database (array biasa, karena cache menolak objek)
        $daftar = self::cache()->rememberForever(
            self::KUNCI_CACHE,
            fn () => static::query()
                // Hanya templat yang aktif
                ->aktif()
                // Templat Default diletakkan paling atas, lalu urut ID
                ->orderByDesc('is_default')
                ->orderBy('id')
                // Ambil kolom yang dibutuhkan saja
                ->get(['id', 'judul', 'narasi', 'durasi_detik', 'is_default'])
                // Ubah ke array sederhana
                ->map(fn (self $item) => [
                    // ID templat
                    'id' => (int) $item->id,
                    // Judul peringatan
                    'judul' => (string) $item->judul,
                    // Narasi isi peringatan
                    'narasi' => (string) $item->narasi,
                    // Durasi tampil (detik)
                    'durasi_detik' => (int) $item->durasi_detik,
                    // Penanda Default
                    'is_default' => (bool) $item->is_default,
                ])
                ->all()
        );

        // Simpan salinan untuk sisa request ini
        $app->instance(self::KUNCI_MEMORI, $daftar);

        // Kembalikan daftar aktif
        return $daftar;
    }

    // Ambil 1 templat Default aktif untuk mengisi otomatis modal Peringatkan di Monitoring
    public static function bawaan(): ?array
    {
        // Baca daftar templat aktif (dari cache)
        $daftar = self::daftarAktif();
        // Jika belum ada templat aktif sama sekali
        if ($daftar === []) {
            // Kembalikan null
            return null;
        }

        // Cari yang bertanda is_default = true
        foreach ($daftar as $item) {
            // Ketemu templat Default
            if ($item['is_default']) {
                // Kembalikan templat Default
                return $item;
            }
        }

        // Cadangan: ambil templat aktif pertama jika belum ada yang ditandai Default
        return $daftar[0];
    }

    // Jadikan templat ini satu-satunya Default (melepas penanda Default dari baris lain dalam satu transaksi)
    public function tetapkanSebagaiDefault(): void
    {
        // Jalankan dalam transaksi supaya tidak pernah ada 2 templat Default bersamaan
        DB::transaction(function () {
            // Lepas penanda Default pada semua baris lain
            static::query()->where('id', '!=', $this->id)->where('is_default', true)->update(['is_default' => false]);
            // Tandai baris ini sebagai Default (dan pastikan aktif)
            $this->forceFill(['is_default' => true, 'is_active' => true])->save();
        });

        // Buang cache supaya pilihan Default baru langsung aktif
        self::lupakanCache();
    }

    // Buang cache memori dan cache file (dipanggil otomatis setiap kali data berubah)
    public static function lupakanCache(): void
    {
        // Buang salinan memori request saat ini
        app()->forgetInstance(self::KUNCI_MEMORI);
        // Buang cache file
        self::cache()->forget(self::KUNCI_CACHE);
    }

    // Daftarkan event model agar cache selalu bersih setiap data disimpan / dihapus / dipulihkan
    protected static function booted(): void
    {
        // Setelah disimpan
        static::saved(fn () => self::lupakanCache());
        // Setelah dihapus
        static::deleted(fn () => self::lupakanCache());
        // Setelah dipulihkan dari soft delete
        static::restored(fn () => self::lupakanCache());
    }
}
