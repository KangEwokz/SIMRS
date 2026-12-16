<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form templat kunci layar
use App\Http\Requests\Master\TemplatKunciLayarRequest;
// Model templat kunci layar
use App\Models\TemplatKunciLayar;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master Templat Kunci Layar (16 Des 2026): daftar, tambah, ubah, nonaktifkan / aktifkan.
// Data aktif langsung tampil di dropdown "Templat cepat" pada pop-up Kunci Layar di halaman Monitoring.
class TemplatKunciLayarController extends Controller
{
    // Halaman daftar: cari teks templat, filter status aktif/nonaktif, 25 per halaman
    public function index(Request $request): View
    {
        // Ambil data sesuai filter
        $daftar = TemplatKunciLayar::query()
            // Cari di kolom nm_templat
            ->cari($request->query('cari'), ['nm_templat'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urut berdasarkan ID (urutan tambah)
            ->orderBy('id_templat_kunci_layar')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan daftar
        return view('master.templat-kunci-layar.index', ['daftar' => $daftar]);
    }

    // Halaman form tambah
    public function create(): View
    {
        // Form kosong
        return view('master.templat-kunci-layar.form', ['templat' => new TemplatKunciLayar()]);
    }

    // Simpan templat baru (langsung aktif)
    public function store(TemplatKunciLayarRequest $request): RedirectResponse
    {
        // Buat dari data yang lolos validasi
        TemplatKunciLayar::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.templat-kunci-layar.index')->with('sukses', 'Templat kunci layar berhasil ditambahkan dan langsung tersedia di Monitoring.');
    }

    // Halaman form ubah
    public function edit(TemplatKunciLayar $templatKunciLayar): View
    {
        // Form diisi data lama
        return view('master.templat-kunci-layar.form', ['templat' => $templatKunciLayar]);
    }

    // Simpan perubahan
    public function update(TemplatKunciLayarRequest $request, TemplatKunciLayar $templatKunciLayar): RedirectResponse
    {
        // Perbarui dengan data yang lolos validasi
        $templatKunciLayar->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.templat-kunci-layar.index')->with('sukses', 'Templat kunci layar berhasil diperbarui.');
    }

    // Nonaktifkan / aktifkan kembali templat
    public function status(TemplatKunciLayar $templatKunciLayar): RedirectResponse
    {
        // Balik status aktif / nonaktif
        $templatKunciLayar->update(['is_active' => ! $templatKunciLayar->is_active]);
        // Teks hasil untuk pesan
        $hasil = $templatKunciLayar->is_active ? 'diaktifkan kembali' : 'dinonaktifkan (tidak lagi tampil di pilihan Templat cepat)';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Templat kunci layar #{$templatKunciLayar->id_templat_kunci_layar} {$hasil}.");
    }
}
