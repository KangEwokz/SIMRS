<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Maintenance\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Enum dampak layanan (pilihan form)
use App\Enums\DampakLayanan;
// Enum jenis proses (pilihan form)
use App\Enums\JenisProses;
// Validasi form tiket
use Modules\Maintenance\Http\Requests\TiketRequest;
// Model-model master untuk pilihan form
use Modules\Asset\Models\Asset;
use App\Models\KategoriPerbaikan;
use App\Models\Perangkat;
use App\Models\Petugas;
// Model foto tiket
use Modules\Maintenance\Models\TiketFoto;
// Model tiket
use Modules\Maintenance\Models\TiketMaintenance;
// Pembantu simpan + kompres foto
use App\Support\FotoKompres;
// Model unit (pilihan filter)
use App\Models\Unit;
// Helper format (pilihan bulan)
use App\Support\Format;
// Pembuat PDF (dompdf)
use Barryvdh\DomPDF\Facade\Pdf;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Tipe response umum (PDF)
use Illuminate\Http\Response;
// Objek request dari browser
use Illuminate\Http\Request;
// Helper tanggal
use Illuminate\Support\Carbon;
// Tipe response halaman view
use Illuminate\View\View;

// Controller modul maintenance: daftar, tiket baru, detail, mulai / selesai, foto, cetak bukti
class TiketMaintenanceController extends Controller
{
    // Pilihan jumlah baris per halaman di daftar tiket ("semua" = tanpa dipecah halaman)
    public const PILIHAN_PER_HALAMAN = ['5', '10', '30', '100', 'semua'];

    // Jumlah baris per halaman kalau belum dipilih
    public const PER_HALAMAN_BAWAAN = 10;

    // Halaman daftar tiket: filter bulan, unit, cari; tab status; jumlah per halaman bisa dipilih
    public function index(Request $request): View
    {
        // Daftar khusus tiket data lama yang belum lengkap?
        $lengkapi = $request->boolean('lengkapi');
        // Bulan terpilih (YYYY-MM). Kalau parameter tidak ada: bulan ini (daftar khusus: semua bulan). Parameter kosong ("bulan=") = semua bulan
        $bulan = $request->has('bulan') ? (string) $request->query('bulan') : ($lengkapi ? '' : now()->format('Y-m'));
        // Status terpilih dari tab (null = semua)
        $status = in_array($request->query('status'), ['antri', 'dikerjakan', 'selesai'], true) ? $request->query('status') : null;
        // Kata kunci pencarian
        $cari = trim((string) $request->query('cari'));

        // Query dasar dengan filter bulan, unit, dan cari (belum filter status)
        $dasar = TiketMaintenance::query()
            // Saring bulan panggil
            ->bulan($bulan)
            // Daftar khusus: hanya tiket yang belum lengkap
            ->when($lengkapi, fn ($q) => $q->perluDilengkapi())
            // Saring unit kalau dipilih
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->integer('unit_id')))
            // Cari di no. reg, masalah, dan nama pemanggil
            ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q
                // No. reg mengandung kata kunci
                ->where('no_reg', 'ilike', "%{$cari}%")
                // atau masalah mengandung kata kunci
                ->orWhere('problem', 'ilike', "%{$cari}%")
                // atau nama pemanggil mengandung kata kunci
                ->orWhere('nama_pemanggil', 'ilike', "%{$cari}%")));

        // Jumlah tiket per status untuk angka di tab (GROUP BY di database)
        $jumlahStatus = (clone $dasar)->toBase()
            // Ambil status dan jumlahnya
            ->selectRaw('status, COUNT(*) AS jumlah')
            // Kelompokkan per status
            ->groupBy('status')
            // Hasil: ['antri' => 1, 'dikerjakan' => 1, 'selesai' => 16]
            ->pluck('jumlah', 'status');

        // Jumlah baris per halaman dari pilihan "Tampilkan" (5, 10, 30, 100, semua); nilai lain = bawaan
        $perHalaman = (string) $request->query('per_halaman', (string) self::PER_HALAMAN_BAWAAN);
        // Nilai yang tidak dikenal dikembalikan ke bawaan
        if (! in_array($perHalaman, self::PILIHAN_PER_HALAMAN, true)) {
            // Pakai bawaan
            $perHalaman = (string) self::PER_HALAMAN_BAWAAN;
        }
        // Jumlah tiket di tab aktif (dari hitungan GROUP BY di atas, tanpa query tambahan)
        $jumlahTab = $status ? (int) ($jumlahStatus[$status] ?? 0) : (int) $jumlahStatus->sum();
        // "Semua" = satu halaman berisi seluruh tiket hasil filter (minimal 1 supaya paginate valid)
        $ukuranHalaman = $perHalaman === 'semua' ? max($jumlahTab, 1) : (int) $perHalaman;

        // Daftar tiket untuk tabel
        $daftar = (clone $dasar)
            // Ambil relasi sekaligus (hindari query berulang per baris)
            ->with(['unit:id,nama', 'perangkat:id,nama', 'kategoriPerbaikan:id,nama', 'asset:id,kode_asset', 'petugas:id,nama', 'foto:id,tiket_maintenance_id,path'])
            // Saring status kalau tab dipilih
            ->when($status, fn ($q) => $q->where('status', $status))
            // Tiket terbaru di atas
            ->orderByDesc('panggil_at')
            // Sesuai pilihan "Tampilkan"
            ->paginate($ukuranHalaman)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan view daftar tiket
        return view('maintenance::tiket.index', [
            // Data tiket
            'daftar' => $daftar,
            // Jumlah per status
            'jumlahStatus' => $jumlahStatus,
            // Status aktif
            'status' => $status,
            // Pilihan "Tampilkan" yang aktif
            'perHalaman' => $perHalaman,
            // Daftar pilihan "Tampilkan"
            'pilihanPerHalaman' => self::PILIHAN_PER_HALAMAN,
            // Sedang di daftar khusus "perlu dilengkapi"?
            'lengkapi' => $lengkapi,
            // Jumlah semua tiket yang belum lengkap (untuk peringatan di atas daftar)
            'jumlahLengkapi' => TiketMaintenance::perluDilengkapi()->count(),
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
            // Dampak layanan bawaan: perbaikan biasa
            'dampak_layanan' => DampakLayanan::PerbaikanBiasa,
        ]);

        // Tampilkan form dengan pilihan-pilihannya
        return view('maintenance::tiket.form', ['tiket' => $tiket, ...$this->pilihanForm()]);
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

        // Ke halaman detail tiket
        return redirect()->route('tiket.show', $tiket)->with('sukses', "Tiket {$tiket->no_reg} berhasil dibuat.");
    }

    // Halaman detail tiket: data, timeline, foto, persetujuan, tombol aksi
    public function show(TiketMaintenance $tiket): View
    {
        // Ambil semua relasi yang ditampilkan sekaligus (eager load)
        $tiket->load(['unit', 'perangkat', 'kategoriPerbaikan', 'asset.titikLokasi', 'petugas', 'pembuat', 'foto', 'persetujuan']);

        // Tampilkan view detail
        return view('maintenance::tiket.show', ['tiket' => $tiket]);
    }

    // Halaman form ubah tiket
    public function edit(TiketMaintenance $tiket): View
    {
        // Form yang sama dengan tiket baru, diisi data tiket
        return view('maintenance::tiket.form', ['tiket' => $tiket, ...$this->pilihanForm()]);
    }

    // Simpan perubahan tiket (waktu mulai / selesai dan status tidak diubah di sini)
    public function update(TiketRequest $request, TiketMaintenance $tiket): RedirectResponse
    {
        // Perbarui dengan data valid
        $tiket->update($request->dataTiket());

        // Kembali ke detail dengan pesan sukses
        return redirect()->route('tiket.show', $tiket)->with('sukses', 'Tiket berhasil diperbarui.');
    }

    // Tombol "Mulai kerjakan": isi mulai_at, status jadi dikerjakan
    public function mulai(TiketMaintenance $tiket): RedirectResponse
    {
        // Hanya tiket yang masih antri
        if ($tiket->status->value !== 'antri') {
            // Tolak dengan pesan
            return back()->with('gagal', 'Tiket ini sudah dimulai sebelumnya.');
        }

        // Catat waktu mulai dan ubah status
        $tiket->update(['mulai_at' => now(), 'status' => 'dikerjakan']);

        // Kembali dengan pesan sukses
        return back()->with('sukses', 'Tiket mulai dikerjakan.');
    }

    // Tombol "Tandai selesai": isi selesai_at + detail perbaikan, status jadi selesai
    public function selesai(Request $request, TiketMaintenance $tiket): RedirectResponse
    {
        // Detail perbaikan wajib diisi saat menandai selesai
        $data = $request->validate(['detail_perbaikan' => ['required', 'string', 'max:2000']], [], ['detail_perbaikan' => 'detail perbaikan']);

        // Tiket yang sudah selesai tidak diproses ulang
        if ($tiket->status->value === 'selesai') {
            // Tolak dengan pesan
            return back()->with('gagal', 'Tiket ini sudah selesai.');
        }

        // Simpan waktu selesai (dan waktu mulai kalau langsung diselesaikan dari antri)
        $tiket->update([
            // Waktu mulai: pakai yang lama, atau sekarang kalau masih kosong
            'mulai_at' => $tiket->mulai_at ?? now(),
            // Waktu selesai sekarang
            'selesai_at' => now(),
            // Uraian perbaikan
            'detail_perbaikan' => $data['detail_perbaikan'],
            // Status selesai
            'status' => 'selesai',
        ]);

        // Kembali dengan pesan sukses
        return back()->with('sukses', 'Tiket ditandai selesai.');
    }

    // Unggah foto progres (bisa beberapa sekaligus), dikompres ke lebar maks 1280 px
    public function unggahFoto(Request $request, TiketMaintenance $tiket): RedirectResponse
    {
        // Validasi: 1–6 file gambar, masing-masing maks 10 MB
        $request->validate([
            // Daftar file wajib, maksimal 6
            'foto' => ['required', 'array', 'max:6'],
            // Setiap file harus gambar jpg/png/webp, maksimal 10 MB
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', \App\Support\Unggahan::aturan('foto')],
            // Keterangan boleh kosong
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [], ['foto' => 'foto', 'foto.*' => 'foto']);

        // Simpan setiap foto
        foreach ($request->file('foto') as $file) {
            // Kompres dan simpan ke storage/app/public/maintenance/YYYY-MM/
            $tiket->foto()->create([
                // Path file
                'path' => FotoKompres::simpan($file, 'maintenance'),
                // Keterangan yang sama untuk semua foto di unggahan ini
                'keterangan' => $request->input('keterangan'),
            ]);
        }

        // Kembali dengan pesan sukses
        return back()->with('sukses', count($request->file('foto')).' foto berhasil diunggah.');
    }

    // Hapus satu foto
    public function hapusFoto(TiketMaintenance $tiket, TiketFoto $foto): RedirectResponse
    {
        // Pastikan foto memang milik tiket ini
        abort_unless($foto->tiket_maintenance_id === $tiket->id, 404);

        // Hapus file dari disk
        FotoKompres::hapus($foto->path);
        // Hapus baris di database
        $foto->delete();

        // Kembali dengan pesan sukses
        return back()->with('sukses', 'Foto dihapus.');
    }

    // Cetak bukti pekerjaan dalam bentuk PDF (dibuka di tab browser, bisa dicetak / diunduh)
    public function cetak(TiketMaintenance $tiket): Response
    {
        // Ambil semua relasi yang dicetak sekaligus
        $tiket->load(['unit', 'perangkat', 'kategoriPerbaikan', 'asset.titikLokasi', 'petugas', 'foto', 'persetujuan']);

        // Buat PDF A4 tegak dari view pdf/bukti-tiket, tampilkan langsung di browser
        return Pdf::loadView('maintenance::pdf.bukti-tiket', ['tiket' => $tiket])->setPaper('a4')->stream("bukti-{$tiket->no_reg}.pdf");
    }

    // Hapus tiket (khusus admin, soft delete: data masih bisa dipulihkan dari database)
    public function destroy(Request $request, TiketMaintenance $tiket): RedirectResponse
    {
        // Izin hapus sudah dijaga middleware akses:tiket,hapus di route

        // Soft delete
        $tiket->delete();

        // Kembali ke daftar Pekerjaan › Maintenance dengan pesan sukses
        return redirect()->route('tiket.index')->with('sukses', "Tiket {$tiket->no_reg} dihapus.");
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
            // Pilihan dampak layanan (radio button)
            'daftarDampak' => DampakLayanan::cases(),
            // Boleh mengisi tanggal + jam panggil sendiri? Butuh privilege "Ubah waktu panggil"; tanpa itu hanya dibaca (real time)
            'bolehUbahWaktu' => request()->user()->boleh('tiket_waktu', 'ubah'),
            // Semua aset (selain tidak aktif) untuk disaring per unit di browser: [{id, unit_id, label}]
            'daftarAset' => Asset::where('status', '!=', 'tidak_aktif')->orderBy('kode_asset')
                ->get(['id', 'unit_id', 'kode_asset', 'jenis', 'merk'])
                ->map(fn (Asset $a) => ['id' => $a->id, 'unit_id' => $a->unit_id, 'label' => $a->label]),
        ];
    }
}
