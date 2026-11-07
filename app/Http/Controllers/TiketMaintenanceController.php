<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers;

// Model tiket
use App\Models\TiketMaintenance;
// Model unit (pilihan filter)
use App\Models\Unit;
// Helper format (pilihan bulan)
use App\Support\Format;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller modul maintenance: daftar, tiket baru, detail, mulai / selesai, foto, cetak bukti
class TiketMaintenanceController extends Controller
{
    // Halaman daftar tiket: filter bulan, unit, cari; tab status; 25 per halaman
    public function index(Request $request): View
    {
        // Bulan terpilih (YYYY-MM). Kalau parameter tidak ada: bulan ini. Parameter kosong ("bulan=") = semua bulan
        $bulan = $request->has('bulan') ? (string) $request->query('bulan') : now()->format('Y-m');
        // Status terpilih dari tab (null = semua)
        $status = in_array($request->query('status'), ['antri', 'dikerjakan', 'selesai'], true) ? $request->query('status') : null;
        // Kata kunci pencarian
        $cari = trim((string) $request->query('cari'));

        // Query dasar dengan filter bulan, unit, dan cari (belum filter status)
        $dasar = TiketMaintenance::query()
            // Saring bulan panggil
            ->bulan($bulan)
            // Saring unit kalau dipilih
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->integer('unit_id')))
            // Cari di no. reg, masalah, dan nama pemanggil
            ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q
                // No. reg mengandung kata kunci
                ->where('no_reg', 'like', "%{$cari}%")
                // atau masalah mengandung kata kunci
                ->orWhere('problem', 'like', "%{$cari}%")
                // atau nama pemanggil mengandung kata kunci
                ->orWhere('nama_pemanggil', 'like', "%{$cari}%")));

        // Jumlah tiket per status untuk angka di tab (GROUP BY di database)
        $jumlahStatus = (clone $dasar)->toBase()
            // Ambil status dan jumlahnya
            ->selectRaw('status, COUNT(*) AS jumlah')
            // Kelompokkan per status
            ->groupBy('status')
            // Hasil: ['antri' => 1, 'dikerjakan' => 1, 'selesai' => 16]
            ->pluck('jumlah', 'status');

        // Daftar tiket untuk tabel
        $daftar = (clone $dasar)
            // Ambil relasi sekaligus (hindari query berulang per baris)
            ->with(['unit:id,nama', 'perangkat:id,nama', 'kategoriPerbaikan:id,nama', 'petugas:id,nama'])
            // Saring status kalau tab dipilih
            ->when($status, fn ($q) => $q->where('status', $status))
            // Tiket terbaru di atas
            ->orderByDesc('panggil_at')
            // 25 per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan view daftar tiket
        return view('tiket.index', [
            // Data tiket
            'daftar' => $daftar,
            // Jumlah per status
            'jumlahStatus' => $jumlahStatus,
            // Status aktif
            'status' => $status,
            // Bulan aktif
            'bulan' => $bulan,
            // Pilihan bulan (12 bulan terakhir)
            'pilihanBulan' => Format::pilihanBulan(),
            // Pilihan unit
            'daftarUnit' => Unit::orderBy('nama')->get(['id', 'nama']),
        ]);
    }
}
