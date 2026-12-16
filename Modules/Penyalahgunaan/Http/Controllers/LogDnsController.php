<?php

// Lokasi controller modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Model master IP per Unit (nama perangkat per IP & pilihan perangkat filter)
use App\Models\IpUnit;
// Service file log DNS harian (syslog MikroTik)
use Modules\Monitoring\Services\LogDnsBerkas;
// Validasi filter
use Modules\Penyalahgunaan\Http\Requests\LogDnsRequest;
// Paginator manual (data dari file, bukan database)
use Illuminate\Pagination\LengthAwarePaginator;
// Tipe response halaman view
use Illuminate\View\View;
// Tipe response unduh file
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Halaman Log DNS (keputusan Mas Rahman 4 Des 2026): melihat file log DNS harian hasil syslog MikroTik
// (hari ini + kemarin, opsi B) dengan filter tanggal, jam awal–akhir, segmen jaringan, IP, cari domain, hanya platform berisiko.
// TANPA database: dibaca langsung dari file. Hak akses tersendiri log_dns:lihat (awalnya hanya Administrator).
// Tidak ada tombol unduh/cetak: bukti per kasus sudah masuk lampiran Surat Pernyataan.
class LogDnsController extends Controller
{
    // Jumlah baris per halaman (aturan proyek: paginate 25)
    private const PER_HALAMAN = 25;

    // Lokasi file SIMRS-LogDNS.exe hasil build (tools\log-dns\build.bat), relatif ke folder proyek
    public const FILE_PENERIMA = 'tools/log-dns/dist/SIMRS-LogDNS.exe';

    // Halaman Log DNS
    public function index(LogDnsRequest $request, LogDnsBerkas $berkas): View
    {
        // Pilihan tanggal: hanya kemarin & hari ini (file yang disimpan, opsi B)
        $pilihanTanggal = [now()->subDay()->toDateString() => 'Kemarin', now()->toDateString() => 'Hari ini'];
        // Isian filter yang lolos validasi (Form Request)
        $data = $request->validated();

        // Bawaan = 1 jam terakhir (cepat dibaca); kalau melewati tengah malam otomatis mulai dari kemarin
        $satuJamLalu = now()->subHour();
        // Tanggal awal (bawaan: tanggal 1 jam lalu)
        $tanggalAwal = $data['tanggal_awal'] ?? $satuJamLalu->toDateString();
        // Tanggal akhir (bawaan: hari ini)
        $tanggalAkhir = $data['tanggal_akhir'] ?? now()->toDateString();
        // Jam awal (bawaan: jam 1 jam lalu)
        $jamAwal = $data['jam_awal'] ?? $satuJamLalu->format('H:i');
        // Jam akhir (bawaan: sekarang)
        $jamAkhir = $data['jam_akhir'] ?? now()->format('H:i');
        // Tanggal sama tapi jam terbalik (mis. hanya tanggal yang diisi): jam awal dari tengah malam
        if ($tanggalAwal === $tanggalAkhir && $jamAwal > $jamAkhir) {
            // Mulai dari tengah malam
            $jamAwal = '00:00';
        }
        // Tanggal terbalik (hanya salah satu yang diisi): samakan
        if ($tanggalAkhir < $tanggalAwal) {
            // Tanggal akhir = tanggal awal
            $tanggalAkhir = $tanggalAwal;
        }
        // Halaman yang diminta
        $halaman = max(1, (int) $request->query('page', 1));

        // Cari di file (bisa melintasi kemarin → hari ini)
        $hasil = $berkas->cariRentang($tanggalAwal, $jamAwal, $tanggalAkhir, $jamAkhir, $data['ip'] ?? null, $data['cari'] ?? null, (bool) ($data['berisiko'] ?? false), ($halaman - 1) * self::PER_HALAMAN, self::PER_HALAMAN, segmen: $data['segmen'] ?? null);
        // Paginator manual (link halaman membawa filter)
        $daftar = new LengthAwarePaginator($hasil['baris'], $hasil['total'], self::PER_HALAMAN, $halaman, ['path' => $request->url(), 'query' => $request->query()]);
        // Peta IP → nama perangkat untuk baris yang tampil di halaman ini (maks. 25 IP, 1 query)
        $petaPerangkat = IpUnit::petaNamaPerangkat(array_column($hasil['baris'], 'ip'));
        // Pilihan perangkat aktif yang sudah tersedia di Master IP per Unit untuk dropdown filter
        $pilihanPerangkat = IpUnit::daftarPilihanPerangkat();

        // Tampilkan
        return view('penyalahgunaan::log-dns.index', [
            // Baris halaman ini
            'daftar' => $daftar,
            // Peta IP → nama perangkat (dari Master IP per Unit)
            'petaPerangkat' => $petaPerangkat,
            // File tanggal itu ada
            'adaBerkas' => $hasil['ada'],
            // Hasil dibatasi
            'terpotong' => $hasil['terpotong'],
            // Penerima syslog sedang hidup
            'penerimaHidup' => $berkas->tersedia(),
            // Pilihan tanggal
            'pilihanTanggal' => $pilihanTanggal,
            // Pilihan segmen jaringan (config)
            'pilihanSegmen' => config('monitoring.segmen_log_dns', []),
            // Pilihan nama perangkat yang sudah tersedia di Master IP per Unit
            'pilihanPerangkat' => $pilihanPerangkat,
            // Nilai filter terpakai (untuk mengisi ulang form)
            'filter' => ['tanggal_awal' => $tanggalAwal, 'tanggal_akhir' => $tanggalAkhir, 'jam_awal' => $jamAwal, 'jam_akhir' => $jamAkhir, 'ip' => $data['ip'] ?? '', 'segmen' => $data['segmen'] ?? '', 'cari' => $data['cari'] ?? '', 'berisiko' => (bool) ($data['berisiko'] ?? false)],
        ]);
    }

    // Halaman SIMRS-LogDNS (dibuka di tab baru dari halaman Log DNS): unduh + cara pasang, menyalakan lagi, uninstall
    public function penerima(LogDnsBerkas $berkas): View
    {
        // Lokasi file exe
        $file = base_path(self::FILE_PENERIMA);
        // Ada file hasil build?
        $ada = is_file($file);

        // Tampilkan
        return view('penyalahgunaan::log-dns.penerima', [
            // File tersedia untuk diunduh
            'adaFile' => $ada,
            // Ukuran file dalam KB (untuk info di tombol)
            'ukuranKb' => $ada ? (int) ceil(filesize($file) / 1024) : 0,
            // Tanggal build terakhir (untuk mengenali versi)
            'tanggalBuild' => $ada ? \Carbon\Carbon::createFromTimestamp(filemtime($file))->timezone(config('app.timezone')) : null,
            // Penerima di server ini sedang hidup
            'penerimaHidup' => $berkas->tersedia(),
        ]);
    }

    // Unduh SIMRS-LogDNS.exe
    public function unduhPenerima(): BinaryFileResponse
    {
        // Lokasi file
        $file = base_path(self::FILE_PENERIMA);
        // File belum di-build
        abort_unless(is_file($file), 404, 'File SIMRS-LogDNS.exe belum di-build (jalankan tools\\log-dns\\build.bat).');

        // Unduh dengan nama tetap
        return response()->download($file, 'SIMRS-LogDNS.exe');
    }
}
