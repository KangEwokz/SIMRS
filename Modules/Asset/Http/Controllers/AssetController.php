<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Asset\Http\Controllers;

// Rekap per item per jenis
use Modules\Asset\Services\RekapAset;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Enum status aset
use App\Enums\StatusAsset;
// Validasi form aset
use Modules\Asset\Http\Requests\AssetRequest;
// Model aset
use Modules\Asset\Models\Asset;
// Model titik lokasi (pilihan form)
use App\Models\TitikLokasi;
// Model unit (pilihan filter / form)
use App\Models\Unit;
// Pembuat PDF (dompdf)
use Barryvdh\DomPDF\Facade\Pdf;
// Query builder Eloquent
use Illuminate\Database\Eloquent\Builder;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Tipe response umum (PDF)
use Illuminate\Http\Response;
// Objek request dari browser
use Illuminate\Http\Request;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;
// Tipe response halaman view
use Illuminate\View\View;

// Controller modul Asset IT: daftar + filter, detail, tambah, ubah, ubah status, hapus (khusus admin)
class AssetController extends Controller
{
    // Query aset sesuai filter di alamat (?cari, unit_id, kategori, status). Dipakai daftar dan cetak label
    private function queryFilter(Request $request): Builder
    {
        // Susun query
        return Asset::query()
            // Ambil unit dan titik lokasi sekaligus (eager load)
            ->with(['unit:id,nama', 'titikLokasi:id,kode,nama_lokasi'])
            // Cari di kode, merk, jenis, spesifikasi
            ->cari($request->query('cari'), ['kode_asset', 'merk', 'jenis', 'spesifikasi'])
            // Saring unit
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->integer('unit_id')))
            // Saring kategori
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->query('kategori')))
            // Saring status (hanya nilai enum yang valid). "Tidak aktif" = kelompok tidak aktif + cadangan (RekapAset, 8 Des 2026)
            ->when(StatusAsset::tryFrom((string) $request->query('status')), fn ($q, $status) => $status === StatusAsset::TidakAktif
                // Kelompok tidak aktif
                ? $q->whereIn('status', ['tidak_aktif', 'cadangan'])
                // Status lain apa adanya
                : $q->where('status', $status))
            // Urut kode aset
            ->orderBy('kode_asset');
    }

    // Cetak label kode aset (PDF A4, 3 kolom) untuk hasil filter, atau satu aset lewat ?id=
    public function label(Request $request): Response
    {
        // Satu aset tertentu, atau semua aset hasil filter (maksimal 300 label sekali cetak)
        $daftar = $request->filled('id')
            ? Asset::with(['unit:id,nama', 'titikLokasi:id,kode,nama_lokasi'])->whereKey($request->integer('id'))->get()
            : $this->queryFilter($request)->limit(300)->get();

        // Buat PDF label
        return Pdf::loadView('asset::pdf.label-aset', ['daftar' => $daftar])->setPaper('a4')->stream('label-aset.pdf');
    }

    // Halaman daftar aset (filter unit, kategori, status, cari; 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data aset sesuai filter
        $daftar = $this->queryFilter($request)
            // 25 per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Rekap PER ITEM per jenis (Aktif / Rusak / Tidak aktif), mengikuti filter unit kalau dipilih
        $perItem = (new RekapAset())->perItem($request->integer('unit_id') ?: null);

        // Tampilkan view daftar aset
        return view('asset::asset.index', [
            // Data aset
            'daftar' => $daftar,
            // Rekap per item per jenis + totalnya
            'perItem' => $perItem,
            'totalItem' => RekapAset::totalItem($perItem),
            // Pilihan unit
            'daftarUnit' => Unit::tanpaKhusus()->orderBy('nama')->get(['id', 'nama']),
            // Pilihan kategori (isi unik dari data aset)
            'daftarKategori' => Asset::query()->distinct()->orderBy('kategori')->pluck('kategori'),
        ]);
    }

    // Halaman form tambah aset (bisa membawa ?unit_id= dari halaman Asset per Unit)
    public function create(Request $request): View
    {
        // Aset baru berstatus aktif, unit dari parameter (kalau ada)
        $asset = new Asset(['status' => StatusAsset::Aktif, 'unit_id' => $request->integer('unit_id') ?: null]);

        // Tampilkan form
        return view('asset::asset.form', ['asset' => $asset, ...$this->pilihanForm()]);
    }

    // Simpan aset baru
    public function store(AssetRequest $request): RedirectResponse
    {
        // Buat aset dari data valid
        $asset = Asset::create($request->validated());

        // Ke halaman detail aset
        return redirect()->route('asset.show', $asset)->with('sukses', "Aset {$asset->kode_asset} berhasil ditambahkan.");
    }

    // Halaman detail aset (riwayat tiket dan mutasi ditambahkan di langkah 4.3)
    public function show(Asset $asset): View
    {
        // Ambil relasi yang ditampilkan
        $asset->load(['unit', 'titikLokasi']);

        // Tampilkan view detail
        return view('asset::asset.show', [
            // Aset
            'asset' => $asset,
            // 50 tiket terakhir aset ini (riwayat perbaikan)
            'riwayatTiket' => $asset->tiket()->with(['petugas:id,nama', 'unit:id,nama'])->latest('panggil_at')->limit(50)->get(),
            // Riwayat perpindahan, terbaru di atas (langkah 4.3)
            'riwayatMutasi' => $asset->mutasi()->with(['dariTitik', 'keTitik', 'petugas:id,nama'])->latest('tanggal')->latest('id')->get(),
            // Daftar status untuk form ubah status
            'daftarStatus' => StatusAsset::cases(),
        ]);
    }

    // Halaman form ubah aset
    public function edit(Asset $asset): View
    {
        // Form diisi data aset
        return view('asset::asset.form', ['asset' => $asset, ...$this->pilihanForm()]);
    }

    // Simpan perubahan aset
    public function update(AssetRequest $request, Asset $asset): RedirectResponse
    {
        // Perbarui dengan data valid
        $asset->update($request->validated());

        // Kembali ke detail dengan pesan sukses
        return redirect()->route('asset.show', $asset)->with('sukses', 'Aset berhasil diperbarui.');
    }

    // Ubah status aset dari halaman detail (mis. ditandai rusak)
    public function status(Request $request, Asset $asset): RedirectResponse
    {
        // Validasi status dan tanggal rusak
        $data = $request->validate([
            // Status wajib salah satu nilai enum
            'status' => ['required', Rule::enum(StatusAsset::class)],
            // Tanggal rusak wajib kalau status rusak
            'tgl_rusak' => ['nullable', 'required_if:status,rusak', 'date', 'before_or_equal:today'],
            // Keterangan boleh kosong
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ], ['tgl_rusak.required_if' => 'Tanggal rusak wajib diisi kalau status Rusak.'], ['tgl_rusak' => 'tanggal rusak']);

        // Status selain rusak: kosongkan tanggal rusak
        if ($data['status'] !== 'rusak') {
            // Tanggal rusak tidak berlaku
            $data['tgl_rusak'] = null;
        }

        // Simpan perubahan status
        $asset->update($data);

        // Kembali dengan pesan sukses
        return back()->with('sukses', 'Status aset diubah menjadi '.StatusAsset::from($data['status'])->label().'.');
    }

    // Hapus aset (khusus admin, soft delete)
    public function destroy(Request $request, Asset $asset): RedirectResponse
    {
        // Izin hapus sudah dijaga middleware akses:asset,hapus di route

        // Soft delete
        $asset->delete();

        // Kembali ke daftar
        return redirect()->route('asset.index')->with('sukses', "Aset {$asset->kode_asset} dihapus.");
    }

    // Pilihan untuk form aset
    private function pilihanForm(): array
    {
        // Kumpulan pilihan
        return [
            // Unit aktif
            'daftarUnit' => Unit::aktif()->orderBy('nama')->get(['id', 'nama']),
            // Titik aktif untuk disaring per unit di browser: [{id, unit_id, label}]
            'daftarTitik' => TitikLokasi::aktif()->orderBy('kode')->get(['id', 'unit_id', 'kode', 'nama_lokasi'])
                ->map(fn ($t) => ['id' => $t->id, 'unit_id' => $t->unit_id, 'label' => "{$t->kode} · {$t->nama_lokasi}"]),
            // Saran kategori dari data yang sudah ada
            'saranKategori' => Asset::query()->distinct()->orderBy('kategori')->pluck('kategori'),
            // Saran jenis dari data yang sudah ada
            'saranJenis' => Asset::query()->distinct()->orderBy('jenis')->pluck('jenis'),
            // Daftar status
            'daftarStatus' => StatusAsset::cases(),
        ];
    }
}
