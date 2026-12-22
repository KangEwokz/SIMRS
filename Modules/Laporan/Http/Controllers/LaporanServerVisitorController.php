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
// Ekspor Excel Laporan Server Visitor
use Modules\Laporan\Exports\LaporanServerVisitorExport;
// Pembaca periode ?awal=&akhir=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Layanan rekap Laporan Server Visitor
use Modules\Laporan\Services\LaporanServerVisitor;
// Response unduh file Excel
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Controller Laporan Server Visitor: halaman web, Print out (cetak browser), PDF ber-kop, dan Ekspor Excel.
// Hak akses modul laporan_server_visitor (lihat, cetak = Print out & PDF, ekspor = Excel).
class LaporanServerVisitorController extends Controller
{
    use AmbilPeriode;

    // Halaman laporan web
    public function index(Request $request): View
    {
        $laporan = $this->laporanDari($request);

        return view('laporan::server-visitor.index', $this->dataLaporan($laporan) + [
            'daftar' => $laporan->queryDaftar()->paginate(25)->withQueryString(),
        ]);
    }

    // Print out: dokumen A4 lanskap ber-kop untuk cetak langsung dari browser
    public function cetak(Request $request): View
    {
        $laporan = $this->laporanDari($request);

        return view('laporan::pdf.laporan-server-visitor', $this->dataLaporan($laporan) + [
            'daftar' => $laporan->queryDaftar()->get(),
            'pembuat' => $request->user(),
            'modeBrowser' => true,
        ]);
    }

    // Cetak PDF A4 lanskap ber-kop + TTD
    public function pdf(Request $request): Response
    {
        $laporan = $this->laporanDari($request);

        return Pdf::loadView('laporan::pdf.laporan-server-visitor', $this->dataLaporan($laporan) + [
            'daftar' => $laporan->queryDaftar()->get(),
            'pembuat' => $request->user(),
            'modeBrowser' => false,
        ])->setPaper('a4', 'landscape')->stream('laporan-server-visitor-'.$laporan->periode->slug().'.pdf');
    }

    // Unduh Excel multi-sheet (Ringkasan, Per Pendamping, Tren, Rincian Kunjungan)
    public function excel(Request $request): BinaryFileResponse
    {
        $laporan = $this->laporanDari($request);

        return Excel::download(
            new LaporanServerVisitorExport($laporan),
            'laporan-server-visitor-'.$laporan->periode->slug().'.xlsx'
        );
    }

    // Data bersama halaman, Print out, dan PDF
    private function dataLaporan(LaporanServerVisitor $laporan): array
    {
        return [
            'laporan' => $laporan,
            'ringkasan' => $laporan->ringkasan(),
            'perKategori' => $laporan->perKategori(),
            'perPendamping' => $laporan->perPendamping(),
            'tren' => $laporan->tren(),
        ];
    }

    // Buat layanan rekap dari rentang tanggal request
    private function laporanDari(Request $request): LaporanServerVisitor
    {
        return new LaporanServerVisitor($this->periodeDari($request));
    }
}
