<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Helper tanggal
use Illuminate\Support\Carbon;

// Model master Hari Libur (tabel hari_libur, R10 6 Des 2026): tanggal merah nasional / cuti bersama.
// Dipakai KepatuhanRutin: jadwal morning check kosong di hari libur & hari Minggu tidak dihitung terlewat.
class HariLibur extends Model
{
    // Scope aktif + soft delete
    use PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'hari_libur';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['tanggal', 'keterangan', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Tanggal jadi Carbon, is_active true / false
        return ['tanggal' => 'date', 'is_active' => 'boolean'];
    }

    // Peta hari libur dalam rentang: [Y-m-d => keterangan]. Hari Minggu diisi otomatis "Minggu", libur aktif dari tabel (1 query)
    public static function peta(Carbon $awal, Carbon $akhir): array
    {
        // Hasil
        $peta = [];
        // Setiap hari dalam rentang
        for ($t = $awal->copy()->startOfDay(); $t->lte($akhir); $t->addDay()) {
            // Hari Minggu: IT libur
            if ($t->isSunday()) {
                // Tandai
                $peta[$t->toDateString()] = 'Minggu';
            }
        }
        // Libur nasional / cuti bersama yang aktif (menimpa "Minggu" kalau jatuh di hari Minggu)
        $libur = static::query()->toBase()
            // Hanya yang aktif dan tidak terhapus
            ->where('is_active', true)->whereNull('deleted_at')
            // Dalam rentang
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            // Tanggal + nama
            ->pluck('keterangan', 'tanggal');
        // Gabungkan
        foreach ($libur as $tanggal => $keterangan) {
            // Kunci Y-m-d
            $peta[substr((string) $tanggal, 0, 10)] = $keterangan;
        }

        // Kembalikan peta
        return $peta;
    }
}
