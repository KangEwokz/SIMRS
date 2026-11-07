<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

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

// Model master unit / ruangan rumah sakit (tabel units)
class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory, SoftDeletes;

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

    // Scope: hanya unit aktif. Pemakaian: Unit::aktif()->get()
    public function scopeAktif(Builder $query): void
    {
        // Saring yang is_active = true
        $query->where('is_active', true);
    }
}
