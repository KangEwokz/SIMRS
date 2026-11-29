<?php

// Lokasi model di dalam aplikasi
namespace Modules\ProgramKerja\Models;

// Petugas dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Petugas;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model kegiatan di dalam program kerja (tabel program_kegiatan)
class ProgramKegiatan extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'program_kegiatan';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['program_kerja_id', 'nama', 'pic_id', 'tgl_mulai', 'tgl_selesai', 'bobot', 'progres', 'status'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Tanggal mulai
            'tgl_mulai' => 'date',
            // Tanggal selesai
            'tgl_selesai' => 'date',
            // Bobot sebagai angka
            'bobot' => 'integer',
            // Progres sebagai angka
            'progres' => 'integer',
        ];
    }

    // Relasi: program induk
    public function programKerja(): BelongsTo
    {
        // Lewat program_kegiatan.program_kerja_id
        return $this->belongsTo(ProgramKerja::class, 'program_kerja_id');
    }

    // Relasi: petugas penanggung jawab (PIC)
    public function pic(): BelongsTo
    {
        // Lewat program_kegiatan.pic_id
        return $this->belongsTo(Petugas::class, 'pic_id');
    }

    // Relasi: riwayat update progres, terbaru di atas
    public function log(): HasMany
    {
        // Lewat kegiatan_progres_log.program_kegiatan_id
        return $this->hasMany(KegiatanProgresLog::class, 'program_kegiatan_id')->latest('tanggal')->latest('id');
    }

    // Label status, mis. "Belum mulai"
    public function getLabelStatusAttribute(): string
    {
        // Ubah status menjadi teks
        return match ($this->status) {
            // Belum mulai
            'belum_mulai' => 'Belum mulai',
            // Berjalan
            'berjalan' => 'Berjalan',
            // Berisiko
            'berisiko' => 'Berisiko',
            // Selesai
            default => 'Selesai',
        };
    }

    // Warna badge status
    public function getWarnaStatusAttribute(): string
    {
        // Ubah status menjadi warna
        return match ($this->status) {
            // Selesai: hijau
            'selesai' => 'selesai',
            // Berjalan: biru
            'berjalan' => 'dikerjakan',
            // Berisiko: merah
            'berisiko' => 'rusak',
            // Belum mulai: abu
            default => 'netral',
        };
    }
}
