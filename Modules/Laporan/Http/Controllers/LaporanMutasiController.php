<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Pembaca periode ?bulan=&tahun=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Ekspor Excel laporan mutasi
use Modules\Laporan\Exports\LaporanMutasiExport;
// Layanan rekap laporan mutasi
use Modules\Laporan\Services\LaporanMutasi;
// Model mutasi (tanggal data paling awal)
use Modules\Asset\Models\AssetMutasi;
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

// Controller Laporan Mutasi Asset (langkah 10.5): halaman, ekspor Excel, cetak PDF. Hak akses modul laporan_mutasi.
class LaporanMutasiController extends Controller
{
    // Pembaca periode
    use AmbilPeriode;

    // Halaman laporan bulan terpilih
    public function index(Request $request): View
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Tampilkan view dengan semua rekap
        return view('laporan::mutasi.index', $this->dataLaporan($laporan) + [
            // Pilihan tahun dari mutasi paling awal
            'pilihanTahun' => $this->pilihanTahun(AssetMutasi::min('tanggal')),
        ]);
    }

    // Unduh Excel (satu sheet per rekap)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Nama file, mis. laporan-mutasi-asset-2026-11.xlsx
        return Excel::download(new LaporanMutasiExport($laporan), 'laporan-mutasi-asset-'.$laporan->awal->format('Y-m').'.xlsx');
    }

    // Cetak PDF A4: ringkasan + daftar mutasi + per unit + tanda tangan, lampiran kondisi aset
    public function pdf(Request $request): Response
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Buat PDF dari view
        return Pdf::loadView('laporan::pdf.laporan-mutasi', $this->dataLaporan($laporan) + [
            // Akun yang mencetak (kolom "Dibuat oleh")
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-mutasi-asset-'.$laporan->awal->format('Y-m').'.pdf');
    }

    // Data yang dipakai halaman & PDF
    private function dataLaporan(LaporanMutasi $laporan): array
    {
        // Semua rekap
        return [
            // Objek laporan (periode)
            'laporan' => $laporan,
            // Kotak ringkasan
            'ringkasan' => $laporan->ringkasan(),
            // Daftar mutasi
            'daftarMutasi' => $laporan->daftarMutasi(),
            // Masuk / keluar per unit
            'mutasiPerUnit' => $laporan->mutasiPerUnit(),
            // Kondisi aset per unit
            'kondisiPerUnit' => $laporan->kondisiPerUnit(),
            // Aset rusak & tidak aktif
            'asetBermasalah' => $laporan->asetBermasalah(),
        ];
    }

    // Buat layanan rekap dari ?bulan=&tahun=
    private function laporanDari(Request $request): LaporanMutasi
    {
        // Periode yang sudah dirapikan
        [$tahun, $bulan] = $this->periodeDari($request);

        // Layanan rekap
        return new LaporanMutasi($tahun, $bulan);
    }
}
