<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Pembaca periode ?bulan=&tahun=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Ekspor Excel laporan platform internet
use Modules\Laporan\Exports\LaporanDnsExport;
// Layanan rekap laporan platform internet
use Modules\Laporan\Services\LaporanDns;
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

// Controller Laporan Platform Internet (langkah 10.10): halaman, ekspor Excel, cetak PDF. Hak akses modul laporan_dns.
// Sumber data: tabel log_dns_ringkasan (diisi "php artisan log-dns:ringkas"), bukan file log mentah.
class LaporanDnsController extends Controller
{
    // Pembaca periode
    use AmbilPeriode;

    // Halaman laporan untuk rentang tanggal terpilih
    public function index(Request $request): View
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Tampilkan view dengan semua rekap
        return view('laporan::dns.index', $this->dataLaporan($laporan));
    }

    // Unduh Excel (satu sheet per rekap)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Nama file, mis. laporan-platform-internet-2026-11.xlsx
        return Excel::download(new LaporanDnsExport($laporan), 'laporan-platform-internet-'.$laporan->periode->slug().$this->akhiranSegmen($laporan).'.xlsx');
    }

    // Cetak PDF A4: ringkasan + per platform + per unit + PC teratas + per bulan + tanda tangan, lampiran unit × platform
    public function pdf(Request $request): Response
    {
        // Layanan rekap
        $laporan = $this->laporanDari($request);

        // Buat PDF dari view
        return Pdf::loadView('laporan::pdf.laporan-dns', $this->dataLaporan($laporan) + [
            // Rincian unit × platform untuk lampiran
            'unitPlatform' => $laporan->unitPlatform(),
            // Akun yang mencetak (kolom "Dibuat oleh")
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-platform-internet-'.$laporan->periode->slug().$this->akhiranSegmen($laporan).'.pdf');
    }

    // Data yang dipakai halaman & PDF
    private function dataLaporan(LaporanDns $laporan): array
    {
        // Semua rekap
        return [
            // Objek laporan (periode)
            'laporan' => $laporan,
            // Kotak ringkasan
            'ringkasan' => $laporan->ringkasan(),
            // Per platform
            'perPlatform' => $laporan->perPlatform(),
            // Per unit + 3 platform teratas
            'perUnit' => $laporan->perUnit(),
            // PC dengan platform berisiko terbanyak
            'ipTeratas' => $laporan->ipTeratas(),
            // Tren per hari / minggu / bulan
            'tren' => $laporan->tren(),
        ];
    }

    // Akhiran nama file kalau satu segmen dipilih, mis. "-segmen-10.11.12"; semua segmen = kosong
    private function akhiranSegmen(LaporanDns $laporan): string
    {
        // Segmen terpilih
        return $laporan->segmenTerpilih() ? '-segmen-'.$laporan->segmenTerpilih() : '';
    }

    // Buat layanan rekap dari ?awal=&akhir= (alamat lama ?bulan=&tahun= = bulan penuh)
    private function laporanDari(Request $request): LaporanDns
    {
        // Layanan rekap untuk periode itu
        return (new LaporanDns($this->periodeDari($request)))
            // Filter segmen /24 (opsional, nilai di luar daftar config diabaikan)
            ->segmen($request->query('segmen'));
    }
}
