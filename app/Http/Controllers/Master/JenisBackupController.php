<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form jenis backup
use App\Http\Requests\Master\JenisBackupRequest;
// Model jenis backup
use App\Models\JenisBackup;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master jenis backup: daftar, tambah, ubah, nonaktifkan / aktifkan.
// Memakai view bersama master/nama-saja. Baris "Belum diisi" tidak bisa diubah atau diaktifkan.
class JenisBackupController extends Controller
{
    // Pengaturan teks dan route untuk view bersama
    private const TAMPILAN = [
        // Judul tab dan judul form
        'judulTab' => 'Jenis backup',
        // Kata yang dipakai di tombol dan pesan, mis. "+ Tambah jenis backup"
        'label' => 'jenis backup',
        // Awalan nama route
        'rute' => 'master.jenis-backup',
    ];

    // Halaman daftar jenis backup (pencarian, filter status, 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data jenis backup sesuai filter
        $daftar = JenisBackup::query()
            // Cari di kolom nama
            ->cari($request->query('cari'), ['nama'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urutkan berdasarkan nama
            ->orderBy('nama')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan view bersama dengan pengaturan jenis backup
        return view('master.nama-saja.index', [...self::TAMPILAN, 'daftar' => $daftar]);
    }

    // Halaman form tambah jenis backup
    public function create(): View
    {
        // Form kosong
        return view('master.nama-saja.form', [...self::TAMPILAN, 'item' => new JenisBackup()]);
    }

    // Simpan jenis backup baru
    public function store(JenisBackupRequest $request): RedirectResponse
    {
        // Buat jenis backup dari data yang lolos validasi
        $jenis = JenisBackup::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.jenis-backup.index')->with('sukses', "Jenis backup {$jenis->nama} berhasil ditambahkan.");
    }

    // Halaman form ubah jenis backup
    public function edit(JenisBackup $jenisBackup): View
    {
        // Tolak kalau ini baris "Belum diisi"
        $this->tolakBelumDiisi($jenisBackup);

        // Form diisi data jenis backup
        return view('master.nama-saja.form', [...self::TAMPILAN, 'item' => $jenisBackup]);
    }

    // Simpan perubahan jenis backup
    public function update(JenisBackupRequest $request, JenisBackup $jenisBackup): RedirectResponse
    {
        // Tolak kalau ini baris "Belum diisi"
        $this->tolakBelumDiisi($jenisBackup);

        // Perbarui jenis backup dengan data yang lolos validasi
        $jenisBackup->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.jenis-backup.index')->with('sukses', "Jenis backup {$jenisBackup->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali jenis backup
    public function status(JenisBackup $jenisBackup): RedirectResponse
    {
        // Tolak kalau ini baris "Belum diisi" (harus tetap nonaktif)
        $this->tolakBelumDiisi($jenisBackup);

        // Balik status aktif / nonaktif
        $jenisBackup->update(['is_active' => ! $jenisBackup->is_active]);

        // Teks hasil untuk pesan
        $hasil = $jenisBackup->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Jenis backup {$jenisBackup->nama} {$hasil}.");
    }

    // Hentikan proses dengan halaman 403 kalau jenis backup adalah baris "Belum diisi"
    private function tolakBelumDiisi(JenisBackup $jenis): void
    {
        // abort_if: tampilkan 403 kalau kondisinya benar
        abort_if($jenis->isBelumDiisi(), 403, 'Jenis "Belum diisi" dipakai sistem untuk catatan backup lama dan tidak bisa diubah.');
    }
}
