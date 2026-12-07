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
// Facade database (tabel asset_care)
use Illuminate\Support\Facades\DB;
// Helper tanggal
use Illuminate\Support\Carbon;
// Tipe response halaman view
use Illuminate\View\View;
// Rekap per perangkat (peran otomatis)
use Modules\Asset\Services\RekapAset;

// Controller halaman "Asset per Unit" (sesuai mockup): daftar unit di kiri, titik lokasi + aset unit terpilih di kanan.
// Sejak 8 Des 2026 hanya menampilkan aset AKTIF (siap dipakai) dan dihitung PER PERANGKAT: di satu titik CPU = Main Unit,
// Monitor/Keyboard/Mouse = Komponen (1 Komputer), barang lain berdiri sendiri (RekapAset). Rusak / tidak aktif dilihat di Asset IT.
class AssetUnitController extends Controller
{
    // Halaman Asset per Unit, unit dipilih lewat ?unit=ID
    public function index(Request $request): View
    {
        // Semua unit aktif + jumlah perangkat aktif (aset aktif selain monitor/keyboard/mouse, dihitung di database)
        $daftarUnit = Unit::aktif()->withCount(['assets as perangkat_count' => fn ($q) => $q->where('status', 'aktif')
            // Komponen komputer tidak dihitung sebagai perangkat
            ->whereRaw("LOWER(TRIM(jenis)) NOT IN ('".implode("', '", RekapAset::JENIS_KOMPONEN)."')")])->orderBy('nama')->get(['id', 'kode', 'nama']);

        // Unit terpilih: dari parameter, atau unit pertama yang punya aset
        $unit = $daftarUnit->firstWhere('id', $request->integer('unit')) ?? $daftarUnit->firstWhere('perangkat_count', '>', 0) ?? $daftarUnit->first();

        // Belum ada unit sama sekali
        if (! $unit) {
            // Tampilkan halaman kosong
            return view('asset::asset-unit.index', ['daftarUnit' => $daftarUnit, 'unit' => null]);
        }

        // Titik lokasi unit ini beserta aset AKTIF-nya (eager load, urut kode)
        $titik = $unit->titikLokasi()->with(['assets' => fn ($q) => $q->where('status', 'aktif')->orderBy('kode_asset')])->orderBy('kode')->get();
        // Aset aktif unit ini yang belum ditempatkan di titik mana pun
        $tanpaTitik = Asset::where('unit_id', $unit->id)->where('status', 'aktif')->whereNull('titik_lokasi_id')->orderBy('kode_asset')->get();

        // Tanggal asset care terakhir per titik (tabel asset_care, dikelompokkan di database)
        $careTerakhir = DB::table('asset_care')->whereNull('deleted_at')->whereIn('titik_lokasi_id', $titik->pluck('id'))
            // Tanggal terbaru per titik
            ->selectRaw('titik_lokasi_id, MAX(tanggal) AS terakhir')->groupBy('titik_lokasi_id')
            // Hasil: [id titik => tanggal]
            ->pluck('terakhir', 'titik_lokasi_id')
            // Ubah teks tanggal menjadi objek Carbon
            ->map(fn ($tgl) => Carbon::parse($tgl));

        // Semua aset aktif unit ini (untuk hitung ringkasan)
        $semuaAset = $titik->flatMap->assets->concat($tanpaTitik);
        // Rekap perangkat
        $rekap = new RekapAset();

        // Tampilkan view
        return view('asset::asset-unit.index', [
            // Daftar unit (kiri)
            'daftarUnit' => $daftarUnit,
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
                // Perangkat aktif per jenis, mis. [Komputer => 1, Printer => 1]
                'perangkat' => RekapAset::hitungPerangkat($semuaAset),
                // Jumlah item aktif (semua barang)
                'item' => $semuaAset->count(),
                // Asset care terakhir di unit ini
                'care' => $careTerakhir->max(),
            ],
            // Monitor/Keyboard/Mouse aktif tanpa CPU aktif di titiknya
            'komponenLepas' => $rekap->komponenLepas($unit->id),
        ]);
    }
}
