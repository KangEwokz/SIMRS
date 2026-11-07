<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Factory untuk membuat data dummy petugas
use Database\Factories\PetugasFactory;
// Query builder, dipakai di scope
use Illuminate\Database\Eloquent\Builder;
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
    use HasFactory, SoftDeletes;

    // Nama tabel di database (bukan "petugases")
    protected $table = 'petugas';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['user_id', 'kode', 'nama', 'nik', 'no_hp', 'email', 'tgl_masuk', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Tanggal masuk dibaca sebagai objek tanggal
            'tgl_masuk' => 'date',
            // is_active dibaca sebagai true / false
            'is_active' => 'boolean',
        ];
    }

    // Relasi: akun login milik petugas ini (boleh tidak ada)
    public function user(): BelongsTo
    {
        // Petugas milik satu akun, lewat petugas.user_id
        return $this->belongsTo(User::class, 'user_id');
    }

    // Scope: hanya petugas aktif (petugas "Belum diisi" otomatis tersaring karena nonaktif)
    public function scopeAktif(Builder $query): void
    {
        // Saring yang is_active = true
        $query->where('is_active', true);
    }
}
