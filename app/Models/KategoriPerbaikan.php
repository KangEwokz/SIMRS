<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Factory untuk membuat data dummy kategori
use Database\Factories\KategoriPerbaikanFactory;
// Query builder, dipakai di scope
use Illuminate\Database\Eloquent\Builder;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master kategori perbaikan (tabel kategori_perbaikan). Termasuk "Belum diisi" (nonaktif) untuk data lama.
class KategoriPerbaikan extends Model
{
    /** @use HasFactory<KategoriPerbaikanFactory> */
    use HasFactory, SoftDeletes;

    // Nama tabel di database
    protected $table = 'kategori_perbaikan';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nama', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // is_active dibaca sebagai true / false
        return ['is_active' => 'boolean'];
    }

    // Scope: hanya kategori aktif (kategori "Belum diisi" otomatis tersaring)
    public function scopeAktif(Builder $query): void
    {
        // Saring yang is_active = true
        $query->where('is_active', true);
    }
}
