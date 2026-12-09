<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Perangkat yang sedang sah memakai sebuah akun (fitur login satu perangkat, 9 Des 2026).
// Satu akun = satu baris. Dikelola App\Support\SesiTunggal, tidak dicatat di Log Audit (tabel teknis).
class SesiLogin extends Model
{
    // Nama tabel (bahasa Indonesia, tidak dijamakkan)
    protected $table = 'sesi_login';

    // Kolom yang boleh diisi massal
    protected $fillable = ['user_id', 'token', 'ip', 'nama_perangkat', 'user_agent', 'login_at', 'terakhir_at'];

    // Token tidak pernah ikut keluaran JSON / array
    protected $hidden = ['token'];

    // Konversi tipe kolom
    protected function casts(): array
    {
        // Daftar konversi
        return [
            // Waktu login
            'login_at' => 'datetime',
            // Waktu terakhir aktif
            'terakhir_at' => 'datetime',
        ];
    }

    // Relasi: akun pemilik
    public function user(): BelongsTo
    {
        // Lewat sesi_login.user_id
        return $this->belongsTo(User::class);
    }
}
