<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Helper tanggal
use Illuminate\Support\Carbon;
// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;
// Model voucher
use Modules\Voucher\Models\VoucherHotspot;

// Rekap Laporan Voucher Hotspot satu bulan (langkah 10.7). Periode = tanggal voucher DIBUAT (created_at).
// "Terpakai" = sudah ada pertama_dipakai_at (diisi lewat tombol Cek pemakaian di modul Voucher, jadi bisa tertinggal
// kalau belum dicek). Password voucher tidak pernah ikut laporan. Semua rekap GROUP BY di database.
class LaporanVoucher
{
    // Awal bulan jam 00.00
    public readonly Carbon $awal;

    // Akhir bulan jam 23.59.59
    public readonly Carbon $akhir;

    // Siapkan rentang satu bulan
    public function __construct(public readonly int $tahun, public readonly int $bulan)
    {
        // Awal bulan
        $this->awal = Carbon::create($tahun, $bulan, 1)->startOfDay();
        // Akhir bulan (created_at bertipe timestamp, jadi sampai detik terakhir)
        $this->akhir = $this->awal->copy()->endOfMonth();
    }

    // Nama periode, mis. "November 2026"
    public function namaPeriode(): string
    {
        // Nama bulan + tahun bahasa Indonesia
        return $this->awal->translatedFormat('F Y');
    }

    // Query dasar voucher bulan ini (alias v)
    private function queryVoucher()
    {
        // Voucher tidak terhapus yang dibuat dalam rentang
        return DB::table('voucher_hotspot AS v')->whereNull('v.deleted_at')->whereBetween('v.created_at', [$this->awal, $this->akhir]);
    }

    // Potongan SQL jumlah total + terpakai
    private const JUMLAH = 'COUNT(*) AS total, COUNT(v.pertama_dipakai_at) AS terpakai';

    // Ringkasan angka untuk kotak KPI (1 query)
    public function ringkasan(): array
    {
        // Total, terpakai, batch unik, pasien unik (no. MR)
        $r = $this->queryVoucher()->selectRaw(self::JUMLAH.', COUNT(DISTINCT v.kode_batch) AS batch, COUNT(DISTINCT v.no_mr) AS pasien')->first();

        // Susun
        return [
            // Jumlah voucher
            'total' => (int) $r->total,
            // Sudah dipakai
            'terpakai' => (int) $r->terpakai,
            // Belum dipakai
            'belum' => (int) $r->total - (int) $r->terpakai,
            // Persen terpakai
            'persen' => $r->total ? (int) round($r->terpakai / $r->total * 100) : 0,
            // Jumlah permintaan (batch)
            'batch' => (int) $r->batch,
            // Pasien berbeda
            'pasien' => (int) $r->pasien,
        ];
    }

    // Per profil (PANDU / HALAYAK UMUM / TAMU AULA)
    public function perProfil(): Collection
    {
        // GROUP BY profil
        return $this->queryVoucher()
            // Profil, total, terpakai
            ->selectRaw('v.profil, '.self::JUMLAH)
            // Per profil
            ->groupBy('v.profil')
            // Terbanyak di atas
            ->orderByDesc('total')->orderBy('v.profil')
            // Ambil hasil
            ->get();
    }

    // Per petugas pembuat (akun), termasuk jumlah permintaan (batch)
    public function perPembuat(): Collection
    {
        // GROUP BY akun pembuat (boleh kosong)
        return $this->queryVoucher()
            // Nama akun
            ->leftJoin('users AS u', 'u.id', '=', 'v.created_by')
            // Nama (kosong = tidak diketahui), total, terpakai, batch
            ->selectRaw("COALESCE(u.name, 'Tidak diketahui') AS nama, ".self::JUMLAH.', COUNT(DISTINCT v.kode_batch) AS batch')
            // Per akun
            ->groupBy('u.id', 'u.name')
            // Terbanyak di atas
            ->orderByDesc('total')->orderBy('nama')
            // Ambil hasil
            ->get();
    }

    // Per hari dalam bulan (hari tanpa voucher tetap tampil dengan 0)
    public function perHari(): Collection
    {
        // GROUP BY tanggal dibuat
        $data = $this->queryVoucher()
            // Tanggal (teks Y-m-d), total, terpakai
            ->selectRaw("TO_CHAR(v.created_at, 'YYYY-MM-DD') AS tgl, ".self::JUMLAH)
            // Per tanggal
            ->groupByRaw("TO_CHAR(v.created_at, 'YYYY-MM-DD')")
            // [tgl => baris]
            ->get()->keyBy('tgl');

        // Semua tanggal dalam bulan
        return collect(range(1, $this->awal->daysInMonth))->map(function ($h) use ($data) {
            // Tanggal ke-h
            $tgl = $this->awal->copy()->day($h);
            // Baris data hari itu (kalau ada)
            $baris = $data->get($tgl->format('Y-m-d'));

            // Satu baris per hari
            return ['tanggal' => $tgl, 'total' => (int) ($baris->total ?? 0), 'terpakai' => (int) ($baris->terpakai ?? 0)];
        });
    }

    // Per bulan Jan–Des tahun terpilih
    public function perBulan(): Collection
    {
        // GROUP BY bulan dibuat dalam tahun terpilih
        $data = DB::table('voucher_hotspot AS v')->whereNull('v.deleted_at')
            // Rentang satu tahun
            ->whereBetween('v.created_at', [$this->awal->copy()->startOfYear(), $this->awal->copy()->endOfYear()])
            // Nomor bulan, total, terpakai
            ->selectRaw('EXTRACT(MONTH FROM v.created_at)::int AS bln, '.self::JUMLAH)
            // Per bulan
            ->groupByRaw('EXTRACT(MONTH FROM v.created_at)')
            // [bln => baris]
            ->get()->keyBy('bln');

        // 12 bulan, yang kosong bernilai 0
        return collect(range(1, 12))->map(fn ($b) => [
            // Nomor bulan
            'bulan' => $b,
            // Nama bulan singkat, mis. "Nov"
            'nama' => Carbon::create($this->tahun, $b, 1)->translatedFormat('M'),
            // Total
            'total' => (int) ($data->get($b)->total ?? 0),
            // Terpakai
            'terpakai' => (int) ($data->get($b)->terpakai ?? 0),
        ]);
    }

    // Query daftar voucher bulan ini (tanpa password), urut dibuat; dipakai paginate di halaman dan get() di Excel/PDF
    public function queryDaftar()
    {
        // Voucher bulan ini
        return VoucherHotspot::query()
            // Rentang dibuat
            ->whereBetween('created_at', [$this->awal, $this->akhir])
            // Kolom yang boleh tampil (password TIDAK diambil)
            ->select('id', 'username', 'profil', 'batas_waktu', 'no_mr', 'nama_pasien', 'catatan', 'kode_batch', 'pertama_dipakai_at', 'created_by', 'created_at')
            // Akun pembuat
            ->with('pembuat:id,name')
            // Urut dibuat lalu id
            ->orderBy('created_at')->orderBy('id');
    }
}
