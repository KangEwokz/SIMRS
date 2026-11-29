<?php

// Lokasi model di dalam aplikasi
namespace Modules\Maintenance\Models;

// KategoriPerbaikan dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\KategoriPerbaikan;
// Perangkat dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Perangkat;
// Persetujuan dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Persetujuan;
// Petugas dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Petugas;
// Unit dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Unit;
// User dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\User;
// Asset dari modul Asset (ditambahkan saat pindah ke struktur Modules)
use Modules\Asset\Models\Asset;
// Enum dampak layanan
use App\Enums\DampakLayanan;
// Enum jenis proses
use App\Enums\JenisProses;
// Enum status tiket
use App\Enums\StatusTiket;
// Tipe tanggal/waktu Carbon
use Carbon\CarbonInterface;
// Factory data dummy tiket
use Database\Factories\TiketMaintenanceFactory;
// Query builder, dipakai di scope
use Illuminate\Database\Eloquent\Builder;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Tipe relasi polymorphic "punya banyak"
use Illuminate\Database\Eloquent\Relations\MorphMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Helper tanggal Laravel
use Illuminate\Support\Carbon;
// Helper pemformat durasi dan tanggal
use App\Support\Format;

// Model tiket maintenance (tabel tiket_maintenance). Satu-satunya sumber data laporan bulanan.
class TiketMaintenance extends Model
{
    /** @use HasFactory<TiketMaintenanceFactory> */
    use HasFactory, SoftDeletes;

    // Factory model ini ada di database/factories. Ditulis eksplisit karena model berada di folder Modules,
    // sehingga Laravel tidak bisa menebak lokasi factory dari namespace-nya
    protected static function newFactory(): TiketMaintenanceFactory
    {
        // Buat factory tiket baru
        return TiketMaintenanceFactory::new();
    }

    // Nama tabel di database
    protected $table = 'tiket_maintenance';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        'no_reg', 'panggil_at', 'unit_id', 'nama_pemanggil', 'perangkat_id', 'kategori_perbaikan_id',
        'asset_id', 'problem', 'mulai_at', 'selesai_at', 'petugas_id', 'detail_perbaikan',
        'jenis_proses', 'dampak_layanan', 'status', 'created_by',
    ];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Waktu panggil sebagai objek tanggal-waktu
            'panggil_at' => 'datetime',
            // Waktu mulai sebagai objek tanggal-waktu
            'mulai_at' => 'datetime',
            // Waktu selesai sebagai objek tanggal-waktu
            'selesai_at' => 'datetime',
            // Status sebagai enum StatusTiket
            'status' => StatusTiket::class,
            // Jenis proses sebagai enum JenisProses
            'jenis_proses' => JenisProses::class,
            // Dampak layanan sebagai enum DampakLayanan
            'dampak_layanan' => DampakLayanan::class,
        ];
    }

    // Relasi: unit pemanggil
    public function unit(): BelongsTo
    {
        // Lewat tiket_maintenance.unit_id
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    // Relasi: jenis perangkat
    public function perangkat(): BelongsTo
    {
        // Lewat tiket_maintenance.perangkat_id
        return $this->belongsTo(Perangkat::class, 'perangkat_id');
    }

    // Relasi: kategori perbaikan
    public function kategoriPerbaikan(): BelongsTo
    {
        // Lewat tiket_maintenance.kategori_perbaikan_id
        return $this->belongsTo(KategoriPerbaikan::class, 'kategori_perbaikan_id');
    }

    // Relasi: aset yang diperbaiki (boleh kosong)
    public function asset(): BelongsTo
    {
        // Lewat tiket_maintenance.asset_id; ikut tampilkan aset yang sudah dihapus (soft delete) supaya riwayat utuh
        return $this->belongsTo(Asset::class, 'asset_id')->withTrashed();
    }

    // Relasi: petugas yang mengerjakan
    public function petugas(): BelongsTo
    {
        // Lewat tiket_maintenance.petugas_id
        return $this->belongsTo(Petugas::class, 'petugas_id');
    }

    // Relasi: akun yang menginput tiket
    public function pembuat(): BelongsTo
    {
        // Lewat tiket_maintenance.created_by
        return $this->belongsTo(User::class, 'created_by');
    }

    // Relasi: foto bukti pekerjaan
    public function foto(): HasMany
    {
        // Lewat tiket_foto.tiket_maintenance_id
        return $this->hasMany(TiketFoto::class, 'tiket_maintenance_id');
    }

    // Relasi: persetujuan dari unit (tabel persetujuan, polymorphic)
    public function persetujuan(): MorphMany
    {
        // Lewat persetujuan.approvable_type + approvable_id
        return $this->morphMany(Persetujuan::class, 'approvable');
    }

    // Scope: tiket yang dipanggil di bulan tertentu, format "YYYY-MM".
    // Memakai rentang tanggal (bukan MONTH()) supaya index panggil_at terpakai.
    public function scopeBulan(Builder $query, ?string $bulan): void
    {
        // Abaikan kalau format bukan YYYY-MM
        if (! $bulan || ! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            // Tidak disaring
            return;
        }

        // Tanggal 1 bulan itu jam 00:00
        $awal = Carbon::createFromFormat('Y-m-d H:i:s', "{$bulan}-01 00:00:00");

        // panggil_at >= awal bulan dan < awal bulan berikutnya
        $query->where('panggil_at', '>=', $awal)->where('panggil_at', '<', $awal->copy()->addMonth());
    }

    // Scope: tiket data lama yang isiannya masih "Belum diisi" (petugas, kategori perbaikan, atau jenis proses)
    public function scopePerluDilengkapi(Builder $query): void
    {
        // Dikelompokkan dalam kurung supaya tidak mengganggu filter lain
        $query->where(fn (Builder $q) => $q
            // Petugasnya baris khusus "Belum diisi"
            ->whereIn('petugas_id', Petugas::query()->select('id')->where('kode', Petugas::KODE_BELUM_DIISI))
            // atau kategorinya baris khusus "Belum diisi"
            ->orWhereIn('kategori_perbaikan_id', KategoriPerbaikan::query()->select('id')->where('nama', KategoriPerbaikan::NAMA_BELUM_DIISI))
            // atau jenis prosesnya belum diisi
            ->orWhere('jenis_proses', JenisProses::BelumDiisi->value));
    }

    // Buat nomor registrasi unik format MAINTYYYYMMDDHHmmss dari waktu tertentu
    public static function buatNoReg(CarbonInterface $waktu): string
    {
        // Salin waktu supaya objek aslinya tidak berubah
        $waktu = Carbon::instance($waktu);

        // Ulangi selama nomor sudah dipakai (termasuk tiket yang sudah dihapus)
        do {
            // Susun nomor dari waktu, mis. MAINT20261107103045
            $noReg = 'MAINT'.$waktu->format('YmdHis');
            // Kalau kembar, coba detik berikutnya
            $waktu->addSecond();
        } while (static::withTrashed()->where('no_reg', $noReg)->exists());

        // Kembalikan nomor yang belum dipakai
        return $noReg;
    }

    // Lama respon (panggil → mulai) dalam menit, null kalau belum mulai
    public function getMenitResponAttribute(): ?int
    {
        // Hitung selisih menit kalau mulai_at sudah terisi
        return $this->mulai_at ? (int) $this->panggil_at->diffInMinutes($this->mulai_at) : null;
    }

    // Lama penyelesaian (mulai → selesai) dalam menit, null kalau belum selesai
    public function getMenitSelesaiAttribute(): ?int
    {
        // Hitung selisih menit kalau keduanya terisi
        return ($this->mulai_at && $this->selesai_at) ? (int) $this->mulai_at->diffInMinutes($this->selesai_at) : null;
    }

    // Durasi total dari waktu dipanggil sampai selesai atau sampai sekarang jika masih terbuka.
    public function getDurasiTotalAttribute(): string
    {
        // Hitung durasi langsung dari waktu, tanpa menyimpan kolom tambahan di database.
        return Format::durasiTotal($this->panggil_at, $this->selesai_at);
    }
}
