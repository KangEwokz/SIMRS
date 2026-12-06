<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Factory untuk membuat data dummy petugas
use Database\Factories\PetugasFactory;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master petugas IT (tabel petugas). Termasuk baris khusus "Belum diisi" (nonaktif) untuk data lama.
class Petugas extends Model
{
    /** @use HasFactory<PetugasFactory> */
    use BisaDicari, HasFactory, PunyaStatusAktif, SoftDeletes;

    // Kode baris khusus "Belum diisi" (dipakai data lama tanpa petugas, tidak boleh diubah)
    public const KODE_BELUM_DIISI = 'BELUM-DIISI';

    // Nama tabel di database (bukan "petugases")
    protected $table = 'petugas';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['user_id', 'kode', 'nama', 'nik', 'no_hp', 'email', 'tgl_masuk', 'wajib_rutin', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Tanggal masuk dibaca sebagai objek tanggal
            'tgl_masuk' => 'date',
            // is_active dibaca sebagai true / false
            'is_active' => 'boolean',
            // Wajib pekerjaan rutin dibaca sebagai true / false
            'wajib_rutin' => 'boolean',
        ];
    }

    // Relasi: akun login milik petugas ini (boleh tidak ada)
    public function user(): BelongsTo
    {
        // Petugas milik satu akun, lewat petugas.user_id
        return $this->belongsTo(User::class, 'user_id');
    }

    // Apakah ini baris khusus "Belum diisi"?
    public function isBelumDiisi(): bool
    {
        // Bandingkan kode dengan kode khusus
        return $this->kode === self::KODE_BELUM_DIISI;
    }
}
