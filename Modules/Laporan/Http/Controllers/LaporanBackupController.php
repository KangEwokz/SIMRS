<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Pembaca periode ?bulan=&tahun=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Ekspor Excel laporan catatan backup
use Modules\Laporan\Exports\LaporanBackupExport;
// Layanan rekap laporan catatan backup
use Modules\Laporan\Services\LaporanBackup;
// Model catatan backup (tanggal data paling awal)
use Modules\Backup\Models\CatatanBackup;
// Pembuat PDF (dompdf)
use Barryvdh\DomPDF\Facade\Pdf;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response umum (PDF)
use Illuminate\Http\Response;
// Tipe response halaman view
use Illuminate\View\View;
// Facade Laravel Excel
use Maatwebsite\Excel\Facades\Excel;
// Tipe response file unduhan
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Controller Laporan Catatan Backup (langkah 10.8): halaman, ekspor Excel, cetak PDF. Hak akses modul laporan_backup.
class LaporanBackupController extends Controller
{
    // Pembaca periode
    use AmbilPeriode;

    // Halaman laporan bulan terpilih
    public function index(Request $request): View
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Tampilkan view dengan semua rekap
        return view('laporan::backup.index', $this->dataLaporan($laporan) + [
            // Daftar backup bulan ini, 25 per halaman (filter periode ikut di tautan halaman)
            'daftar' => $laporan->queryDaftar()->paginate(25)->withQueryString(),
            // Pilihan tahun dari backup paling awal
            'pilihanTahun' => $this->pilihanTahun(CatatanBackup::min('tanggal')),
        ]);
    }

    // Unduh Excel (satu sheet per rekap)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Nama file, mis. laporan-catatan-backup-2026-11.xlsx
        return Excel::download(new LaporanBackupExport($laporan), 'laporan-catatan-backup-'.$laporan->awal->format('Y-m').'.xlsx');
    }

    // Cetak PDF A4: ringkasan + per hari + per petugas + per bulan + tanda tangan, lampiran daftar backup
    public function pdf(Request $request): Response
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Buat PDF dari view
        return Pdf::loadView('laporan::pdf.laporan-backup', $this->dataLaporan($laporan) + [
            // Daftar backup lengkap untuk lampiran
            'daftar' => $laporan->queryDaftar()->get(),
            // Akun yang mencetak (kolom "Dibuat oleh")
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-catatan-backup-'.$laporan->awal->format('Y-m').'.pdf');
    }

    // Data yang dipakai halaman & PDF
    private function dataLaporan(LaporanBackup $laporan): array
    {
        // Semua rekap
        return [
            // Objek laporan (periode)
            'laporan' => $laporan,
            // Kotak ringkasan
            'ringkasan' => $laporan->ringkasan(),
            // Per petugas
            'perPetugas' => $laporan->perPetugas(),
            // Per hari dalam bulan
            'perHari' => $laporan->perHari(),
            // Per bulan Jan–Des
            'perBulan' => $laporan->perBulan(),
        ];
    }

    // Buat layanan rekap dari ?bulan=&tahun=
    private function laporanDari(Request $request): LaporanBackup
    {
        // Periode yang sudah dirapikan
        [$tahun, $bulan] = $this->periodeDari($request);

        // Layanan rekap
        return new LaporanBackup($tahun, $bulan);
    }
}
