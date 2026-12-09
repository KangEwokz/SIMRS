<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form kamus platform
use App\Http\Requests\Master\PlatformMonitoringRequest;
// Model kamus platform
use App\Models\PlatformMonitoring;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master Kamus Platform Monitoring (langkah 13.8): domain → nama aplikasi/website untuk Aktivitas web, Log DNS,
// dan laporan. Tambah, ubah, nonaktifkan / aktifkan (tidak dihapus permanen).
class PlatformMonitoringController extends Controller
{
    // Halaman daftar: cari nama / kategori / kata kunci, filter status, urut cocok, 25 per halaman
    public function index(Request $request): View
    {
        // Ambil data sesuai filter
        $daftar = PlatformMonitoring::query()
            // Cari
            ->cari($request->query('cari'), ['nama', 'kategori', 'kata_kunci'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urut cocok, lalu id
            ->orderBy('urutan')->orderBy('id')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan daftar
        return view('master.platform-monitoring.index', ['daftar' => $daftar]);
    }

    // Halaman form tambah
    public function create(): View
    {
        // Platform baru diberi urutan paling akhir (+10), warna netral
        $platform = new PlatformMonitoring(['urutan' => (PlatformMonitoring::max('urutan') ?? 0) + 10, 'warna' => 'netral']);

        // Form kosong
        return view('master.platform-monitoring.form', $this->dataForm($platform));
    }

    // Simpan platform baru (langsung aktif)
    public function store(PlatformMonitoringRequest $request): RedirectResponse
    {
        // Buat dari data yang lolos validasi
        $platform = PlatformMonitoring::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.platform-monitoring.index')->with('sukses', "Platform {$platform->nama} berhasil ditambahkan dan langsung dipakai di Monitoring.");
    }

    // Halaman form ubah
    public function edit(PlatformMonitoring $platformMonitoring): View
    {
        // Form diisi data lama
        return view('master.platform-monitoring.form', $this->dataForm($platformMonitoring));
    }

    // Simpan perubahan
    public function update(PlatformMonitoringRequest $request, PlatformMonitoring $platformMonitoring): RedirectResponse
    {
        // Perbarui dengan data yang lolos validasi
        $platformMonitoring->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.platform-monitoring.index')->with('sukses', "Platform {$platformMonitoring->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali
    public function status(PlatformMonitoring $platformMonitoring): RedirectResponse
    {
        // Balik status aktif / nonaktif
        $platformMonitoring->update(['is_active' => ! $platformMonitoring->is_active]);
        // Teks hasil untuk pesan
        $hasil = $platformMonitoring->is_active ? 'diaktifkan kembali' : 'dinonaktifkan (domainnya tidak lagi dinamai platform ini)';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Platform {$platformMonitoring->nama} {$hasil}.");
    }

    // Data form: platform + daftar kategori yang sudah ada (saran isian)
    private function dataForm(PlatformMonitoring $platform): array
    {
        // Kategori unik, urut abjad (1 query kecil)
        $kategori = PlatformMonitoring::query()->toBase()->whereNull('deleted_at')->distinct()->orderBy('kategori')->pluck('kategori');

        // Data untuk view
        return ['platform' => $platform, 'daftarKategori' => $kategori];
    }
}
