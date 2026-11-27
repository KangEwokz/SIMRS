<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model privilege per grup per modul (tabel grup_privilege): kolom ya/tidak untuk 6 fungsi
class GrupPrivilege extends Model
{
    // Nama tabel di database
    protected $table = 'grup_privilege';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['grup_id', 'modul', 'lihat', 'tambah', 'ubah', 'hapus', 'cetak', 'ekspor'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Semua kolom fungsi dibaca sebagai true / false
        return ['lihat' => 'boolean', 'tambah' => 'boolean', 'ubah' => 'boolean', 'hapus' => 'boolean', 'cetak' => 'boolean', 'ekspor' => 'boolean'];
    }

    // Relasi: grup pemilik privilege
    public function grup(): BelongsTo
    {
        // Lewat grup_privilege.grup_id
        return $this->belongsTo(Grup::class, 'grup_id');
    }
}
