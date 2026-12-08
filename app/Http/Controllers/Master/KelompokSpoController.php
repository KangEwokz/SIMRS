<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form kelompok SPO
use App\Http\Requests\Master\KelompokSpoRequest;
// Model kelompok SPO
use App\Models\KelompokSpo;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master kelompok SPO (langkah 12.1): daftar, tambah, ubah, nonaktifkan / aktifkan. Memakai view bersama master/nama-saja.
class KelompokSpoController extends Controller
{
    // Pengaturan teks dan route untuk view bersama
    private const TAMPILAN = [
        // Judul tab dan judul form
        'judulTab' => 'Kelompok SPO',
        // Kata yang dipakai di tombol dan pesan
        'label' => 'kelompok SPO',
        // Awalan nama route
        'rute' => 'master.kelompok-spo',
    ];

    // Halaman daftar kelompok SPO (pencarian, filter status, 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data sesuai filter
        $daftar = KelompokSpo::query()
            // Cari di kolom nama
            ->cari($request->query('cari'), ['nama'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urutkan berdasarkan nama
            ->orderBy('nama')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan view bersama
        return view('master.nama-saja.index', [...self::TAMPILAN, 'daftar' => $daftar]);
    }

    // Halaman form tambah
    public function create(): View
    {
        // Form kosong
        return view('master.nama-saja.form', [...self::TAMPILAN, 'item' => new KelompokSpo()]);
    }

    // Simpan kelompok baru
    public function store(KelompokSpoRequest $request): RedirectResponse
    {
        // Buat dari data yang lolos validasi
        $kelompok = KelompokSpo::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.kelompok-spo.index')->with('sukses', "Kelompok SPO {$kelompok->nama} berhasil ditambahkan.");
    }

    // Halaman form ubah
    public function edit(KelompokSpo $kelompokSpo): View
    {
        // Form diisi data kelompok
        return view('master.nama-saja.form', [...self::TAMPILAN, 'item' => $kelompokSpo]);
    }

    // Simpan perubahan
    public function update(KelompokSpoRequest $request, KelompokSpo $kelompokSpo): RedirectResponse
    {
        // Perbarui dengan data yang lolos validasi
        $kelompokSpo->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.kelompok-spo.index')->with('sukses', "Kelompok SPO {$kelompokSpo->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali
    public function status(KelompokSpo $kelompokSpo): RedirectResponse
    {
        // Balik status aktif / nonaktif
        $kelompokSpo->update(['is_active' => ! $kelompokSpo->is_active]);

        // Teks hasil untuk pesan
        $hasil = $kelompokSpo->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Kelompok SPO {$kelompokSpo->nama} {$hasil}.");
    }
}
