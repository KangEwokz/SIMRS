<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus() (kolom is_active)
use App\Models\Concerns\PunyaStatusAktif;
// Factory untuk membuat data dummy pengguna
use Database\Factories\UserFactory;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi "punya satu"
use Illuminate\Database\Eloquent\Relations\HasOne;
// Class dasar model yang bisa dipakai untuk login
use Illuminate\Foundation\Auth\User as Authenticatable;
// Trait untuk mengirim notifikasi (mis. email reset password)
use Illuminate\Notifications\Notifiable;
// Trait soft delete agar akun bisa dihapus tanpa merusak riwayat transaksi lama
use Illuminate\Database\Eloquent\SoftDeletes;

// Model akun pengguna aplikasi (tabel users). Hanya tim IT yang punya akun.
// Hak akses diatur lewat grup (RBAC): satu akun = satu grup, izin per modul ada di grup_privilege.
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BisaDicari, HasFactory, Notifiable, PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'users';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['name', 'email', 'password', 'grup_id', 'is_active'];

    // Kolom yang disembunyikan saat model diubah ke array / JSON
    protected $hidden = ['password', 'remember_token'];

    // Ubah tipe data kolom secara otomatis saat dibaca / disimpan
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Waktu verifikasi email dibaca sebagai objek tanggal
            'email_verified_at' => 'datetime',
            // Password otomatis di-hash saat disimpan
            'password' => 'hashed',
            // is_active dibaca sebagai true / false
            'is_active' => 'boolean',
        ];
    }

    // Relasi: grup hak akses akun ini
    public function grup(): BelongsTo
    {
        // Lewat users.grup_id
        return $this->belongsTo(Grup::class, 'grup_id');
    }

    // Relasi: data petugas milik akun ini (boleh tidak ada)
    public function petugas(): HasOne
    {
        // Satu akun punya satu petugas, dihubungkan lewat petugas.user_id
        return $this->hasOne(Petugas::class, 'user_id');
    }

    // Apakah akun ini boleh menjalankan fungsi tertentu di modul tertentu?
    // Pemakaian: auth()->user()->boleh('tiket', 'hapus'). Grup + privilege dimuat sekali per request
    public function boleh(string $modul, string $aksi = 'lihat'): bool
    {
        // Muat grup beserta privilege-nya sekali saja
        $this->loadMissing('grup.privilege');

        // Tanyakan ke grup (akun tanpa grup: ditolak)
        return (bool) $this->grup?->boleh($modul, $aksi);
    }

    // Apakah akun ini di grup sistem (Administrator)? Dipakai untuk pengaman supaya admin tidak terkunci
    public function isAdmin(): bool
    {
        // Muat grup sekali saja
        $this->loadMissing('grup');

        // Grup sistem = Administrator
        return (bool) $this->grup?->is_sistem;
    }

    // Nama grup untuk tampilan (header, PDF, daftar pengguna)
    public function getNamaGrupAttribute(): string
    {
        // Nama grup, atau tanda kosong
        return $this->grup?->nama ?? '—';
    }
}
