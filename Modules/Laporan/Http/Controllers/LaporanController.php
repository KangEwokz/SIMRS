<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Class ekspor Excel laporan
use Modules\Laporan\Exports\LaporanMaintenanceExport;
// Pembaca periode ?awal=&akhir= (bawaan hari ini, maks. 1 tahun)
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Pembuat PDF (dompdf)
use Barryvdh\DomPDF\Facade\Pdf;
// Tipe response umum (PDF)
use Illuminate\Http\Response;
// Facade Laravel Excel
use Maatwebsite\Excel\Facades\Excel;
// Tipe response file unduhan
use Symfony\Component\HttpFoundation\BinaryFileResponse;
// Layanan penghitung rekap laporan
use Modules\Laporan\Services\LaporanMaintenance;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller Laporan Maintenance: halaman rekap, ekspor Excel, cetak PDF untuk rentang tanggal awal – akhir (10.11)
class LaporanController extends Controller
{
    // Pembaca periode
    use AmbilPeriode;

    // Halaman rekap bulanan
    public function index(Request $request): View
    {
        // Layanan laporan untuk bulan + tahun terpilih
        $laporan = $this->laporanDari($request);

        // Tampilkan view laporan dengan semua rekap
        return view('laporan::laporan.index', [
            // Objek laporan (tahun, bulan, nama periode)
            'laporan' => $laporan,
            // Ringkasan angka
            'ringkasan' => $laporan->ringkasan(),
            // Rekap per unit
            'perUnit' => $laporan->perUnit(),
            // Rekap per perangkat
            'perPerangkat' => $laporan->perPerangkat(),
            // Rekap per kategori
            'perKategori' => $laporan->perKategori(),
            // Rekap per petugas
            'perPetugas' => $laporan->perPetugas(),
            // Rekap per status
            'perStatus' => $laporan->perStatus(),
            // Rekap per jenis proses
            'perJenisProses' => $laporan->perJenisProses(),
            // Tren per hari / minggu / bulan
            'tren' => $laporan->tren(),
            // Top 10 aset
            'topAset' => $laporan->topAset(),
        ]);
    }

    // Unduh laporan dalam format Excel (satu sheet per rekap + daftar tiket)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan laporan untuk bulan + tahun terpilih
        $laporan = $this->laporanDari($request);

        // Unduh file, mis. laporan-maintenance-2026-10.xlsx / laporan-maintenance-2026-12-05.xlsx
        return Excel::download(new LaporanMaintenanceExport($laporan), 'laporan-maintenance-'.$laporan->periode->slug().'.xlsx');
    }

    // Cetak laporan dalam format PDF (ringkasan + grafik + tanda tangan, lampiran daftar tiket)
    public function pdf(Request $request): Response
    {
        // Layanan laporan untuk bulan + tahun terpilih
        $laporan = $this->laporanDari($request);

        // Buat PDF A4 dari view pdf/laporan-maintenance dengan semua rekap
        return Pdf::loadView('laporan::pdf.laporan-maintenance', [
            // Objek laporan
            'laporan' => $laporan,
            // Ringkasan angka
            'ringkasan' => $laporan->ringkasan(),
            // Rekap-rekap
            'perUnit' => $laporan->perUnit(),
            'perPerangkat' => $laporan->perPerangkat(),
            'perKategori' => $laporan->perKategori(),
            'perPetugas' => $laporan->perPetugas(),
            'perStatus' => $laporan->perStatus(),
            'perJenisProses' => $laporan->perJenisProses(),
            'tren' => $laporan->tren(),
            'topAset' => $laporan->topAset(),
            // Daftar tiket untuk lampiran
            'daftarTiket' => $laporan->daftarTiket(),
            // Akun yang mencetak (kolom "Dibuat oleh")
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-maintenance-'.$laporan->periode->slug().'.pdf');
    }

    // Buat objek laporan dari ?awal=&akhir= (alamat lama ?bulan=&tahun= = bulan penuh)
    protected function laporanDari(Request $request): LaporanMaintenance
    {
        // Layanan rekap untuk periode itu
        return new LaporanMaintenance($this->periodeDari($request));
    }
}
