<?php

// Lokasi model di dalam aplikasi
namespace Modules\ProgramKerja\Models;

// Persetujuan dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Persetujuan;
// Petugas dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Petugas;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Tipe relasi polymorphic "punya banyak"
use Illuminate\Database\Eloquent\Relations\MorphMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model program kerja tahunan tim IT (tabel program_kerja).
// Progres program = rata-rata tertimbang progres kegiatan berdasarkan bobot (dihitung, tidak disimpan).
class ProgramKerja extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'program_kerja';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['tahun', 'nama', 'deskripsi', 'target', 'pic_id', 'tgl_mulai', 'tgl_selesai'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Tahun sebagai angka
            'tahun' => 'integer',
            // Tanggal mulai
            'tgl_mulai' => 'date',
            // Tanggal selesai
            'tgl_selesai' => 'date',
        ];
    }

    // Relasi: petugas penanggung jawab (PIC)
    public function pic(): BelongsTo
    {
        // Lewat program_kerja.pic_id
        return $this->belongsTo(Petugas::class, 'pic_id');
    }

    // Relasi: kegiatan-kegiatan program ini
    public function kegiatan(): HasMany
    {
        // Lewat program_kegiatan.program_kerja_id, urut tanggal mulai
        return $this->hasMany(ProgramKegiatan::class, 'program_kerja_id')->orderBy('tgl_mulai')->orderBy('id');
    }

    // Relasi: persetujuan (tabel persetujuan, polymorphic)
    public function persetujuan(): MorphMany
    {
        // Lewat approvable_type = 'program_kerja'
        return $this->morphMany(Persetujuan::class, 'approvable');
    }

    // Progres program dalam persen: rata-rata tertimbang progres kegiatan (bobot × progres / total bobot)
    public function getProgresAttribute(): int
    {
        // Kegiatan (pakai yang sudah di-load kalau ada)
        $kegiatan = $this->relationLoaded('kegiatan') ? $this->kegiatan : $this->kegiatan()->get(['bobot', 'progres']);
        // Total bobot
        $totalBobot = $kegiatan->sum('bobot');

        // Tanpa kegiatan / bobot 0: progres 0
        return $totalBobot > 0 ? (int) round($kegiatan->sum(fn ($k) => $k->bobot * $k->progres) / $totalBobot) : 0;
    }
}
