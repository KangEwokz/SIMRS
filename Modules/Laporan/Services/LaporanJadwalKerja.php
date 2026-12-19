<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Model Master Petugas
use App\Models\Petugas;
// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap GROUP BY)
use Illuminate\Support\Facades\DB;
// Enum jenis jadwal kerja (Sakit, Cuti, Izin, Alpa)
use Modules\JadwalKerja\Enums\JenisJadwalKerja;
// Model Rekapitulasi Jadwal Kerja
use Modules\JadwalKerja\Models\RekapitulasiJadwalKerja;
// Periode laporan + jalan pintas awal/akhir
use Modules\Laporan\Services\Concerns\PunyaPeriode;

// Rekap Laporan Rekapitulasi Jadwal Kerja untuk rentang tanggal awal – akhir.
// Seluruh 4 jenis (Sakit, Cuti, Izin, Alpa) selalu ditampilkan walau nilainya 0,
// dan seluruh SDM aktif dari Master Petugas (termasuk Agung Cipta Jaya & Bayu Kuswara) selalu muncul pada rekap per SDM.
class LaporanJadwalKerja
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Cache hasil per instance agar halaman, PDF, Excel, dan Rekap IT tidak query ulang
    private ?array $simpanRingkasan = null;

    private ?Collection $simpanPerSdm = null;

    // Potongan SQL agregasi 4 jenis sekaligus (PostgreSQL FILTER)
    private const JUMLAH_JENIS = "COUNT(*) AS total, COUNT(*) FILTER (WHERE j.jenis = 'sakit') AS sakit, COUNT(*) FILTER (WHERE j.jenis = 'cuti') AS cuti, COUNT(*) FILTER (WHERE j.jenis = 'izin') AS izin, COUNT(*) FILTER (WHERE j.jenis = 'alpa') AS alpa";

    // Query dasar catatan jadwal kerja dalam periode ini (alias j)
    private function queryDasar()
    {
        return DB::table('rekapitulasi_jadwal_kerja AS j')
            ->whereNull('j.deleted_at')
            ->whereBetween('j.tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()]);
    }

    // Ringkasan total + 4 jenis (Sakit, Cuti, Izin, Alpa selalu ada walau 0)
    public function ringkasan(): array
    {
        return $this->simpanRingkasan ??= (function (): array {
            $r = $this->queryDasar()
                ->selectRaw(self::JUMLAH_JENIS.', COUNT(DISTINCT j.petugas_id) AS sdm_tercatat')
                ->first();

            return [
                'total' => (int) ($r->total ?? 0),
                'sakit' => (int) ($r->sakit ?? 0),
                'cuti' => (int) ($r->cuti ?? 0),
                'izin' => (int) ($r->izin ?? 0),
                'alpa' => (int) ($r->alpa ?? 0),
                'sdmTercatat' => (int) ($r->sdm_tercatat ?? 0),
            ];
        })();
    }

    // Rekap per jenis: SELALU menampilkan semua 4 jenis (Sakit, Cuti, Izin, Alpa) sesuai urutan tetap
    public function perJenis(): Collection
    {
        $r = $this->ringkasan();
        $total = $r['total'];

        return collect(JenisJadwalKerja::cases())->map(function (JenisJadwalKerja $jenis) use ($r, $total): object {
            $jumlah = $r[$jenis->value];

            return (object) [
                'kode' => $jenis->value,
                'nama' => $jenis->label(),
                'warna' => $jenis->warna(),
                'jumlah' => $jumlah,
                'persen' => $total > 0 ? (int) round($jumlah / $total * 100) : 0,
            ];
        });
    }

    // Rekap per SDM: seluruh Master Petugas aktif (+ Agung Cipta Jaya & Bayu Kuswara) + petugas lain yang punya catatan di periode ini.
    // Setiap baris selalu memiliki 4 kolom jenis (sakit, cuti, izin, alpa) dan total.
    public function perSdm(): Collection
    {
        return $this->simpanPerSdm ??= (function (): Collection {
            // 1 query GROUP BY petugas_id di database
            $hitung = $this->queryDasar()
                ->selectRaw('j.petugas_id, '.self::JUMLAH_JENIS)
                ->groupBy('j.petugas_id')
                ->get()
                ->keyBy('petugas_id');

            // Daftar SDM utama: petugas aktif + Agung Cipta Jaya & Bayu Kuswara
            $daftarSdm = RekapitulasiJadwalKerja::daftarSdm()->keyBy('id');

            // Sertakan pula petugas lama yang masih punya catatan pada rentang periode ini agar total tidak selisih
            $idTambahan = $hitung->keys()->diff($daftarSdm->keys());
            if ($idTambahan->isNotEmpty()) {
                $petugasTambahan = Petugas::withTrashed()
                    ->whereIn('id', $idTambahan)
                    ->get(['id', 'kode', 'nama', 'is_active'])
                    ->keyBy('id');
                $daftarSdm = $daftarSdm->union($petugasTambahan);
            }

            return $daftarSdm
                ->sortBy(fn ($p) => mb_strtolower((string) $p->nama))
                ->values()
                ->map(function ($p) use ($hitung): object {
                    $row = $hitung->get($p->id);

                    return (object) [
                        'petugas_id' => (int) $p->id,
                        'kode' => (string) $p->kode,
                        'nama' => (string) $p->nama,
                        'sakit' => (int) ($row->sakit ?? 0),
                        'cuti' => (int) ($row->cuti ?? 0),
                        'izin' => (int) ($row->izin ?? 0),
                        'alpa' => (int) ($row->alpa ?? 0),
                        'total' => (int) ($row->total ?? 0),
                    ];
                });
        })();
    }

    // Tren per hari / minggu / bulan (otomatis mengikuti panjang rentang Periode) berisi total + 4 jenis
    public function tren(): Collection
    {
        $kunci = $this->periode->sqlTren('j.tanggal');
        $data = $this->queryDasar()
            ->selectRaw("{$kunci} AS kunci, ".self::JUMLAH_JENIS)
            ->groupByRaw($kunci)
            ->get()
            ->keyBy('kunci');

        return $this->periode->isiTren($data, fn ($r) => [
            'jumlah' => (int) ($r->total ?? 0),
            'sakit' => (int) ($r->sakit ?? 0),
            'cuti' => (int) ($r->cuti ?? 0),
            'izin' => (int) ($r->izin ?? 0),
            'alpa' => (int) ($r->alpa ?? 0),
        ]);
    }

    // Query rincian catatan dalam periode ini (paginate di halaman, get() di Excel & lampiran PDF)
    public function queryDaftar()
    {
        return RekapitulasiJadwalKerja::query()
            ->whereBetween('tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()])
            ->with('petugas:id,kode,nama')
            ->orderBy('tanggal')
            ->orderBy('no_urut')
            ->orderBy('id');
    }
}
