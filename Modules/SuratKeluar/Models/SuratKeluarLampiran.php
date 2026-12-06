<?php

// Lokasi model modul Surat Keluar
namespace Modules\SuratKeluar\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Berkas lampiran Surat Keluar (penawaran harga, brosur, dll.), file di disk public surat-keluar/lampiran/<YYYY-MM>/
class SuratKeluarLampiran extends Model
{
    // Nama tabel di database
    protected $table = 'surat_keluar_lampiran';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['surat_keluar_id', 'path', 'nama_asli', 'ukuran'];

    // Relasi: surat induk
    public function surat(): BelongsTo
    {
        // surat_keluar_id → surat_keluar.id
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id');
    }

    // Ukuran ramah baca, mis. "1,2 MB" / "350 KB"
    public function ukuranTeks(): string
    {
        // ≥ 1 MB tampil MB
        return $this->ukuran >= 1048576
            ? number_format($this->ukuran / 1048576, 1, ',', '.').' MB'
            // Selain itu KB
            : number_format(max(1, $this->ukuran / 1024), 0, ',', '.').' KB';
    }
}
