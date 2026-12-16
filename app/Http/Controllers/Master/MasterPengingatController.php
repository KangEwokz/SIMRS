<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form Master Pengingat
use App\Http\Requests\Master\MasterPengingatRequest;
// Model Master Pengingat
use App\Models\MasterPengingat;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade database untuk transaksi penetapan Default / status
use Illuminate\Support\Facades\DB;
// Tipe response halaman view
use Illuminate\View\View;

// Controller Pengaturan › Master Data › Master Pengingat (Alert Peringatan Pertama, Tahap 14.2).
// Mengelola banyak templat (Judul, Narasi, Durasi detik) + 1 templat Default yang otomatis terisi saat klik Peringatkan.
// Terpisah total dari Templat Kunci Layar (jaminan 0 perubahan pada Kunci Layar).
class MasterPengingatController extends Controller
{
    // Halaman daftar Master Pengingat: cari judul/narasi, filter status aktif/nonaktif, 25 per halaman
    public function index(Request $request): View
    {
        // Ambil data sesuai filter
        $daftar = MasterPengingat::query()
            // Cari di kolom judul dan narasi (ilike PostgreSQL)
            ->cari($request->query('cari'), ['judul', 'narasi'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Templat Default tampil paling atas, lalu aktif dulu, lalu urut ID
            ->orderByDesc('is_default')
            ->orderByDesc('is_active')
            ->orderBy('id')
            // 25 data per halaman (aturan performa)
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan daftar
        return view('master.pengingat.index', ['daftar' => $daftar]);
    }

    // Halaman form tambah templat pengingat baru
    public function create(): View
    {
        // Form baru dengan durasi bawaan 60 detik
        return view('master.pengingat.form', [
            'pengingat' => new MasterPengingat(['durasi_detik' => 60]),
        ]);
    }

    // Simpan templat pengingat baru (langsung aktif)
    public function store(MasterPengingatRequest $request): RedirectResponse
    {
        // Ambil data yang lolos validasi
        $data = $request->validated();
        // Apakah diminta langsung jadi Default
        $jadikanDefault = (bool) ($data['is_default'] ?? false);

        // Simpan dalam transaksi agar status Default selalu konsisten
        $pengingat = DB::transaction(function () use ($data, $jadikanDefault) {
            // Simpan baris baru dengan is_default sementara false (akan diatur rapi di bawah)
            $baru = MasterPengingat::create([
                // Judul peringatan
                'judul' => $data['judul'],
                // Narasi peringatan
                'narasi' => $data['narasi'],
                // Durasi tampil (detik)
                'durasi_detik' => $data['durasi_detik'],
                // Diatur setelahnya jika diminta atau belum ada Default aktif
                'is_default' => false,
                // Langsung aktif
                'is_active' => true,
            ]);

            // Cek apakah sudah ada templat aktif lain yang menjadi Default
            $sudahAdaDefault = MasterPengingat::aktif()->where('is_default', true)->exists();
            // Jika dicentang Default atau belum ada Default aktif sama sekali, jadikan baris ini Default
            if ($jadikanDefault || ! $sudahAdaDefault) {
                // Tetapkan satu-satunya Default
                $baru->tetapkanSebagaiDefault();
            }

            // Kembalikan model baru
            return $baru;
        });

        // Kembali ke daftar dengan pesan sukses
        return redirect()
            ->route('master.pengingat.index')
            ->with('sukses', "Master pengingat \"{$pengingat->judul}\" berhasil ditambahkan.");
    }

    // Halaman form ubah templat pengingat
    public function edit(MasterPengingat $masterPengingat): View
    {
        // Tampilkan form diisi data lama
        return view('master.pengingat.form', ['pengingat' => $masterPengingat]);
    }

    // Simpan perubahan templat pengingat
    public function update(MasterPengingatRequest $request, MasterPengingat $masterPengingat): RedirectResponse
    {
        // Ambil data yang lolos validasi
        $data = $request->validated();
        // Apakah checkbox Default dicentang
        $jadikanDefault = (bool) ($data['is_default'] ?? false);
        // Catat apakah sebelumnya baris ini adalah Default
        $sebelumnyaDefault = (bool) $masterPengingat->is_default;
        // Catatan tambahan bila Default tetap dipertahankan otomatis
        $catatan = '';

        // Simpan perubahan dalam transaksi
        DB::transaction(function () use ($masterPengingat, $data, $jadikanDefault, $sebelumnyaDefault, &$catatan) {
            // Perbarui judul, narasi, dan durasi
            $masterPengingat->update([
                // Judul
                'judul' => $data['judul'],
                // Narasi
                'narasi' => $data['narasi'],
                // Durasi tampil (detik)
                'durasi_detik' => $data['durasi_detik'],
            ]);

            // Jika diminta jadi Default, pindahkan penanda Default (dan aktifkan jika sedang nonaktif)
            if ($jadikanDefault) {
                // Tetapkan sebagai satu-satunya Default
                $masterPengingat->tetapkanSebagaiDefault();
            } elseif ($sebelumnyaDefault) {
                // Jika centang Default dilepas: cari templat aktif lain sebagai pengganti Default
                $pengganti = MasterPengingat::aktif()->where('id', '!=', $masterPengingat->id)->orderBy('id')->first();
                // Jika ada templat aktif lain, pindahkan Default ke pengganti
                if ($pengganti) {
                    // Jadikan pengganti sebagai Default baru
                    $pengganti->tetapkanSebagaiDefault();
                } else {
                    // Satu-satunya templat aktif tetap dipertahankan sebagai Default
                    $catatan = ' Status Default tetap dipertahankan karena ini satu-satunya templat aktif.';
                }
            }
        });

        // Kembali ke daftar dengan pesan sukses
        return redirect()
            ->route('master.pengingat.index')
            ->with('sukses', "Master pengingat \"{$masterPengingat->judul}\" berhasil diperbarui.{$catatan}");
    }

    // Nonaktifkan / aktifkan kembali templat pengingat (menjaga minimal 1 templat aktif & 1 Default)
    public function status(MasterPengingat $masterPengingat): RedirectResponse
    {
        // Jika saat ini aktif dan akan dinonaktifkan
        if ($masterPengingat->is_active) {
            // Pastikan masih ada minimal 1 templat aktif lainnya
            $pengganti = MasterPengingat::aktif()->where('id', '!=', $masterPengingat->id)->orderBy('id')->first();
            // Tolak jika ini satu-satunya templat aktif
            if (! $pengganti) {
                // Kembali dengan pesan gagal ramah
                return back()->with('gagal', 'Minimal harus ada satu Master Pengingat yang aktif.');
            }

            // Jalankan penonaktifan dalam transaksi
            DB::transaction(function () use ($masterPengingat, $pengganti) {
                // Catat apakah baris ini sedang menjadi Default
                $sedangDefault = (bool) $masterPengingat->is_default;
                // Nonaktifkan dan lepas penanda Default
                $masterPengingat->update(['is_active' => false, 'is_default' => false]);
                // Jika sebelumnya Default, otomatis pindahkan Default ke templat aktif lain
                if ($sedangDefault) {
                    // Tetapkan pengganti sebagai Default
                    $pengganti->tetapkanSebagaiDefault();
                }
            });

            // Pesan sukses penonaktifan
            return back()->with('sukses', "Master pengingat \"{$masterPengingat->judul}\" dinonaktifkan.");
        }

        // Jika sedang nonaktif dan akan diaktifkan kembali
        DB::transaction(function () use ($masterPengingat) {
            // Aktifkan kembali
            $masterPengingat->update(['is_active' => true]);
            // Jika belum ada Default aktif sama sekali, otomatis jadikan Default
            if (! MasterPengingat::aktif()->where('is_default', true)->exists()) {
                // Tetapkan sebagai Default
                $masterPengingat->tetapkanSebagaiDefault();
            }
        });

        // Pesan sukses pengaktifan kembali
        return back()->with('sukses', "Master pengingat \"{$masterPengingat->judul}\" diaktifkan kembali.");
    }

    // Jadikan 1 templat aktif sebagai templat Default langsung dari halaman daftar
    public function jadikanDefault(MasterPengingat $masterPengingat): RedirectResponse
    {
        // Templat nonaktif tidak bisa langsung dijadikan Default sebelum diaktifkan
        if (! $masterPengingat->is_active) {
            // Kembali dengan pesan gagal
            return back()->with('gagal', 'Aktifkan templat terlebih dahulu sebelum menjadikannya Default.');
        }

        // Tetapkan sebagai satu-satunya Default
        $masterPengingat->tetapkanSebagaiDefault();

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "\"{$masterPengingat->judul}\" ditetapkan sebagai templat Default Peringatan Pertama.");
    }
}
