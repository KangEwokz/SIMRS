<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form hari libur
use App\Http\Requests\Master\HariLiburRequest;
// Model hari libur
use App\Models\HariLibur;
// Format tanggal tampilan
use App\Support\Format;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master Hari Libur (R10 6 Des 2026): daftar per tahun, tambah, ubah, nonaktifkan / aktifkan
class HariLiburController extends Controller
{
    // Halaman daftar: filter tahun (bawaan tahun ini), cari keterangan, status, 25 per halaman
    public function index(Request $request): View
    {
        // Tahun terpilih (bawaan tahun ini)
        $tahun = $request->integer('tahun') ?: (int) now()->year;
        // Kata kunci pencarian
        $cari = trim((string) $request->query('cari'));

        // Ambil data sesuai filter
        $daftar = HariLibur::query()
            // Tahun terpilih (pilihan "semua" tidak disaring)
            ->when($request->query('tahun') !== 'semua', fn ($q) => $q->whereYear('tanggal', $tahun))
            // Cari di keterangan
            ->when($cari !== '', fn ($q) => $q->where('keterangan', 'ilike', '%'.$cari.'%'))
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urut tanggal
            ->orderBy('tanggal')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Pilihan tahun: tahun yang ada di tabel + tahun ini & tahun depan
        $daftarTahun = HariLibur::query()->toBase()->whereNull('deleted_at')->selectRaw('DISTINCT EXTRACT(YEAR FROM tanggal)::int AS t')->pluck('t')
            // Tambah tahun ini & depan
            ->push((int) now()->year, (int) now()->year + 1)->unique()->sortDesc()->values();

        // Tampilkan daftar
        return view('master.hari-libur.index', ['daftar' => $daftar, 'tahun' => $tahun, 'daftarTahun' => $daftarTahun]);
    }

    // Halaman form tambah
    public function create(): View
    {
        // Form kosong
        return view('master.hari-libur.form', ['hariLibur' => new HariLibur()]);
    }

    // Simpan hari libur baru
    public function store(HariLiburRequest $request): RedirectResponse
    {
        // Buat dari data yang lolos validasi
        $hariLibur = HariLibur::create($request->validated());

        // Kembali ke daftar tahun tanggal itu dengan pesan sukses
        return redirect()->route('master.hari-libur.index', ['tahun' => $hariLibur->tanggal->year])->with('sukses', 'Hari libur '.Format::tanggal($hariLibur->tanggal).' berhasil ditambahkan.');
    }

    // Halaman form ubah
    public function edit(HariLibur $hariLibur): View
    {
        // Form diisi data lama
        return view('master.hari-libur.form', ['hariLibur' => $hariLibur]);
    }

    // Simpan perubahan
    public function update(HariLiburRequest $request, HariLibur $hariLibur): RedirectResponse
    {
        // Perbarui dengan data yang lolos validasi
        $hariLibur->update($request->validated());

        // Kembali ke daftar tahun tanggal itu dengan pesan sukses
        return redirect()->route('master.hari-libur.index', ['tahun' => $hariLibur->tanggal->year])->with('sukses', 'Hari libur '.Format::tanggal($hariLibur->tanggal).' berhasil diperbarui.');
    }

    // Nonaktifkan / aktifkan kembali
    public function status(HariLibur $hariLibur): RedirectResponse
    {
        // Balik status aktif / nonaktif
        $hariLibur->update(['is_active' => ! $hariLibur->is_active]);
        // Teks hasil untuk pesan
        $hasil = $hariLibur->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', 'Hari libur '.Format::tanggal($hariLibur->tanggal)." {$hasil}.");
    }
}
