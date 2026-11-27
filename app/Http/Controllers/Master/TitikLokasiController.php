<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form titik lokasi
use App\Http\Requests\Master\TitikLokasiRequest;
// Model titik lokasi
use App\Models\TitikLokasi;
// Model unit, untuk pilihan unit
use App\Models\Unit;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master titik lokasi: daftar, tambah, ubah, nonaktifkan / aktifkan
class TitikLokasiController extends Controller
{
    // Halaman daftar titik lokasi (pencarian, filter unit dan status, 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data titik sesuai filter
        $daftar = TitikLokasi::query()
            // Ambil data unit sekaligus (eager load, hindari query berulang per baris)
            ->with('unit')
            // Cari di kolom kode dan nama lokasi
            ->cari($request->query('cari'), ['kode', 'nama_lokasi'])
            // Saring per unit kalau dipilih
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->integer('unit_id')))
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urutkan berdasarkan kode
            ->orderBy('kode')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan daftar + pilihan unit untuk filter
        return view('master.titik-lokasi.index', [
            // Data titik
            'daftar' => $daftar,
            // Semua unit (termasuk nonaktif) untuk pilihan filter
            'daftarUnit' => Unit::tanpaKhusus()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Halaman form tambah titik lokasi
    public function create(): View
    {
        // Form kosong + pilihan unit
        return view('master.titik-lokasi.form', [
            // Objek titik kosong
            'titik' => new TitikLokasi(),
            // Hanya unit aktif yang bisa dipilih
            'daftarUnit' => Unit::aktif()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Simpan titik lokasi baru
    public function store(TitikLokasiRequest $request): RedirectResponse
    {
        // Buat titik dari data yang lolos validasi
        $titik = TitikLokasi::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.titik-lokasi.index')->with('sukses', "Titik {$titik->kode} berhasil ditambahkan.");
    }

    // Halaman form ubah titik lokasi
    public function edit(TitikLokasi $titikLokasi): View
    {
        // Form diisi data titik + pilihan unit
        return view('master.titik-lokasi.form', [
            // Titik yang diubah
            'titik' => $titikLokasi,
            // Unit aktif, ditambah unit titik ini sendiri walaupun sudah nonaktif
            'daftarUnit' => Unit::where('is_active', true)->orWhere('id', $titikLokasi->unit_id)->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Simpan perubahan titik lokasi
    public function update(TitikLokasiRequest $request, TitikLokasi $titikLokasi): RedirectResponse
    {
        // Perbarui titik dengan data yang lolos validasi
        $titikLokasi->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.titik-lokasi.index')->with('sukses', "Titik {$titikLokasi->kode} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali titik lokasi
    public function status(TitikLokasi $titikLokasi): RedirectResponse
    {
        // Balik status aktif / nonaktif
        $titikLokasi->update(['is_active' => ! $titikLokasi->is_active]);

        // Teks hasil untuk pesan
        $hasil = $titikLokasi->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Titik {$titikLokasi->kode} {$hasil}.");
    }
}
