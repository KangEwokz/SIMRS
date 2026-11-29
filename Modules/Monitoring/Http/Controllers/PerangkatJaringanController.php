<?php

// Lokasi controller modul Monitoring
namespace Modules\Monitoring\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Model unit (pilihan lokasi)
use App\Models\Unit;
// Model aset (pilihan aset terkait)
use Modules\Asset\Models\Asset;
// Validasi form perangkat
use Modules\Monitoring\Http\Requests\PerangkatJaringanRequest;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Penghubung SSH (uji koneksi)
use Modules\Monitoring\Services\SshConnector;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade cache (hapus cache monitoring perangkat yang diubah)
use Illuminate\Support\Facades\Cache;
// Tipe response halaman view
use Illuminate\View\View;

// Kelola perangkat jaringan yang dipantau (asal: Master Perangkat acj_nexus)
class PerangkatJaringanController extends Controller
{
    // Daftar perangkat: filter kategori + cari, 25 per halaman
    public function index(Request $request): View
    {
        // Ambil perangkat sesuai filter
        $daftar = PerangkatJaringan::query()
            // Muat unit sekaligus (hindari N+1)
            ->with('unit:id,nama')
            // Hitung voucher per perangkat di database
            ->withCount('voucher')
            // Saring kategori
            ->when(in_array($request->query('kategori'), ['mikrotik', 'server_linux'], true), fn ($q) => $q->where('kategori', $request->query('kategori')))
            // Cari di nama, IP, server hotspot
            ->cari($request->query('cari'), ['nama', 'alamat_ip', 'hotspot_server'])
            // MikroTik dulu, lalu urut nama
            ->orderBy('kategori')->orderBy('nama')
            // 25 per halaman
            ->paginate(25)->withQueryString();

        // Tampilkan view
        return view('monitoring::perangkat.index', ['daftar' => $daftar]);
    }

    // Form tambah perangkat
    public function create(): View
    {
        // Perangkat baru: port 22, kategori mikrotik
        return view('monitoring::perangkat.form', ['perangkat' => new PerangkatJaringan(['ssh_port' => 22, 'kategori' => 'mikrotik']), ...$this->pilihan()]);
    }

    // Simpan perangkat baru
    public function store(PerangkatJaringanRequest $request): RedirectResponse
    {
        // Buat perangkat (password dienkripsi otomatis oleh model), status belum dicek, aktif
        $perangkat = PerangkatJaringan::create([...$request->validated(), 'status' => 'belum_dicek', 'is_active' => true]);

        // Kembali ke daftar
        return redirect()->route('perangkat-jaringan.index')->with('sukses', "Perangkat {$perangkat->nama} ditambahkan. Klik \"Uji koneksi\" untuk memastikan SSH bisa dipakai.");
    }

    // Form ubah perangkat (password tidak pernah ditampilkan)
    public function edit(PerangkatJaringan $perangkat): View
    {
        // Form diisi data perangkat
        return view('monitoring::perangkat.form', ['perangkat' => $perangkat, ...$this->pilihan()]);
    }

    // Simpan perubahan; password kosong = password lama tetap
    public function update(PerangkatJaringanRequest $request, PerangkatJaringan $perangkat): RedirectResponse
    {
        // Data valid
        $data = $request->validated();
        // Password kosong: jangan ditimpa
        if (blank($data['ssh_password'] ?? null)) {
            // Buang kolom password dari data
            unset($data['ssh_password']);
        }

        // Simpan perubahan
        $perangkat->update($data);
        // Data monitoring lama di cache tidak berlaku lagi (IP / password bisa berubah)
        Cache::forget("monitoring:perangkat:{$perangkat->id}:resource");

        // Kembali ke daftar
        return redirect()->route('perangkat-jaringan.index')->with('sukses', "Perangkat {$perangkat->nama} diperbarui.");
    }

    // Uji koneksi SSH lalu simpan statusnya (online / offline)
    public function uji(PerangkatJaringan $perangkat, SshConnector $ssh): RedirectResponse
    {
        // Perintah ringan: nama router / hostname server
        $perintah = $perangkat->isMikrotik() ? ':put [/system identity get name]' : 'echo OK && hostname';
        // Jalankan (batas 5 detik)
        $hasil = $ssh->jalankan($perangkat, $perintah, 5);
        // Simpan status
        $perangkat->update(['status' => $hasil['berhasil'] ? 'online' : 'offline']);

        // Gagal
        if (! $hasil['berhasil']) {
            // Pesan merah
            return back()->with('gagal', "Uji koneksi ke {$perangkat->nama} ({$perangkat->alamat_ip}:{$perangkat->ssh_port}) gagal: {$hasil['galat']}");
        }

        // Pesan hijau + jawaban perangkat (dipotong 80 karakter)
        return back()->with('sukses', "Koneksi SSH ke {$perangkat->nama} berhasil".($hasil['keluaran'] !== '' ? ' — jawaban: '.mb_substr($hasil['keluaran'], 0, 80) : '').'.');
    }

    // Nonaktifkan / aktifkan kembali (nonaktif = tidak tampil di Monitoring & Voucher)
    public function status(PerangkatJaringan $perangkat): RedirectResponse
    {
        // Balik status aktif
        $perangkat->update(['is_active' => ! $perangkat->is_active]);

        // Kembali dengan pesan
        return back()->with('sukses', "Perangkat {$perangkat->nama} ".($perangkat->is_active ? 'diaktifkan kembali.' : 'dinonaktifkan.'));
    }

    // Hapus perangkat (soft delete; riwayat voucher tetap tersimpan)
    public function destroy(PerangkatJaringan $perangkat): RedirectResponse
    {
        // Soft delete
        $perangkat->delete();

        // Kembali ke daftar
        return redirect()->route('perangkat-jaringan.index')->with('sukses', "Perangkat {$perangkat->nama} dihapus.");
    }

    // Pilihan dropdown form: unit aktif + aset aktif/cadangan
    private function pilihan(): array
    {
        // Daftar pilihan
        return [
            // Unit aktif urut nama
            'daftarUnit' => Unit::where('is_active', true)->orderBy('nama')->get(['id', 'nama']),
            // Aset (kode + jenis) yang masih dipakai
            'daftarAset' => Asset::whereIn('status', ['aktif', 'cadangan'])->orderBy('kode_asset')->get(['id', 'kode_asset', 'jenis', 'merk']),
        ];
    }
}
