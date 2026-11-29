<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Asset dari modul Asset (ditambahkan saat pindah ke struktur Modules)
use Modules\Asset\Models\Asset;
// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Factory untuk membuat data dummy titik lokasi
use Database\Factories\TitikLokasiFactory;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master titik lokasi penempatan aset di dalam unit (tabel titik_lokasi), mis. "FO-LKT-01"
class TitikLokasi extends Model
{
    /** @use HasFactory<TitikLokasiFactory> */
    use BisaDicari, HasFactory, PunyaStatusAktif, SoftDeletes;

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

    // Relasi: aset yang ditempatkan di titik ini
    public function assets(): HasMany
    {
        // Satu titik punya banyak aset, lewat assets.titik_lokasi_id
        return $this->hasMany(Asset::class, 'titik_lokasi_id');
    }
}
