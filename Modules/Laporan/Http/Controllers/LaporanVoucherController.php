<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Pembaca periode ?bulan=&tahun=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Ekspor Excel laporan voucher
use Modules\Laporan\Exports\LaporanVoucherExport;
// Layanan rekap laporan voucher
use Modules\Laporan\Services\LaporanVoucher;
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

// Controller Laporan Voucher Hotspot (langkah 10.7): halaman, ekspor Excel, cetak PDF. Hak akses modul laporan_voucher.
class LaporanVoucherController extends Controller
{
    // Pembaca periode
    use AmbilPeriode;

    // Halaman laporan untuk rentang tanggal terpilih
    public function index(Request $request): View
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Tampilkan view dengan semua rekap
        return view('laporan::voucher.index', $this->dataLaporan($laporan) + [
            // Daftar voucher bulan ini, 25 per halaman (filter periode ikut di tautan halaman)
            'daftar' => $laporan->queryDaftar()->paginate(25)->withQueryString(),
        ]);
    }

    // Unduh Excel (satu sheet per rekap)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Nama file, mis. laporan-voucher-hotspot-2026-11.xlsx
        return Excel::download(new LaporanVoucherExport($laporan), 'laporan-voucher-hotspot-'.$laporan->periode->slug().'.xlsx');
    }

    // Cetak PDF A4: ringkasan + per profil + per pembuat + per hari + tanda tangan, lampiran daftar voucher
    public function pdf(Request $request): Response
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Buat PDF dari view
        return Pdf::loadView('laporan::pdf.laporan-voucher', $this->dataLaporan($laporan) + [
            // Daftar voucher lengkap untuk lampiran (tanpa password)
            'daftar' => $laporan->queryDaftar()->get(),
            // Akun yang mencetak (kolom "Dibuat oleh")
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-voucher-hotspot-'.$laporan->periode->slug().'.pdf');
    }

    // Data yang dipakai halaman & PDF
    private function dataLaporan(LaporanVoucher $laporan): array
    {
        // Semua rekap
        return [
            // Objek laporan (periode)
            'laporan' => $laporan,
            // Kotak ringkasan
            'ringkasan' => $laporan->ringkasan(),
            // Per profil
            'perProfil' => $laporan->perProfil(),
            // Per petugas pembuat
            'perPembuat' => $laporan->perPembuat(),
            // Tren per hari / minggu / bulan
            'tren' => $laporan->tren(),
        ];
    }

    // Buat layanan rekap dari ?awal=&akhir= (alamat lama ?bulan=&tahun= = bulan penuh)
    private function laporanDari(Request $request): LaporanVoucher
    {
        // Layanan rekap untuk periode itu
        return new LaporanVoucher($this->periodeDari($request));
    }
}
