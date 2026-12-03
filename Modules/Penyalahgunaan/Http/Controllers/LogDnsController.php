<?php

// Lokasi controller modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Service file log DNS harian (syslog MikroTik)
use Modules\Monitoring\Services\LogDnsBerkas;
// Validasi filter
use Modules\Penyalahgunaan\Http\Requests\LogDnsRequest;
// Paginator manual (data dari file, bukan database)
use Illuminate\Pagination\LengthAwarePaginator;
// Tipe response halaman view
use Illuminate\View\View;

// Halaman Log DNS (keputusan Mas Rahman 4 Des 2026): melihat file log DNS harian hasil syslog MikroTik
// (hari ini + kemarin, opsi B) dengan filter tanggal, jam awal–akhir, IP, cari domain, hanya platform berisiko.
// TANPA database: dibaca langsung dari file. Hak akses tersendiri log_dns:lihat (awalnya hanya Administrator).
// Tidak ada tombol unduh/cetak: bukti per kasus sudah masuk lampiran Surat Pernyataan.
class LogDnsController extends Controller
{
    // Jumlah baris per halaman (aturan proyek: paginate 25)
    private const PER_HALAMAN = 25;

    // Halaman Log DNS
    public function index(LogDnsRequest $request, LogDnsBerkas $berkas): View
    {
        // Pilihan tanggal: hanya hari ini & kemarin (file yang disimpan)
        $pilihanTanggal = [now()->toDateString() => 'Hari ini', now()->subDay()->toDateString() => 'Kemarin'];
        // Isian filter yang lolos validasi (Form Request)
        $data = $request->validated();

        // Tanggal terpilih (bawaan hari ini)
        $tanggal = $data['tanggal'] ?? now()->toDateString();
        // Hari ini: bawaan 1 jam terakhir (cepat dibaca); kemarin: bawaan seharian
        $hariIni = $tanggal === now()->toDateString();
        // Jam awal
        $jamAwal = $data['jam_awal'] ?? ($hariIni ? now()->subHour()->format('H:i') : '00:00');
        // Jam akhir
        $jamAkhir = $data['jam_akhir'] ?? ($hariIni ? now()->format('H:i') : '23:59');
        // Kemarin 1 jam terakhir melewati tengah malam: jam awal tidak boleh lebih besar dari jam akhir
        if ($jamAwal > $jamAkhir) {
            // Mulai dari tengah malam
            $jamAwal = '00:00';
        }
        // Halaman yang diminta
        $halaman = max(1, (int) $request->query('page', 1));

        // Cari di file
        $hasil = $berkas->cari($tanggal, $jamAwal, $jamAkhir, $data['ip'] ?? null, $data['cari'] ?? null, (bool) ($data['berisiko'] ?? false), ($halaman - 1) * self::PER_HALAMAN, self::PER_HALAMAN);
        // Paginator manual (link halaman membawa filter)
        $daftar = new LengthAwarePaginator($hasil['baris'], $hasil['total'], self::PER_HALAMAN, $halaman, ['path' => $request->url(), 'query' => $request->query()]);

        // Tampilkan
        return view('penyalahgunaan::log-dns.index', [
            // Baris halaman ini
            'daftar' => $daftar,
            // File tanggal itu ada
            'adaBerkas' => $hasil['ada'],
            // Hasil dibatasi
            'terpotong' => $hasil['terpotong'],
            // Penerima syslog sedang hidup
            'penerimaHidup' => $berkas->tersedia(),
            // Pilihan tanggal
            'pilihanTanggal' => $pilihanTanggal,
            // Nilai filter terpakai (untuk mengisi ulang form)
            'filter' => ['tanggal' => $tanggal, 'jam_awal' => $jamAwal, 'jam_akhir' => $jamAkhir, 'ip' => $data['ip'] ?? '', 'cari' => $data['cari'] ?? '', 'berisiko' => (bool) ($data['berisiko'] ?? false)],
        ]);
    }
}
