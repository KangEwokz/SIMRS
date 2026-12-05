<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Pembaca periode ?awal=&akhir=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Ekspor Excel Laporan Rekap IT
use Modules\Laporan\Exports\LaporanRekapItExport;
// Ekspor PowerPoint Laporan Rekap IT (langkah 10.14)
use Modules\Laporan\Exports\LaporanRekapItPpt;
// Layanan Laporan Rekap IT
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

// Controller Laporan Rekap IT (langkah 10.13): halaman, Print out (cetak browser), PDF ber-kop, Excel, PPT (10.14).
// Hak akses modul laporan_rekap_it: lihat = halaman, cetak = Print out & PDF, ekspor = Excel & PPT.
class LaporanRekapItController extends Controller
{
    // Pembaca periode
    use AmbilPeriode;

    // Halaman rekap untuk rentang tanggal terpilih
    public function index(Request $request): View
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Tampilkan view
        return view('laporan::rekap-it.index', ['laporan' => $laporan, 'bagian' => $laporan->bagian()]);
    }

    // Print out: dokumen yang sama dengan PDF, ditampilkan di browser lalu dialog cetak dibuka otomatis
    public function cetak(Request $request): View
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // View dokumen dengan mode browser
        return view('laporan::rekap-it.dokumen', $this->dataDokumen($laporan, $request) + ['modeBrowser' => true]);
    }

    // PDF A4 ber-kop: ringkasan pembanding + rekap & grafik per modul + tanda tangan
    public function pdf(Request $request): Response
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Buat PDF dari view yang sama dengan Print out
        return Pdf::loadView('laporan::rekap-it.dokumen', $this->dataDokumen($laporan, $request) + ['modeBrowser' => false])
            // Kertas A4 tegak
            ->setPaper('a4')
            // Tampilkan di tab baru, mis. laporan-rekap-it-2026-11.pdf
            ->stream('laporan-rekap-it-'.$laporan->periode->slug().'.pdf');
    }

    // Unduh Excel (sheet Ringkasan + satu sheet per modul)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Nama file, mis. laporan-rekap-it-2026.xlsx
        return Excel::download(new LaporanRekapItExport($laporan), 'laporan-rekap-it-'.$laporan->periode->slug().'.xlsx');
    }

    // Unduh PowerPoint (langkah 10.14): sampul, ringkasan, satu slide per modul dengan grafik asli yang bisa diedit
    public function ppt(Request $request): BinaryFileResponse
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);
        // Nama file sementara unik di folder temp sistem
        $sementara = tempnam(sys_get_temp_dir(), 'rekap-it');
        // Berkas kosong buatan tempnam tidak dipakai (penulis PPT butuh akhiran .pptx), hapus
        @unlink($sementara);
        // Path file presentasi
        $path = $sementara.'.pptx';
        // Susun & tulis presentasi (pembuat = akun yang mengekspor)
        (new LaporanRekapItPpt($laporan, $request->user()->name))->simpan($path);

        // Unduh, mis. laporan-rekap-it-2026-11.pptx; file sementara dihapus setelah terkirim
        return response()->download($path, 'laporan-rekap-it-'.$laporan->periode->slug().'.pptx', [
            // Jenis file PowerPoint
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ])->deleteFileAfterSend();
    }

    // Data dokumen (Print out & PDF)
    private function dataDokumen(LaporanRekapIt $laporan, Request $request): array
    {
        // Objek laporan, bagian, pembuat
        return [
            // Objek laporan (periode)
            'laporan' => $laporan,
            // Semua bagian
            'bagian' => $laporan->bagian(),
            // Akun yang mencetak (kolom "Dibuat oleh")
            'pembuat' => $request->user(),
        ];
    }

    // Buat layanan rekap dari ?awal=&akhir= (alamat lama ?bulan=&tahun= = bulan penuh)
    private function laporanDari(Request $request): LaporanRekapIt
    {
        // Layanan rekap untuk periode itu
        return new LaporanRekapIt($this->periodeDari($request));
    }
}
