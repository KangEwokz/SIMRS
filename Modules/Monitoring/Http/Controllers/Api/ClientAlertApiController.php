<?php

// Lokasi controller API modul Monitoring
namespace Modules\Monitoring\Http\Controllers\Api;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Model pengaturan aplikasi (alamat server agent, jeda cek)
use App\Models\Pengaturan;
// Tipe response JSON
use Illuminate\Http\JsonResponse;
// Objek request dari agent
use Illuminate\Http\Request;
// Facade database untuk transaksi & penguncian baris saat update progres
use Illuminate\Support\Facades\DB;
// Model antrean & riwayat Peringatan Pertama (tabel pengingat_klien, Tahap 14)
use Modules\Monitoring\Models\PengingatKlien;
// Model peringatan Kunci Layar (tabel peringatan_klien — 0 perubahan)
use Modules\Monitoring\Models\PeringatanKlien;
// Pencocok IP dengan daftar rentang CIDR
use Symfony\Component\HttpFoundation\IpUtils;

// API untuk agent PC user (tanpa login, dibatasi IP monitoring.agent_ip_izin).
// Endpoint /check menjaga format JSON Kunci Layar SAMA PERSIS dengan acj_nexus (prioritas 1),
// dan menambahkan prioritas 2 (peringatan_pertama) hanya jika PC tidak sedang dikunci.
class ClientAlertApiController extends Controller
{
    // Batas maksimal pengurangan detik per satu laporan progres normal (agent melapor tiap ~3 detik)
    private const MAKS_KURANG_PER_LAPOR = 15;

    // Batas maksimal pengurangan detik pada laporan pertama kali (mencegah 1 kali tembak langsung habis)
    private const MAKS_KURANG_LAPOR_AWAL = 5;

    // GET /api/client-alert/check?target_ip=... (atau ?ip=..., atau IP pemanggil)
    // Prioritas ketat:
    //   Cek 1 (Prioritas Utama): peringatan_klien (Kunci Layar) dengan query & format JSON persis seperti semula.
    //   Cek 2 (Hanya jika tidak sedang dikunci): pengingat_klien (Peringatan Pertama) aktif dengan sisa_detik > 0.
    public function check(Request $request): JsonResponse
    {
        // Hanya dari jaringan RS / VPN (config monitoring.agent_ip_izin), selain itu ditolak
        if (! $this->ipDiizinkan($request)) {
            // 403 dengan pesan (format sama dengan galat lain API ini)
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        // Ambil & validasi IP target dari parameter atau IP pemanggil
        $ip = $this->ambilIp($request);
        // IP kosong / terlalu panjang
        if ($ip === null) {
            // 422 dengan pesan (kunci "message" seperti acj_nexus)
            return response()->json(['success' => false, 'message' => 'Parameter IP client wajib diisi dan maksimal 45 karakter.'], 422);
        }

        // CEK 1 (Prioritas Utama): Kunci Layar aktif terbaru (pakai index alamat_ip + status, persis seperti semula)
        $peringatan = PeringatanKlien::where('alamat_ip', $ip)->where('status', 'aktif')->latest('id')->first();

        // CEK 2 (Hanya jika TIDAK sedang dikunci): Peringatan Pertama aktif terbaru dengan sisa_detik > 0
        $peringatanPertama = $peringatan
            ? null
            : PengingatKlien::where('alamat_ip', $ip)->aktif()->latest('id')->first();

        // Pengaturan agent dari menu Pengaturan Agent (cache file, tanpa query database).
        // Agent lama mengabaikan kunci ini; agent baru memakainya untuk pindah alamat server & mengatur jeda cek
        $agent = array_filter([
            // Alamat server terbaru (null = belum diatur, agent tetap memakai alamatnya sendiri)
            'server_url' => Pengaturan::ambil('agent_server_url'),
            // Jeda cek dalam detik
            'interval_detik' => (int) Pengaturan::ambil('agent_interval_detik', 3),
        ]);

        // Bentuk JSON lama untuk Kunci Layar ("alert") + kunci terpisah "peringatan_pertama" (aman bagi agent lama) + "agent"
        return response()->json([
            'success' => true,
            'ip' => $ip,
            'alert' => $peringatan?->untukAgent(),
            'peringatan_pertama' => $peringatanPertama?->untukAgent(),
            'agent' => (object) $agent,
        ]);
    }

    // POST /api/client-alert/peringatan-pertama/progres (Tahap 14.4 — cara alternatif)
    // Agent melapor jumlah detik yang benar-benar tampil di layar PC untuk mengurangi sisa_detik pada pengingat_klien.
    // Pengaman mutlak: hanya menyentuh tabel pengingat_klien milik IP terkait (TIDAK pernah menyentuh Kunci Layar).
    public function progresPeringatanPertama(Request $request): JsonResponse
    {
        // Hanya dari jaringan RS / VPN (config monitoring.agent_ip_izin), selain itu ditolak
        if (! $this->ipDiizinkan($request)) {
            // 403 akses ditolak
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        // Ambil & validasi IP PC pemanggil / target
        $ip = $this->ambilIp($request);
        // IP tidak valid
        if ($ip === null) {
            // 422 parameter IP wajib
            return response()->json(['success' => false, 'message' => 'Parameter IP client wajib diisi dan maksimal 45 karakter.'], 422);
        }

        // Validasi ID baris pengingat_klien dan detik yang sudah tampil
        $valid = $request->validate([
            // ID catatan Peringatan Pertama (bilangan bulat positif)
            'id' => ['required', 'integer', 'min:1'],
            // Jumlah detik yang baru saja tampil di layar PC sejak laporan terakhir (0 = tanda mulai tampil)
            'detik_tampil' => ['required', 'integer', 'min:0', 'max:60'],
        ]);

        // Waktu server saat ini
        $sekarang = now();
        // ID target
        $id = (int) $valid['id'];
        // Detik yang dilaporkan agent
        $detikTampil = (int) $valid['detik_tampil'];

        // Jalankan dalam transaksi + lockForUpdate agar laporan berdekatan tidak saling menimpa
        $hasil = DB::transaction(function () use ($id, $ip, $detikTampil, $sekarang) {
            // Cari baris pengingat_klien yang cocok ID dan alamat IP-nya (kunci baris selama transaksi)
            $pengingat = PengingatKlien::where('id', $id)
                ->where('alamat_ip', $ip)
                ->lockForUpdate()
                ->first();

            // Tidak ditemukan untuk IP ini
            if (! $pengingat) {
                // Tandai tidak ditemukan
                return null;
            }

            // Jika sudah selesai sebelumnya, kembalikan status selesai (idempotent)
            if ($pengingat->status === PengingatKlien::STATUS_SELESAI || $pengingat->sisa_detik <= 0) {
                // Pastikan status & sisa konsisten
                return [
                    'id' => (int) $pengingat->id,
                    'sisa_detik' => 0,
                    'status' => PengingatKlien::STATUS_SELESAI,
                ];
            }

            // Hitung pengurangan detik yang wajar menurut jam server (cegah bypass langsung 0)
            $kurang = $this->hitungPenguranganWajar($pengingat, $detikTampil, $sekarang->getTimestamp());

            // Catat waktu pertama kali tampil di layar PC jika belum terisi
            if ($pengingat->mulai_tampil_at === null) {
                // Simpan waktu mulai tampil
                $pengingat->mulai_tampil_at = $sekarang;
            }

            // Perbarui waktu terakhir lapor hanya saat laporan awal atau ada pengurangan sah
            if ($pengingat->terakhir_lapor_at === null || $kurang > 0) {
                // Simpan cap waktu laporan terakhir
                $pengingat->terakhir_lapor_at = $sekarang;
            }

            // Kurangi sisa detik (minimal 0)
            $sisaBaru = max(0, (int) $pengingat->sisa_detik - $kurang);
            // Simpan sisa baru
            $pengingat->sisa_detik = $sisaBaru;

            // Jika sisa detik sudah habis (00:00), tandai selesai ditonton
            if ($sisaBaru === 0) {
                // Ubah status jadi selesai
                $pengingat->status = PengingatKlien::STATUS_SELESAI;
                // Catat waktu selesai
                $pengingat->selesai_at = $sekarang;
            }

            // Simpan perubahan ke tabel pengingat_klien
            $pengingat->save();

            // Kembalikan ringkasan status terbaru
            return [
                'id' => (int) $pengingat->id,
                'sisa_detik' => (int) $pengingat->sisa_detik,
                'status' => $pengingat->status,
            ];
        });

        // Baris tidak ditemukan untuk IP tersebut
        if ($hasil === null) {
            // 404 tidak ditemukan
            return response()->json(['success' => false, 'message' => 'Data peringatan pertama tidak ditemukan.'], 404);
        }

        // Kembalikan sisa detik & status terbaru ke agent
        return response()->json(['success' => true] + $hasil);
    }

    // Periksa apakah IP pengirim request berada dalam daftar jaringan RS / VPN yang diizinkan
    private function ipDiizinkan(Request $request): bool
    {
        // Cocokkan dengan daftar CIDR / IP di config monitoring.agent_ip_izin
        return IpUtils::checkIp((string) $request->ip(), config('monitoring.agent_ip_izin', []));
    }

    // Ambil alamat IP client dari target_ip / ip / IP pemanggil, kembalikan null jika kosong atau terlalu panjang
    private function ambilIp(Request $request): ?string
    {
        // Prioritas: target_ip → ip → IP pengirim HTTP
        $ip = trim((string) ($request->input('target_ip') ?: $request->input('ip') ?: $request->ip()));

        // Kembalikan null jika tidak sah
        return ($ip === '' || mb_strlen($ip) > 45) ? null : $ip;
    }

    // Hitung pengurangan detik yang diizinkan berdasarkan jam server (cegah kecurangan spam/bypass)
    private function hitungPenguranganWajar(PengingatKlien $pengingat, int $detikTampil, int $sekarangTs): int
    {
        // Laporan 0 detik (tanda mulai tampil) tidak mengurangi sisa waktu
        if ($detikTampil <= 0) {
            // Tidak berkurang
            return 0;
        }

        // Laporan pertama kali: izinkan maksimal 5 detik (agent normal melapor tiap ~3 detik)
        if ($pengingat->terakhir_lapor_at === null) {
            // Batasi maksimal laporan awal
            return min($detikTampil, self::MAKS_KURANG_LAPOR_AWAL);
        }

        // Selisih detik nyata di server sejak laporan sah terakhir
        $selisihServer = max(0, $sekarangTs - $pengingat->terakhir_lapor_at->getTimestamp());

        // Tolak pengurangan jika beberapa request dikirim dalam detik yang sama (anti-spam)
        if ($selisihServer < 1) {
            // Tidak berkurang
            return 0;
        }

        // Izinkan pengurangan sesuai waktu nyata server (+1 detik toleransi jitter timer) dengan batas atas aman
        return min($detikTampil, $selisihServer + 1, self::MAKS_KURANG_PER_LAPOR);
    }
}
