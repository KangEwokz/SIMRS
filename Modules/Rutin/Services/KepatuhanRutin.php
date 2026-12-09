<?php

// Lokasi class layanan (service) aplikasi
namespace Modules\Rutin\Services;

// Master jadwal morning check (langkah 13.6)
use App\Models\JadwalMorningCheck;
// Model item checklist
use App\Models\ChecklistItem;
// Master hari libur (tanggal merah / cuti bersama)
use App\Models\HariLibur;
// Model hasil checklist
use Modules\Rutin\Models\MorningCheck;
// Helper tanggal
use Illuminate\Support\Carbon;

// Hitung rekap kepatuhan checklist pekerjaan rutin per tanggal × jadwal (hanya jadwal AKTIF di Master Data › Jadwal morning check).
// Status sel: lengkap / sebagian / terlewat / berjalan (jadwal sedang berlangsung) / belum (belum waktunya) /
// libur (hari Minggu atau tanggal di master Hari Libur dan TIDAK ada item dicentang; tidak dihitung seharusnya, R10 6 Des 2026).
// Jadwal libur yang tetap diisi dihitung seperti jadwal biasa (lengkap / sebagian), jadi kerja saat libur tetap tercatat.
class KepatuhanRutin
{
    // Jumlah item checklist aktif (patokan "lengkap")
    public readonly int $totalItem;

    // Siapkan jumlah item aktif
    public function __construct()
    {
        // Hitung item aktif
        $this->totalItem = ChecklistItem::aktif()->count();
    }

    // Rekap untuk rentang tanggal: ['hari' => [Carbon...], 'jadwal' => Collection, 'baris' => [kode jadwal => [sel...]], 'ringkasan' => [...]]
    public function rentang(Carbon $awal, Carbon $akhir): array
    {
        // Normalisasi ke awal hari
        $awal = $awal->copy()->startOfDay();
        // Normalisasi ke awal hari
        $akhir = $akhir->copy()->startOfDay();

        // Jadwal aktif, urut tampil (dari cache, tanpa query)
        $daftarJadwal = JadwalMorningCheck::daftar();

        // Jumlah item selesai per tanggal + jadwal (GROUP BY di database), kunci "YYYY-MM-DD|id jadwal"
        $jumlah = MorningCheck::query()->toBase()
            // Hanya yang dicentang
            ->where('status', 'selesai')
            // Rentang tanggal
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            // Tanggal, jadwal, jumlah (kolom tanggal sudah bertipe date, tidak perlu DATE())
            ->selectRaw('tanggal AS tgl, jadwal_morning_check_id AS jadwal, COUNT(*) AS jumlah')
            // Kelompokkan per tanggal + jadwal
            ->groupBy('tanggal', 'jadwal_morning_check_id')
            // Ambil hasil
            ->get()
            // Ubah jadi [kunci => jumlah]
            ->mapWithKeys(fn ($r) => [$r->tgl.'|'.$r->jadwal => (int) $r->jumlah]);

        // Hari libur dalam rentang: [Y-m-d => keterangan] (Minggu otomatis + master Hari Libur, 1 query)
        $libur = HariLibur::peta($awal, $akhir);

        // Daftar hari dalam rentang
        $hari = [];
        // Mulai dari tanggal awal
        for ($t = $awal->copy(); $t->lte($akhir); $t->addDay()) {
            // Simpan salinan tanggal
            $hari[] = $t->copy();
        }

        // Waktu sekarang
        $sekarang = now();
        // Hari ini & kemarin (teks): sebelum kemarin semua jadwal pasti sudah selesai, setelah hari ini pasti belum,
        // jadi jam jadwal (2 objek Carbon per sel) hanya dihitung untuk kemarin & hari ini (rentang setahun tetap ringan)
        $hariIni = $sekarang->toDateString();
        // Kemarin (jadwal lewat tengah malam selesai di hari berikutnya)
        $kemarin = $sekarang->copy()->subDay()->toDateString();
        // Penghitung ringkasan
        $ringkasan = ['itemSelesai' => 0, 'itemSeharusnya' => 0, 'terlewat' => 0, 'lengkap' => 0, 'jadwalSelesai' => 0, 'libur' => 0];
        // Baris per jadwal
        $baris = [];

        // Ulangi setiap jadwal aktif
        foreach ($daftarJadwal as $jadwal) {
            // Ulangi setiap hari
            foreach ($hari as $tgl) {
                // Tanggal sebagai teks
                $teks = $tgl->toDateString();
                // Jumlah centang tanggal + jadwal ini
                $n = $jumlah[$teks.'|'.$jadwal->id] ?? 0;
                // Perlu cek jam jadwal hanya untuk kemarin & hari ini
                $cekJam = $teks >= $kemarin && $teks <= $hariIni;

                // Keterangan libur tanggal ini (null = hari kerja)
                $ketLibur = $libur[$teks] ?? null;

                // Tentukan status sel
                $status = match (true) {
                    // Hari libur tanpa centang: libur (tidak dihitung seharusnya, termasuk yang akan datang)
                    $ketLibur !== null && $n === 0 => 'libur',
                    // Hari yang akan datang: belum dimulai
                    $teks > $hariIni => 'belum',
                    // Jadwal belum dimulai
                    $cekJam && $jadwal->mulaiPada($tgl)->greaterThan($sekarang) => 'belum',
                    // Jadwal sedang berjalan
                    $cekJam && $jadwal->selesaiPada($tgl)->greaterThan($sekarang) => 'berjalan',
                    // Semua item dicentang
                    $this->totalItem > 0 && $n >= $this->totalItem => 'lengkap',
                    // Sebagian dicentang
                    $n > 0 => 'sebagian',
                    // Tidak ada yang dicentang
                    default => 'terlewat',
                };

                // Jadwal yang sudah lewat ikut dihitung di ringkasan
                if (in_array($status, ['lengkap', 'sebagian', 'terlewat'], true)) {
                    // Item tercentang (maksimal total item)
                    $ringkasan['itemSelesai'] += min($n, $this->totalItem);
                    // Item yang seharusnya dicentang
                    $ringkasan['itemSeharusnya'] += $this->totalItem;
                    // Jumlah jadwal yang sudah lewat
                    $ringkasan['jadwalSelesai']++;
                    // Jadwal terlewat
                    $ringkasan['terlewat'] += $status === 'terlewat' ? 1 : 0;
                    // Jadwal lengkap
                    $ringkasan['lengkap'] += $status === 'lengkap' ? 1 : 0;
                }
                // Jadwal libur yang sudah lewat (kosong, tidak dihitung) untuk keterangan
                if ($status === 'libur' && $teks <= $hariIni) {
                    // Tambah penghitung
                    $ringkasan['libur']++;
                }

                // Simpan sel
                $baris[$jadwal->kode][] = ['tanggal' => $tgl, 'jumlah' => $n, 'status' => $status, 'libur' => $ketLibur];
            }
        }

        // Persen kepatuhan = item tercentang / item seharusnya
        $ringkasan['persen'] = $ringkasan['itemSeharusnya'] ? (int) round($ringkasan['itemSelesai'] / $ringkasan['itemSeharusnya'] * 100) : 0;

        // Kembalikan semua data rekap
        return ['hari' => $hari, 'jadwal' => $daftarJadwal, 'baris' => $baris, 'ringkasan' => $ringkasan, 'totalItem' => $this->totalItem, 'libur' => $libur];
    }
}
