<?php

// Lokasi model modul SPO & Formulir
namespace Modules\Spo\Models;

// Model pengguna (pembuat)
use App\Models\User;
// Parameter sistem (kode instansi)
use App\Support\Parameter;
// Model dasar Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi milik
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi banyak-ke-banyak
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
// Tipe relasi satu-ke-banyak
use Illuminate\Database\Eloquent\Relations\HasMany;
// Hapus lunak
use Illuminate\Database\Eloquent\SoftDeletes;

// Master Formulir (langkah 13.11): formulir KOSONG milik IT yang diunduh saat user membutuhkan.
// Kode tetap FORM-<n>; identitas tampil "…/FORM-1/SIMRS/RSBH-II/…/20…". Arsip yang sudah diisi ada di model Formulir.
class MasterFormulir extends Model
{
    // Hapus lunak
    use SoftDeletes;

    // Nama tabel (tidak dijamakkan)
    protected $table = 'master_formulir';

    // Kolom yang boleh diisi massal (kode diatur lewat aturKode)
    protected $fillable = ['nama', 'file', 'nama_file', 'keterangan', 'is_active', 'created_by'];

    // Konversi tipe kolom
    protected function casts(): array
    {
        // Aktif = boolean, angka kode = integer
        return ['is_active' => 'boolean', 'kode_urut' => 'integer'];
    }

    // Isi angka kode + kode tampil (FORM-<n>)
    public function aturKode(int $angka): void
    {
        // Angka
        $this->kode_urut = $angka;
        // Kode tampil
        $this->kode = 'FORM-'.$angka;
    }

    // Angka kode berikutnya yang disarankan (terbesar + 1, termasuk yang sudah dihapus supaya kode tidak dipakai ulang)
    public static function angkaBerikut(): int
    {
        // Terbesar + 1
        return (int) static::withTrashed()->max('kode_urut') + 1;
    }

    // Identitas formulir kosong, mis. "…/FORM-1/SIMRS/RSBH-II/…/20…"
    public function identitas(): string
    {
        // Titik-titik untuk nomor urut, bulan, dan tahun yang diisi saat formulir dipakai
        return '…/'.$this->kode.'/'.Parameter::ambil('surat_kode_instansi', 'SIMRS/RSBH-II').'/…/20…';
    }

    // "nomor" untuk tampilan lama (Form Terkait SPO & riwayat revisi): nilai tersimpan di salinan lama, atau kode
    public function getNomorAttribute($nilai): string
    {
        // Salinan riwayat revisi lama menyimpan "nomor"; data baru memakai kode
        return $nilai ?? (string) $this->kode;
    }

    // Label "Nama (FORM-1)" untuk Excel & daftar
    public function labelLengkap(): string
    {
        // Nama + kode
        return "{$this->nama} ({$this->nomor})";
    }

    // Nama berkas saat diunduh: "FORM-1 NAMA FORMULIR.docx"
    public function namaUnduhan(): string
    {
        // Ekstensi dari berkas asli
        $ext = pathinfo((string) ($this->nama_file ?: $this->file), PATHINFO_EXTENSION);
        // Karakter yang tidak boleh di nama file Windows dibuang
        $nama = trim(preg_replace('/[\\\\\/:*?"<>|]+/', ' ', $this->kode.' '.$this->nama));

        // Gabung
        return $ext !== '' ? "{$nama}.{$ext}" : $nama;
    }

    // Relasi: arsip formulir yang berasal dari formulir ini
    public function arsip(): HasMany
    {
        // Lewat master_formulir_id
        return $this->hasMany(Formulir::class, 'master_formulir_id');
    }

    // Relasi: SPO yang mencantumkan formulir ini sebagai Form Terkait
    public function spo(): BelongsToMany
    {
        // Lewat tabel spo_formulir
        return $this->belongsToMany(Spo::class, 'spo_formulir', 'master_formulir_id', 'spo_id')->withTimestamps();
    }

    // Relasi: pembuat
    public function pembuat(): BelongsTo
    {
        // Kolom created_by
        return $this->belongsTo(User::class, 'created_by');
    }

    // Hanya yang aktif
    public function scopeAktif($query)
    {
        // is_active = true
        return $query->where('is_active', true);
    }
}
