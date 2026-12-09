<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model grup hak akses (tabel grup). Privilege dipasang per grup, akun cukup memilih satu grup.
// Grup sistem (Administrator) selalu punya akses penuh dan tidak bisa diubah / dinonaktifkan.
class Grup extends Model
{
    use BisaDicari, PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database (bukan "grups")
    protected $table = 'grup';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nama', 'keterangan', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Grup sistem dibaca sebagai true / false
            'is_sistem' => 'boolean',
            // Status aktif dibaca sebagai true / false
            'is_active' => 'boolean',
            // Login satu perangkat (diatur di Privilege) dibaca sebagai true / false
            'satu_perangkat' => 'boolean',
        ];
    }

    // Relasi: privilege grup ini (satu baris per modul)
    public function privilege(): HasMany
    {
        // Lewat grup_privilege.grup_id
        return $this->hasMany(GrupPrivilege::class, 'grup_id');
    }

    // Relasi: akun yang memakai grup ini
    public function pengguna(): HasMany
    {
        // Lewat users.grup_id
        return $this->hasMany(User::class, 'grup_id');
    }

    // Jumlah akun aktif di grup sistem (Administrator). Dipakai supaya Administrator terakhir tidak bisa dicabut
    public static function jumlahAdminAktif(): int
    {
        // Hitung akun aktif yang grupnya grup sistem
        return User::where('is_active', true)->whereIn('grup_id', static::query()->where('is_sistem', true)->select('id'))->count();
    }

    // Grup bawaan untuk akun baru: grup aktif non-sistem pertama (mis. Staf IT)
    public static function bawaan(): ?self
    {
        // Urut id supaya hasil selalu sama
        return static::aktif()->where('is_sistem', false)->orderBy('id')->first();
    }

    // Simpanan peta izin supaya dihitung sekali per objek
    private ?array $peta = null;

    // Peta izin grup ini: ['tiket' => ['lihat' => true, 'hapus' => false, ...], ...]
    // Dihitung sekali per objek (tidak query berulang dalam satu request)
    public function petaIzin(): array
    {
        // Pakai relasi yang sudah dimuat (atau muat sekali), lalu simpan hasilnya
        return $this->peta ??= $this->privilege->mapWithKeys(fn (GrupPrivilege $p) => [$p->modul => $p->only(array_keys(config('akses.aksi')))])->all();
    }

    // Apakah grup ini boleh menjalankan fungsi tertentu di modul tertentu?
    public function boleh(string $modul, string $aksi = 'lihat'): bool
    {
        // Grup sistem: selalu boleh
        if ($this->is_sistem) {
            // Akses penuh
            return true;
        }

        // Grup nonaktif: tidak punya akses apa pun
        if (! $this->is_active) {
            // Ditolak
            return false;
        }

        // Fungsi yang tidak ada di modul itu (config/akses.php) selalu ditolak
        if (! in_array($aksi, config("akses.modul.{$modul}.aksi", []), true)) {
            // Ditolak
            return false;
        }

        // Cari di peta izin
        return (bool) ($this->petaIzin()[$modul][$aksi] ?? false);
    }
}
