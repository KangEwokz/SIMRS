<?php

// Lokasi controller API modul Monitoring
namespace Modules\Monitoring\Http\Controllers\Api;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Model peringatan klien
use Modules\Monitoring\Models\PeringatanKlien;
// Tipe response JSON
use Illuminate\Http\JsonResponse;
// Objek request dari agent
use Illuminate\Http\Request;

// API untuk agent PowerShell di PC user (tanpa login, sama dengan acj_nexus).
// Alamat, nama parameter, dan bentuk JSON SAMA PERSIS dengan /api/client-alert/* acj_nexus,
// supaya agent yang sudah terpasang cukup diganti alamat servernya saja.
class ClientAlertApiController extends Controller
{
    // GET /api/client-alert/check?target_ip=... (atau ?ip=..., atau IP pemanggil): peringatan aktif terbaru untuk IP itu
    public function check(Request $request): JsonResponse
    {
        // IP dari parameter (target_ip / ip, query atau body), kalau kosong pakai IP pemanggil
        $ip = trim((string) ($request->input('target_ip') ?: $request->input('ip') ?: $request->ip()));

        // IP kosong / terlalu panjang
        if ($ip === '' || mb_strlen($ip) > 45) {
            // 422 dengan pesan (kunci "message" seperti acj_nexus)
            return response()->json(['success' => false, 'message' => 'Parameter IP client wajib diisi dan maksimal 45 karakter.'], 422);
        }

        // Peringatan aktif terbaru (pakai index alamat_ip + status)
        $peringatan = PeringatanKlien::where('alamat_ip', $ip)->where('status', 'aktif')->latest('id')->first();

        // Bentuk JSON lama
        return response()->json(['success' => true, 'ip' => $ip, 'alert' => $peringatan?->untukAgent()]);
    }

    // POST /api/client-alert/{id}/ack: agent menyatakan peringatan sudah diterima / ditampilkan
    public function acknowledge(int $id): JsonResponse
    {
        // Cari peringatan (404 kalau tidak ada)
        $peringatan = PeringatanKlien::findOrFail($id);
        // Tandai dibaca (sama dengan acj_nexus: status read)
        $peringatan->update(['status' => 'dibaca', 'dibaca_at' => now()]);

        // Bentuk JSON lama
        return response()->json(['success' => true, 'message' => 'Peringatan telah diterima.']);
    }
}
