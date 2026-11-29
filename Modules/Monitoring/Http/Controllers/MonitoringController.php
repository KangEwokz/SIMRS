<?php

// Lokasi controller modul Monitoring
namespace Modules\Monitoring\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Validasi aksi blokir
use Modules\Monitoring\Http\Requests\BlokirRequest;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Service ping & port
use Modules\Monitoring\Services\JaringanMonitoring;
// Service server Linux
use Modules\Monitoring\Services\LinuxMonitoring;
// Service MikroTik
use Modules\Monitoring\Services\MikrotikMonitoring;
// Tipe response JSON
use Illuminate\Http\JsonResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade cache
use Illuminate\Support\Facades\Cache;
// Tipe response halaman view
use Illuminate\View\View;

// Halaman monitoring perangkat + endpoint JSON yang dipanggil halaman lewat AJAX.
// Halaman utama hanya membaca database (cepat); data SSH diambil per perangkat di belakang layar.
class MonitoringController extends Controller
{
    // Service disuntik otomatis oleh Laravel
    public function __construct(
        // MikroTik
        protected MikrotikMonitoring $mikrotik,
        // Server Linux
        protected LinuxMonitoring $linux,
        // Ping & port
        protected JaringanMonitoring $jaringan,
    ) {}

    // Halaman monitoring: kartu per perangkat aktif
    public function index(Request $request): View
    {
        // Perangkat aktif + unit (1 query + 1 query unit)
        $daftar = PerangkatJaringan::with('unit:id,nama')->where('is_active', true)->orderBy('kategori')->orderBy('nama')->get();

        // Tampilkan view
        return view('monitoring::monitoring.index', [
            // Perangkat
            'daftar' => $daftar,
            // Data perangkat untuk komponen Alpine (tanpa password)
            'perangkatJs' => $daftar->map(fn (PerangkatJaringan $p) => [
                // Id
                'id' => $p->id,
                // Nama
                'nama' => $p->nama,
                // IP
                'ip' => $p->alamat_ip,
                // Port SSH
                'port' => $p->ssh_port,
                // Kategori
                'kategori' => $p->kategori,
                // Lokasi
                'unit' => $p->unit?->nama ?? 'Tanpa lokasi',
                // Password belum diisi (salinan acj_nexus)
                'tanpaPassword' => ! $p->punyaPassword(),
                // Alamat endpoint per perangkat
                'url' => [
                    // Resource
                    'resource' => route('monitoring.resource', $p),
                    // Ping & port
                    'jaringan' => route('monitoring.jaringan', $p),
                    // Log Linux
                    'log' => route('monitoring.log', $p),
                    // Update Linux
                    'update' => route('monitoring.update', $p),
                    // Torch MikroTik
                    'torch' => route('monitoring.torch', $p),
                    // Aktivitas web
                    'aktivitas' => route('monitoring.aktivitas', $p),
                    // Putus sesi
                    'putus' => route('monitoring.putus', $p),
                    // Blokir
                    'blokir' => route('monitoring.blokir', $p),
                ],
            ])->values(),
        ]);
    }

    // Data resource perangkat (JSON), di-cache 15 detik. ?segarkan=1 = abaikan cache
    public function resource(Request $request, PerangkatJaringan $perangkat): JsonResponse
    {
        // Kunci cache per perangkat
        $kunci = "monitoring:perangkat:{$perangkat->id}:resource";
        // Paksa ambil ulang
        if ($request->boolean('segarkan')) {
            // Hapus cache
            Cache::forget($kunci);
        }

        // Ambil dari cache, atau SSH kalau belum ada / kadaluarsa
        $hasil = Cache::remember($kunci, now()->addSeconds(config('monitoring.cache_resource_detik', 15)), function () use ($perangkat) {
            // Pilih service sesuai kategori
            $hasil = $perangkat->isMikrotik() ? $this->mikrotik->ambilResource($perangkat) : $this->linux->ambilResource($perangkat);
            // Status baru
            $status = $hasil['online'] ? 'online' : 'offline';
            // Simpan status hanya kalau berubah (hemat query)
            if ($perangkat->status !== $status) {
                // Tanpa mengubah updated_at form lain
                $perangkat->update(['status' => $status]);
            }

            // Simpan ke cache
            return $hasil;
        });

        // Kirim JSON
        return response()->json(['id' => $perangkat->id, 'diambil_pada' => now()->format('H:i:s'), 'monitoring' => $hasil]);
    }

    // Ping + cek port dari server aplikasi
    public function jaringan(PerangkatJaringan $perangkat): JsonResponse
    {
        // Port sesuai kategori; port 22 diganti port SSH perangkat ini (mis. MikroTik RS memakai 2244)
        $port = array_map(fn ($p) => $p === 22 ? $perangkat->ssh_port : $p, config("monitoring.port.{$perangkat->kategori}", [22]));

        // Ping + port bersamaan (maks. ±1 detik di server Linux)
        return response()->json($this->jaringan->pingDanPort($perangkat->alamat_ip, $perangkat->nama, $port, $perangkat->ssh_port));
    }

    // Baca log server Linux (?jenis=syslog|auth|nginx)
    public function log(Request $request, PerangkatJaringan $perangkat): JsonResponse
    {
        // Khusus Linux
        abort_if($perangkat->isMikrotik(), 400, 'Hanya untuk server Linux.');

        // Kirim JSON (jenis tidak dikenal otomatis jadi syslog)
        return response()->json($this->linux->log($perangkat, (string) $request->query('jenis', 'syslog')));
    }

    // Cek update Ubuntu tertunda (cache 1 jam, ?segarkan=1 = abaikan cache)
    public function update(Request $request, PerangkatJaringan $perangkat): JsonResponse
    {
        // Khusus Linux
        abort_if($perangkat->isMikrotik(), 400, 'Hanya untuk server Linux.');
        // Kunci cache
        $kunci = "monitoring:perangkat:{$perangkat->id}:update";
        // Paksa ambil ulang
        if ($request->boolean('segarkan')) {
            // Hapus cache
            Cache::forget($kunci);
        }

        // Kirim JSON
        return response()->json(Cache::remember($kunci, now()->addSeconds(config('monitoring.cache_update_detik', 3600)), fn () => $this->linux->updateTertunda($perangkat)));
    }

    // Live torch MikroTik 2 detik (?interface=nama)
    public function torch(Request $request, PerangkatJaringan $perangkat): JsonResponse
    {
        // Khusus MikroTik
        abort_unless($perangkat->isMikrotik(), 400, 'Hanya untuk MikroTik.');

        // Kirim JSON
        return response()->json($this->mikrotik->torch($perangkat, (string) $request->query('interface', '')));
    }

    // Website yang sedang dibuka satu IP (?ip=...)
    public function aktivitas(Request $request, PerangkatJaringan $perangkat): JsonResponse
    {
        // Khusus MikroTik
        abort_unless($perangkat->isMikrotik(), 400, 'Hanya untuk MikroTik.');

        // Kirim JSON (IP divalidasi di service)
        return response()->json($this->mikrotik->aktivitas($perangkat, (string) $request->query('ip', '')));
    }

    // Putus sesi sementara satu IP (izin monitoring,ubah)
    public function putus(Request $request, PerangkatJaringan $perangkat): JsonResponse
    {
        // Khusus MikroTik
        abort_unless($perangkat->isMikrotik(), 400, 'Hanya untuk MikroTik.');
        // IP wajib IPv4
        $ip = $request->validate(['ip' => ['required', 'ipv4']], [], ['ip' => 'IP'])['ip'];
        // Jalankan
        $hasil = $this->mikrotik->putusIp($perangkat, $ip);
        // Data monitoring berubah: buang cache supaya tabel langsung segar
        Cache::forget("monitoring:perangkat:{$perangkat->id}:resource");

        // 200 kalau berhasil, 422 kalau gagal
        return response()->json($hasil, $hasil['berhasil'] ? 200 : 422);
    }

    // Blokir IP atau MAC (izin monitoring,ubah)
    public function blokir(BlokirRequest $request, PerangkatJaringan $perangkat): JsonResponse
    {
        // Khusus MikroTik
        abort_unless($perangkat->isMikrotik(), 400, 'Hanya untuk MikroTik.');
        // Data valid
        $data = $request->validated();
        // Blokir MAC atau IP
        $hasil = ($data['jenis'] ?? 'ip') === 'mac'
            // MAC lewat firewall raw
            ? $this->mikrotik->blokirMac($perangkat, $data['mac'], (string) ($data['label'] ?? ''))
            // IP lewat address-list
            : $this->mikrotik->blokirIp($perangkat, $data['ip'], $data['daftar'] ?? 'PENYUSUP', (string) ($data['batas_waktu'] ?? ''));

        // 200 kalau berhasil, 422 kalau gagal
        return response()->json($hasil, $hasil['berhasil'] ? 200 : 422);
    }
}
