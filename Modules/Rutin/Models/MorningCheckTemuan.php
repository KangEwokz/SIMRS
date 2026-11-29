<?php

// Lokasi model di dalam aplikasi
namespace Modules\Rutin\Models;

// Unit dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Unit;
// Asset dari modul Asset (ditambahkan saat pindah ke struktur Modules)
use Modules\Asset\Models\Asset;
// TiketMaintenance dari modul Maintenance (ditambahkan saat pindah ke struktur Modules)
use Modules\Maintenance\Models\TiketMaintenance;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Facade storage (alamat foto)
use Illuminate\Support\Facades\Storage;

// Model temuan masalah saat checklist pekerjaan rutin (tabel morning_check_temuan). Bisa diteruskan jadi tiket.
class MorningCheckTemuan extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'morning_check_temuan';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['morning_check_id', 'unit_id', 'asset_id', 'foto', 'keterangan', 'tiket_id'];

    // Relasi: baris checklist asal temuan
    public function morningCheck(): BelongsTo
    {
        // Lewat morning_check_temuan.morning_check_id
        return $this->belongsTo(MorningCheck::class, 'morning_check_id');
    }

    // Relasi: unit tempat temuan
    public function unit(): BelongsTo
    {
        // Lewat morning_check_temuan.unit_id
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    // Relasi: aset bermasalah (boleh kosong)
    public function asset(): BelongsTo
    {
        // Lewat morning_check_temuan.asset_id
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    // Relasi: tiket hasil terusan (boleh kosong)
    public function tiket(): BelongsTo
    {
        // Lewat morning_check_temuan.tiket_id
        return $this->belongsTo(TiketMaintenance::class, 'tiket_id');
    }

    // Alamat web foto (null kalau tidak ada foto)
    public function getUrlFotoAttribute(): ?string
    {
        // URL dari disk public
        return $this->foto ? Storage::disk('public')->url($this->foto) : null;
    }
}
