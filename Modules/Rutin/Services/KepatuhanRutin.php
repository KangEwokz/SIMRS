<?php

// Lokasi class layanan (service) aplikasi
namespace Modules\Rutin\Services;

// Enum shift
use App\Enums\Shift;
// Model item checklist
use App\Models\ChecklistItem;
// Model hasil checklist
use Modules\Rutin\Models\MorningCheck;
// Helper tanggal
use Illuminate\Support\Carbon;

// Hitung rekap kepatuhan checklist pekerjaan rutin per tanggal × shift.
// Status sel: lengkap / sebagian / terlewat / berjalan (shift sedang berlangsung) / belum (belum waktunya).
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

    // Rekap untuk rentang tanggal: ['hari' => [Carbon...], 'baris' => [shift => [sel...]], 'ringkasan' => [...]]
    public function rentang(Carbon $awal, Carbon $akhir): array
    {
        // Normalisasi ke awal hari
        $awal = $awal->copy()->startOfDay();
        // Normalisasi ke awal hari
        $akhir = $akhir->copy()->startOfDay();

        // Jumlah item selesai per tanggal + shift (GROUP BY di database), kunci "YYYY-MM-DD|shift"
        $jumlah = MorningCheck::query()->toBase()
            // Hanya yang dicentang
            ->where('status', 'selesai')
            // Rentang tanggal
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            // Tanggal, shift, jumlah (kolom tanggal sudah bertipe date, tidak perlu DATE())
            ->selectRaw('tanggal AS tgl, shift, COUNT(*) AS jumlah')
            // Kelompokkan per tanggal + shift
            ->groupBy('tanggal', 'shift')
            // Ambil hasil
            ->get()
            // Ubah jadi [kunci => jumlah]
            ->mapWithKeys(fn ($r) => [$r->tgl.'|'.$r->shift => (int) $r->jumlah]);

        // Daftar hari dalam rentang
        $hari = [];
        // Mulai dari tanggal awal
        for ($t = $awal->copy(); $t->lte($akhir); $t->addDay()) {
            // Simpan salinan tanggal
            $hari[] = $t->copy();
        }

        // Waktu sekarang
        $sekarang = now();
        // Penghitung ringkasan
        $ringkasan = ['itemSelesai' => 0, 'itemSeharusnya' => 0, 'terlewat' => 0, 'lengkap' => 0, 'shiftSelesai' => 0];
        // Baris per shift
        $baris = [];

        // Ulangi setiap shift
        foreach (Shift::cases() as $shift) {
            // Ulangi setiap hari
            foreach ($hari as $tgl) {
                // Jumlah centang tanggal + shift ini
                $n = $jumlah[$tgl->toDateString().'|'.$shift->value] ?? 0;

                // Tentukan status sel
                $status = match (true) {
                    // Shift belum dimulai
                    $shift->mulaiPada($tgl)->greaterThan($sekarang) => 'belum',
                    // Shift sedang berjalan
                    $shift->selesaiPada($tgl)->greaterThan($sekarang) => 'berjalan',
                    // Semua item dicentang
                    $this->totalItem > 0 && $n >= $this->totalItem => 'lengkap',
                    // Sebagian dicentang
                    $n > 0 => 'sebagian',
                    // Tidak ada yang dicentang
                    default => 'terlewat',
                };

                // Shift yang sudah lewat ikut dihitung di ringkasan
                if (in_array($status, ['lengkap', 'sebagian', 'terlewat'], true)) {
                    // Item tercentang (maksimal total item)
                    $ringkasan['itemSelesai'] += min($n, $this->totalItem);
                    // Item yang seharusnya dicentang
                    $ringkasan['itemSeharusnya'] += $this->totalItem;
                    // Jumlah shift yang sudah lewat
                    $ringkasan['shiftSelesai']++;
                    // Shift terlewat
                    $ringkasan['terlewat'] += $status === 'terlewat' ? 1 : 0;
                    // Shift lengkap
                    $ringkasan['lengkap'] += $status === 'lengkap' ? 1 : 0;
                }

                // Simpan sel
                $baris[$shift->value][] = ['tanggal' => $tgl, 'jumlah' => $n, 'status' => $status];
            }
        }

        // Persen kepatuhan = item tercentang / item seharusnya
        $ringkasan['persen'] = $ringkasan['itemSeharusnya'] ? (int) round($ringkasan['itemSelesai'] / $ringkasan['itemSeharusnya'] * 100) : 0;

        // Kembalikan semua data rekap
        return ['hari' => $hari, 'baris' => $baris, 'ringkasan' => $ringkasan, 'totalItem' => $this->totalItem];
    }
}
