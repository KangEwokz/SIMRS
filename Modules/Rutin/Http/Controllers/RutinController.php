<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Rutin\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Master jadwal morning check (langkah 13.6)
use App\Models\JadwalMorningCheck;
// Model item checklist
use App\Models\ChecklistItem;
// Model-model untuk pilihan form temuan
use Modules\Asset\Models\Asset;
use App\Models\KategoriPerbaikan;
use App\Models\Perangkat;
use App\Models\Unit;
// Model hasil checklist
use Modules\Rutin\Models\MorningCheck;
// Model temuan
use Modules\Rutin\Models\MorningCheckTemuan;
// Model tiket (temuan diteruskan jadi tiket)
use Modules\Maintenance\Models\TiketMaintenance;
// Layanan rekap kepatuhan
use Modules\Rutin\Services\KepatuhanRutin;
// Pembantu simpan + kompres foto
use App\Support\FotoKompres;
// Facade database (transaksi)
use Illuminate\Support\Facades\DB;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Helper tanggal
use Illuminate\Support\Carbon;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;
// Tipe response halaman view
use Illuminate\View\View;

// Controller Monitoring Pekerjaan Rutin: checklist per jadwal (5.1), temuan (5.2), rekap kepatuhan (5.3)
class RutinController extends Controller
{
    // Halaman checklist: ?tanggal=YYYY-MM-DD&jadwal=pagi (bawaan: jadwal yang sedang berjalan)
    public function index(Request $request): View
    {
        // Tanggal jadwal yang sedang berjalan (jam 03.00 = jadwal terakhir kemarin)
        $tanggalSekarang = JadwalMorningCheck::tanggalUntuk();
        // Tanggal terpilih (tidak boleh di masa depan)
        $tanggal = $this->tanggalDari($request, $tanggalSekarang);
        // Jadwal terpilih: dari parameter, atau jadwal yang sedang berjalan (null kalau tidak ada jadwal aktif sama sekali)
        $jadwal = JadwalMorningCheck::dariKode($request->query('jadwal')) ?? JadwalMorningCheck::padaWaktu();

        // Item checklist aktif, urut tampil
        $items = ChecklistItem::aktif()->orderBy('urutan')->orderBy('nama')->get();
        // Hasil checklist tanggal + jadwal ini, dikunci per id item (tanpa jadwal aktif: kosong, tanpa query)
        $catatan = $jadwal ? MorningCheck::with('petugas:id,nama')
            // Tanggal terpilih
            ->whereDate('tanggal', $tanggal)
            // Jadwal terpilih
            ->where('jadwal_morning_check_id', $jadwal->id)
            // Ambil semua, kunci = id item
            ->get()->keyBy('checklist_item_id') : collect();

        // Tampilkan view
        return view('rutin::rutin.index', [
            // Tanggal terpilih
            'tanggal' => $tanggal,
            // Jadwal terpilih (null = belum ada jadwal aktif)
            'jadwal' => $jadwal,
            // Semua jadwal aktif untuk tab pilihan (dari cache)
            'daftarJadwal' => JadwalMorningCheck::daftar(),
            // Apakah jadwal terpilih sudah dimulai (kalau belum, tombol centang dimatikan)
            'sudahMulai' => $jadwal && ! $jadwal->mulaiPada($tanggal)->isFuture(),
            // Item checklist
            'items' => $items,
            // Hasil checklist per item
            'catatan' => $catatan,
            // Jumlah item selesai di jadwal terpilih
            'jumlahSelesai' => $catatan->where('status', 'selesai')->count(),
            // Rekap kepatuhan 7 hari terakhir sampai tanggal jadwal sekarang (langkah 5.3)
            'rekap7' => (new KepatuhanRutin())->rentang($tanggalSekarang->copy()->subDays(6), $tanggalSekarang),
            // Temuan 7 hari terakhir: jumlah dan yang diteruskan jadi tiket (dihitung di database)
            'temuanMinggu' => [
                // Jumlah temuan
                'jumlah' => MorningCheckTemuan::where('created_at', '>=', now()->subDays(7))->count(),
                // Jumlah yang punya tiket
                'tiket' => MorningCheckTemuan::where('created_at', '>=', now()->subDays(7))->whereNotNull('tiket_id')->count(),
            ],
            // Item yang sedang dicatat temuannya (?temuan=id), null kalau form tertutup
            'itemTemuan' => $request->filled('temuan') ? $items->firstWhere('id', $request->integer('temuan')) : null,
            // 6 temuan terbaru dengan relasinya
            'temuanTerbaru' => MorningCheckTemuan::with(['unit:id,nama', 'tiket:id,no_reg', 'morningCheck.petugas:id,nama', 'morningCheck.jadwal:id,nama'])->latest()->limit(6)->get(),
            // Pilihan form temuan
            'pilihan' => [
                // Unit aktif
                'unit' => Unit::aktif()->orderBy('nama')->get(['id', 'nama']),
                // Aset untuk disaring per unit di browser
                'aset' => Asset::where('status', '!=', 'tidak_aktif')->orderBy('kode_asset')->get(['id', 'unit_id', 'kode_asset', 'jenis', 'merk'])
                    ->map(fn ($a) => ['id' => $a->id, 'unit_id' => $a->unit_id, 'label' => $a->label]),
                // Perangkat aktif
                'perangkat' => Perangkat::aktif()->orderBy('nama')->get(['id', 'nama']),
                // Kategori aktif
                'kategori' => KategoriPerbaikan::aktif()->orderBy('nama')->get(['id', 'nama']),
            ],
        ]);
    }

    // Halaman rekap kepatuhan bulanan: ?bulan=YYYY-MM (bawaan bulan ini)
    public function rekap(Request $request): View
    {
        // Awal bulan terpilih (format salah = bulan ini)
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? Carbon::createFromFormat('Y-m-d', $request->query('bulan').'-01')->startOfDay() : now()->startOfMonth();
        // Akhir rentang: akhir bulan, tetapi tidak melewati tanggal jadwal sekarang + 0 (hari ke depan tampil "belum waktunya")
        $akhir = $bulan->copy()->endOfMonth()->startOfDay();

        // Tampilkan view rekap
        return view('rutin::rutin.rekap', [
            // Rekap sebulan penuh
            'rekap' => (new KepatuhanRutin())->rentang($bulan, $akhir),
            // Bulan terpilih
            'bulan' => $bulan,
            // Pilihan 12 bulan terakhir
            'pilihanBulan' => \App\Support\Format::pilihanBulan(),
        ]);
    }

    // Tandai satu item selesai (jam terisi otomatis, petugas = petugas milik akun yang login)
    public function centang(Request $request): RedirectResponse
    {
        // Validasi tanggal, jadwal, item
        $data = $this->validasiItem($request);

        // Akun harus terhubung ke data petugas
        $petugas = $request->user()->petugas;
        // Belum terhubung: tolak dengan pesan
        if (! $petugas) {
            // Kembali dengan pesan gagal
            return back()->with('gagal', 'Akun Anda belum terhubung ke data petugas. Minta admin menghubungkannya di Master Data › Petugas.');
        }

        // Jadwal yang belum dimulai tidak boleh dicentang
        if (JadwalMorningCheck::dariKode($data['jadwal'])->mulaiPada(Carbon::parse($data['tanggal']))->isFuture()) {
            // Kembali dengan pesan gagal
            return back()->with('gagal', 'Jadwal ini belum dimulai.');
        }

        // Simpan / perbarui baris checklist: status selesai, jam sekarang
        MorningCheck::updateOrCreate(
            // Kunci unik: tanggal + jadwal + item
            ['tanggal' => $data['tanggal'], 'jadwal_morning_check_id' => $data['jadwal_morning_check_id'], 'checklist_item_id' => $data['checklist_item_id']],
            // Nilai yang disimpan
            ['status' => 'selesai', 'jam' => now()->format('H:i:s'), 'petugas_id' => $petugas->id],
        );

        // Kembali ke halaman checklist dengan pesan sukses
        return back()->with('sukses', 'Item ditandai selesai pukul '.now()->format('H.i').'.');
    }

    // Batalkan centang: status kembali "belum", jam dikosongkan (baris tidak dihapus)
    public function batal(Request $request): RedirectResponse
    {
        // Validasi tanggal, jadwal, item
        $data = $this->validasiItem($request);

        // Ubah baris yang ada menjadi belum
        MorningCheck::whereDate('tanggal', $data['tanggal'])->where('jadwal_morning_check_id', $data['jadwal_morning_check_id'])->where('checklist_item_id', $data['checklist_item_id'])
            // Status belum, jam kosong
            ->update(['status' => 'belum', 'jam' => null]);

        // Kembali dengan pesan sukses
        return back()->with('sukses', 'Centang dibatalkan.');
    }

    // Simpan temuan (opsional langsung dibuatkan tiket maintenance)
    public function simpanTemuan(Request $request): RedirectResponse
    {
        // Validasi kunci checklist + isian temuan
        $data = $request->validate([
            // Tanggal wajib, tidak di masa depan
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            // Jadwal wajib, kode salah satu jadwal aktif
            'jadwal' => ['required', 'string', Rule::in(JadwalMorningCheck::daftar()->pluck('kode')->all())],
            // Item checklist wajib
            'checklist_item_id' => ['required', 'integer', Rule::exists('checklist_item', 'id')->whereNull('deleted_at')],
            // Unit wajib dan aktif
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Aset boleh kosong, harus milik unit
            'asset_id' => ['nullable', 'integer', Rule::exists('assets', 'id')->where('unit_id', $request->integer('unit_id'))->whereNull('deleted_at')],
            // Keterangan wajib
            'keterangan' => ['required', 'string', 'max:2000'],
            // Foto boleh kosong, gambar maks 10 MB
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', \App\Support\Unggahan::aturan('foto')],
            // Centang "langsung buat tiket" (hanya boleh kalau grup punya izin tambah tiket)
            'buat_tiket' => ['nullable', 'boolean', fn ($attr, $nilai, $gagal) => $nilai && ! $request->user()->boleh('tiket', 'tambah') ? $gagal('Grup Anda tidak punya izin membuat tiket maintenance.') : null],
            // Perangkat wajib kalau buat tiket
            'perangkat_id' => ['nullable', 'required_if:buat_tiket,1', 'integer', Rule::exists('perangkat', 'id')->where('is_active', true)],
            // Kategori wajib kalau buat tiket
            'kategori_perbaikan_id' => ['nullable', 'required_if:buat_tiket,1', 'integer', Rule::exists('kategori_perbaikan', 'id')->where('is_active', true)],
        ], [
            // Pesan perangkat wajib
            'perangkat_id.required_if' => 'Perangkat wajib dipilih kalau langsung dibuatkan tiket.',
            // Pesan kategori wajib
            'kategori_perbaikan_id.required_if' => 'Kategori wajib dipilih kalau langsung dibuatkan tiket.',
            // Pesan aset bukan milik unit
            'asset_id.exists' => 'Aset yang dipilih bukan milik unit ini.',
        ], ['asset_id' => 'aset', 'keterangan' => 'keterangan', 'foto' => 'foto', 'perangkat_id' => 'perangkat', 'kategori_perbaikan_id' => 'kategori']);

        // Akun harus terhubung ke data petugas
        $petugas = $request->user()->petugas;
        // Belum terhubung: tolak
        if (! $petugas) {
            // Kembali dengan pesan gagal
            return back()->with('gagal', 'Akun Anda belum terhubung ke data petugas.')->withInput();
        }

        // Id jadwal dari kode
        $data['jadwal_morning_check_id'] = JadwalMorningCheck::dariKode($data['jadwal'])->id;

        // Simpan semua dalam satu transaksi
        $temuan = DB::transaction(function () use ($request, $data, $petugas) {
            // Baris checklist tempat temuan menempel (dibuat berstatus "belum" kalau item belum dicek)
            $check = MorningCheck::firstOrCreate(
                // Kunci unik
                ['tanggal' => $data['tanggal'], 'jadwal_morning_check_id' => $data['jadwal_morning_check_id'], 'checklist_item_id' => $data['checklist_item_id']],
                // Nilai bawaan kalau baru
                ['status' => 'belum', 'petugas_id' => $petugas->id],
            );

            // Tiket hasil terusan (kalau dicentang)
            $tiket = null;
            // Buat tiket berstatus antri
            if ($request->boolean('buat_tiket')) {
                // Simpan tiket
                $tiket = TiketMaintenance::create([
                    // No. reg dari waktu sekarang
                    'no_reg' => TiketMaintenance::buatNoReg(now()),
                    // Dipanggil sekarang
                    'panggil_at' => now(),
                    // Unit temuan
                    'unit_id' => $data['unit_id'],
                    // Pemanggil = temuan rutin oleh petugas
                    'nama_pemanggil' => 'Temuan rutin · '.$petugas->nama,
                    // Perangkat
                    'perangkat_id' => $data['perangkat_id'],
                    // Kategori
                    'kategori_perbaikan_id' => $data['kategori_perbaikan_id'],
                    // Aset
                    'asset_id' => $data['asset_id'] ?? null,
                    // Masalah = keterangan temuan
                    'problem' => $data['keterangan'],
                    // Petugas pencatat
                    'petugas_id' => $petugas->id,
                    // Jenis proses bawaan
                    'jenis_proses' => 'on_site',
                    // Status awal
                    'status' => 'antri',
                    // Penginput
                    'created_by' => $request->user()->id,
                ]);
            }

            // Simpan temuan
            return $check->temuan()->create([
                // Unit
                'unit_id' => $data['unit_id'],
                // Aset
                'asset_id' => $data['asset_id'] ?? null,
                // Foto dikompres ke storage/app/public/morning_check/YYYY-MM/
                'foto' => $request->hasFile('foto') ? FotoKompres::simpan($request->file('foto'), 'morning_check') : null,
                // Keterangan
                'keterangan' => $data['keterangan'],
                // Tiket terusan
                'tiket_id' => $tiket?->id,
            ]);
        });

        // Kembali ke checklist (form ditutup) dengan pesan sukses
        return redirect()->route('rutin.index', ['tanggal' => $data['tanggal'], 'jadwal' => $data['jadwal']])
            ->with('sukses', $temuan->tiket_id ? 'Temuan dicatat dan diteruskan jadi tiket '.$temuan->tiket->no_reg.'.' : 'Temuan dicatat.');
    }

    // Validasi isian tanggal + jadwal + item checklist (dipakai centang dan batal); hasil ditambah id jadwal
    private function validasiItem(Request $request): array
    {
        // Aturan validasi
        $data = $request->validate([
            // Tanggal wajib, tidak di masa depan
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            // Jadwal wajib, kode salah satu jadwal aktif (daftar dari cache, tanpa query)
            'jadwal' => ['required', 'string', Rule::in(JadwalMorningCheck::daftar()->pluck('kode')->all())],
            // Item wajib dan masih aktif
            'checklist_item_id' => ['required', 'integer', Rule::exists('checklist_item', 'id')->where('is_active', true)->whereNull('deleted_at')],
        ]);
        // Id jadwal dari kode
        $data['jadwal_morning_check_id'] = JadwalMorningCheck::dariKode($data['jadwal'])->id;

        // Data tervalidasi
        return $data;
    }

    // Baca ?tanggal=; tanggal di masa depan atau tidak valid diganti tanggal jadwal sekarang
    protected function tanggalDari(Request $request, Carbon $bawaan): Carbon
    {
        // Coba baca format YYYY-MM-DD
        try {
            // Tanggal dari parameter, atau bawaan
            $tanggal = $request->filled('tanggal') ? Carbon::createFromFormat('Y-m-d', $request->query('tanggal'))->startOfDay() : $bawaan;
        } catch (\Throwable) {
            // Format salah: pakai bawaan
            $tanggal = $bawaan;
        }

        // Tidak boleh melewati tanggal jadwal sekarang
        return $tanggal->greaterThan($bawaan) ? $bawaan : $tanggal;
    }
}
