<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Factory untuk membuat data dummy kategori
use Database\Factories\KategoriPerbaikanFactory;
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
    use BisaDicari, HasFactory, PunyaStatusAktif, SoftDeletes;

    // Nama baris khusus "Belum diisi" (dipakai data lama tanpa kategori, tidak boleh diubah)
    public const NAMA_BELUM_DIISI = 'Belum diisi';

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

    // Apakah ini baris khusus "Belum diisi"?
    public function isBelumDiisi(): bool
    {
        // Bandingkan nama dengan nama khusus
        return $this->nama === self::NAMA_BELUM_DIISI;
    }
}
