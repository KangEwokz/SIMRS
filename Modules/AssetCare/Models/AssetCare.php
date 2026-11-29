<?php

// Lokasi model di dalam aplikasi
namespace Modules\AssetCare\Models;

// Persetujuan dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Persetujuan;
// Petugas dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Petugas;
// TitikLokasi dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\TitikLokasi;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi polymorphic "punya banyak"
use Illuminate\Database\Eloquent\Relations\MorphMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Facade storage (alamat foto)
use Illuminate\Support\Facades\Storage;

// Model perawatan berkala aset per titik lokasi (tabel asset_care)
class AssetCare extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'asset_care';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['titik_lokasi_id', 'tanggal', 'petugas_id', 'pic_unit', 'periode', 'foto_sebelum', 'foto_sesudah', 'keterangan'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Tanggal sebagai objek tanggal
        return ['tanggal' => 'date'];
    }

    // Relasi: titik lokasi yang dirawat
    public function titikLokasi(): BelongsTo
    {
        // Lewat asset_care.titik_lokasi_id; ikut tampilkan titik yang sudah dihapus
        return $this->belongsTo(TitikLokasi::class, 'titik_lokasi_id')->withTrashed();
    }

    // Relasi: petugas yang merawat
    public function petugas(): BelongsTo
    {
        // Lewat asset_care.petugas_id
        return $this->belongsTo(Petugas::class, 'petugas_id');
    }

    // Relasi: persetujuan dari unit (tabel persetujuan, polymorphic)
    public function persetujuan(): MorphMany
    {
        // Lewat approvable_type = 'asset_care'
        return $this->morphMany(Persetujuan::class, 'approvable');
    }

    // Label periode, mis. "Mingguan"
    public function getLabelPeriodeAttribute(): string
    {
        // Huruf depan kapital
        return ucfirst($this->periode);
    }

    // Alamat web foto sebelum (null kalau kosong)
    public function getUrlSebelumAttribute(): ?string
    {
        // URL dari disk public
        return $this->foto_sebelum ? Storage::disk('public')->url($this->foto_sebelum) : null;
    }

    // Alamat web foto sesudah (null kalau kosong)
    public function getUrlSesudahAttribute(): ?string
    {
        // URL dari disk public
        return $this->foto_sesudah ? Storage::disk('public')->url($this->foto_sesudah) : null;
    }
}
