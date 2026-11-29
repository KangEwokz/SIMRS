<?php

// Lokasi model di dalam aplikasi
namespace Modules\Asset\Models;

// Petugas dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Petugas;
// TitikLokasi dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\TitikLokasi;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model riwayat perpindahan aset antar titik lokasi (tabel asset_mutasi)
class AssetMutasi extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'asset_mutasi';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['asset_id', 'dari_titik_id', 'ke_titik_id', 'tanggal', 'petugas_id', 'alasan'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Tanggal sebagai objek tanggal
        return ['tanggal' => 'date'];
    }

    // Relasi: aset yang dipindahkan
    public function asset(): BelongsTo
    {
        // Lewat asset_mutasi.asset_id
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    // Relasi: titik asal (boleh kosong)
    public function dariTitik(): BelongsTo
    {
        // Lewat asset_mutasi.dari_titik_id; ikut tampilkan titik yang sudah dihapus
        return $this->belongsTo(TitikLokasi::class, 'dari_titik_id')->withTrashed();
    }

    // Relasi: titik tujuan (boleh kosong)
    public function keTitik(): BelongsTo
    {
        // Lewat asset_mutasi.ke_titik_id; ikut tampilkan titik yang sudah dihapus
        return $this->belongsTo(TitikLokasi::class, 'ke_titik_id')->withTrashed();
    }

    // Relasi: petugas yang memindahkan
    public function petugas(): BelongsTo
    {
        // Lewat asset_mutasi.petugas_id
        return $this->belongsTo(Petugas::class, 'petugas_id');
    }
}
