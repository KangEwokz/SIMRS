<?php

// Lokasi model inti
namespace App\Models;

// Enum jenis aktivitas
use App\Enums\AktivitasAudit;
// Class dasar model
use Illuminate\Database\Eloquent\Model;
// Tipe relasi milik
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Satu baris Log Audit (keamanan 9 Des 2026). Ditulis oleh App\Support\Audit\PencatatAudit,
// hanya dibaca di menu Pengaturan › Log Audit (tidak ada ubah / hapus dari aplikasi)
class LogAudit extends Model
{
    // Nama tabel (bahasa Indonesia, tidak dijamakkan)
    protected $table = 'log_audit';

    // Kolom yang boleh diisi massal
    protected $fillable = [
        'user_id', 'nama_akun', 'aktivitas', 'modul', 'tabel', 'data_id', 'keterangan', 'perubahan',
        'metode', 'alamat', 'route', 'status_http', 'ip', 'mac_address', 'nama_perangkat', 'unit', 'user_agent',
    ];

    // Konversi tipe kolom
    protected function casts(): array
    {
        // Daftar konversi
        return [
            // Jenis aktivitas sebagai enum
            'aktivitas' => AktivitasAudit::class,
            // Rincian JSON sebagai array
            'perubahan' => 'array',
        ];
    }

    // Akun pelaku (boleh kosong)
    public function user(): BelongsTo
    {
        // Relasi ke users, termasuk akun yang sudah dihapus
        return $this->belongsTo(User::class, 'user_id');
    }

    // Nama modul untuk tampilan (label di config/akses.php, kalau tidak ada nama tabel)
    public function getModulLabelAttribute(): string
    {
        // Label modul hak akses, lalu nama tabel yang dirapikan, lalu tanda kosong
        return config('akses.modul.'.$this->modul.'.label')
            ?? ($this->tabel ? ucfirst(str_replace('_', ' ', $this->tabel)) : ($this->modul ? ucfirst(str_replace('_', ' ', $this->modul)) : '–'));
    }
}
