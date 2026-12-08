<?php

// Lokasi controller inti
namespace App\Http\Controllers;

// Objek request
use Illuminate\Http\Request;
// Facade penyimpanan berkas
use Illuminate\Support\Facades\Storage;
// Tipe response berkas
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Membuka berkas unggahan (foto, scan, dokumen) lewat aplikasi: wajib login (route di grup auth)
// + izin "Lihat" modul folder berkasnya (config/berkas.php). Menggantikan link public/storage yang
// bisa dibuka siapa saja tanpa login (keamanan 9 Des 2026).
class BerkasController extends Controller
{
    // GET /berkas/{path}
    public function __invoke(Request $request, string $path): BinaryFileResponse
    {
        // Tolak path aneh: naik folder, garis miring terbalik, karakter kontrol, atau diawali garis miring
        abort_if($path === '' || str_contains($path, '..') || str_contains($path, '\\') || str_starts_with($path, '/') || preg_match('/[\x00-\x1F]/', $path), 404);

        // Folder pertama path menentukan modul
        $folder = strstr($path, '/', true) ?: $path;
        // Modul yang boleh membuka folder ini (folder tidak terdaftar = tidak ada yang boleh)
        $modul = config('berkas.folder.'.$folder);
        // Folder tidak terdaftar: anggap tidak ada
        abort_unless(is_array($modul), 404);

        // Akun harus punya izin Lihat di salah satu modulnya
        abort_unless(collect($modul)->contains(fn (string $m) => $request->user()->boleh($m, 'lihat')), 403);

        // Disk berkas unggahan
        $disk = Storage::disk('public');
        // Berkas harus ada
        abort_unless($disk->exists($path), 404);

        // Path lengkap di disk
        $lengkap = $disk->path($path);
        // Jenis berkas dari isinya
        $jenis = $disk->mimeType($path) ?: 'application/octet-stream';
        // Gambar & PDF tampil di browser, selain itu diunduh
        $tampil = in_array($jenis, config('berkas.tampil'), true);

        // Kirim berkas (mendukung cache browser & unduh sebagian)
        $response = response()->file($lengkap, [
            // Jenis berkas
            'Content-Type' => $jenis,
            // Browser tidak boleh menebak jenis lain (mis. menjalankan berkas sebagai HTML)
            'X-Content-Type-Options' => 'nosniff',
            // Cache hanya di browser pengguna ini (bukan proxy bersama), 1 hari
            'Cache-Control' => 'private, max-age=86400',
        ]);
        // Tampil langsung atau unduh, dengan nama berkas di disk
        $response->setContentDisposition($tampil ? 'inline' : 'attachment', basename($path));

        // Selesai
        return $response;
    }
}
