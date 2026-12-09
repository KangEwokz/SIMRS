<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Periode laporan + jalan pintas awal/akhir
use Modules\Laporan\Services\Concerns\PunyaPeriode;
// Periode laporan (rentang tanggal)
use Modules\Laporan\Support\Periode;

// Master hari libur (Minggu otomatis + tanggal merah)
use App\Models\HariLibur;
// Helper tanggal
use Illuminate\Support\Carbon;
// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;
// Model temuan pekerjaan rutin
use Modules\Rutin\Models\MorningCheckTemuan;
// Penghitung kepatuhan per tanggal × jadwal
use Modules\Rutin\Services\KepatuhanRutin;

// Rekap Laporan Pekerjaan Rutin untuk rentang tanggal awal – akhir (langkah 10.4, rentang bebas sejak 10.11). Semua rekap memakai rentang tanggal yang sama
// dan dihitung dengan GROUP BY di database. Hanya status "selesai" yang dihitung sebagai item tercentang.
class LaporanRutin
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Hasil KepatuhanRutin (disimpan supaya tidak dihitung dua kali)
    private ?array $kepatuhan = null;

    // Kepatuhan per tanggal × jadwal + ringkasan (lengkap / terlewat / persen)
    public function kepatuhan(): array
    {
        // Hitung sekali
        return $this->kepatuhan ??= (new KepatuhanRutin())->rentang($this->awal, $this->akhir);
    }

    // Hasil perSdm() (disimpan supaya tidak dihitung dua kali)
    private ?Collection $perSdm = null;

    // Pekerjaan rutin per SDM (R10 6 Des 2026, patokan teguran): SDM = petugas aktif bertanda "wajib pekerjaan rutin".
    // Setiap hari kerja SDM wajib submit checklist minimal sekali (jadwal apa pun, lengkap/sebagian tidak dipermasalahkan).
    // Hari wajib = hari dalam periode s/d kemarin (hari ini hanya kalau sudah submit), mulai tanggal masuk, selain Minggu & tanggal merah;
    // hari libur yang tetap ia submit ikut dihitung. Tidak melakukan = hari wajib − hari submit. Panjang bulan (28/30/31) otomatis dari kalender.
    public function perSdm(): Collection
    {
        // Hitung sekali
        if ($this->perSdm !== null) {
            // Pakai hasil tersimpan
            return $this->perSdm;
        }
        // Batas akhir hitungan: tidak melewati hari ini
        $akhir = $this->akhir->copy()->min(now()->startOfDay());
        // Hari ini (teks): belum selesai, jadi hanya dihitung kalau sudah submit
        $hariIni = now()->toDateString();
        // Peta hari libur dalam periode (1 query)
        $libur = HariLibur::peta($this->awal, $this->akhir);
        // SDM wajib pekerjaan rutin (aktif)
        $sdm = DB::table('petugas')->where('wajib_rutin', true)->where('is_active', true)->whereNull('deleted_at')->orderBy('nama')->get(['id', 'nama', 'tgl_masuk']);
        // Tanggal submit per SDM: [petugas_id => [Y-m-d => true]] (GROUP BY di database, minimal 1 item dicentang)
        $submit = DB::table('morning_check')
            // Centang selesai yang tidak terhapus dalam periode, milik SDM di atas
            ->where('status', 'selesai')->whereNull('deleted_at')->whereBetween('tanggal', [$this->awal->toDateString(), $this->akhir->toDateString()])->whereIn('petugas_id', $sdm->pluck('id'))
            // Satu baris per petugas + tanggal
            ->groupBy('petugas_id', 'tanggal')->get(['petugas_id', 'tanggal'])
            // Kelompokkan per petugas
            ->groupBy('petugas_id')->map(fn ($g) => $g->mapWithKeys(fn ($r) => [substr((string) $r->tanggal, 0, 10) => true])->all());

        // Hitung per SDM
        return $this->perSdm = $sdm->map(function ($p) use ($akhir, $hariIni, $libur, $submit) {
            // Tanggal submit SDM ini
            $sudah = $submit->get($p->id, []);
            // Mulai hitung: tanggal awal periode atau tanggal masuk (yang lebih akhir)
            $mulai = $p->tgl_masuk && $p->tgl_masuk > $this->awal->toDateString() ? Carbon::parse($p->tgl_masuk) : $this->awal->copy();
            // Penghitung
            $wajib = 0;
            // Hari submit
            $hariSubmit = 0;
            // Tanggal yang dilewatkan
            $lewat = [];
            // Setiap hari dalam periode
            for ($t = $mulai->copy()->startOfDay(); $t->lte($akhir); $t->addDay()) {
                // Tanggal teks
                $teks = $t->toDateString();
                // Sudah submit hari itu?
                $ada = isset($sudah[$teks]);
                // Hari libur tanpa submit, atau hari ini yang belum submit: tidak dihitung
                if (! $ada && (isset($libur[$teks]) || $teks === $hariIni)) {
                    // Lewati
                    continue;
                }
                // Hari wajib
                $wajib++;
                // Submit / tidak
                $ada ? $hariSubmit++ : $lewat[] = $t->copy();
            }

            // Baris SDM
            return (object) [
                // Nama SDM
                'nama' => $p->nama,
                // Hari wajib submit
                'wajib' => $wajib,
                // Hari submit
                'submit' => $hariSubmit,
                // Tidak melakukan pekerjaan rutin
                'tidak' => count($lewat),
                // Tanggal yang dilewatkan (Carbon)
                'tanggalLewat' => $lewat,
            ];
        });
    }

    // Teks tanggal dilewatkan yang ringkas, mis. "2, 9, 23 Nov" atau "30 Nov, 1 Des"
    public static function teksTanggal(array $tanggal): string
    {
        // Kosong
        if (! $tanggal) {
            // Tanda strip
            return '–';
        }

        // Kelompokkan per bulan-tahun, tulis tanggal lalu nama bulan
        return collect($tanggal)->groupBy(fn ($t) => $t->format('Y-m'))
            // "2, 9, 23 Nov 2026"
            ->map(fn ($g) => $g->map(fn ($t) => $t->day)->implode(', ').' '.$g->first()->translatedFormat('M Y'))
            // Gabungkan antarbulan
            ->implode(' · ');
    }

    // Ringkasan angka untuk kotak KPI
    public function ringkasan(): array
    {
        // Ringkasan kepatuhan
        $r = $this->kepatuhan()['ringkasan'];
        // Jumlah jadwal berstatus sebagian
        $sebagian = collect($this->kepatuhan()['baris'])->flatten(1)->where('status', 'sebagian')->count();
        // Jumlah temuan + yang diteruskan jadi tiket (1 query)
        $temuan = $this->queryTemuan()->selectRaw('COUNT(*) AS total, COUNT(t.tiket_id) AS jadi_tiket')->first();

        // Gabungkan
        return $r + [
            // Jadwal sebagian
            'sebagian' => $sebagian,
            // Total temuan
            'temuan' => (int) $temuan->total,
            // Temuan yang jadi tiket
            'temuanTiket' => (int) $temuan->jadi_tiket,
            // Item checklist aktif
            'totalItem' => $this->kepatuhan()['totalItem'],
        ];
    }

    // Tren kepatuhan per hari / minggu / bulan: item tercentang vs seharusnya + jadwal lengkap/sebagian/terlewat per kelompok.
    // Dihitung dari sel KepatuhanRutin (sudah GROUP BY tanggal + jadwal di database), persen dihitung ulang dari total kelompok
    public function tren(): Collection
    {
        // Banyak item aktif (patokan satu jadwal lengkap)
        $totalItem = $this->kepatuhan()['totalItem'];
        // Semua sel jadwal yang sudah selesai, dengan kunci kelompok tren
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
                // Item tercentang (maks. item aktif per jadwal)
                'itemSelesai' => $selesai,
                // Seharusnya
                'itemSeharusnya' => $seharusnya,
                // Persen
                'persen' => $seharusnya ? min(100, (int) round($selesai / $seharusnya * 100)) : null,
                // Jadwal lengkap
                'lengkap' => $g->where('status', 'lengkap')->count(),
                // Jadwal sebagian
                'sebagian' => $g->where('status', 'sebagian')->count(),
                // Jadwal terlewat
                'terlewat' => $g->where('status', 'terlewat')->count(),
            ];
        });
    }

    // Per item checklist: berapa kali dicentang dibanding jumlah jadwal yang sudah lewat
    public function perItem(): Collection
    {
        // Jumlah jadwal yang sudah lewat (patokan "seharusnya")
        $seharusnya = $this->kepatuhan()['ringkasan']['jadwalSelesai'];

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

    // Daftar jadwal terlewat (tidak ada item dicentang), urut tanggal lalu urutan jadwal
    public function jadwalTerlewat(): Collection
    {
        // Jadwal per kode (objek model, untuk nama & urutan)
        $jadwal = $this->kepatuhan()['jadwal']->keyBy('kode');

        // Semua sel grid, ambil yang terlewat
        return collect($this->kepatuhan()['baris'])
            // [kode jadwal => sel...] → sel dengan objek jadwal
            ->flatMap(fn ($sel, $kode) => collect($sel)->map(fn ($s) => $s + ['jadwal' => $jadwal[$kode]]))
            // Hanya terlewat
            ->where('status', 'terlewat')
            // Urut tanggal lalu urutan jadwal (urutan diberi nol di depan supaya urut sebagai teks)
            ->sortBy(fn ($s) => $s['tanggal']->format('Y-m-d').sprintf('%05d', $s['jadwal']->urutan))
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
            ->with(['morningCheck:id,tanggal,jadwal_morning_check_id,petugas_id', 'morningCheck.jadwal:id,nama', 'morningCheck.petugas:id,nama', 'unit:id,nama', 'asset:id,kode_asset', 'tiket:id,no_reg'])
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
}
