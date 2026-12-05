<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Pembaca periode ?bulan=&tahun=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Ekspor Excel laporan asset care
use Modules\Laporan\Exports\LaporanAssetCareExport;
// Layanan rekap laporan asset care
use Modules\Laporan\Services\LaporanAssetCare;
// Model asset care (tanggal data paling awal)
use Modules\AssetCare\Models\AssetCare;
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

// Controller Laporan Asset Care (langkah 10.6): halaman, ekspor Excel, cetak PDF. Hak akses modul laporan_asset_care.
class LaporanAssetCareController extends Controller
{
    // Pembaca periode
    use AmbilPeriode;

    // Halaman laporan untuk rentang tanggal terpilih
    public function index(Request $request): View
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Tampilkan view dengan semua rekap
        return view('laporan::asset-care.index', $this->dataLaporan($laporan));
    }

    // Unduh Excel (satu sheet per rekap)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Nama file, mis. laporan-asset-care-2026-11.xlsx
        return Excel::download(new LaporanAssetCareExport($laporan), 'laporan-asset-care-'.$laporan->periode->slug().'.xlsx');
    }

    // Cetak PDF A4: ringkasan + per unit + per petugas + tanda tangan, lampiran daftar perawatan + titik belum dirawat
    public function pdf(Request $request): Response
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Buat PDF dari view
        return Pdf::loadView('laporan::pdf.laporan-asset-care', $this->dataLaporan($laporan) + [
            // Akun yang mencetak (kolom "Dibuat oleh")
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-asset-care-'.$laporan->periode->slug().'.pdf');
    }

    // Data yang dipakai halaman & PDF
    private function dataLaporan(LaporanAssetCare $laporan): array
    {
        // Semua rekap
        return [
            // Objek laporan (periode)
            'laporan' => $laporan,
            // Kotak ringkasan
            'ringkasan' => $laporan->ringkasan(),
            // Per unit
            'perUnit' => $laporan->perUnit(),
            // Per petugas
            'perPetugas' => $laporan->perPetugas(),
            // Titik belum dirawat
            'titikBelum' => $laporan->titikBelumDirawat(),
            // Daftar perawatan
            'daftarPerawatan' => $laporan->daftarPerawatan(),
        ];
    }

    // Buat layanan rekap dari ?awal=&akhir= (alamat lama ?bulan=&tahun= = bulan penuh)
    private function laporanDari(Request $request): LaporanAssetCare
    {
        // Layanan rekap untuk periode itu
        return new LaporanAssetCare($this->periodeDari($request));
    }
}
