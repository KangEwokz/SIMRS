<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Pembaca periode ?bulan=&tahun=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Ekspor Excel laporan jaringan
use Modules\Laporan\Exports\LaporanJaringanExport;
// Layanan rekap laporan jaringan
use Modules\Laporan\Services\LaporanJaringan;
// Model kasus (tanggal data paling awal)
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;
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

// Controller Laporan Jaringan & Server (langkah 10.9): halaman, ekspor Excel, cetak PDF. Hak akses modul laporan_jaringan.
class LaporanJaringanController extends Controller
{
    // Pembaca periode
    use AmbilPeriode;

    // Halaman laporan bulan terpilih
    public function index(Request $request): View
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Tampilkan view dengan semua rekap
        return view('laporan::jaringan.index', $this->dataLaporan($laporan) + [
            // Pilihan tahun dari kasus paling awal
            'pilihanTahun' => $this->pilihanTahun(PenyalahgunaanInternet::min('ditindak_at')),
        ]);
    }

    // Unduh Excel (satu sheet per rekap)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Nama file, mis. laporan-jaringan-server-2026-11.xlsx
        return Excel::download(new LaporanJaringanExport($laporan), 'laporan-jaringan-server-'.$laporan->awal->format('Y-m').'.xlsx');
    }

    // Cetak PDF A4: penyalahgunaan + perangkat + voucher + tanda tangan, lampiran daftar kasus & perangkat
    public function pdf(Request $request): Response
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Buat PDF dari view
        return Pdf::loadView('laporan::pdf.laporan-jaringan', $this->dataLaporan($laporan) + [
            // Akun yang mencetak (kolom "Dibuat oleh")
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-jaringan-server-'.$laporan->awal->format('Y-m').'.pdf');
    }

    // Data yang dipakai halaman & PDF
    private function dataLaporan(LaporanJaringan $laporan): array
    {
        // Laporan voucher periode yang sama
        $voucher = $laporan->voucher();

        // Semua rekap
        return [
            // Objek laporan (periode)
            'laporan' => $laporan,
            // Ringkasan kasus
            'kasus' => $laporan->ringkasanKasus(),
            // Kasus per unit
            'kasusPerUnit' => $laporan->kasusPerUnit(),
            // Kasus per platform
            'kasusPerPlatform' => $laporan->kasusPerPlatform(),
            // Kasus per bulan
            'kasusPerBulan' => $laporan->kasusPerBulan(),
            // Pelaku berulang (NIK)
            'pelakuBerulang' => $laporan->pelakuBerulang(),
            // PC berulang (IP)
            'ipBerulang' => $laporan->ipBerulang(),
            // Daftar kasus
            'daftarKasus' => $laporan->daftarKasus(),
            // Rekap perangkat
            'rekapPerangkat' => $laporan->rekapPerangkat(),
            // Daftar perangkat
            'daftarPerangkat' => $laporan->daftarPerangkat(),
            // Ringkasan voucher
            'voucher' => $voucher->ringkasan(),
            // Voucher per profil
            'voucherPerProfil' => $voucher->perProfil(),
        ];
    }

    // Buat layanan rekap dari ?bulan=&tahun=
    private function laporanDari(Request $request): LaporanJaringan
    {
        // Periode yang sudah dirapikan
        [$tahun, $bulan] = $this->periodeDari($request);

        // Layanan rekap
        return new LaporanJaringan($tahun, $bulan);
    }
}
