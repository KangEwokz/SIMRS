<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form jenis surat
use App\Http\Requests\Master\JenisSuratRequest;
// Model jenis surat
use App\Models\JenisSurat;
// Penyaring HTML editor
use App\Support\HtmlAman;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master Jenis Surat (R10 6 Des 2026): nama, kode nomor surat, template isi; nonaktifkan / aktifkan kembali
class JenisSuratController extends Controller
{
    // Halaman daftar: cari nama / kode, filter status, 25 per halaman
    public function index(Request $request): View
    {
        // Kata kunci pencarian
        $cari = trim((string) $request->query('cari'));

        // Ambil data sesuai filter
        $daftar = JenisSurat::query()
            // Cari di nama & kode
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'ilike', "%{$cari}%")->orWhere('kode', 'ilike', "%{$cari}%")))
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urut nama
            ->orderBy('nama')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan daftar
        return view('master.jenis-surat.index', ['daftar' => $daftar]);
    }

    // Halaman form tambah
    public function create(): View
    {
        // Form kosong
        return view('master.jenis-surat.form', ['jenis' => new JenisSurat()]);
    }

    // Simpan jenis baru
    public function store(JenisSuratRequest $request): RedirectResponse
    {
        // Buat (template disaring)
        $jenis = JenisSurat::create(['template' => HtmlAman::bersihkan($request->validated('template'))] + $request->safe()->only(['nama', 'kode', 'format', 'pakai_tindak_lanjut']));

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.jenis-surat.index')->with('sukses', "Jenis surat {$jenis->nama} berhasil ditambahkan.");
    }

    // Halaman form ubah
    public function edit(JenisSurat $jenisSurat): View
    {
        // Form diisi data lama
        return view('master.jenis-surat.form', ['jenis' => $jenisSurat]);
    }

    // Simpan perubahan (nomor surat yang sudah terbit tidak berubah walau kode diganti)
    public function update(JenisSuratRequest $request, JenisSurat $jenisSurat): RedirectResponse
    {
        // Perbarui (template disaring)
        $jenisSurat->update(['template' => HtmlAman::bersihkan($request->validated('template'))] + $request->safe()->only(['nama', 'kode', 'format', 'pakai_tindak_lanjut']));

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.jenis-surat.index')->with('sukses', "Jenis surat {$jenisSurat->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali
    public function status(JenisSurat $jenisSurat): RedirectResponse
    {
        // Balik status
        $jenisSurat->update(['is_active' => ! $jenisSurat->is_active]);
        // Teks hasil untuk pesan
        $hasil = $jenisSurat->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali dengan pesan sukses
        return back()->with('sukses', "Jenis surat {$jenisSurat->nama} {$hasil}.");
    }
}
