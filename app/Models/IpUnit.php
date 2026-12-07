<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Query builder (scope)
use Illuminate\Database\Eloquent\Builder;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master IP per Unit (tabel ip_unit, langkah 10.2): perangkat (IP + MAC + nama perangkat) → unit.
// Sejak 7 Des 2026 form hanya mengisi satu IP per baris (ip_akhir otomatis = ip_awal); kolom ip_awal & ip_akhir bertipe
// inet PostgreSQL, jadi pencocokan IP dilakukan di database (data lama berupa rentang tetap terbaca).
class IpUnit extends Model
{
    // Scope aktif + soft delete
    use PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'ip_unit';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['unit_id', 'nama_perangkat', 'ip_awal', 'ip_akhir', 'mac_address', 'keterangan', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // is_active dibaca sebagai true / false
        return ['is_active' => 'boolean'];
    }

    // Relasi: unit pemilik rentang
    public function unit(): BelongsTo
    {
        // ip_unit.unit_id → units.id
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    // Scope: rentang yang memuat IP tertentu, mis. IpUnit::memuat('10.10.10.25')
    public function scopeMemuat(Builder $query, string $ip): void
    {
        // ip_awal ≤ ip ≤ ip_akhir (dibandingkan sebagai inet)
        $query->whereRaw('CAST(? AS inet) BETWEEN ip_awal AND ip_akhir', [$ip]);
    }

    // Scope: rentang yang bertumpuk dengan rentang lain (awal..akhir)
    public function scopeBertumpuk(Builder $query, string $awal, string $akhir): void
    {
        // Dua rentang bertumpuk kalau awal ini ≤ akhir lain dan akhir ini ≥ awal lain
        $query->whereRaw('ip_awal <= CAST(? AS inet) AND ip_akhir >= CAST(? AS inet)', [$akhir, $awal]);
    }

    // Jumlah alamat dalam rentang, mis. 10.10.10.1–10.10.10.50 = 50
    public function getJumlahAlamatAttribute(): int
    {
        // Selisih nilai angka IPv4 + 1
        return (int) (ip2long($this->ip_akhir) - ip2long($this->ip_awal)) + 1;
    }

    // Teks rentang: satu IP ditulis sekali, rentang ditulis "awal – akhir"
    public function getRentangAttribute(): string
    {
        // Sama = satu IP
        return $this->ip_awal === $this->ip_akhir ? $this->ip_awal : $this->ip_awal.' – '.$this->ip_akhir;
    }
}
