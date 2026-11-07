<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers;

// Enum jenis proses (pilihan form)
use App\Enums\JenisProses;
// Validasi form tiket
use App\Http\Requests\TiketRequest;
// Model-model master untuk pilihan form
use App\Models\Asset;
use App\Models\KategoriPerbaikan;
use App\Models\Perangkat;
use App\Models\Petugas;
// Model tiket
use App\Models\TiketMaintenance;
// Model unit (pilihan filter)
use App\Models\Unit;
// Helper format (pilihan bulan)
use App\Support\Format;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Helper tanggal
use Illuminate\Support\Carbon;
// Facade route (cek route sudah ada)
use Illuminate\Support\Facades\Route;
// Tipe response halaman view
use Illuminate\View\View;

// Controller modul maintenance: daftar, tiket baru, detail, mulai / selesai, foto, cetak bukti
class TiketMaintenanceController extends Controller
{
    // Halaman daftar tiket: filter bulan, unit, cari; tab status; 25 per halaman
    public function index(Request $request): View
    {
        // Bulan terpilih (YYYY-MM). Kalau parameter tidak ada: bulan ini. Parameter kosong ("bulan=") = semua bulan
        $bulan = $request->has('bulan') ? (string) $request->query('bulan') : now()->format('Y-m');
        // Status terpilih dari tab (null = semua)
        $status = in_array($request->query('status'), ['antri', 'dikerjakan', 'selesai'], true) ? $request->query('status') : null;
        // Kata kunci pencarian
        $cari = trim((string) $request->query('cari'));

        // Query dasar dengan filter bulan, unit, dan cari (belum filter status)
        $dasar = TiketMaintenance::query()
            // Saring bulan panggil
            ->bulan($bulan)
            // Saring unit kalau dipilih
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->integer('unit_id')))
            // Cari di no. reg, masalah, dan nama pemanggil
            ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q
                // No. reg mengandung kata kunci
                ->where('no_reg', 'like', "%{$cari}%")
                // atau masalah mengandung kata kunci
                ->orWhere('problem', 'like', "%{$cari}%")
                // atau nama pemanggil mengandung kata kunci
                ->orWhere('nama_pemanggil', 'like', "%{$cari}%")));

        // Jumlah tiket per status untuk angka di tab (GROUP BY di database)
        $jumlahStatus = (clone $dasar)->toBase()
            // Ambil status dan jumlahnya
            ->selectRaw('status, COUNT(*) AS jumlah')
            // Kelompokkan per status
            ->groupBy('status')
            // Hasil: ['antri' => 1, 'dikerjakan' => 1, 'selesai' => 16]
            ->pluck('jumlah', 'status');

        // Daftar tiket untuk tabel
        $daftar = (clone $dasar)
            // Ambil relasi sekaligus (hindari query berulang per baris)
            ->with(['unit:id,nama', 'perangkat:id,nama', 'kategoriPerbaikan:id,nama', 'petugas:id,nama'])
            // Saring status kalau tab dipilih
            ->when($status, fn ($q) => $q->where('status', $status))
            // Tiket terbaru di atas
            ->orderByDesc('panggil_at')
            // 25 per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan view daftar tiket
        return view('tiket.index', [
            // Data tiket
            'daftar' => $daftar,
            // Jumlah per status
            'jumlahStatus' => $jumlahStatus,
            // Status aktif
            'status' => $status,
            // Bulan aktif
            'bulan' => $bulan,
            // Pilihan bulan (12 bulan terakhir)
            'pilihanBulan' => Format::pilihanBulan(),
            // Pilihan unit
            'daftarUnit' => Unit::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Halaman form tiket baru
    public function create(Request $request): View
    {
        // Tiket kosong dengan nilai bawaan: dipanggil sekarang, petugas = petugas milik akun yang login, on site
        $tiket = new TiketMaintenance([
            // Waktu panggil sekarang
            'panggil_at' => now(),
            // Petugas milik akun yang login (kalau ada)
            'petugas_id' => $request->user()->petugas?->id,
            // Jenis proses bawaan
            'jenis_proses' => JenisProses::OnSite,
        ]);

        // Tampilkan form dengan pilihan-pilihannya
        return view('tiket.form', ['tiket' => $tiket, ...$this->pilihanForm()]);
    }

    // Simpan tiket baru
    public function store(TiketRequest $request): RedirectResponse
    {
        // Data valid dari form
        $data = $request->dataTiket();
        // Waktu panggil + detik saat ini (supaya no. reg jarang kembar)
        $panggil = Carbon::parse($data['panggil_at'])->setSecond(now()->second);

        // Buat tiket berstatus antri
        $tiket = TiketMaintenance::create([
            // Semua isian form
            ...$data,
            // Waktu panggil lengkap dengan detik
            'panggil_at' => $panggil,
            // No. reg otomatis MAINTYYYYMMDDHHmmss dari waktu panggil
            'no_reg' => TiketMaintenance::buatNoReg($panggil),
            // Status awal
            'status' => 'antri',
            // Akun penginput
            'created_by' => $request->user()->id,
        ]);

        // Ke halaman detail tiket (langkah 2.3), atau kembali ke daftar kalau belum ada
        return redirect(Route::has('tiket.show') ? route('tiket.show', $tiket) : route('tiket.index'))
            ->with('sukses', "Tiket {$tiket->no_reg} berhasil dibuat.");
    }

    // Pilihan-pilihan untuk form tiket (hanya data master yang aktif)
    private function pilihanForm(): array
    {
        // Kumpulan pilihan
        return [
            // Unit aktif
            'daftarUnit' => Unit::aktif()->orderBy('nama')->get(['id', 'nama']),
            // Perangkat aktif
            'daftarPerangkat' => Perangkat::aktif()->orderBy('nama')->get(['id', 'nama']),
            // Kategori aktif ("Belum diisi" tidak ikut karena nonaktif)
            'daftarKategori' => KategoriPerbaikan::aktif()->orderBy('nama')->get(['id', 'nama']),
            // Petugas aktif ("Belum diisi" tidak ikut)
            'daftarPetugas' => Petugas::aktif()->orderBy('nama')->get(['id', 'nama']),
            // Jenis proses tanpa "Belum diisi"
            'daftarJenis' => JenisProses::pilihanForm(),
            // Semua aset (selain tidak aktif) untuk disaring per unit di browser: [{id, unit_id, label}]
            'daftarAset' => Asset::where('status', '!=', 'tidak_aktif')->orderBy('kode_asset')
                ->get(['id', 'unit_id', 'kode_asset', 'jenis', 'merk'])
                ->map(fn (Asset $a) => ['id' => $a->id, 'unit_id' => $a->unit_id, 'label' => $a->label]),
        ];
    }
}
