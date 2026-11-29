<?php

// Lokasi controller di dalam aplikasi
namespace Modules\AssetCare\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Validasi form asset care
use Modules\AssetCare\Http\Requests\AssetCareRequest;
// Model asset care
use Modules\AssetCare\Models\AssetCare;
// Model petugas (pilihan form)
use App\Models\Petugas;
// Model titik lokasi (pilihan form / ringkasan)
use App\Models\TitikLokasi;
// Model unit (filter)
use App\Models\Unit;
// Helper format (pilihan bulan)
use App\Support\Format;
// Pembantu simpan + kompres foto
use App\Support\FotoKompres;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Helper tanggal
use Illuminate\Support\Carbon;
// Tipe response halaman view
use Illuminate\View\View;

// Controller asset care: daftar, catat perawatan (foto sebelum/sesudah), detail + persetujuan, ubah, hapus (admin)
class AssetCareController extends Controller
{
    // Halaman daftar perawatan: filter bulan, unit, periode; 25 per halaman
    public function index(Request $request): View
    {
        // Bulan terpilih (YYYY-MM); parameter kosong = semua bulan; tanpa parameter = bulan ini
        $bulan = $request->has('bulan') ? (string) $request->query('bulan') : now()->format('Y-m');
        // Rentang bulan (null kalau semua bulan)
        $awal = preg_match('/^\d{4}-\d{2}$/', $bulan) ? Carbon::createFromFormat('Y-m-d', "{$bulan}-01")->startOfDay() : null;

        // Query dasar dengan filter
        $dasar = AssetCare::query()
            // Saring bulan
            ->when($awal, fn ($q) => $q->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()]))
            // Saring unit lewat titik lokasi
            ->when($request->filled('unit_id'), fn ($q) => $q->whereHas('titikLokasi', fn ($t) => $t->where('unit_id', $request->integer('unit_id'))))
            // Saring periode
            ->when(in_array($request->query('periode'), ['mingguan', 'bulanan'], true), fn ($q) => $q->where('periode', $request->query('periode')));

        // Daftar untuk tabel
        $daftar = (clone $dasar)
            // Eager load titik + unit, petugas, dan jumlah persetujuan
            ->with(['titikLokasi.unit:id,nama', 'petugas:id,nama'])->withCount('persetujuan')
            // Terbaru di atas
            ->orderByDesc('tanggal')->orderByDesc('id')
            // 25 per halaman
            ->paginate(25)->withQueryString();

        // Tampilkan view
        return view('asset-care::asset-care.index', [
            // Data perawatan
            'daftar' => $daftar,
            // Bulan terpilih
            'bulan' => $bulan,
            // Ringkasan sesuai filter
            'ringkasan' => [
                // Jumlah perawatan
                'jumlah' => (clone $dasar)->count(),
                // Jumlah titik berbeda yang dirawat
                'titik' => (clone $dasar)->distinct()->count('titik_lokasi_id'),
                // Total titik aktif
                'totalTitik' => TitikLokasi::aktif()->count(),
                // Belum ada persetujuan
                'belumDisetujui' => (clone $dasar)->doesntHave('persetujuan')->count(),
            ],
            // Pilihan bulan
            'pilihanBulan' => Format::pilihanBulan(),
            // Pilihan unit
            'daftarUnit' => Unit::tanpaKhusus()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Halaman form catat perawatan (bisa membawa ?titik_lokasi_id=)
    public function create(Request $request): View
    {
        // Perawatan baru: hari ini, petugas = petugas akun login, mingguan
        $care = new AssetCare([
            // Titik dari parameter
            'titik_lokasi_id' => $request->integer('titik_lokasi_id') ?: null,
            // Hari ini
            'tanggal' => now(),
            // Petugas akun login
            'petugas_id' => $request->user()->petugas?->id,
            // Mingguan
            'periode' => 'mingguan',
        ]);

        // Tampilkan form
        return view('asset-care::asset-care.form', ['care' => $care, ...$this->pilihanForm()]);
    }

    // Simpan perawatan baru
    public function store(AssetCareRequest $request): RedirectResponse
    {
        // Data valid tanpa file
        $data = collect($request->validated())->except(['foto_sebelum', 'foto_sesudah'])->all();
        // Simpan foto (kalau ada), dikompres ke asset_care/YYYY-MM/
        $data = [...$data, ...$this->simpanFoto($request)];

        // Buat data perawatan
        $care = AssetCare::create($data);

        // Ke detail dengan pesan sukses
        return redirect()->route('asset-care.show', $care)->with('sukses', 'Perawatan berhasil dicatat.');
    }

    // Halaman detail perawatan + persetujuan
    public function show(AssetCare $assetCare): View
    {
        // Ambil relasi
        $assetCare->load(['titikLokasi.unit', 'titikLokasi.assets', 'petugas', 'persetujuan']);

        // Tampilkan view detail
        return view('asset-care::asset-care.show', ['care' => $assetCare]);
    }

    // Halaman form ubah perawatan
    public function edit(AssetCare $assetCare): View
    {
        // Form diisi data perawatan
        return view('asset-care::asset-care.form', ['care' => $assetCare, ...$this->pilihanForm()]);
    }

    // Simpan perubahan perawatan (foto lama diganti kalau ada foto baru)
    public function update(AssetCareRequest $request, AssetCare $assetCare): RedirectResponse
    {
        // Data valid tanpa file
        $data = collect($request->validated())->except(['foto_sebelum', 'foto_sesudah'])->all();
        // Foto baru (kalau diunggah)
        $foto = $this->simpanFoto($request);

        // Hapus file foto lama yang diganti
        foreach ($foto as $kolom => $path) {
            // Hapus file lama
            FotoKompres::hapus($assetCare->{$kolom});
        }

        // Simpan perubahan
        $assetCare->update([...$data, ...$foto]);

        // Kembali ke detail
        return redirect()->route('asset-care.show', $assetCare)->with('sukses', 'Perawatan berhasil diperbarui.');
    }

    // Hapus perawatan (khusus admin, soft delete)
    public function destroy(Request $request, AssetCare $assetCare): RedirectResponse
    {
        // Izin hapus sudah dijaga middleware akses:asset_care,hapus di route

        // Soft delete
        $assetCare->delete();

        // Kembali ke daftar
        return redirect()->route('asset-care.index')->with('sukses', 'Data perawatan dihapus.');
    }

    // Simpan foto sebelum / sesudah yang diunggah; hasil [kolom => path]
    private function simpanFoto(Request $request): array
    {
        // Hasil
        $hasil = [];

        // Periksa dua kolom foto
        foreach (['foto_sebelum', 'foto_sesudah'] as $kolom) {
            // Hanya kalau ada file
            if ($request->hasFile($kolom)) {
                // Kompres dan simpan
                $hasil[$kolom] = FotoKompres::simpan($request->file($kolom), 'asset_care');
            }
        }

        // Kembalikan path yang tersimpan
        return $hasil;
    }

    // Pilihan untuk form
    private function pilihanForm(): array
    {
        // Kumpulan pilihan
        return [
            // Titik aktif dikelompokkan per nama unit
            'daftarTitik' => TitikLokasi::aktif()->with('unit:id,nama')->orderBy('kode')->get()->groupBy('unit.nama')->sortKeys(),
            // Petugas aktif
            'daftarPetugas' => Petugas::aktif()->orderBy('nama')->get(['id', 'nama']),
        ];
    }
}
