<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Enum status aset
use App\Enums\StatusAsset;
// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Factory data dummy aset
use Database\Factories\AssetFactory;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model aset IT (tabel assets): PC, monitor, printer, dll.
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use BisaDicari, HasFactory, SoftDeletes;

    // Nama tabel di database
    protected $table = 'assets';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        'kode_asset', 'merk', 'kategori', 'jenis', 'spesifikasi',
        'tgl_beli', 'tgl_distribusi', 'tgl_rusak', 'status',
        'unit_id', 'titik_lokasi_id', 'peran', 'keterangan',
    ];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Tanggal beli sebagai objek tanggal
            'tgl_beli' => 'date',
            // Tanggal distribusi sebagai objek tanggal
            'tgl_distribusi' => 'date',
            // Tanggal rusak sebagai objek tanggal
            'tgl_rusak' => 'date',
            // Status sebagai enum StatusAsset
            'status' => StatusAsset::class,
        ];
    }

    // Relasi: unit pemilik aset
    public function unit(): BelongsTo
    {
        // Lewat assets.unit_id
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    // Relasi: titik lokasi aset (boleh kosong)
    public function titikLokasi(): BelongsTo
    {
        // Lewat assets.titik_lokasi_id
        return $this->belongsTo(TitikLokasi::class, 'titik_lokasi_id');
    }

    // Relasi: tiket-tiket perbaikan aset ini
    public function tiket(): HasMany
    {
        // Lewat tiket_maintenance.asset_id
        return $this->hasMany(TiketMaintenance::class, 'asset_id');
    }

    // Relasi: riwayat perpindahan aset ini
    public function mutasi(): HasMany
    {
        // Lewat asset_mutasi.asset_id
        return $this->hasMany(AssetMutasi::class, 'asset_id');
    }

    // Teks singkat untuk pilihan di form, mis. "AST20230012 · CPU HP"
    public function getLabelAttribute(): string
    {
        // Gabungkan kode, jenis, dan merk
        return "{$this->kode_asset} · {$this->jenis} {$this->merk}";
    }
}
