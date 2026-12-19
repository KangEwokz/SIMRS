<?php

// Lokasi controller modul Monitoring
namespace Modules\Monitoring\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Model Master IP per Unit (utamakan nama perangkat resmi RS saat menyimpan riwayat)
use App\Models\IpUnit;
// Tipe response JSON
use Illuminate\Http\JsonResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Validasi pengiriman Peringatan Pertama
use Modules\Monitoring\Http\Requests\KirimPeringatanPertamaRequest;
// Model antrean & riwayat Peringatan Pertama (tabel pengingat_klien)
use Modules\Monitoring\Models\PengingatKlien;
// Service file Log DNS harian (syslog MikroTik)
use Modules\Monitoring\Services\LogDnsBerkas;

// Controller pengiriman Peringatan Pertama dari tombol Peringatkan di halaman Monitoring (Tahap 14.3).
// Hanya menulis ke tabel pengingat_klien — sama sekali tidak menyentuh peringatan_klien maupun penyalahgunaan_internet.
class PeringatanPertamaController extends Controller
{
    // GET /monitoring/peringatkan/temuan-dns?ip=... (izin monitoring,ubah):
    // Ambil temuan URL khusus platform berisiko dari Log DNS minimal 1 jam ke belakang sampai waktu real-time
    public function temuanDns(Request $request, LogDnsBerkas $berkas): JsonResponse
    {
        // Validasi alamat IPv4
        $ip = $request->validate(['ip' => ['required', 'ipv4']], [], ['ip' => 'alamat IP'])['ip'];

        // Ambil ringkasan temuan platform berisiko minimal 1 jam ke belakang sampai waktu saat ini
        $hasil = $berkas->temuanBerisiko($ip, 60);

        // Kembalikan JSON untuk mengisi otomatis kolom Temuan pada pop-up Peringatkan
        return response()->json([
            'berhasil' => true,
            'ip' => $ip,
            'ada_berkas' => $hasil['ada_berkas'],
            'dari' => $hasil['dari'],
            'sampai' => $hasil['sampai'],
            'temuan' => $hasil['temuan'],
            'jumlah' => count($hasil['daftar']),
        ]);
    }

    // POST /monitoring/peringatkan (izin monitoring,ubah): simpan antrean & riwayat Peringatan Pertama
    public function kirim(KirimPeringatanPertamaRequest $request): JsonResponse
    {
        // Ambil data yang lolos validasi
        $data = $request->validated();
        // Alamat IP PC tujuan
        $ip = $data['alamat_ip'];

        // Cegah dobel jika IP ini masih memiliki Peringatan Pertama aktif yang belum habis durasinya
        $sedangAktif = PengingatKlien::query()
            ->where('alamat_ip', $ip)
            ->aktif()
            ->latest('id')
            ->first();

        // Jika masih ada yang aktif, tolak dengan pesan jelas
        if ($sedangAktif) {
            // Kembalikan 422 agar petugas tahu peringatan sebelumnya masih berjalan
            return response()->json([
                'berhasil' => false,
                'galat' => "IP {$ip} masih memiliki Peringatan Pertama yang aktif (sisa {$sedangAktif->sisa_detik} detik).",
            ], 422);
        }

        // Cari nama perangkat bersih dari Master IP per Unit; jika belum terdaftar pakai kiriman Monitoring
        $petaMaster = IpUnit::petaNamaPerangkat([$ip]);
        // Nama perangkat akhir yang dicatat di riwayat & laporan
        $namaPerangkat = $petaMaster[$ip] ?? ($data['nama_perangkat'] ?? null);
        // Total durasi dalam detik
        $durasi = (int) $data['durasi_detik'];

        // Simpan catatan Peringatan Pertama baru (status aktif, sisa_detik = durasi awal)
        $pengingat = PengingatKlien::create([
            // Rujukan templat Master Pengingat asal
            'master_pengingat_id' => $data['master_pengingat_id'] ?? null,
            // Rujukan perangkat MikroTik asal
            'perangkat_jaringan_id' => $data['perangkat_jaringan_id'] ?? null,
            // Alamat IP PC tujuan
            'alamat_ip' => $ip,
            // Salinan nama perangkat
            'nama_perangkat' => $namaPerangkat,
            // Salinan judul peringatan
            'judul' => $data['judul'],
            // Salinan narasi peringatan
            'pesan' => $data['pesan'],
            // Temuan URL / situs
            'temuan' => $data['temuan'] ?? null,
            // Total durasi awal (detik)
            'durasi_detik' => $durasi,
            // Sisa durasi awal sama dengan total durasi (berkurang saat tampil di PC user)
            'sisa_detik' => $durasi,
            // Status aktif (siap diambil agent PC pada polling berikutnya)
            'status' => PengingatKlien::STATUS_AKTIF,
            // Petugas IT pengirim
            'dibuat_oleh' => $request->user()->id,
            // Tanggal & jam diperingati (acuan laporan & hitungan bulan berjalan)
            'diperingati_at' => now(),
        ]);

        // Kembalikan JSON sukses + peta hitungan bulan berjalan terbaru supaya kolom Monitoring langsung terbarui
        return response()->json([
            'berhasil' => true,
            'pesan' => "Peringatan pertama dikirim ke {$ip} (durasi {$pengingat->durasi_detik} detik).",
            'peringatan_bulan_ini' => PengingatKlien::jumlahBulanIniPerIp(),
        ]);
    }
}
