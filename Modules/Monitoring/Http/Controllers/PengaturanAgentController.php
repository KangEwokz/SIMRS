<?php

// Lokasi controller modul Monitoring
namespace Modules\Monitoring\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Model pengaturan aplikasi
use App\Models\Pengaturan;
// Validasi pengaturan agent
use Modules\Monitoring\Http\Requests\PengaturanAgentRequest;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response umum (unduh teks)
use Illuminate\Http\Response;
// HTTP client Laravel (uji alamat)
use Illuminate\Support\Facades\Http;
// Tipe response unduhan file
use Symfony\Component\HttpFoundation\BinaryFileResponse;
// Tipe response halaman view
use Illuminate\View\View;

// Pengaturan Agent: alamat server yang dicek agent di PC user dibuat dinamis dari layar (tanpa ubah kode / build ulang).
// Agent membaca alamat dari server.txt; setiap cek, API mengirim alamat terbaru dari sini dan agent otomatis pindah.
class PengaturanAgentController extends Controller
{
    // Lokasi file agent hasil build (lihat folder agent/ di root proyek)
    private const FILE_AGENT = 'agent/dist/ACJNexusAgent.exe';

    // Halaman pengaturan
    public function edit(Request $request): View
    {
        // Lokasi lengkap file .exe dan kode sumbernya
        $pathExe = base_path(self::FILE_AGENT);
        // Kode sumber C# agent
        $pathSumber = base_path('agent/Program.cs');
        // Status ketersediaan file .exe
        $adaAgent = is_file($pathExe);
        // Timestamp build terakhir (dipakai sebagai pemecah cache browser ?v=...)
        $waktuBuild = $adaAgent ? (int) filemtime($pathExe) : null;
        // Cek apakah kode sumber lebih baru dari hasil build .exe (peringatan untuk IT)
        $perluBuildUlang = $adaAgent && is_file($pathSumber) && filemtime($pathSumber) > $waktuBuild;

        // Tampilkan view
        return view('monitoring::pengaturan-agent.edit', [
            // Alamat tersimpan (kosong = belum diatur)
            'serverUrl' => Pengaturan::ambil('agent_server_url'),
            // Jeda cek tersimpan (bawaan 3 detik, sama dengan agent)
            'intervalDetik' => (int) Pengaturan::ambil('agent_interval_detik', 3),
            // Saran alamat: alamat yang sedang dipakai membuka halaman ini
            'saranUrl' => $request->getSchemeAndHttpHost(),
            // File agent tersedia untuk diunduh?
            'adaAgent' => $adaAgent,
            // Cap waktu build terakhir (.exe) untuk tampilan & pemecah cache unduhan
            'waktuBuildAgent' => $waktuBuild,
            // Ukuran file .exe dalam KB
            'ukuranAgentKb' => $adaAgent ? (int) ceil(filesize($pathExe) / 1024) : null,
            // Tanda apakah Program.cs lebih baru dari dist/ACJNexusAgent.exe
            'perluBuildUlang' => $perluBuildUlang,
        ]);
    }

    // Simpan pengaturan (izin pengaturan_agent,ubah)
    public function update(PengaturanAgentRequest $request): RedirectResponse
    {
        // Data valid
        $data = $request->validated();
        // Simpan + buang cache
        Pengaturan::simpan(['agent_server_url' => $data['server_url'], 'agent_interval_detik' => (string) $data['interval_detik']], $request->user()->id);

        // Kembali dengan pesan
        return back()->with('sukses', "Tersimpan. Agent akan pindah ke {$data['server_url']} pada cek berikutnya (selama alamat lama masih bisa dihubungi). Kalau alamat baru tidak bisa dihubungi 1 menit, agent kembali ke alamat lama.");
    }

    // Uji alamat: server aplikasi memanggil API agent lewat alamat itu (tanda alamat benar & server merespons)
    public function uji(Request $request): RedirectResponse
    {
        // Validasi alamat (aturan sama dengan form)
        $url = rtrim(trim((string) $request->input('server_url')), '/');
        // Format salah
        if (! preg_match('/^https?:\/\/[A-Za-z0-9.\-]+(:\d{1,5})?$/', $url)) {
            // Pesan
            return back()->withInput()->with('gagal', 'Format alamat tidak valid, mis. http://10.0.2.5:8000');
        }

        // Alamat yang sedang dipakai membuka halaman ini: pasti server ini sendiri, tidak perlu dipanggil
        // (memanggil diri sendiri di "php artisan serve" Windows akan macet karena hanya melayani 1 permintaan)
        if ($url === $request->getSchemeAndHttpHost()) {
            // Berhasil
            return back()->withInput()->with('sukses', "Alamat {$url} adalah alamat yang sedang Anda pakai. Pastikan PC user juga bisa membukanya (firewall / VPN).");
        }

        // Panggil API check (maks. 3 detik)
        try {
            // Permintaan GET
            $jawab = Http::timeout(3)->acceptJson()->get($url.'/api/client-alert/check', ['ip' => '0.0.0.0']);
            // Jawaban API agent yang benar berisi kunci success
            $benar = $jawab->ok() && $jawab->json('success') === true;
        } catch (\Throwable) {
            // Tidak terhubung
            $benar = false;
        }

        // Pesan hasil
        return back()->withInput()->with($benar ? 'sukses' : 'gagal', $benar
            // Berhasil
            ? "Alamat {$url} merespons dengan benar dari server aplikasi. Pastikan PC user juga bisa membukanya (firewall / VPN)."
            // Gagal
            : "Alamat {$url} tidak merespons sebagai API agent dalam 3 detik. Periksa alamat, port, firewall, dan pastikan aplikasi berjalan di alamat itu. (Catatan: di PC pengembangan dengan \"php artisan serve\", menguji alamat lain milik PC yang sama bisa gagal karena server hanya melayani 1 permintaan; di server RS tidak.)");
    }

    // Unduh program agent (izin pengaturan_agent,lihat)
    public function unduhAgent(): BinaryFileResponse
    {
        // Bersihkan cache stat file PHP agar ukuran & isi file terbaru langsung terbaca setelah build.bat
        clearstatcache(true, base_path(self::FILE_AGENT));
        // File belum di-build
        abort_unless(is_file(base_path(self::FILE_AGENT)), 404, 'File agent belum di-build (jalankan agent\\build.bat).');

        // Unduh tanpa cache browser/proxy supaya versi terbaru hasil build selalu terunduh utuh
        return response()->download(base_path(self::FILE_AGENT), 'ACJNexusAgent.exe', [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    // Unduh server.txt berisi alamat tersimpan (taruh di folder yang sama dengan ACJNexusAgent.exe sebelum dijalankan)
    public function unduhServerTxt(Request $request): Response
    {
        // Alamat tersimpan, atau alamat halaman ini
        $url = Pengaturan::ambil('agent_server_url', $request->getSchemeAndHttpHost());

        // File teks satu baris
        return response($url."\r\n", 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Content-Disposition' => 'attachment; filename="server.txt"']);
    }
}
