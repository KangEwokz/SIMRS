<?php

// Lokasi model modul Pedoman
namespace Modules\Pedoman\Models;

// Model akun pencatat
use App\Models\User;
// Query builder untuk scope status
use Illuminate\Database\Eloquent\Builder;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi milik satu
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Arsip dokumen PDF Modul Pedoman (tabel pedoman, kelompok Pekerjaan).
// Menyimpan No Urut, Kode Pedoman (free text), Nama Pedoman, Tanggal Terbit, Tanggal Exp, dan berkas PDF.
class Pedoman extends Model
{
    // Pakai soft delete agar berkas arsip lama tidak hilang dari penyimpanan
    use SoftDeletes;

    // Ambang peringatan "Segera Exp" (hari)
    public const HARI_PERINGATAN = 30;

    // Nama tabel di database
    protected $table = 'pedoman';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        'no_urut',
        'kode_pedoman',
        'nama_pedoman',
        'tanggal_terbit',
        'tanggal_exp',
        'file_pdf',
        'nama_file',
        'created_by',
    ];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        return [
            'no_urut' => 'integer',
            'tanggal_terbit' => 'date',
            'tanggal_exp' => 'date',
        ];
    }

    // Nomor urut berikutnya sebagai nilai bawaan di form tambah
    public static function nomorUrutBerikutnya(): int
    {
        return ((int) static::withTrashed()->max('no_urut')) + 1;
    }

    // Sisa hari hingga tanggal_exp (null jika tanpa tanggal exp; negatif jika sudah lewat)
    public function sisaHari(): ?int
    {
        if (! $this->tanggal_exp) {
            return null;
        }

        return (int) today()->diffInDays($this->tanggal_exp, false);
    }

    // Status masa berlaku: 'tanpa_batas', 'berlaku', 'segera_habis', atau 'kedaluwarsa'
    public function statusBerlaku(): string
    {
        $sisa = $this->sisaHari();
        if ($sisa === null) {
            return 'tanpa_batas';
        }

        return match (true) {
            $sisa < 0 => 'kedaluwarsa',
            $sisa <= self::HARI_PERINGATAN => 'segera_habis',
            default => 'berlaku',
        };
    }

    // Label singkat badge status
    public function labelStatus(): string
    {
        return match ($this->statusBerlaku()) {
            'kedaluwarsa' => 'Expired',
            'segera_habis' => 'Segera Exp',
            default => 'Berlaku',
        };
    }

    // Warna badge status (komponen <x-badge>)
    public function warnaStatus(): string
    {
        return match ($this->statusBerlaku()) {
            'kedaluwarsa' => 'rusak',
            'segera_habis' => 'antri',
            default => 'selesai',
        };
    }

    // Keterangan ringkas sisa hari untuk baris tabel
    public function keteranganMasaBerlaku(): string
    {
        $sisa = $this->sisaHari();
        if ($sisa === null) {
            return 'Tanpa batas waktu';
        }
        if ($sisa < 0) {
            return 'Lewat '.abs($sisa).' hari';
        }
        if ($sisa === 0) {
            return 'Berakhir hari ini';
        }

        return 'Sisa '.$sisa.' hari';
    }

    // Scope: filter status masa berlaku langsung di database (PostgreSQL date subtraction)
    public function scopeStatus(Builder $query, ?string $status): void
    {
        $hariIni = today()->toDateString();

        match ($status) {
            'kedaluwarsa' => $query->whereNotNull('tanggal_exp')->whereDate('tanggal_exp', '<', $hariIni),
            'segera_habis' => $query->whereNotNull('tanggal_exp')
                ->whereRaw('(tanggal_exp - CAST(? AS date)) BETWEEN 0 AND ?', [$hariIni, self::HARI_PERINGATAN]),
            'berlaku' => $query->where(function (Builder $q) use ($hariIni) {
                $q->whereNull('tanggal_exp')
                    ->orWhereRaw('(tanggal_exp - CAST(? AS date)) > ?', [$hariIni, self::HARI_PERINGATAN]);
            }),
            default => null,
        };
    }

    // Relasi: akun pencatat
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
