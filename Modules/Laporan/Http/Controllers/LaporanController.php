<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Laporan\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Class ekspor Excel laporan
use Modules\Laporan\Exports\LaporanMaintenanceExport;
// Model tiket (untuk tahun data paling awal)
use Modules\Maintenance\Models\TiketMaintenance;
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

// Controller laporan bulanan maintenance: halaman rekap, ekspor Excel, cetak PDF
class LaporanController extends Controller
{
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
            // Total per bulan dalam setahun
            'perBulan' => $laporan->perBulan(),
            // Top 10 aset
            'topAset' => $laporan->topAset(),
            // Pilihan tahun: dari tahun data paling awal sampai tahun ini
            'pilihanTahun' => range((int) (TiketMaintenance::min('panggil_at') ? substr(TiketMaintenance::min('panggil_at'), 0, 4) : now()->year), now()->year),
        ]);
    }

    // Unduh laporan dalam format Excel (satu sheet per rekap + daftar tiket)
    public function excel(Request $request): BinaryFileResponse
    {
        // Layanan laporan untuk bulan + tahun terpilih
        $laporan = $this->laporanDari($request);

        // Unduh file, mis. laporan-maintenance-2026-10.xlsx
        return Excel::download(new LaporanMaintenanceExport($laporan), 'laporan-maintenance-'.$laporan->awal->format('Y-m').'.xlsx');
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
            'perBulan' => $laporan->perBulan(),
            'topAset' => $laporan->topAset(),
            // Daftar tiket untuk lampiran
            'daftarTiket' => $laporan->daftarTiket(),
            // Akun yang mencetak (kolom "Dibuat oleh")
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-maintenance-'.$laporan->awal->format('Y-m').'.pdf');
    }

    // Buat objek laporan dari parameter ?bulan=10&tahun=2026 (bawaan: bulan dan tahun ini)
    protected function laporanDari(Request $request): LaporanMaintenance
    {
        // Bulan 1–12, selain itu pakai bulan ini
        $bulan = $request->integer('bulan', now()->month);
        // Tahun 2000–2100, selain itu pakai tahun ini
        $tahun = $request->integer('tahun', now()->year);

        // Rapikan nilai di luar batas
        return new LaporanMaintenance(
            // Tahun valid
            $tahun >= 2000 && $tahun <= 2100 ? $tahun : now()->year,
            // Bulan valid
            $bulan >= 1 && $bulan <= 12 ? $bulan : now()->month,
        );
    }
}
