<?php

// Lokasi model modul Surat Keluar
namespace Modules\SuratKeluar\Models;

// Model akun
use App\Models\User;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Riwayat Follow Up Tindak Lanjut SPA (7 Des 2026): ke Logistik Umum / Keuangan, waktu, bukti, hasil, estimasi lama → baru
class SuratKeluarTindakLanjutFollowUp extends Model
{
    // Nama tabel di database
    protected $table = 'surat_keluar_tindak_lanjut_follow_up';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['surat_keluar_tindak_lanjut_id', 'ke', 'follow_up_at', 'bukti', 'hasil', 'estimasi_lama', 'estimasi_baru', 'keterangan', 'created_by'];

    // Hasil follow up: nilai => [label, warna badge]
    public const HASIL = [
        // Estimasi diperpanjang
        'perpanjang' => ['Estimasi diperpanjang', 'dikerjakan'],
        // Tidak direalisasi → tracking selesai
        'tidak_realisasi' => ['Tidak realisasi', 'rusak'],
        // Belum ada kepastian
        'belum_ada_kepastian' => ['Belum ada kepastian', 'antri'],
    ];

    // Konversi tipe kolom otomatis
    protected function casts(): array
    {
        // Daftar konversi
        return ['follow_up_at' => 'datetime', 'estimasi_lama' => 'date', 'estimasi_baru' => 'date'];
    }

    // Relasi: akun pencatat
    public function pencatat(): BelongsTo
    {
        // created_by → users.id
        return $this->belongsTo(User::class, 'created_by');
    }
}
