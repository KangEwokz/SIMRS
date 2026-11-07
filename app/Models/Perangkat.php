<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Factory untuk membuat data dummy perangkat
use Database\Factories\PerangkatFactory;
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
    use BisaDicari, HasFactory, PunyaStatusAktif, SoftDeletes;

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
}
