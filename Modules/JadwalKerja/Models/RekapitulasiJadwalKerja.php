<?php

// Lokasi model modul Rekapitulasi Jadwal Kerja
namespace Modules\JadwalKerja\Models;

// Model Master Petugas
use App\Models\Petugas;
// Model akun pencatat
use App\Models\User;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi milik satu
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Koleksi
use Illuminate\Support\Collection;
// Enum jenis (Sakit, Cuti, Izin, Alpa)
use Modules\JadwalKerja\Enums\JenisJadwalKerja;

// Catatan Rekapitulasi Jadwal Kerja (tabel rekapitulasi_jadwal_kerja, kelompok Pekerjaan).
// Menyimpan No Urut, Nama SDM (Master Petugas aktif + Agung Cipta Jaya & Bayu Kuswara), Jenis (Sakit/Cuti/Izin/Alpa), dan Tanggal.
class RekapitulasiJadwalKerja extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // SDM dari Master Petugas yang selalu disertakan selain seluruh petugas aktif (dicocokkan tanpa beda huruf besar/kecil)
    public const NAMA_SDM_TAMBAHAN = [
        'Agung Cipta Jaya',
        'Bayu Kuswara',
    ];

    // Nama tabel di database
    protected $table = 'rekapitulasi_jadwal_kerja';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        'no_urut',
        'petugas_id',
        'jenis',
        'tanggal',
        'created_by',
    ];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        return [
            'no_urut' => 'integer',
            'jenis' => JenisJadwalKerja::class,
            'tanggal' => 'date',
        ];
    }

    // Daftar SDM dari Master Petugas: seluruh petugas aktif (kecuali BELUM-DIISI) + Agung Cipta Jaya & Bayu Kuswara (+ $sertakanId saat ubah data lama)
    public static function daftarSdm(?int $sertakanId = null): Collection
    {
        return Petugas::query()
            ->where('kode', '!=', Petugas::KODE_BELUM_DIISI)
            ->where(function ($q) use ($sertakanId) {
                $q->where('is_active', true);
                foreach (self::NAMA_SDM_TAMBAHAN as $nama) {
                    $q->orWhereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)]);
                }
                if ($sertakanId !== null) {
                    $q->orWhere('id', $sertakanId);
                }
            })
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'is_active']);
    }

    // Nomor urut berikutnya sebagai nilai bawaan di form tambah
    public static function nomorUrutBerikutnya(): int
    {
        return ((int) static::withTrashed()->max('no_urut')) + 1;
    }

    // Relasi: SDM dari Master Petugas
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'petugas_id');
    }

    // Relasi: akun pencatat
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
