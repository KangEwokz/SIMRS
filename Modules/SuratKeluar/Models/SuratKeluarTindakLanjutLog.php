<?php

// Lokasi model modul Surat Keluar
namespace Modules\SuratKeluar\Models;

// Model akun
use App\Models\User;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Riwayat pencatatan Tindak Lanjut SPA: tahap apa, ringkasan isian, siapa, kapan (ditampilkan di timeline)
class SuratKeluarTindakLanjutLog extends Model
{
    // Nama tabel di database
    protected $table = 'surat_keluar_tindak_lanjut_log';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['surat_keluar_tindak_lanjut_id', 'tahap', 'keterangan', 'created_by'];

    // Relasi: akun pencatat
    public function pencatat(): BelongsTo
    {
        // created_by → users.id
        return $this->belongsTo(User::class, 'created_by');
    }
}
