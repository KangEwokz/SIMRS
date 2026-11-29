<?php

// Lokasi model di dalam aplikasi
namespace Modules\Maintenance\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Facade storage untuk membuat alamat file
use Illuminate\Support\Facades\Storage;

// Model foto bukti pekerjaan tiket (tabel tiket_foto)
class TiketFoto extends Model
{
    // Nama tabel di database
    protected $table = 'tiket_foto';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['tiket_maintenance_id', 'path', 'keterangan'];

    // Relasi: tiket pemilik foto
    public function tiket(): BelongsTo
    {
        // Lewat tiket_foto.tiket_maintenance_id
        return $this->belongsTo(TiketMaintenance::class, 'tiket_maintenance_id');
    }

    // Alamat web foto, mis. /storage/maintenance/2026-11/abc.jpg
    public function getUrlAttribute(): string
    {
        // Ambil URL dari disk public
        return Storage::disk('public')->url($this->path);
    }
}
