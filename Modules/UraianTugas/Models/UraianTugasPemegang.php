<?php

// Lokasi model pemegang Uraian Tugas / JOBDESK
namespace Modules\UraianTugas\Models;

// Model Master Petugas (Staff IT)
use App\Models\Petugas;
// Model akun pengunggah scan
use App\Models\User;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi milik satu
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Pemegang Jabatan / SDM yang memiliki satu dokumen Uraian Tugas / JOBDESK (tabel uraian_tugas_pemegang).
// Satu dokumen Jobdesk dapat dimiliki banyak SDM (Staff IT dari Master Petugas, Kepala Unit / Pejabat dari Setting Parameter, atau ketik manual).
class UraianTugasPemegang extends Model
{
    // Nama tabel di database
    protected $table = 'uraian_tugas_pemegang';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        'uraian_tugas_id',
        'petugas_id',
        'kode',
        'nama',
        'jabatan',
        'urutan',
        'file_scan',
        'scan_oleh',
        'scan_at',
    ];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'scan_at' => 'datetime',
        ];
    }

    // Ekstrak ID Petugas dari nilai kode pilihan "petugas:<id>", null jika bukan dari Master Petugas
    public static function uraiPetugasId(?string $kode): ?int
    {
        if ($kode !== null && preg_match('/^petugas:(\d+)$/', trim($kode), $cocok) === 1) {
            return (int) $cocok[1];
        }

        return null;
    }

    // Label singkat sumber data SDM untuk tampilan badge
    public function sumberLabel(): string
    {
        if ($this->petugas_id !== null || str_starts_with((string) $this->kode, 'petugas:')) {
            return 'Staff IT';
        }

        if ($this->kode !== null && trim($this->kode) !== '') {
            return 'Pejabat / Parameter';
        }

        return 'Manual';
    }

    // Warna badge sumber data SDM (sesuai daftar warna komponen x-badge)
    public function warnaSumber(): string
    {
        return match ($this->sumberLabel()) {
            'Staff IT' => 'aksen',
            'Pejabat / Parameter' => 'antri',
            default => 'netral',
        };
    }

    // Kunci pengelompokan stabil untuk rekap tab "Per SDM"
    public function kunciPengelompokan(): string
    {
        if ($this->petugas_id !== null) {
            return 'petugas:'.$this->petugas_id;
        }

        $kode = trim((string) $this->kode);
        if ($kode !== '') {
            return 'kode:'.mb_strtolower($kode);
        }

        return 'nama:'.mb_strtolower(trim($this->nama));
    }

    // Apakah SDM ini sudah memiliki file scan TTD & cap basah
    public function punyaScan(): bool
    {
        return $this->file_scan !== null && trim($this->file_scan) !== '';
    }

    // Relasi: dokumen Uraian Tugas / Jobdesk induk
    public function uraianTugas(): BelongsTo
    {
        return $this->belongsTo(UraianTugas::class, 'uraian_tugas_id');
    }

    // Relasi: Master Petugas (Staff IT), nullable
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'petugas_id');
    }

    // Relasi: akun pengunggah scan TTD & cap basah, nullable
    public function pengunggahScan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scan_oleh');
    }
}
