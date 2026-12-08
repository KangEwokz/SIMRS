<?php

// Lokasi model modul SPO
namespace Modules\Spo\Models;

// Model akun
use App\Models\User;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi milik satu
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Riwayat revisi SPO (tabel spo_revisi, langkah 12.1): satu baris = satu versi lama (isi lengkap di kolom data + berkasnya)
class SpoRevisi extends Model
{
    // Nama tabel di database
    protected $table = 'spo_revisi';

    // Kolom yang boleh diisi lewat create()
    protected $fillable = ['spo_id', 'revisi', 'data', 'file_dokumen', 'nama_file_dokumen', 'file_scan', 'catatan', 'created_by'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // data dibaca sebagai array
        return ['data' => 'array', 'revisi' => 'integer'];
    }

    // Relasi: SPO induk
    public function spo(): BelongsTo
    {
        // spo_id → spo.id
        return $this->belongsTo(Spo::class, 'spo_id');
    }

    // Relasi: akun yang membuat revisi
    public function pembuat(): BelongsTo
    {
        // created_by → users.id
        return $this->belongsTo(User::class, 'created_by');
    }

    // No. Revisi 2 digit
    public function labelRevisi(): string
    {
        // Rata kiri nol
        return sprintf('%02d', $this->revisi);
    }
}
