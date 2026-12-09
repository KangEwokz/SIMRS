<?php

// Lokasi controller modul Voucher
namespace Modules\Voucher\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Master profil voucher (langkah 13.7)
use App\Models\ProfilVoucher;
// Validasi form voucher
use Modules\Voucher\Http\Requests\VoucherRequest;
// Model voucher
use Modules\Voucher\Models\VoucherHotspot;
// Service voucher (SSH MikroTik)
use Modules\Voucher\Services\VoucherHotspotService;
// Pembuat PDF
use Barryvdh\DomPDF\Facade\Pdf;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response umum (PDF)
use Illuminate\Http\Response;
// Facade database (transaksi)
use Illuminate\Support\Facades\DB;
// Helper teks (kode acak)
use Illuminate\Support\Str;
// Tipe response halaman view
use Illuminate\View\View;

// Voucher hotspot pasien / tamu (asal: modul Voucher acj_nexus).
// Berbeda dengan acj_nexus, halaman daftar TIDAK menghubungi MikroTik (cepat); cek pemakaian lewat tombol terpisah.
class VoucherController extends Controller
{
    // Service disuntik otomatis
    public function __construct(protected VoucherHotspotService $layanan) {}

    // Halaman voucher: form buat + daftar voucher (filter MikroTik, profil, cari), 25 per halaman
    public function index(Request $request): View
    {
        // MikroTik aktif untuk pilihan form & filter
        $daftarMikrotik = PerangkatJaringan::where('kategori', 'mikrotik')->where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'alamat_ip', 'hotspot_server', 'ssh_password']);
        // Semua profil (termasuk nonaktif, untuk filter riwayat), urut tampil — 1 query kecil
        $semuaProfil = ProfilVoucher::orderBy('urutan')->orderBy('nama')->get();
        // MikroTik terpilih (filter), bawaan semua
        $perangkatId = $request->integer('perangkat') ?: null;

        // Daftar voucher sesuai filter
        $daftar = VoucherHotspot::query()
            // Muat perangkat & pembuat sekaligus (hindari N+1)
            ->with(['perangkat:id,nama', 'pembuat:id,name'])
            // Saring MikroTik
            ->when($perangkatId, fn ($q) => $q->where('perangkat_jaringan_id', $perangkatId))
            // Saring profil
            ->when($semuaProfil->contains('nama', (string) $request->query('profil')), fn ($q) => $q->where('profil', $request->query('profil')))
            // Saring status pakai
            ->when($request->query('pakai') === 'belum', fn ($q) => $q->whereNull('pertama_dipakai_at'))
            ->when($request->query('pakai') === 'sudah', fn ($q) => $q->whereNotNull('pertama_dipakai_at'))
            // Cari username, MR, nama pasien, batch
            ->cari($request->query('cari'), ['username', 'no_mr', 'nama_pasien', 'kode_batch'])
            // Terbaru di atas
            ->latest('id')
            // 25 per halaman
            ->paginate(25)->withQueryString();

        // Batch yang baru dibuat (setelah simpan), untuk kotak "siap dicetak"
        $batchBaru = session('batch_baru') ? VoucherHotspot::where('kode_batch', session('batch_baru'))->orderBy('id')->get() : collect();

        // Tampilkan view
        return view('voucher::voucher.index', [
            // MikroTik aktif
            'daftarMikrotik' => $daftarMikrotik,
            // Voucher
            'daftar' => $daftar,
            // Profil aktif untuk form buat voucher
            'profil' => $semuaProfil->where('is_active', true)->values(),
            // Semua profil untuk filter daftar
            'semuaProfil' => $semuaProfil,
            // Batch baru
            'batchBaru' => $batchBaru,
        ]);
    }

    // Buat voucher di MikroTik lalu simpan riwayatnya (izin voucher,tambah)
    public function store(VoucherRequest $request): RedirectResponse
    {
        // Data valid
        $data = $request->validated();
        // MikroTik tujuan
        $perangkat = PerangkatJaringan::findOrFail($data['perangkat_jaringan_id']);
        // Buat di MikroTik dulu (kalau gagal, tidak ada yang disimpan)
        $hasil = $this->layanan->buat($perangkat, $data['profil'], $data['no_mr'], $data['nama_pasien'], (int) $data['jumlah'], (string) ($data['catatan'] ?? ''));
        // Gagal di MikroTik
        if (! $hasil['berhasil']) {
            // Kembali ke form dengan isian lama
            return back()->withInput()->with('gagal', $hasil['galat']);
        }

        // Kode batch, mis. VCR-20261129-101500-AB12
        $batch = 'VCR-'.now()->format('Ymd-His').'-'.strtoupper(Str::random(4));
        // Simpan semua voucher sekaligus dalam satu transaksi
        DB::transaction(function () use ($hasil, $perangkat, $batch, $request) {
            // Setiap voucher
            foreach ($hasil['voucher'] as $v) {
                // Simpan
                VoucherHotspot::create([...$v, 'perangkat_jaringan_id' => $perangkat->id, 'kode_batch' => $batch, 'created_by' => $request->user()->id]);
            }
        });

        // Kembali ke halaman voucher, tampilkan batch baru
        return redirect()->route('voucher.index', ['perangkat' => $perangkat->id])
            // Pesan sukses
            ->with('sukses', count($hasil['voucher'])." voucher untuk {$hasil['voucher'][0]['nama_pasien']} (MR {$hasil['voucher'][0]['no_mr']}) berhasil dibuat di {$perangkat->nama}.")
            // Kode batch baru
            ->with('batch_baru', $batch);
    }

    // Cetak kartu voucher satu batch (PDF, izin voucher,cetak)
    public function cetak(string $batch): Response
    {
        // Voucher di batch ini
        $daftar = VoucherHotspot::where('kode_batch', $batch)->orderBy('id')->get();
        // Batch tidak ada
        abort_if($daftar->isEmpty(), 404, 'Batch voucher tidak ditemukan.');

        // PDF A4 tegak
        return Pdf::loadView('voucher::pdf.kartu', ['batch' => $batch, 'daftar' => $daftar])->setPaper('a4')
            // Tampil di browser
            ->stream("voucher-{$batch}.pdf");
    }

    // Cek pemakaian voucher yang belum tercatat dipakai (maks. 200 terbaru per MikroTik), izin voucher,lihat
    public function cekPemakaian(Request $request): RedirectResponse
    {
        // MikroTik aktif
        $daftarMikrotik = PerangkatJaringan::where('kategori', 'mikrotik')->where('is_active', true)->get();
        // Jumlah yang baru tercatat dipakai
        $jumlah = 0;
        // MikroTik yang gagal dihubungi
        $gagal = [];
        // Setiap MikroTik
        foreach ($daftarMikrotik as $perangkat) {
            // Voucher yang belum tercatat dipakai
            $belum = VoucherHotspot::where('perangkat_jaringan_id', $perangkat->id)->whereNull('pertama_dipakai_at')->latest('id')->limit(200)->get(['id', 'username']);
            // Tidak ada: lewati (tanpa SSH)
            if ($belum->isEmpty()) {
                // Lanjut
                continue;
            }
            // Tanya MikroTik
            $hasil = $this->layanan->cekPemakaian($perangkat, $belum->pluck('username'));
            // Gagal
            if (! $hasil['berhasil']) {
                // Catat nama
                $gagal[] = $perangkat->nama;

                // Lanjut
                continue;
            }
            // Simpan waktu pertama dipakai
            foreach ($belum as $v) {
                // Sudah dipakai
                if (isset($hasil['dipakai'][$v->username])) {
                    // Simpan
                    $v->update(['pertama_dipakai_at' => $hasil['dipakai'][$v->username]]);
                    // Hitung
                    $jumlah++;
                }
            }
        }

        // Pesan hasil
        $pesan = "{$jumlah} voucher baru tercatat sudah dipakai.";

        // Ada yang gagal: pesan merah + jumlah
        return back()->with($gagal ? 'gagal' : 'sukses', $gagal ? $pesan.' Gagal menghubungi: '.implode(', ', $gagal).'.' : $pesan);
    }

    // Hapus voucher dari MikroTik lalu dari riwayat (soft delete), izin voucher,hapus
    public function destroy(VoucherHotspot $voucher): RedirectResponse
    {
        // MikroTik voucher ini (termasuk yang sudah dihapus)
        $perangkat = $voucher->perangkat;
        // MikroTik masih ada & aktif: hapus di MikroTik dulu
        if ($perangkat && ! $perangkat->trashed()) {
            // Hapus di MikroTik
            $hasil = $this->layanan->hapus($perangkat, $voucher->username);
            // Gagal
            if (! $hasil['berhasil']) {
                // Pesan merah
                return back()->with('gagal', $hasil['galat']);
            }
        }

        // Soft delete riwayat
        $voucher->delete();

        // Kembali
        return back()->with('sukses', "Voucher {$voucher->username} dihapus dari MikroTik dan riwayat.");
    }
}
