<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi polymorphic "milik satu"
use Illuminate\Database\Eloquent\Relations\MorphTo;

// Model persetujuan (tabel persetujuan). Satu tabel untuk tiket maintenance, asset care, dan program kerja.
// approvable_type berisi alias pendek (mis. 'tiket_maintenance'), diatur di AppServiceProvider.
class Persetujuan extends Model
{
    // Nama tabel di database
    protected $table = 'persetujuan';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['approvable_type', 'approvable_id', 'tanggal', 'nama_penyetuju', 'jabatan', 'catatan'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Tanggal sebagai objek tanggal
        return ['tanggal' => 'date'];
    }

    // Relasi: data yang disetujui (tiket / asset care / program kerja)
    public function approvable(): MorphTo
    {
        // Dibaca dari kolom approvable_type + approvable_id
        return $this->morphTo();
    }
}
