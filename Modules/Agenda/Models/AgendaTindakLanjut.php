<?php

// Lokasi model di dalam aplikasi
namespace Modules\Agenda\Models;

// Petugas dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\Petugas;
// ProgramKegiatan dari modul ProgramKerja (ditambahkan saat pindah ke struktur Modules)
use Modules\ProgramKerja\Models\ProgramKegiatan;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model tindak lanjut hasil rapat (tabel agenda_tindak_lanjut). Bisa dihubungkan ke kegiatan program kerja.
class AgendaTindakLanjut extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'agenda_tindak_lanjut';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['agenda_id', 'uraian', 'pic_id', 'tenggat', 'status', 'program_kegiatan_id'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Tenggat sebagai objek tanggal
        return ['tenggat' => 'date'];
    }

    // Relasi: agenda asal
    public function agenda(): BelongsTo
    {
        // Lewat agenda_tindak_lanjut.agenda_id
        return $this->belongsTo(Agenda::class, 'agenda_id');
    }

    // Relasi: petugas penanggung jawab (boleh kosong)
    public function pic(): BelongsTo
    {
        // Lewat agenda_tindak_lanjut.pic_id
        return $this->belongsTo(Petugas::class, 'pic_id');
    }

    // Relasi: kegiatan program kerja terkait (boleh kosong)
    public function programKegiatan(): BelongsTo
    {
        // Lewat agenda_tindak_lanjut.program_kegiatan_id
        return $this->belongsTo(ProgramKegiatan::class, 'program_kegiatan_id');
    }

    // Warna badge status
    public function getWarnaStatusAttribute(): string
    {
        // Ubah status menjadi warna
        return match ($this->status) {
            // Selesai: hijau
            'selesai' => 'selesai',
            // Proses: biru
            'proses' => 'dikerjakan',
            // Belum: oranye
            default => 'antri',
        };
    }
}
