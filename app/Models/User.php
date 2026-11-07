<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Enum role (admin / staf_it)
use App\Enums\Role;
// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus() (kolom is_active)
use App\Models\Concerns\PunyaStatusAktif;
// Factory untuk membuat data dummy pengguna
use Database\Factories\UserFactory;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Tipe relasi "punya satu"
use Illuminate\Database\Eloquent\Relations\HasOne;
// Class dasar model yang bisa dipakai untuk login
use Illuminate\Foundation\Auth\User as Authenticatable;
// Trait untuk mengirim notifikasi (mis. email reset password)
use Illuminate\Notifications\Notifiable;

// Model akun pengguna aplikasi (tabel users). Hanya tim IT yang punya akun.
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BisaDicari, HasFactory, Notifiable, PunyaStatusAktif;

    // Nama tabel di database
    protected $table = 'users';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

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
            // role dibaca sebagai enum Role, mis. Role::Admin (punya ->label())
            'role' => Role::class,
        ];
    }

    // Apakah pengguna ini admin? Pemakaian: auth()->user()->isAdmin()
    public function isAdmin(): bool
    {
        // Bandingkan role dengan Role::Admin
        return $this->role === Role::Admin;
    }

    // Relasi: data petugas milik akun ini (boleh tidak ada)
    public function petugas(): HasOne
    {
        // Satu akun punya satu petugas, dihubungkan lewat petugas.user_id
        return $this->hasOne(Petugas::class, 'user_id');
    }
}
