<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Pembaca periode ?bulan=&tahun=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Ekspor Excel laporan rutin
use Modules\Laporan\Exports\LaporanRutinExport;
// Layanan rekap laporan rutin
use Modules\Laporan\Services\LaporanRutin;
// Model checklist (tanggal data paling awal)
use Modules\Rutin\Models\MorningCheck;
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

// Controller Laporan Pekerjaan Rutin (langkah 10.4): halaman, ekspor Excel, cetak PDF. Hak akses modul laporan_rutin.
class LaporanRutinController extends Controller
{
    // Pembaca periode
    use AmbilPeriode;

    // Halaman laporan bulan terpilih
    public function index(Request $request): View
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Tampilkan view dengan semua rekap
        return view('laporan::rutin.index', $this->dataLaporan($laporan) + [
            // Pilihan tahun dari data checklist paling awal
            'pilihanTahun' => $this->pilihanTahun(MorningCheck::min('tanggal')),
        ]);
    }

    // Unduh Excel (satu sheet per rekap + daftar temuan)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Nama file, mis. laporan-rutin-2026-11.xlsx
        return Excel::download(new LaporanRutinExport($laporan), 'laporan-rutin-'.$laporan->awal->format('Y-m').'.xlsx');
    }

    // Cetak PDF A4: ringkasan + kepatuhan + rekap + tanda tangan, lampiran daftar temuan
    public function pdf(Request $request): Response
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Buat PDF dari view
        return Pdf::loadView('laporan::pdf.laporan-rutin', $this->dataLaporan($laporan) + [
            // Daftar temuan untuk lampiran
            'daftarTemuan' => $laporan->daftarTemuan(),
            // Akun yang mencetak (kolom "Dibuat oleh")
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-rutin-'.$laporan->awal->format('Y-m').'.pdf');
    }

    // Data yang dipakai halaman & PDF
    private function dataLaporan(LaporanRutin $laporan): array
    {
        // Semua rekap
        return [
            // Objek laporan (periode)
            'laporan' => $laporan,
            // Kotak ringkasan
            'ringkasan' => $laporan->ringkasan(),
            // Grid kepatuhan (format sama dengan KepatuhanRutin)
            'rekap' => $laporan->kepatuhan(),
            // Per petugas
            'perPetugas' => $laporan->perPetugas(),
            // Per item checklist
            'perItem' => $laporan->perItem(),
            // Shift terlewat
            'shiftTerlewat' => $laporan->shiftTerlewat(),
            // Temuan per unit
            'temuanPerUnit' => $laporan->temuanPerUnit(),
        ];
    }

    // Buat layanan rekap dari ?bulan=&tahun=
    private function laporanDari(Request $request): LaporanRutin
    {
        // Periode yang sudah dirapikan
        [$tahun, $bulan] = $this->periodeDari($request);

        // Layanan rekap
        return new LaporanRutin($tahun, $bulan);
    }
}
