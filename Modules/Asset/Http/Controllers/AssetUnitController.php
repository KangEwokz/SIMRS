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

// Controller halaman "Asset per Unit" (sesuai mockup): daftar unit di kiri, titik lokasi + aset unit terpilih di kanan
class AssetUnitController extends Controller
{
    // Halaman Asset per Unit, unit dipilih lewat ?unit=ID
    public function index(Request $request): View
    {
        // Semua unit aktif + jumlah aset (dihitung di database)
        $daftarUnit = Unit::aktif()->withCount('assets')->orderBy('nama')->get(['id', 'kode', 'nama']);

        // Unit terpilih: dari parameter, atau unit pertama yang punya aset
        $unit = $daftarUnit->firstWhere('id', $request->integer('unit')) ?? $daftarUnit->firstWhere('assets_count', '>', 0) ?? $daftarUnit->first();

        // Belum ada unit sama sekali
        if (! $unit) {
            // Tampilkan halaman kosong
            return view('asset::asset-unit.index', ['daftarUnit' => $daftarUnit, 'unit' => null]);
        }

        // Titik lokasi unit ini beserta asetnya (eager load, urut kode)
        $titik = $unit->titikLokasi()->with(['assets' => fn ($q) => $q->orderBy('kode_asset')])->orderBy('kode')->get();
        // Aset unit ini yang belum ditempatkan di titik mana pun
        $tanpaTitik = Asset::where('unit_id', $unit->id)->whereNull('titik_lokasi_id')->orderBy('kode_asset')->get();

        // Tanggal asset care terakhir per titik (tabel asset_care, dikelompokkan di database)
        $careTerakhir = DB::table('asset_care')->whereNull('deleted_at')->whereIn('titik_lokasi_id', $titik->pluck('id'))
            // Tanggal terbaru per titik
            ->selectRaw('titik_lokasi_id, MAX(tanggal) AS terakhir')->groupBy('titik_lokasi_id')
            // Hasil: [id titik => tanggal]
            ->pluck('terakhir', 'titik_lokasi_id')
            // Ubah teks tanggal menjadi objek Carbon
            ->map(fn ($tgl) => Carbon::parse($tgl));

        // Semua aset unit ini (untuk hitung ringkasan)
        $semuaAset = $titik->flatMap->assets->concat($tanpaTitik);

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
                // Total aset
                'aset' => $semuaAset->count(),
                // Aset rusak
                'rusak' => $semuaAset->where('status.value', 'rusak')->count(),
                // Asset care terakhir di unit ini
                'care' => $careTerakhir->max(),
            ],
        ]);
    }
}
