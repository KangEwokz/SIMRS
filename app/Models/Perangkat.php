<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Factory untuk membuat data dummy perangkat
use Database\Factories\PerangkatFactory;
// Query builder, dipakai di scope
use Illuminate\Database\Eloquent\Builder;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master jenis perangkat / layanan (tabel perangkat), mis. Printer, CPU, SIMRS
class Perangkat extends Model
{
    /** @use HasFactory<PerangkatFactory> */
    use HasFactory, SoftDeletes;

    // Nama tabel di database
    protected $table = 'perangkat';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nama', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // is_active dibaca sebagai true / false
        return ['is_active' => 'boolean'];
    }

    // Scope: hanya perangkat aktif
    public function scopeAktif(Builder $query): void
    {
        // Saring yang is_active = true
        $query->where('is_active', true);
    }
}
