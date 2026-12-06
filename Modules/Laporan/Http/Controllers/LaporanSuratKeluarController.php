<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Pembaca periode ?awal=&akhir=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Ekspor Excel (sheet bagian sama dengan Rekap IT)
use Modules\Laporan\Exports\LaporanRekapItExport;
// Layanan Rekap IT (penyusun bagian Surat Keluar)
use Modules\Laporan\Services\LaporanRekapIt;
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

// Controller Laporan Surat Keluar (R10 7 Des 2026): halaman, Excel, PDF. Isinya PERSIS bagian "Surat Keluar" di Laporan Rekap IT
// (satu penyusun: LaporanRekapIt::suratKeluar()). Hak akses modul laporan_surat_keluar.
class LaporanSuratKeluarController extends Controller
{
    // Pembaca periode
    use AmbilPeriode;

    // Halaman laporan untuk rentang tanggal terpilih
    public function index(Request $request): View
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Tampilkan bagian yang sama dengan Rekap IT
        return view('laporan::surat-keluar.index', ['laporan' => $laporan, 'b' => $laporan->suratKeluar()]);
    }

    // Unduh Excel (sheet Ringkasan periode + sheet Surat Keluar)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Nama file, mis. laporan-surat-keluar-2026-12.xlsx
        return Excel::download(new LaporanRekapItExport($laporan, [$laporan->suratKeluar()]), 'laporan-surat-keluar-'.$laporan->periode->slug().'.xlsx');
    }

    // Cetak PDF A4 ber-kop + tanda tangan (dokumen yang sama dengan Rekap IT, satu bagian)
    public function pdf(Request $request): Response
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Buat PDF dari view dokumen Rekap IT
        return Pdf::loadView('laporan::rekap-it.dokumen', [
            // Objek laporan (periode)
            'laporan' => $laporan,
            // Hanya bagian Surat Keluar
            'bagian' => [$laporan->suratKeluar()],
            // Judul dokumen
            'judulDokumen' => 'Laporan Surat Keluar',
            // Akun yang mencetak
            'pembuat' => $request->user(),
            // Bukan Print out browser
            'modeBrowser' => false,
        ])->setPaper('a4')->stream('laporan-surat-keluar-'.$laporan->periode->slug().'.pdf');
    }

    // Buat layanan rekap dari ?awal=&akhir= (alamat lama ?bulan=&tahun= = bulan penuh)
    private function laporanDari(Request $request): LaporanRekapIt
    {
        // Layanan rekap untuk periode itu
        return new LaporanRekapIt($this->periodeDari($request));
    }
}
