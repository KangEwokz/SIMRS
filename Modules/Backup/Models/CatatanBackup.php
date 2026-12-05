<?php

// Lokasi model di dalam aplikasi
namespace Modules\Backup\Models;

// Enum hasil test restore
use App\Enums\HasilRestore;
// Model master jenis backup (inti)
use App\Models\JenisBackup;
// Model petugas (inti)
use App\Models\Petugas;
// Model akun (inti)
use App\Models\User;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model catatan backup (tabel catatan_backup, langkah 10.1): nama file, jenis (revisi 5 Des 2026), tanggal, waktu, kapasitas, hasil test restore, petugas.
class CatatanBackup extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'catatan_backup';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nama_file', 'jenis_backup_id', 'tanggal', 'jam', 'ukuran_mb', 'hasil_restore', 'petugas_id', 'created_by'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Tanggal backup
            'tanggal' => 'date',
            // Kapasitas MB, 2 angka di belakang koma
            'ukuran_mb' => 'decimal:2',
            // Hasil test restore sebagai enum
            'hasil_restore' => HasilRestore::class,
        ];
    }

    // Jenis backup (Database, Aplikasi, ...)
    public function jenis(): BelongsTo
    {
        // catatan_backup.jenis_backup_id → jenis_backup.id
        return $this->belongsTo(JenisBackup::class, 'jenis_backup_id');
    }

    // Petugas yang melakukan backup
    public function petugas(): BelongsTo
    {
        // catatan_backup.petugas_id → petugas.id
        return $this->belongsTo(Petugas::class, 'petugas_id');
    }

    // Akun yang mencatat
    public function pembuat(): BelongsTo
    {
        // catatan_backup.created_by → users.id
        return $this->belongsTo(User::class, 'created_by');
    }

    // Waktu backup tanpa detik, mis. "23:30"
    public function getJamTampilAttribute(): string
    {
        // Kolom time berisi "HH:MM:SS" → ambil 5 karakter pertama
        return substr((string) $this->jam, 0, 5);
    }

    // Kapasitas mudah dibaca: di bawah 1 GB dalam MB, selebihnya GB (mis. "850,25 MB", "1,50 GB")
    public function getUkuranTampilAttribute(): string
    {
        // Nilai MB sebagai angka
        $mb = (float) $this->ukuran_mb;

        // 1 GB = 1024 MB
        return $mb >= 1024
            // Tampilkan dalam GB
            ? number_format($mb / 1024, 2, ',', '.').' GB'
            // Tampilkan dalam MB
            : number_format($mb, 2, ',', '.').' MB';
    }
}
