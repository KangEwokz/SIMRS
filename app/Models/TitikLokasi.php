<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Factory untuk membuat data dummy titik lokasi
use Database\Factories\TitikLokasiFactory;
// Query builder, dipakai di scope
use Illuminate\Database\Eloquent\Builder;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master titik lokasi penempatan aset di dalam unit (tabel titik_lokasi), mis. "FO-LKT-01"
class TitikLokasi extends Model
{
    /** @use HasFactory<TitikLokasiFactory> */
    use HasFactory, SoftDeletes;

    // Nama tabel di database
    protected $table = 'titik_lokasi';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['kode', 'unit_id', 'nama_lokasi', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // is_active dibaca sebagai true / false
        return ['is_active' => 'boolean'];
    }

    // Relasi: unit tempat titik ini berada
    public function unit(): BelongsTo
    {
        // Titik milik satu unit, lewat titik_lokasi.unit_id
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    // Scope: hanya titik aktif
    public function scopeAktif(Builder $query): void
    {
        // Saring yang is_active = true
        $query->where('is_active', true);
    }
}
