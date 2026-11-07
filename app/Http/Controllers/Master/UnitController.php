<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form unit
use App\Http\Requests\Master\UnitRequest;
// Model unit
use App\Models\Unit;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master unit: daftar, tambah, ubah, nonaktifkan / aktifkan
class UnitController extends Controller
{
    // Halaman daftar unit (dengan pencarian, filter status, 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data unit sesuai filter
        $daftar = Unit::query()
            // Hitung jumlah titik lokasi per unit (subquery di database, bukan di PHP)
            ->withCount('titikLokasi')
            // Cari di kolom kode dan nama
            ->cari($request->query('cari'), ['kode', 'nama'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urutkan berdasarkan nama
            ->orderBy('nama')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan view resources/views/master/unit/index.blade.php
        return view('master.unit.index', ['daftar' => $daftar]);
    }

    // Halaman form tambah unit
    public function create(): View
    {
        // Form yang sama dengan ubah, diisi objek unit kosong
        return view('master.unit.form', ['unit' => new Unit()]);
    }

    // Simpan unit baru
    public function store(UnitRequest $request): RedirectResponse
    {
        // Buat unit dari data yang lolos validasi (is_active otomatis true dari default database)
        $unit = Unit::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.unit.index')->with('sukses', "Unit {$unit->nama} berhasil ditambahkan.");
    }

    // Halaman form ubah unit
    public function edit(Unit $unit): View
    {
        // Form diisi data unit yang dipilih
        return view('master.unit.form', ['unit' => $unit]);
    }

    // Simpan perubahan unit
    public function update(UnitRequest $request, Unit $unit): RedirectResponse
    {
        // Perbarui unit dengan data yang lolos validasi
        $unit->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.unit.index')->with('sukses', "Unit {$unit->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali unit
    public function status(Unit $unit): RedirectResponse
    {
        // Balik status: aktif jadi nonaktif, nonaktif jadi aktif
        $unit->update(['is_active' => ! $unit->is_active]);

        // Teks hasil untuk pesan
        $hasil = $unit->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali ke halaman sebelumnya (filter dan halaman tetap) dengan pesan sukses
        return back()->with('sukses', "Unit {$unit->nama} {$hasil}.");
    }
}
