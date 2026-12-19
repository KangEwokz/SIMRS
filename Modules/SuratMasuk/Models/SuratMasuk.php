<?php

// Lokasi model modul Surat Masuk
namespace Modules\SuratMasuk\Models;

// Model akun pencatat
use App\Models\User;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi milik satu
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Arsip dokumen PDF Modul Surat Masuk (tabel surat_masuk, kelompok Pekerjaan).
// Menyimpan No Urut, Tanggal & Waktu Surat Masuk, Kode Surat/Dokumen, Nama Surat/Dokumen,
// Nama Penanggung Jawab, Nama Penerima, dan file PDF unggahan.
class SuratMasuk extends Model
{
    // Pakai soft delete agar arsip file PDF lama tidak hilang
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'surat_masuk';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        'no_urut',
        'waktu_masuk',
        'kode_surat',
        'nama_surat',
        'nama_penanggung_jawab',
        'nama_penerima',
        'file_pdf',
        'nama_file',
        'created_by',
    ];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        return [
            'no_urut' => 'integer',
            'waktu_masuk' => 'datetime',
        ];
    }

    // Nomor urut berikutnya sebagai nilai bawaan di form tambah
    public static function nomorUrutBerikutnya(): int
    {
        return ((int) static::withTrashed()->max('no_urut')) + 1;
    }

    // Relasi: akun pencatat
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
