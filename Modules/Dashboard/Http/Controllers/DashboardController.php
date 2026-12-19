<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Dashboard\Http\Controllers;

// Rekap aset per item & per perangkat
use Modules\Asset\Services\RekapAset;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Master jadwal morning check (langkah 13.6)
use App\Models\JadwalMorningCheck;
// Model-model yang ditampilkan
use Modules\Agenda\Models\Agenda;
use Modules\Asset\Models\Asset;
use App\Models\ChecklistItem;
use Modules\Kontrak\Models\Kontrak;
use Modules\Rutin\Models\MorningCheck;
use Modules\ProgramKerja\Models\ProgramKerja;
use Modules\Maintenance\Models\TiketMaintenance;
// Model perangkat jaringan (ringkasan jaringan di dashboard)
use Modules\Monitoring\Models\PerangkatJaringan;
// Model kasus penyalahgunaan internet (ringkasan jaringan di dashboard)
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;
// Layanan rekap laporan (angka bulan ini)
use Modules\Laporan\Services\LaporanJadwalKerja;
use Modules\Laporan\Services\LaporanMaintenance;
// Periode bulan berjalan untuk rekap jadwal kerja
use Modules\Laporan\Support\Periode;
// Tipe response halaman view
use Illuminate\View\View;

// Controller dashboard ringkasan (CLAUDE.md bagian 6): tiket bulan ini, belum selesai, rata-rata respon,
// checklist jadwal berjalan, tiket terbaru, kontrak segera berakhir, agenda terdekat, progres program kerja
class DashboardController extends Controller
{
    // Halaman dashboard
    public function index(): View
    {
        // Grup tanpa izin dashboard: halaman sambutan tanpa data (bukan 403, karena ini halaman pertama setelah login)
        if (! request()->user()->boleh('dashboard', 'lihat')) {
            // Tampilkan sambutan
            return view('dashboard::dashboard-sambutan');
        }

        // Rekap tiket bulan ini (memakai service laporan supaya angkanya sama dengan Laporan Bulanan)
        $laporan = new LaporanMaintenance(now()->year, now()->month);
        // Ringkasan bulan ini
        $ringkasan = $laporan->ringkasan();

        // Tiket yang belum selesai (semua bulan), dihitung per status di database
        $belumSelesai = TiketMaintenance::query()->toBase()->whereIn('status', ['antri', 'dikerjakan'])
            // Jumlah per status
            ->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status');

        // Jadwal morning check yang sedang berjalan (null kalau tidak ada jadwal aktif)
        $jadwal = JadwalMorningCheck::padaWaktu();
        // Tanggal jadwal (03.00 = jadwal terakhir kemarin)
        $tanggalJadwal = JadwalMorningCheck::tanggalUntuk();
        // Item checklist aktif
        $items = ChecklistItem::aktif()->orderBy('urutan')->get(['id', 'nama']);
        // Catatan checklist jadwal ini, kunci = id item (tanpa jadwal aktif: kosong, tanpa query)
        $catatan = $jadwal ? MorningCheck::with('petugas:id,nama')->whereDate('tanggal', $tanggalJadwal)->where('jadwal_morning_check_id', $jadwal->id)->get()->keyBy('checklist_item_id') : collect();

        // Rekap aset (8 Des 2026, RekapAset): PER ITEM dari Asset IT (semua status) dan PER PERANGKAT kondisi baik dari Asset per Unit
        $rekapAset = new RekapAset();
        // Total per item: aktif / rusak / tidak aktif (tidak aktif + cadangan)
        $totalItem = RekapAset::totalItem($rekapAset->perItem());
        // Perangkat kondisi baik per jenis semua unit kerja, mis. Komputer 85, Printer 40 (Komputer = 1 set CPU + komponen)
        $inventaris = $rekapAset->totalPerangkat()->mapWithKeys(fn ($r) => [$r->perangkat => $r->jumlah]);

        // Ringkasan jaringan (Tahap 9.5), hanya kalau boleh melihat modulnya. Masing-masing 1 query GROUP BY, tanpa SSH
        $pengguna = request()->user();
        // Status perangkat dari hasil pemantauan terakhir: [online => n, offline => n, belum_dicek => n]
        $perangkat = $pengguna->boleh('monitoring', 'lihat')
            ? PerangkatJaringan::query()->toBase()->where('is_active', true)->whereNull('deleted_at')->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status')
            : null;
        // Kasus penyalahgunaan internet: [aktif => n, terverifikasi => n] (yang belum dibuka)
        $penyalahgunaan = $pengguna->boleh('penyalahgunaan', 'lihat')
            ? PenyalahgunaanInternet::query()->toBase()->whereNull('deleted_at')->whereIn('status', ['aktif', 'terverifikasi'])->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status')
            : null;

        // Rekapitulasi jadwal kerja per SDM akumulasi tahun berjalan (1 Jan – 31 Des, otomatis reset saat berganti tahun)
        $laporanJadwal = new LaporanJadwalKerja(Periode::tahun(now()->year));

        // Tampilkan view
        return view('dashboard::dashboard', [
            // Ringkasan jaringan (null = tidak boleh melihat, kartu disembunyikan)
            'jaringan' => [
                // Perangkat per status
                'perangkat' => $perangkat !== null ? ['online' => (int) ($perangkat['online'] ?? 0), 'offline' => (int) ($perangkat['offline'] ?? 0), 'belum' => (int) ($perangkat['belum_dicek'] ?? 0)] : null,
                // Kasus belum dibuka per status
                'penyalahgunaan' => $penyalahgunaan !== null ? ['aktif' => (int) ($penyalahgunaan['aktif'] ?? 0), 'terverifikasi' => (int) ($penyalahgunaan['terverifikasi'] ?? 0)] : null,
            ],
            // Nama bulan ini dan bulan lalu
            'namaBulan' => now()->translatedFormat('F'),
            // Nama bulan lalu
            'namaBulanLalu' => now()->subMonthNoOverflow()->translatedFormat('F'),
            // Ringkasan tiket bulan ini
            'ringkasan' => $ringkasan,
            // Belum selesai: antri dan dikerjakan
            'belumSelesai' => ['antri' => (int) ($belumSelesai['antri'] ?? 0), 'dikerjakan' => (int) ($belumSelesai['dikerjakan'] ?? 0)],
            // 5 tiket terbaru (eager load)
            'tiketTerbaru' => TiketMaintenance::with(['unit:id,nama', 'perangkat:id,nama', 'petugas:id,nama'])->latest('panggil_at')->limit(5)->get(),
            // Jadwal berjalan (null = belum ada jadwal aktif)
            'jadwal' => $jadwal,
            // Item checklist
            'items' => $items,
            // Catatan checklist
            'catatan' => $catatan,
            // Perangkat kondisi baik per jenis (Asset per Unit)
            'inventaris' => $inventaris,
            // Total per item (Asset IT)
            'totalItem' => $totalItem,
            // 5 kontrak yang belum berakhir, paling cepat berakhir di atas
            'kontrak' => Kontrak::whereDate('tgl_berakhir', '>=', today())->orderBy('tgl_berakhir')->limit(5)->get(),
            // 5 agenda terjadwal terdekat
            'agenda' => Agenda::where('status', 'terjadwal')->whereDate('tanggal', '>=', today())->orderBy('tanggal')->orderBy('jam')->limit(5)->get(),
            // Rekapitulasi jadwal kerja per SDM bulan ini (semua 4 jenis tampil)
            'rekapJadwalSdm' => $laporanJadwal->perSdm(),
            'ringkasanJadwal' => $laporanJadwal->ringkasan(),
            // Program kerja tahun ini beserta kegiatan (untuk progres tertimbang) dan PIC
            'program' => ProgramKerja::with(['pic:id,nama', 'kegiatan:id,program_kerja_id,bobot,progres'])->where('tahun', now()->year)->orderBy('tgl_mulai')->get(),
        ]);
    }
}
