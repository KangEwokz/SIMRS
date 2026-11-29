<?php

// Lokasi model di dalam aplikasi
namespace Modules\ProgramKerja\Models;

// User dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Models\User;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Facade storage (alamat bukti)
use Illuminate\Support\Facades\Storage;

// Model riwayat update progres kegiatan program kerja (tabel kegiatan_progres_log)
class KegiatanProgresLog extends Model
{
    // Nama tabel di database
    protected $table = 'kegiatan_progres_log';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['program_kegiatan_id', 'tanggal', 'progres', 'catatan', 'bukti', 'created_by'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Tanggal sebagai objek tanggal
            'tanggal' => 'date',
            // Progres sebagai angka
            'progres' => 'integer',
        ];
    }

    // Relasi: kegiatan yang diupdate
    public function kegiatan(): BelongsTo
    {
        // Lewat kegiatan_progres_log.program_kegiatan_id
        return $this->belongsTo(ProgramKegiatan::class, 'program_kegiatan_id');
    }

    // Relasi: akun yang mengupdate
    public function pembuat(): BelongsTo
    {
        // Lewat kegiatan_progres_log.created_by
        return $this->belongsTo(User::class, 'created_by');
    }

    // Alamat web file bukti (null kalau tidak ada)
    public function getUrlBuktiAttribute(): ?string
    {
        // URL dari disk public
        return $this->bukti ? Storage::disk('public')->url($this->bukti) : null;
    }
}
