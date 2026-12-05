<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Periode laporan + jalan pintas awal/akhir
use Modules\Laporan\Services\Concerns\PunyaPeriode;
// Periode laporan (rentang tanggal)
use Modules\Laporan\Support\Periode;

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

// Rekap Laporan Pekerjaan Rutin untuk rentang tanggal awal – akhir (langkah 10.4, rentang bebas sejak 10.11). Semua rekap memakai rentang tanggal yang sama
// dan dihitung dengan GROUP BY di database. Hanya status "selesai" yang dihitung sebagai item tercentang.
class LaporanRutin
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Hasil KepatuhanRutin (disimpan supaya tidak dihitung dua kali)
    private ?array $kepatuhan = null;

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

    // Tren kepatuhan per hari / minggu / bulan: item tercentang vs seharusnya + shift lengkap/sebagian/terlewat per kelompok.
    // Dihitung dari sel KepatuhanRutin (sudah GROUP BY tanggal + shift di database), persen dihitung ulang dari total kelompok
    public function tren(): Collection
    {
        // Banyak item aktif (patokan satu shift lengkap)
        $totalItem = $this->kepatuhan()['totalItem'];
        // Semua sel shift yang sudah selesai, dengan kunci kelompok tren
        $sel = collect($this->kepatuhan()['baris'])->flatten(1)->filter(fn ($s) => in_array($s['status'], ['lengkap', 'sebagian', 'terlewat'], true));
        // Satuan tren
        $satuan = $this->periode->satuanTren();
        // Kunci kelompok sebuah tanggal (sama dengan Periode::tren())
        $kunci = fn (Carbon $t) => match ($satuan) {
            // Hari itu
            'hari' => $t->toDateString(),
            // Senin minggu itu
            'minggu' => $t->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            // Tanggal 1 bulan itu
            default => $t->copy()->startOfMonth()->toDateString(),
        };
        // Kelompokkan sel per kunci
        $grup = $sel->groupBy(fn ($s) => $kunci($s['tanggal']));

        // Isi setiap kelompok
        return $this->periode->tren()->map(function ($k) use ($grup, $totalItem) {
            // Sel kelompok ini
            $g = $grup->get($k['kunci'], collect());
            // Item tercentang
            $selesai = (int) $g->sum('jumlah');
            // Item seharusnya
            $seharusnya = $g->count() * $totalItem;

            // Gabungkan
            return $k + [
                // Item tercentang (maks. item aktif per shift)
                'itemSelesai' => $selesai,
                // Seharusnya
                'itemSeharusnya' => $seharusnya,
                // Persen
                'persen' => $seharusnya ? min(100, (int) round($selesai / $seharusnya * 100)) : null,
                // Shift lengkap
                'lengkap' => $g->where('status', 'lengkap')->count(),
                // Shift sebagian
                'sebagian' => $g->where('status', 'sebagian')->count(),
                // Shift terlewat
                'terlewat' => $g->where('status', 'terlewat')->count(),
            ];
        });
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

        // Item aktif + jumlah centang selesai periode ini (LEFT JOIN supaya item tanpa centang tetap tampil)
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
            // Hanya temuan dari checklist periode ini (subquery, tanpa N+1)
            ->whereIn('morning_check_id', fn ($q) => $q->select('id')->from('morning_check')->whereNull('deleted_at')->whereBetween('tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()]))
            // Relasi yang ditampilkan
            ->with(['morningCheck:id,tanggal,shift,petugas_id', 'morningCheck.petugas:id,nama', 'unit:id,nama', 'asset:id,kode_asset', 'tiket:id,no_reg'])
            // Urut id (sama dengan urutan dicatat)
            ->orderBy('id')
            // Ambil hasil
            ->get();
    }

    // Query dasar temuan periode ini (alias t, gabung morning_check m untuk tanggal)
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

    // Kepatuhan per petugas (revisi Rekap IT 5 Des 2026): shift yang dikerjakan petugas (ada item yang ia centang), item dicentang,
    // shift lengkap vs SEBAGIAN (total centang shift itu oleh siapa pun < item aktif), persen sebagian & kepatuhan (lengkap ÷ shift).
    // Shift yang sama-sama dikerjakan 2 petugas dihitung untuk keduanya. GROUP BY di database (window function per shift).
    public function kepatuhanPerPetugas(): Collection
    {
        // Banyak item aktif (patokan satu shift lengkap, minimal 1)
        $totalItem = max(1, $this->kepatuhan()['totalItem']);
        // Per petugas × tanggal × shift: item yang ia centang + total centang shift itu (semua petugas)
        $perShift = DB::table('morning_check AS m')
            // Hanya centang selesai yang tidak terhapus, dalam rentang
            ->where('m.status', 'selesai')->whereNull('m.deleted_at')->whereBetween('m.tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()])
            // Item petugas + total item shift (SUM di atas GROUP BY, dibagi per tanggal + shift)
            ->selectRaw('m.petugas_id, m.tanggal, m.shift, COUNT(*) AS item, SUM(COUNT(*)) OVER (PARTITION BY m.tanggal, m.shift) AS item_shift')
            // Per petugas per shift
            ->groupBy('m.petugas_id', 'm.tanggal', 'm.shift');

        // Rekap per petugas dari subquery di atas
        return DB::query()->fromSub($perShift, 's')
            // Nama petugas
            ->join('petugas AS p', 'p.id', '=', 's.petugas_id')
            // Shift, item, shift lengkap, shift sebagian
            ->selectRaw('p.nama, COUNT(*) AS shift, SUM(s.item) AS item, COUNT(*) FILTER (WHERE s.item_shift >= ?) AS lengkap, COUNT(*) FILTER (WHERE s.item_shift < ?) AS sebagian', [$totalItem, $totalItem])
            // Per petugas
            ->groupBy('p.id', 'p.nama')
            // Shift terbanyak di atas
            ->orderByDesc('shift')->orderBy('p.nama')
            // Ambil hasil
            ->get()
            // Tambah persen
            ->map(function ($r) {
                // Shift sebagian ÷ shift yang dikerjakan
                $r->persenSebagian = $r->shift ? (int) round($r->sebagian / $r->shift * 100) : 0;
                // Kepatuhan = shift lengkap ÷ shift yang dikerjakan
                $r->persen = $r->shift ? (int) round($r->lengkap / $r->shift * 100) : 0;

                // Baris
                return $r;
            });
    }
}
