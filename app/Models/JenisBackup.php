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

// Model master jenis backup (tabel jenis_backup, revisi Rekap IT 5 Des 2026): Database, Aplikasi, File / Dokumen, dst.
// Termasuk baris "Belum diisi" (nonaktif) untuk catatan backup lama.
class JenisBackup extends Model
{
    // Pencarian, status aktif, soft delete
    use BisaDicari, PunyaStatusAktif, SoftDeletes;

    // Nama baris khusus "Belum diisi" (catatan lama tanpa jenis, tidak boleh diubah)
    public const NAMA_BELUM_DIISI = 'Belum diisi';

    // Nama tabel di database
    protected $table = 'jenis_backup';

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
