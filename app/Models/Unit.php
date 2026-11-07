<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Factory untuk membuat data dummy unit
use Database\Factories\UnitFactory;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete (hapus = isi kolom deleted_at, data tetap ada)
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master unit / ruangan rumah sakit (tabel units)
class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use BisaDicari, HasFactory, PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'units';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['kode', 'nama', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // is_active dibaca sebagai true / false
        return ['is_active' => 'boolean'];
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
}
