<?php

// Lokasi controller di dalam modul Laporan
namespace Modules\Laporan\Http\Controllers;

// Controller dasar
use App\Http\Controllers\Controller;
// Pembuat PDF (dompdf)
use Barryvdh\DomPDF\Facade\Pdf;
// Request HTTP
use Illuminate\Http\Request;
// Response umum (PDF)
use Illuminate\Http\Response;
// Response halaman view
use Illuminate\View\View;
// Facade Laravel Excel
use Maatwebsite\Excel\Facades\Excel;
// Ekspor Excel Laporan Rekapitulasi Jadwal Kerja
use Modules\Laporan\Exports\LaporanJadwalKerjaExport;
// Pembaca periode ?awal=&akhir=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Layanan rekap Laporan Rekapitulasi Jadwal Kerja
use Modules\Laporan\Services\LaporanJadwalKerja;
// Response unduh file Excel
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Controller Laporan Rekapitulasi Jadwal Kerja: halaman web, ekspor Excel, dan cetak PDF ber-kop.
// Hak akses modul laporan_jadwal_kerja (lihat, cetak, ekspor).
class LaporanJadwalKerjaController extends Controller
{
    use AmbilPeriode;

    // Halaman laporan untuk rentang tanggal terpilih
    public function index(Request $request): View
    {
        $laporan = $this->laporanDari($request);

        return view('laporan::jadwal-kerja.index', $this->dataLaporan($laporan) + [
            'daftar' => $laporan->queryDaftar()->paginate(25)->withQueryString(),
        ]);
    }

    // Unduh Excel (Ringkasan, Per SDM, Tren, Rincian)
    public function excel(Request $request): BinaryFileResponse
    {
        $laporan = $this->laporanDari($request);

        return Excel::download(
            new LaporanJadwalKerjaExport($laporan),
            'laporan-rekapitulasi-jadwal-kerja-'.$laporan->periode->slug().'.xlsx'
        );
    }

    // Cetak PDF A4 ber-kop: ringkasan 4 jenis + tabel per SDM + tanda tangan + lampiran rincian tanggal
    public function pdf(Request $request): Response
    {
        $laporan = $this->laporanDari($request);

        return Pdf::loadView('laporan::pdf.laporan-jadwal-kerja', $this->dataLaporan($laporan) + [
            'daftar' => $laporan->queryDaftar()->get(),
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-rekapitulasi-jadwal-kerja-'.$laporan->periode->slug().'.pdf');
    }

    // Data bersama halaman & PDF
    private function dataLaporan(LaporanJadwalKerja $laporan): array
    {
        return [
            'laporan' => $laporan,
            'ringkasan' => $laporan->ringkasan(),
            'perJenis' => $laporan->perJenis(),
            'perSdm' => $laporan->perSdm(),
            'ringkasanPerSdm' => $laporan->ringkasanPerSdm(),
            'tahunPerSdm' => $laporan->tahunPerSdm(),
            'tren' => $laporan->tren(),
        ];
    }

    // Buat layanan rekap dari rentang tanggal request
    private function laporanDari(Request $request): LaporanJadwalKerja
    {
        return new LaporanJadwalKerja($this->periodeDari($request));
    }
}
