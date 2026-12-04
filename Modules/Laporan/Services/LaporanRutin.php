<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Enum shift
use App\Enums\Shift;
// Helper tanggal
use Illuminate\Support\Carbon;
// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;
// Model temuan pekerjaan rutin
use Modules\Rutin\Models\MorningCheckTemuan;
// Penghitung kepatuhan per tanggal × shift
use Modules\Rutin\Services\KepatuhanRutin;

// Rekap Laporan Pekerjaan Rutin satu bulan (langkah 10.4). Semua rekap memakai rentang tanggal yang sama
// dan dihitung dengan GROUP BY di database. Hanya status "selesai" yang dihitung sebagai item tercentang.
class LaporanRutin
{
    // Tanggal awal bulan
    public readonly Carbon $awal;

    // Tanggal akhir bulan
    public readonly Carbon $akhir;

    // Hasil KepatuhanRutin (disimpan supaya tidak dihitung dua kali)
    private ?array $kepatuhan = null;

    // Siapkan rentang satu bulan
    public function __construct(public readonly int $tahun, public readonly int $bulan)
    {
        // Awal bulan jam 00.00
        $this->awal = Carbon::create($tahun, $bulan, 1)->startOfDay();
        // Akhir bulan jam 00.00 (KepatuhanRutin bekerja per hari)
        $this->akhir = $this->awal->copy()->endOfMonth()->startOfDay();
    }

    // Nama periode, mis. "November 2026"
    public function namaPeriode(): string
    {
        // Nama bulan + tahun bahasa Indonesia
        return $this->awal->translatedFormat('F Y');
    }

    // Kepatuhan per tanggal × shift + ringkasan (lengkap / terlewat / persen)
    public function kepatuhan(): array
    {
        // Hitung sekali
        return $this->kepatuhan ??= (new KepatuhanRutin())->rentang($this->awal, $this->akhir);
    }

    // Ringkasan angka untuk kotak KPI
    public function ringkasan(): array
    {
        // Ringkasan kepatuhan
        $r = $this->kepatuhan()['ringkasan'];
        // Jumlah shift berstatus sebagian
        $sebagian = collect($this->kepatuhan()['baris'])->flatten(1)->where('status', 'sebagian')->count();
        // Jumlah temuan + yang diteruskan jadi tiket (1 query)
        $temuan = $this->queryTemuan()->selectRaw('COUNT(*) AS total, COUNT(t.tiket_id) AS jadi_tiket')->first();

        // Gabungkan
        return $r + [
            // Shift sebagian
            'sebagian' => $sebagian,
            // Total temuan
            'temuan' => (int) $temuan->total,
            // Temuan yang jadi tiket
            'temuanTiket' => (int) $temuan->jadi_tiket,
            // Item checklist aktif
            'totalItem' => $this->kepatuhan()['totalItem'],
        ];
    }

    // Per petugas: jumlah item dicentang + jumlah shift yang dikerjakan
    public function perPetugas(): Collection
    {
        // GROUP BY petugas
        return DB::table('morning_check AS m')
            // Nama petugas
            ->join('petugas AS p', 'p.id', '=', 'm.petugas_id')
            // Hanya yang dicentang selesai
            ->where('m.status', 'selesai')
            // Abaikan baris terhapus
            ->whereNull('m.deleted_at')
            // Rentang bulan
            ->whereBetween('m.tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()])
            // Nama, jumlah item, jumlah shift unik (tanggal + shift)
            ->selectRaw("p.nama, COUNT(*) AS item, COUNT(DISTINCT (m.tanggal::text || '|' || m.shift)) AS shift")
            // Kelompokkan per petugas
            ->groupBy('p.id', 'p.nama')
            // Terbanyak di atas
            ->orderByDesc('item')->orderBy('p.nama')
            // Ambil hasil
            ->get();
    }

    // Per item checklist: berapa kali dicentang dibanding jumlah shift yang sudah lewat
    public function perItem(): Collection
    {
        // Jumlah shift yang sudah lewat (patokan "seharusnya")
        $seharusnya = $this->kepatuhan()['ringkasan']['shiftSelesai'];

        // Item aktif + jumlah centang selesai bulan ini (LEFT JOIN supaya item tanpa centang tetap tampil)
        return DB::table('checklist_item AS c')
            // Gabung dengan centang selesai dalam rentang
            ->leftJoin('morning_check AS m', function ($j) {
                // Item yang sama
                $j->on('m.checklist_item_id', '=', 'c.id')
                    // Selesai
                    ->where('m.status', 'selesai')
                    // Tidak terhapus
                    ->whereNull('m.deleted_at')
                    // Rentang bulan
                    ->whereBetween('m.tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()]);
            })
            // Item aktif yang belum dihapus
            ->where('c.is_active', true)->whereNull('c.deleted_at')
            // Nama + jumlah
            ->selectRaw('c.nama, c.urutan, COUNT(m.id) AS jumlah')
            // Per item
            ->groupBy('c.id', 'c.nama', 'c.urutan')
            // Urutan tampil
            ->orderBy('c.urutan')
            // Ambil hasil
            ->get()
            // Tambah patokan + persen
            ->map(function ($r) use ($seharusnya) {
                // Seharusnya
                $r->seharusnya = $seharusnya;
                // Persen (maks 100)
                $r->persen = $seharusnya ? min(100, (int) round($r->jumlah / $seharusnya * 100)) : 0;

                // Baris
                return $r;
            });
    }

    // Daftar shift terlewat (tidak ada item dicentang), urut tanggal
    public function shiftTerlewat(): Collection
    {
        // Semua sel grid, ambil yang terlewat
        return collect($this->kepatuhan()['baris'])
            // [shift => sel...] → sel dengan nama shift
            ->flatMap(fn ($sel, $shift) => collect($sel)->map(fn ($s) => $s + ['shift' => Shift::from($shift)]))
            // Hanya terlewat
            ->where('status', 'terlewat')
            // Urut tanggal lalu shift
            ->sortBy(fn ($s) => $s['tanggal']->format('Y-m-d').$s['shift']->value)
            // Indeks ulang
            ->values();
    }

    // Temuan per unit: jumlah temuan + yang jadi tiket
    public function temuanPerUnit(): Collection
    {
        // GROUP BY unit
        return $this->queryTemuan()
            // Nama unit
            ->join('units AS u', 'u.id', '=', 't.unit_id')
            // Nama, jumlah, jadi tiket
            ->selectRaw('u.nama, COUNT(*) AS jumlah, COUNT(t.tiket_id) AS jadi_tiket')
            // Per unit
            ->groupBy('u.id', 'u.nama')
            // Terbanyak di atas
            ->orderByDesc('jumlah')->orderBy('u.nama')
            // Ambil hasil
            ->get();
    }

    // Daftar temuan lengkap (lampiran PDF & sheet Excel), relasi di-eager load
    public function daftarTemuan(): Collection
    {
        // Temuan dalam rentang bulan
        return MorningCheckTemuan::query()
            // Hanya temuan dari checklist bulan ini (subquery, tanpa N+1)
            ->whereIn('morning_check_id', fn ($q) => $q->select('id')->from('morning_check')->whereNull('deleted_at')->whereBetween('tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()]))
            // Relasi yang ditampilkan
            ->with(['morningCheck:id,tanggal,shift,petugas_id', 'morningCheck.petugas:id,nama', 'unit:id,nama', 'asset:id,kode_asset', 'tiket:id,no_reg'])
            // Urut id (sama dengan urutan dicatat)
            ->orderBy('id')
            // Ambil hasil
            ->get();
    }

    // Query dasar temuan bulan ini (alias t, gabung morning_check m untuk tanggal)
    private function queryTemuan()
    {
        // Temuan + checklist induknya
        return DB::table('morning_check_temuan AS t')
            // Gabung checklist untuk tanggal
            ->join('morning_check AS m', 'm.id', '=', 't.morning_check_id')
            // Abaikan yang terhapus
            ->whereNull('t.deleted_at')->whereNull('m.deleted_at')
            // Rentang bulan
            ->whereBetween('m.tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()]);
    }
}
