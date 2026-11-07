<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form kategori perbaikan
use App\Http\Requests\Master\KategoriPerbaikanRequest;
// Model kategori perbaikan
use App\Models\KategoriPerbaikan;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master kategori perbaikan: daftar, tambah, ubah, nonaktifkan / aktifkan.
// Memakai view bersama master/nama-saja. Baris "Belum diisi" tidak bisa diubah atau diaktifkan.
class KategoriPerbaikanController extends Controller
{
    // Pengaturan teks dan route untuk view bersama
    private const TAMPILAN = [
        // Judul tab dan judul form
        'judulTab' => 'Kategori perbaikan',
        // Kata yang dipakai di tombol dan pesan, mis. "+ Tambah kategori"
        'label' => 'kategori',
        // Awalan nama route
        'rute' => 'master.kategori-perbaikan',
    ];

    // Halaman daftar kategori (pencarian, filter status, 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data kategori sesuai filter
        $daftar = KategoriPerbaikan::query()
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

        // Tampilkan view bersama dengan pengaturan kategori
        return view('master.nama-saja.index', [...self::TAMPILAN, 'daftar' => $daftar]);
    }

    // Halaman form tambah kategori
    public function create(): View
    {
        // Form kosong
        return view('master.nama-saja.form', [...self::TAMPILAN, 'item' => new KategoriPerbaikan()]);
    }

    // Simpan kategori baru
    public function store(KategoriPerbaikanRequest $request): RedirectResponse
    {
        // Buat kategori dari data yang lolos validasi
        $kategori = KategoriPerbaikan::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.kategori-perbaikan.index')->with('sukses', "Kategori {$kategori->nama} berhasil ditambahkan.");
    }

    // Halaman form ubah kategori
    public function edit(KategoriPerbaikan $kategoriPerbaikan): View
    {
        // Tolak kalau ini baris "Belum diisi"
        $this->tolakBelumDiisi($kategoriPerbaikan);

        // Form diisi data kategori
        return view('master.nama-saja.form', [...self::TAMPILAN, 'item' => $kategoriPerbaikan]);
    }

    // Simpan perubahan kategori
    public function update(KategoriPerbaikanRequest $request, KategoriPerbaikan $kategoriPerbaikan): RedirectResponse
    {
        // Tolak kalau ini baris "Belum diisi"
        $this->tolakBelumDiisi($kategoriPerbaikan);

        // Perbarui kategori dengan data yang lolos validasi
        $kategoriPerbaikan->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.kategori-perbaikan.index')->with('sukses', "Kategori {$kategoriPerbaikan->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali kategori
    public function status(KategoriPerbaikan $kategoriPerbaikan): RedirectResponse
    {
        // Tolak kalau ini baris "Belum diisi" (harus tetap nonaktif)
        $this->tolakBelumDiisi($kategoriPerbaikan);

        // Balik status aktif / nonaktif
        $kategoriPerbaikan->update(['is_active' => ! $kategoriPerbaikan->is_active]);

        // Teks hasil untuk pesan
        $hasil = $kategoriPerbaikan->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Kategori {$kategoriPerbaikan->nama} {$hasil}.");
    }

    // Hentikan proses dengan halaman 403 kalau kategori adalah baris "Belum diisi"
    private function tolakBelumDiisi(KategoriPerbaikan $kategori): void
    {
        // abort_if: tampilkan 403 kalau kondisinya benar
        abort_if($kategori->isBelumDiisi(), 403, 'Kategori "Belum diisi" dipakai sistem untuk data lama dan tidak bisa diubah.');
    }
}
