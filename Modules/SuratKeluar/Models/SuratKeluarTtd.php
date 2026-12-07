<?php

// Lokasi model modul Surat Keluar
namespace Modules\SuratKeluar\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;

// Penanda tangan Berita Acara (langkah 11.2): peran bebas (Pihak Pertama, Pihak Kedua, Mengetahui, Dibuat oleh, ...),
// nama & jabatan disimpan saat surat disimpan (dari Setting Parameter atau diketik manual)
class SuratKeluarTtd extends Model
{
    // Nama tabel di database
    protected $table = 'surat_keluar_ttd';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['surat_keluar_id', 'urutan', 'peran', 'kode_parameter', 'nama', 'jabatan'];
}
