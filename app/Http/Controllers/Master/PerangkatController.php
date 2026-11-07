<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form perangkat
use App\Http\Requests\Master\PerangkatRequest;
// Model perangkat
use App\Models\Perangkat;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master perangkat: daftar, tambah, ubah, nonaktifkan / aktifkan.
// Memakai view bersama master/nama-saja (sama dengan kategori perbaikan, karena kolomnya hanya nama).
class PerangkatController extends Controller
{
    // Pengaturan teks dan route untuk view bersama
    private const TAMPILAN = [
        // Judul tab dan judul form
        'judulTab' => 'Perangkat',
        // Kata yang dipakai di tombol dan pesan, mis. "+ Tambah perangkat"
        'label' => 'perangkat',
        // Awalan nama route
        'rute' => 'master.perangkat',
    ];

    // Halaman daftar perangkat (pencarian, filter status, 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data perangkat sesuai filter
        $daftar = Perangkat::query()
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

        // Tampilkan view bersama dengan pengaturan perangkat
        return view('master.nama-saja.index', [...self::TAMPILAN, 'daftar' => $daftar]);
    }

    // Halaman form tambah perangkat
    public function create(): View
    {
        // Form kosong
        return view('master.nama-saja.form', [...self::TAMPILAN, 'item' => new Perangkat()]);
    }

    // Simpan perangkat baru
    public function store(PerangkatRequest $request): RedirectResponse
    {
        // Buat perangkat dari data yang lolos validasi
        $perangkat = Perangkat::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.perangkat.index')->with('sukses', "Perangkat {$perangkat->nama} berhasil ditambahkan.");
    }

    // Halaman form ubah perangkat
    public function edit(Perangkat $perangkat): View
    {
        // Form diisi data perangkat
        return view('master.nama-saja.form', [...self::TAMPILAN, 'item' => $perangkat]);
    }

    // Simpan perubahan perangkat
    public function update(PerangkatRequest $request, Perangkat $perangkat): RedirectResponse
    {
        // Perbarui perangkat dengan data yang lolos validasi
        $perangkat->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.perangkat.index')->with('sukses', "Perangkat {$perangkat->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali perangkat
    public function status(Perangkat $perangkat): RedirectResponse
    {
        // Balik status aktif / nonaktif
        $perangkat->update(['is_active' => ! $perangkat->is_active]);

        // Teks hasil untuk pesan
        $hasil = $perangkat->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Perangkat {$perangkat->nama} {$hasil}.");
    }
}
