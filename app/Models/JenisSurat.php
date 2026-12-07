<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Scope status aktif bersama master data
use App\Models\Concerns\PunyaStatusAktif;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Fitur soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Master Jenis Surat (R10 6 Des 2026): nama, kode di nomor surat (mis. SPA), format cetak (surat / berita acara), template isi bawaan
class JenisSurat extends Model
{
    // Soft delete + scope aktif/nonaktif
    use PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'jenis_surat';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nama', 'kode', 'format', 'template', 'pakai_tindak_lanjut', 'is_active'];

    // Format cetak: nilai => label (surat biasa / berita acara, langkah 11.2)
    public const FORMAT = ['surat' => 'Surat (Yang terhormat, Sifat, Lamp)', 'berita_acara' => 'Berita Acara (Pihak Pertama / Kedua, dst.)'];

    // Konversi tipe kolom otomatis
    protected function casts(): array
    {
        // Aktif & pakai tindak lanjut menjadi true/false
        return ['is_active' => 'boolean', 'pakai_tindak_lanjut' => 'boolean'];
    }
}
