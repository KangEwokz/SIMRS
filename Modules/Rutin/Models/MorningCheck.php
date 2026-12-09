<?php

// Lokasi model di dalam aplikasi
namespace Modules\Rutin\Models;

// ChecklistItem dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\ChecklistItem;
// Petugas dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Petugas;
// Master jadwal morning check (langkah 13.6)
use App\Models\JadwalMorningCheck;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model hasil checklist pekerjaan rutin per tanggal + jadwal + item (tabel morning_check).
// Status: 'selesai' (dicentang), 'belum' (dibatalkan / belum dicek), 'tidak_tercatat' (data lama).
// Baris tidak dihapus saat dibatalkan (cukup status 'belum'), supaya temuan yang menempel tetap aman.
class MorningCheck extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'morning_check';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['tanggal', 'jam', 'jadwal_morning_check_id', 'petugas_id', 'checklist_item_id', 'status'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Tanggal sebagai objek tanggal
            'tanggal' => 'date',
        ];
    }

    // Relasi: jadwal checklist (Pagi / Siang / ...); ikut tampilkan jadwal yang sudah dihapus
    public function jadwal(): BelongsTo
    {
        // Lewat morning_check.jadwal_morning_check_id
        return $this->belongsTo(JadwalMorningCheck::class, 'jadwal_morning_check_id')->withTrashed();
    }

    // Relasi: petugas yang mencentang
    public function petugas(): BelongsTo
    {
        // Lewat morning_check.petugas_id
        return $this->belongsTo(Petugas::class, 'petugas_id');
    }

    // Relasi: item checklist
    public function item(): BelongsTo
    {
        // Lewat morning_check.checklist_item_id; ikut tampilkan item yang sudah dihapus
        return $this->belongsTo(ChecklistItem::class, 'checklist_item_id')->withTrashed();
    }

    // Relasi: temuan yang dicatat pada baris checklist ini
    public function temuan(): HasMany
    {
        // Lewat morning_check_temuan.morning_check_id
        return $this->hasMany(MorningCheckTemuan::class, 'morning_check_id');
    }
}
