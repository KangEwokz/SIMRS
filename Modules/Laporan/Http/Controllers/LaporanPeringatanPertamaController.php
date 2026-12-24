<?php

// Lokasi controller modul Laporan
namespace Modules\Laporan\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Pembuat PDF (dompdf)
use Barryvdh\DomPDF\Facade\Pdf;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response umum (PDF)
use Illuminate\Http\Response;
// Tipe response halaman view
use Illuminate\View\View;
// Facade Laravel Excel
use Maatwebsite\Excel\Facades\Excel;
// Class ekspor Excel Laporan Peringatan Pertama
use Modules\Laporan\Exports\LaporanPeringatanPertamaExport;
// Pembaca periode ?awal=&akhir=
use Modules\Laporan\Http\Controllers\Concerns\AmbilPeriode;
// Layanan rekap Laporan Peringatan Pertama
use Modules\Laporan\Services\LaporanPeringatanPertama;
// Model riwayat Peringatan Pertama (tabel pengingat_klien)
use Modules\Monitoring\Models\PengingatKlien;
// Tipe response file unduhan Excel
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Controller Laporan Peringatan Pertama Penyalahgunaan Internet (Tahap 14.6):
// halaman daftar + ringkasan, ekspor Excel, dan cetak PDF ber-kop. Hak akses: laporan_peringatan_pertama.
class LaporanPeringatanPertamaController extends Controller
{
    // Pembaca periode standar semua laporan SIMRS
    use AmbilPeriode;

    // Halaman laporan untuk rentang tanggal & pencarian terpilih (25 baris per halaman)
    public function index(Request $request): View
    {
        // Buat layanan laporan
        $laporan = $this->laporanDari($request);

        // Tampilkan view laporan dengan ringkasan + daftar paginasi 25
        return view('laporan::peringatan-pertama.index', [
            // Objek laporan (periode & kata kunci cari)
            'laporan' => $laporan,
            // Ringkasan angka (1 query agregasi)
            'ringkasan' => $laporan->ringkasan(),
            // Daftar rincian 25 per halaman
            'daftar' => $laporan->queryDaftar()->paginate(25)->withQueryString(),
        ]);
    }

    // Unduh Excel Laporan Peringatan Pertama Penyalahgunaan Internet
    public function excel(Request $request): BinaryFileResponse
    {
        // Buat layanan laporan (mengikuti filter tanggal & pencarian jika ada)
        $laporan = $this->laporanDari($request);

        // Unduh file Excel dengan slug periode
        return Excel::download(
            new LaporanPeringatanPertamaExport($laporan),
            'laporan-peringatan-pertama-'.$laporan->periode->slug().'.xlsx'
        );
    }

    // Cetak PDF A4 ber-kop + tanda tangan
    public function pdf(Request $request): Response
    {
        // Buat layanan laporan
        $laporan = $this->laporanDari($request);

        // Bangun PDF A4 dengan kop RS dan tanda tangan standar SIMRS
        return Pdf::loadView('laporan::pdf.laporan-peringatan-pertama', [
            // Objek laporan
            'laporan' => $laporan,
            // Angka ringkasan
            'ringkasan' => $laporan->ringkasan(),
            // Daftar lengkap untuk dicetak (dipecah per 25 baris di view demi performa dompdf)
            'daftar' => $laporan->queryDaftar()->get(),
            // Akun pencetak (untuk tanda tangan)
            'pembuat' => $request->user(),
        ])->setPaper('a4')->stream('laporan-peringatan-pertama-'.$laporan->periode->slug().'.pdf');
    }

    // Hapus satu riwayat Peringatan Pertama (soft delete, izin laporan_peringatan_pertama,hapus)
    public function destroy(PengingatKlien $pengingatKlien): RedirectResponse
    {
        // Nama perangkat atau alamat IP untuk pesan konfirmasi penghapusan
        $label = $pengingatKlien->nama_perangkat ?: $pengingatKlien->alamat_ip;
        // Soft delete catatan (otomatis hilang dari daftar web, ringkasan, Excel, PDF, serta antrean agent)
        $pengingatKlien->delete();

        // Kembali ke halaman laporan sebelumnya agar filter tanggal, pencarian, dan halaman tetap terjaga
        return back()->with('sukses', "Catatan peringatan pertama untuk {$label} berhasil dihapus.");
    }

    // Buat objek layanan laporan dari parameter ?awal=&akhir=&cari=
    private function laporanDari(Request $request): LaporanPeringatanPertama
    {
        // Gabungkan periode standar & pencarian opsional
        return new LaporanPeringatanPertama(
            $this->periodeDari($request),
            $request->query('cari')
        );
    }
}
