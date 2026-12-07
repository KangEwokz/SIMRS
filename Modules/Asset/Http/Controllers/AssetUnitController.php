<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Asset\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Model aset
use Modules\Asset\Models\Asset;
// Model unit
use App\Models\Unit;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Facade database (tabel asset_care)
use Illuminate\Support\Facades\DB;
// Helper tanggal
use Illuminate\Support\Carbon;
// Tipe response halaman view
use Illuminate\View\View;
// Rekap per perangkat (peran otomatis)
use Modules\Asset\Services\RekapAset;

// Controller halaman "Asset per Unit" (sesuai mockup): daftar unit di kiri, titik lokasi + aset unit terpilih di kanan.
// Sejak 8 Des 2026 hanya menampilkan aset berkondisi BAIK (status aktif, siap dipakai) dan dihitung PER PERANGKAT: di satu titik CPU = Main Unit,
// Monitor/Keyboard/Mouse = Komponen (1 Komputer), barang lain berdiri sendiri (RekapAset). Rusak / tidak aktif dilihat di Asset IT.
class AssetUnitController extends Controller
{
    // Halaman Asset per Unit, unit dipilih lewat ?unit=ID
    public function index(Request $request): View
    {
        // Semua unit aktif (Master Data) + jumlah perangkat aktif (aset aktif selain monitor/keyboard/mouse, dihitung di database)
        $semuaUnit = Unit::aktif()->withCount(['assets as perangkat_count' => fn ($q) => $q->where('status', 'aktif')
            // Komponen komputer tidak dihitung sebagai perangkat
            ->whereRaw("LOWER(TRIM(jenis)) NOT IN ('".implode("', '", RekapAset::JENIS_KOMPONEN)."')")])->orderBy('nama')->get(['id', 'kode', 'nama', 'aset_aktif']);
        // Unit aktif di Asset per Unit (daftar utama) dan yang dinonaktifkan khusus di Asset per Unit (kelompok terpisah)
        [$daftarUnit, $unitNonaktif] = $semuaUnit->partition(fn ($u) => $u->aset_aktif);

        // Unit terpilih: dari parameter (boleh unit nonaktif di Asset per Unit), atau unit aktif pertama yang punya perangkat
        $unit = $semuaUnit->firstWhere('id', $request->integer('unit')) ?? $daftarUnit->firstWhere('perangkat_count', '>', 0) ?? $daftarUnit->first();

        // Belum ada unit sama sekali
        if (! $unit) {
            // Tampilkan halaman kosong
            return view('asset::asset-unit.index', ['daftarUnit' => $daftarUnit, 'unitNonaktif' => $unitNonaktif, 'unit' => null]);
        }

        // Titik lokasi unit ini beserta aset berkondisi baik (eager load, urut kode)
        $titik = $unit->titikLokasi()->with(['assets' => fn ($q) => $q->where('status', 'aktif')->orderBy('kode_asset')])->orderBy('kode')->get();
        // Aset berkondisi baik unit ini yang belum ditempatkan di titik mana pun
        $tanpaTitik = Asset::where('unit_id', $unit->id)->where('status', 'aktif')->whereNull('titik_lokasi_id')->orderBy('kode_asset')->get();

        // Tanggal asset care terakhir per titik (tabel asset_care, dikelompokkan di database)
        $careTerakhir = DB::table('asset_care')->whereNull('deleted_at')->whereIn('titik_lokasi_id', $titik->pluck('id'))
            // Tanggal terbaru per titik
            ->selectRaw('titik_lokasi_id, MAX(tanggal) AS terakhir')->groupBy('titik_lokasi_id')
            // Hasil: [id titik => tanggal]
            ->pluck('terakhir', 'titik_lokasi_id')
            // Ubah teks tanggal menjadi objek Carbon
            ->map(fn ($tgl) => Carbon::parse($tgl));

        // Semua aset berkondisi baik unit ini (untuk hitung ringkasan)
        $semuaAset = $titik->flatMap->assets->concat($tanpaTitik);
        // Rekap perangkat
        $rekap = new RekapAset();

        // Tampilkan view
        return view('asset::asset-unit.index', [
            // Daftar unit aktif di Asset per Unit (kiri)
            'daftarUnit' => $daftarUnit,
            // Unit yang dinonaktifkan khusus di Asset per Unit (kiri, kelompok bawah)
            'unitNonaktif' => $unitNonaktif,
            // Unit terpilih
            'unit' => $unit,
            // Titik + aset
            'titik' => $titik,
            // Aset tanpa titik
            'tanpaTitik' => $tanpaTitik,
            // Asset care terakhir per titik
            'careTerakhir' => $careTerakhir,
            // Ringkasan unit
            'ringkasan' => [
                // Jumlah titik
                'titik' => $titik->count(),
                // Perangkat kondisi baik per jenis, mis. [Komputer => 1, Printer => 1]
                'perangkat' => RekapAset::hitungPerangkat($semuaAset),
                // Jumlah item kondisi baik (semua barang)
                'item' => $semuaAset->count(),
                // Asset care terakhir di unit ini
                'care' => $careTerakhir->max(),
            ],
            // Monitor/Keyboard/Mouse aktif tanpa CPU aktif di titiknya
            'komponenLepas' => $rekap->komponenLepas($unit->id),
        ]);
    }

    // Aktifkan / nonaktifkan unit KHUSUS di Asset per Unit (8 Des 2026). Status unit di Master Data tidak berubah, jadi unit
    // tetap bisa dipilih di tiket, aset, dll. Unit nonaktif tidak dihitung di total perangkat per unit kerja.
    public function status(Unit $unit): RedirectResponse
    {
        // Balik status
        $unit->update(['aset_aktif' => ! $unit->aset_aktif]);

        // Kembali ke unit itu + pesan
        return redirect()->route('asset-unit.index', ['unit' => $unit->id])->with('sukses', $unit->aset_aktif
            ? "{$unit->nama} diaktifkan kembali di Asset per Unit."
            : "{$unit->nama} dinonaktifkan di Asset per Unit: tidak dihitung di total perangkat per unit kerja (unit di Master Data tetap aktif).");
    }
}
