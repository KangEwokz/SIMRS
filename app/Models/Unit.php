<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Asset dari modul Asset (ditambahkan saat pindah ke struktur Modules)
use Modules\Asset\Models\Asset;
// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Factory untuk membuat data dummy unit
use Database\Factories\UnitFactory;
// Query builder, dipakai di scope
use Illuminate\Database\Eloquent\Builder;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete (hapus = isi kolom deleted_at, data tetap ada)
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master unit / ruangan rumah sakit (tabel units).
// Termasuk baris khusus "Semua unit (Downtime)" (nonaktif) untuk tiket downtime yang tidak terkait satu unit.
class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use BisaDicari, HasFactory, PunyaStatusAktif, SoftDeletes;

    // Kode baris khusus untuk tiket downtime tanpa unit (dipakai sistem, tidak boleh diubah)
    public const KODE_DOWNTIME = 'DOWNTIME';

    // Nama tampilan baris khusus downtime
    public const NAMA_DOWNTIME = 'Semua unit (Downtime)';

    // Nama tabel di database
    protected $table = 'units';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['kode', 'nama', 'is_active', 'aset_aktif'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // is_active & aset_aktif (status khusus Asset per Unit, 8 Des 2026) dibaca sebagai true / false
        return ['is_active' => 'boolean', 'aset_aktif' => 'boolean'];
    }

    // Relasi: titik-titik lokasi di dalam unit ini
    public function titikLokasi(): HasMany
    {
        // Satu unit punya banyak titik lokasi, lewat titik_lokasi.unit_id
        return $this->hasMany(TitikLokasi::class, 'unit_id');
    }

    // Relasi: aset milik unit ini
    public function assets(): HasMany
    {
        // Satu unit punya banyak aset, lewat assets.unit_id
        return $this->hasMany(Asset::class, 'unit_id');
    }

    // Apakah ini baris khusus "Semua unit (Downtime)"?
    public function isDowntime(): bool
    {
        // Bandingkan kode dengan kode khusus
        return $this->kode === self::KODE_DOWNTIME;
    }

    // Scope: semua unit kecuali baris khusus downtime (untuk filter aset, titik lokasi, dll.)
    public function scopeTanpaKhusus(Builder $query): void
    {
        // Buang baris berkode DOWNTIME
        $query->where('kode', '!=', self::KODE_DOWNTIME);
    }

    // Ambil baris khusus downtime; dibuat otomatis kalau belum ada (database data asli belum punya baris ini)
    public static function downtime(): self
    {
        // Cari termasuk yang terhapus, buat kalau belum ada (nonaktif supaya tidak muncul di pilihan form)
        $unit = static::withTrashed()->firstOrCreate(['kode' => self::KODE_DOWNTIME], ['nama' => self::NAMA_DOWNTIME, 'is_active' => false]);
        // Kalau pernah terhapus, pulihkan
        if ($unit->trashed()) {
            // Kembalikan baris
            $unit->restore();
        }

        // Kembalikan baris khusus
        return $unit;
    }
}
