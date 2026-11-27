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
    // Alamat /master: buka tab master pertama yang boleh dilihat grup akun ini (403 kalau tidak ada sama sekali)
    public function awal(Request $request): RedirectResponse
    {
        // Ulangi tab sesuai urutan di config/akses.php
        foreach (config('akses.master') as $route => [, $modul]) {
            // Tab pertama yang boleh dilihat
            if ($request->user()->boleh($modul, 'lihat')) {
                // Pindah ke daftar tab itu
                return redirect()->route($route.'.index');
            }
        }

        // Tidak ada tab master yang boleh dilihat
        abort(403, 'Anda tidak punya akses ke master data.');
    }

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
        // Baris khusus downtime tidak bisa diubah
        $this->tolakKhusus($unit);
        // Form diisi data unit yang dipilih
        return view('master.unit.form', ['unit' => $unit]);
    }

    // Simpan perubahan unit
    public function update(UnitRequest $request, Unit $unit): RedirectResponse
    {
        // Baris khusus downtime tidak bisa diubah
        $this->tolakKhusus($unit);
        // Perbarui unit dengan data yang lolos validasi
        $unit->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.unit.index')->with('sukses', "Unit {$unit->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali unit
    public function status(Unit $unit): RedirectResponse
    {
        // Baris khusus downtime harus tetap nonaktif
        $this->tolakKhusus($unit);
        // Balik status: aktif jadi nonaktif, nonaktif jadi aktif
        $unit->update(['is_active' => ! $unit->is_active]);

        // Teks hasil untuk pesan
        $hasil = $unit->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali ke halaman sebelumnya (filter dan halaman tetap) dengan pesan sukses
        return back()->with('sukses', "Unit {$unit->nama} {$hasil}.");
    }

    // Tolak perubahan pada baris khusus "Semua unit (Downtime)"
    private function tolakKhusus(Unit $unit): void
    {
        // abort_if: tampilkan 403 kalau kondisinya benar
        abort_if($unit->isDowntime(), 403, 'Unit "'.Unit::NAMA_DOWNTIME.'" dipakai sistem untuk tiket downtime dan tidak bisa diubah.');
    }
}
