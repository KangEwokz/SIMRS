<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap GROUP BY)
use Illuminate\Support\Facades\DB;
// Periode laporan + jalan pintas awal/akhir
use Modules\Laporan\Services\Concerns\PunyaPeriode;
// Enum kategori pengunjung ruang server
use Modules\ServerVisitor\Enums\KategoriVisitor;
// Model Server Visitor
use Modules\ServerVisitor\Models\ServerVisitor;

// Rekap Laporan Server Visitor untuk rentang tanggal awal – akhir (periode = kolom tanggal_in).
// Dipakai oleh Laporan Server Visitor (web, Excel, PDF, Print out) dan bagian Server Visitor di Laporan Rekap IT.
class LaporanServerVisitor
{
    use PunyaPeriode;

    // Cache hasil per instance agar halaman, PDF, Print out, Excel, dan Rekap IT tidak query ulang
    private ?array $simpanRingkasan = null;

    private ?Collection $simpanPerPendamping = null;

    // Potongan SQL agregasi kunjungan ruang server (PostgreSQL FILTER)
    private const JUMLAH = "COUNT(*) AS total, COUNT(*) FILTER (WHERE v.kategori = 'internal') AS internal, COUNT(*) FILTER (WHERE v.kategori = 'eksternal') AS eksternal, COUNT(*) FILTER (WHERE v.tanggal_out IS NOT NULL AND v.pukul_out IS NOT NULL) AS selesai";

    // Query dasar kunjungan dalam periode (alias v)
    private function queryDasar()
    {
        return DB::table('server_visitor AS v')
            ->whereNull('v.deleted_at')
            ->whereBetween('v.tanggal_in', [$this->awal->toDateString(), $this->akhir->toDateString()]);
    }

    // Ringkasan angka untuk kotak KPI
    public function ringkasan(): array
    {
        return $this->simpanRingkasan ??= (function (): array {
            $r = $this->queryDasar()
                ->selectRaw(self::JUMLAH.', COUNT(DISTINCT v.petugas_id) AS pendamping_tercatat')
                ->first();

            $total = (int) ($r->total ?? 0);
            $selesai = (int) ($r->selesai ?? 0);

            return [
                'total' => $total,
                'internal' => (int) ($r->internal ?? 0),
                'eksternal' => (int) ($r->eksternal ?? 0),
                'selesai' => $selesai,
                'diRuang' => max(0, $total - $selesai),
                'pendampingTercatat' => (int) ($r->pendamping_tercatat ?? 0),
            ];
        })();
    }

    // Rekap per kategori: SELALU menampilkan Internal & Eksternal (walau 0)
    public function perKategori(): Collection
    {
        $r = $this->ringkasan();
        $total = $r['total'];

        return collect(KategoriVisitor::cases())->map(function (KategoriVisitor $k) use ($r, $total): object {
            $jumlah = $r[$k->value];

            return (object) [
                'kode' => $k->value,
                'nama' => $k->label(),
                'warna' => $k->warna(),
                'jumlah' => $jumlah,
                'persen' => $total > 0 ? (int) round($jumlah / $total * 100) : 0,
            ];
        });
    }

    // Rekap per pendamping (Petugas IT): jumlah Internal, Eksternal, dan Total kunjungan yang didampingi
    public function perPendamping(): Collection
    {
        return $this->simpanPerPendamping ??= $this->queryDasar()
            ->join('petugas AS p', 'p.id', '=', 'v.petugas_id')
            ->selectRaw('p.id AS petugas_id, p.nama, '.self::JUMLAH)
            ->groupBy('p.id', 'p.nama')
            ->orderByDesc('total')
            ->orderBy('p.nama')
            ->get()
            ->map(fn ($r) => (object) [
                'petugas_id' => (int) $r->petugas_id,
                'nama' => (string) $r->nama,
                'internal' => (int) $r->internal,
                'eksternal' => (int) $r->eksternal,
                'selesai' => (int) $r->selesai,
                'total' => (int) $r->total,
            ]);
    }

    // Tren per hari / minggu / bulan (otomatis mengikuti panjang rentang Periode) berisi total, internal, eksternal
    public function tren(): Collection
    {
        $kunci = $this->periode->sqlTren('v.tanggal_in');
        $data = $this->queryDasar()
            ->selectRaw("{$kunci} AS kunci, ".self::JUMLAH)
            ->groupByRaw($kunci)
            ->get()
            ->keyBy('kunci');

        return $this->periode->isiTren($data, fn ($r) => [
            'jumlah' => (int) ($r->total ?? 0),
            'internal' => (int) ($r->internal ?? 0),
            'eksternal' => (int) ($r->eksternal ?? 0),
        ]);
    }

    // Query rincian kunjungan periode ini (paginate di halaman, get() di Excel, PDF, Print out, dan Rekap IT)
    public function queryDaftar()
    {
        return ServerVisitor::query()
            ->whereBetween('tanggal_in', [$this->awal->toDateString(), $this->akhir->toDateString()])
            ->with('pendamping:id,nama')
            ->orderBy('tanggal_in')
            ->orderBy('pukul_in')
            ->orderBy('id');
    }
}
