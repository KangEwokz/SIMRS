<?php

// Lokasi controller modul Monitoring
namespace Modules\Monitoring\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Validasi kirim peringatan
use Modules\Monitoring\Http\Requests\PeringatanKlienRequest;
// Model peringatan klien
use Modules\Monitoring\Models\PeringatanKlien;
// Tipe response JSON
use Illuminate\Http\JsonResponse;
// Objek request dari browser
use Illuminate\Http\Request;

// Kirim & hentikan peringatan layar ke PC user dari halaman Monitoring (butuh login + izin peringatan_klien)
class PeringatanKlienController extends Controller
{
    // Kirim peringatan baru (izin peringatan_klien,tambah)
    public function kirim(PeringatanKlienRequest $request): JsonResponse
    {
        // Data valid
        $data = $request->validated();
        // Simpan peringatan aktif; agent di PC tujuan akan menampilkannya saat cek berikutnya
        $peringatan = PeringatanKlien::create([
            // IP tujuan
            'alamat_ip' => $data['alamat_ip'],
            // Nama perangkat
            'nama_perangkat' => $data['nama_perangkat'] ?? null,
            // Judul (bawaan)
            'judul' => ($data['judul'] ?? '') ?: 'PERINGATAN IT RSBH',
            // Pesan
            'pesan' => $data['pesan'],
            // Bawaan terus (layar terkunci)
            'mode' => $data['mode'] ?? 'terus',
            // Aktif
            'status' => 'aktif',
            // Pengirim
            'created_by' => $request->user()->id,
        ]);

        // Berhasil
        return response()->json(['berhasil' => true, 'pesan' => "Peringatan dikirim ke {$peringatan->alamat_ip}. Layar akan terkunci saat agent di PC itu mengecek (beberapa detik).", 'id' => $peringatan->id]);
    }

    // Hentikan semua peringatan aktif untuk satu IP (izin peringatan_klien,ubah)
    public function hentikan(Request $request): JsonResponse
    {
        // IP wajib
        $ip = $request->validate(['alamat_ip' => ['required', 'ip', 'max:45']], [], ['alamat_ip' => 'IP tujuan'])['alamat_ip'];
        // Ubah semua peringatan aktif IP ini jadi dihentikan (satu query)
        $jumlah = PeringatanKlien::where('alamat_ip', $ip)->where('status', 'aktif')->update(['status' => 'dihentikan', 'dihentikan_at' => now(), 'updated_at' => now()]);

        // Hasil
        return response()->json(['berhasil' => true, 'jumlah' => $jumlah, 'pesan' => $jumlah > 0 ? "Peringatan untuk {$ip} dihentikan." : "Tidak ada peringatan aktif untuk {$ip}."]);
    }
}
