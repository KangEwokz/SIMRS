<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Periode laporan + jalan pintas awal/akhir
use Modules\Laporan\Services\Concerns\PunyaPeriode;
// Periode laporan (rentang tanggal)
use Modules\Laporan\Support\Periode;

// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;
// Model voucher
use Modules\Voucher\Models\VoucherHotspot;

// Rekap Laporan Voucher Hotspot untuk rentang tanggal awal – akhir (langkah 10.7, rentang 10.11). Periode = tanggal voucher DIBUAT (created_at).
// "Terpakai" = sudah ada pertama_dipakai_at (diisi lewat tombol Cek pemakaian di modul Voucher, jadi bisa tertinggal
// kalau belum dicek). Password voucher tidak pernah ikut laporan. Semua rekap GROUP BY di database.
class LaporanVoucher
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Query dasar voucher periode ini (alias v)
    private function queryVoucher()
    {
        // Voucher tidak terhapus yang dibuat dalam rentang
        return DB::table('voucher_hotspot AS v')->whereNull('v.deleted_at')->whereBetween('v.created_at', [$this->awal, $this->periode->sampai()]);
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

    // Per profil (nama profil tersimpan di setiap voucher, mis. PANDU / HALAYAK UMUM / TAMU AULA)
    public function perProfil(): Collection
    {
        // GROUP BY profil
        return $this->queryVoucher()
            // Profil, total, terpakai, jumlah order (batch)
            ->selectRaw('v.profil, '.self::JUMLAH.', COUNT(DISTINCT v.kode_batch) AS batch')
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

    // Tren voucher dibuat & terpakai per hari / minggu / bulan (sesuai panjang rentang, langkah 10.11); kelompok kosong = 0
    public function tren(): Collection
    {
        // Kunci kelompok dari tanggal dibuat
        $kunci = $this->periode->sqlTren('v.created_at');
        // GROUP BY kelompok di database
        $data = $this->queryVoucher()->selectRaw("{$kunci} AS kunci, ".self::JUMLAH)->groupByRaw($kunci)->get()->keyBy('kunci');

        // Semua kelompok
        return $this->periode->isiTren($data, fn ($r) => ['total' => (int) ($r->total ?? 0), 'terpakai' => (int) ($r->terpakai ?? 0)]);
    }

    // Tren jumlah order (batch) per profil per kelompok (bulan di Rekap IT): [kunci => [profil => order]], GROUP BY di database
    public function trenOrderPerProfil(): Collection
    {
        // Kunci kelompok dari tanggal dibuat
        $kunci = $this->periode->sqlTren('v.created_at');

        // GROUP BY kelompok + profil
        return $this->queryVoucher()->selectRaw("{$kunci} AS kunci, v.profil, COUNT(DISTINCT v.kode_batch) AS batch")->groupByRaw("{$kunci}, v.profil")->get()
            // [kunci => [profil => order]]
            ->groupBy('kunci')->map(fn ($g) => $g->mapWithKeys(fn ($r) => [$r->profil => (int) $r->batch]));
    }

    // Query daftar voucher periode ini (tanpa password), urut dibuat; dipakai paginate di halaman dan get() di Excel/PDF
    public function queryDaftar()
    {
        // Voucher periode ini
        return VoucherHotspot::query()
            // Rentang dibuat
            ->whereBetween('created_at', [$this->awal, $this->periode->sampai()])
            // Kolom yang boleh tampil (password TIDAK diambil)
            ->select('id', 'username', 'profil', 'batas_waktu', 'no_mr', 'nama_pasien', 'catatan', 'kode_batch', 'pertama_dipakai_at', 'created_by', 'created_at')
            // Akun pembuat
            ->with('pembuat:id,name')
            // Urut dibuat lalu id
            ->orderBy('created_at')->orderBy('id');
    }
}
