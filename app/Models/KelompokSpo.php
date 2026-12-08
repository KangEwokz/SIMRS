<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master Kelompok SPO (tabel kelompok_spo, langkah 12.1): mis. Kelompok Manajemen dan Akses
class KelompokSpo extends Model
{
    // Pencarian, status aktif, soft delete
    use BisaDicari, PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'kelompok_spo';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nama', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // is_active dibaca sebagai true / false
        return ['is_active' => 'boolean'];
    }
}
