<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form jadwal morning check
use App\Http\Requests\Master\JadwalMorningCheckRequest;
// Model jadwal morning check
use App\Models\JadwalMorningCheck;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Pembuat teks (slug kode)
use Illuminate\Support\Str;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master Jadwal Morning Check (langkah 13.6): rentang jam checklist Pekerjaan Rutin (Pagi, Siang, ...).
// Tambah, ubah, nonaktifkan / aktifkan; tidak dihapus permanen karena dipakai data checklist lama.
class JadwalMorningCheckController extends Controller
{
    // Halaman daftar: cari nama, filter status, urut tampil, 25 per halaman
    public function index(Request $request): View
    {
        // Ambil data sesuai filter
        $daftar = JadwalMorningCheck::query()
            // Cari di nama
            ->cari($request->query('cari'), ['nama'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urut tampil, lalu id
            ->orderBy('urutan')->orderBy('id')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan daftar
        return view('master.jadwal-morning-check.index', ['daftar' => $daftar]);
    }

    // Halaman form tambah
    public function create(): View
    {
        // Jadwal baru otomatis diberi urutan paling akhir (urutan terbesar + 1)
        $jadwal = new JadwalMorningCheck(['urutan' => (JadwalMorningCheck::max('urutan') ?? 0) + 1]);

        // Form kosong
        return view('master.jadwal-morning-check.form', ['jadwal' => $jadwal]);
    }

    // Simpan jadwal baru (langsung aktif)
    public function store(JadwalMorningCheckRequest $request): RedirectResponse
    {
        // Data yang lolos validasi
        $data = $request->validated();
        // Kode dibuat otomatis dari nama, mis. "Pagi Sabtu" → "pagi_sabtu" (dipakai di alamat halaman, tidak bisa diubah)
        $data['kode'] = $this->kodeBaru($data['nama']);
        // Simpan
        $jadwal = JadwalMorningCheck::create($data);

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.jadwal-morning-check.index')->with('sukses', "Jadwal {$jadwal->nama} berhasil ditambahkan.");
    }

    // Halaman form ubah
    public function edit(JadwalMorningCheck $jadwalMorningCheck): View
    {
        // Form diisi data lama
        return view('master.jadwal-morning-check.form', ['jadwal' => $jadwalMorningCheck]);
    }

    // Simpan perubahan (kode tidak ikut berubah)
    public function update(JadwalMorningCheckRequest $request, JadwalMorningCheck $jadwalMorningCheck): RedirectResponse
    {
        // Perbarui dengan data yang lolos validasi
        $jadwalMorningCheck->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.jadwal-morning-check.index')->with('sukses', "Jadwal {$jadwalMorningCheck->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali
    public function status(JadwalMorningCheck $jadwalMorningCheck): RedirectResponse
    {
        // Mau dinonaktifkan: jadwal aktif terakhir tidak boleh dimatikan (checklist jadi tidak bisa diisi)
        if ($jadwalMorningCheck->is_active && JadwalMorningCheck::aktif()->count() <= 1) {
            // Tolak dengan pesan
            return back()->with('gagal', 'Minimal harus ada satu jadwal aktif, supaya checklist Pekerjaan Rutin tetap bisa diisi.');
        }

        // Mau diaktifkan: jam tidak boleh bertabrakan dengan jadwal aktif lain
        if (! $jadwalMorningCheck->is_active && ($bentrok = JadwalMorningCheckRequest::bentrokDengan($jadwalMorningCheck))) {
            // Tolak dengan pesan
            return back()->with('gagal', "Jam jadwal {$jadwalMorningCheck->nama} bertabrakan dengan jadwal {$bentrok->nama} ({$bentrok->mulai()}–{$bentrok->selesai()}). Ubah jamnya dulu.");
        }

        // Balik status aktif / nonaktif
        $jadwalMorningCheck->update(['is_active' => ! $jadwalMorningCheck->is_active]);
        // Teks hasil untuk pesan
        $hasil = $jadwalMorningCheck->is_active ? 'diaktifkan kembali' : 'dinonaktifkan (tidak muncul di checklist & rekap kepatuhan)';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Jadwal {$jadwalMorningCheck->nama} {$hasil}.");
    }

    // Kode unik dari nama: huruf kecil + garis bawah, ditambah angka kalau sudah dipakai (termasuk yang terhapus)
    private function kodeBaru(string $nama): string
    {
        // Dasar kode, maks. 25 karakter (sisa untuk akhiran angka); nama tanpa huruf/angka → "jadwal"
        $dasar = Str::limit(Str::slug($nama, '_'), 25, '') ?: 'jadwal';
        // Mulai dari dasar
        $kode = $dasar;
        // Akhiran angka
        $n = 2;
        // Selama kode sudah ada, coba angka berikutnya
        while (JadwalMorningCheck::withTrashed()->where('kode', $kode)->exists()) {
            // Mis. pagi_2
            $kode = $dasar.'_'.$n++;
        }

        // Kode unik
        return $kode;
    }
}
