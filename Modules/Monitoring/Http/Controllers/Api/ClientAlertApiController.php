<?php

// Lokasi controller API modul Monitoring
namespace Modules\Monitoring\Http\Controllers\Api;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Model peringatan klien
use Modules\Monitoring\Models\PeringatanKlien;
// Model pengaturan aplikasi (alamat server agent, jeda cek)
use App\Models\Pengaturan;
// Tipe response JSON
use Illuminate\Http\JsonResponse;
// Objek request dari agent
use Illuminate\Http\Request;
// Pencocok IP dengan daftar rentang CIDR
use Symfony\Component\HttpFoundation\IpUtils;

// API untuk agent PowerShell di PC user (tanpa login, sama dengan acj_nexus).
// Alamat, nama parameter, dan bentuk JSON SAMA PERSIS dengan /api/client-alert/* acj_nexus,
// supaya agent yang sudah terpasang cukup diganti alamat servernya saja.
class ClientAlertApiController extends Controller
{
    // GET /api/client-alert/check?target_ip=... (atau ?ip=..., atau IP pemanggil): peringatan aktif terbaru untuk IP itu
    public function check(Request $request): JsonResponse
    {
        // Hanya dari jaringan RS / VPN (config monitoring.agent_ip_izin), selain itu ditolak
        if (! IpUtils::checkIp((string) $request->ip(), config('monitoring.agent_ip_izin', []))) {
            // 403 dengan pesan (format sama dengan galat lain API ini)
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        // IP dari parameter (target_ip / ip, query atau body), kalau kosong pakai IP pemanggil
        $ip = trim((string) ($request->input('target_ip') ?: $request->input('ip') ?: $request->ip()));

        // IP kosong / terlalu panjang
        if ($ip === '' || mb_strlen($ip) > 45) {
            // 422 dengan pesan (kunci "message" seperti acj_nexus)
            return response()->json(['success' => false, 'message' => 'Parameter IP client wajib diisi dan maksimal 45 karakter.'], 422);
        }

        // Peringatan aktif terbaru (pakai index alamat_ip + status)
        $peringatan = PeringatanKlien::where('alamat_ip', $ip)->where('status', 'aktif')->latest('id')->first();

        // Pengaturan agent dari menu Pengaturan Agent (cache file, tanpa query database).
        // Agent lama mengabaikan kunci ini; agent baru memakainya untuk pindah alamat server & mengatur jeda cek
        $agent = array_filter([
            // Alamat server terbaru (null = belum diatur, agent tetap memakai alamatnya sendiri)
            'server_url' => Pengaturan::ambil('agent_server_url'),
            // Jeda cek dalam detik
            'interval_detik' => (int) Pengaturan::ambil('agent_interval_detik', 3),
        ]);

        // Bentuk JSON lama + kunci baru "agent"
        return response()->json(['success' => true, 'ip' => $ip, 'alert' => $peringatan?->untukAgent(), 'agent' => (object) $agent]);
    }
}
