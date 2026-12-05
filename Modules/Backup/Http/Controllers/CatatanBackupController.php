<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Backup\Http\Controllers;

// Enum hasil test restore
use App\Enums\HasilRestore;
// Controller dari inti aplikasi
use App\Http\Controllers\Controller;
// Model master jenis backup (pilihan jenis)
use App\Models\JenisBackup;
// Model petugas (pilihan petugas)
use App\Models\Petugas;
// Validasi form catatan backup
use Modules\Backup\Http\Requests\CatatanBackupRequest;
// Model catatan backup
use Modules\Backup\Models\CatatanBackup;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller Catatan Backup (langkah 10.1): daftar + filter, tambah, ubah, hapus (soft delete).
// Hak akses per fungsi dijaga middleware "akses:backup,<fungsi>" di routes/web/backup.php
class CatatanBackupController extends Controller
{
    // Halaman daftar: filter tanggal dari–sampai, hasil test restore, cari nama file; 25 per halaman
    public function index(Request $request): View
    {
        // Filter tanggal awal (format Y-m-d dari input date; isian tidak valid diabaikan)
        $dari = $this->tanggalValid($request->query('dari'));
        // Filter tanggal akhir
        $sampai = $this->tanggalValid($request->query('sampai'));
        // Filter hasil test restore (nilai yang tidak dikenal diabaikan)
        $hasil = HasilRestore::tryFrom((string) $request->query('hasil'));

        // Ambil catatan sesuai filter
        $daftar = CatatanBackup::query()
            // Hanya kolom id + nama petugas (hindari N+1)
            ->with(['petugas:id,nama', 'jenis:id,nama'])
            // Cari nama file (tanpa beda huruf besar/kecil)
            ->when($request->filled('cari'), fn ($q) => $q->where('nama_file', 'ilike', '%'.$request->query('cari').'%'))
            // Mulai tanggal
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            // Sampai tanggal
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai))
            // Saring hasil test restore
            ->when($hasil, fn ($q) => $q->where('hasil_restore', $hasil->value))
            // Terbaru di atas
            ->orderByDesc('tanggal')->orderByDesc('jam')->orderByDesc('id')
            // 25 per halaman, filter ikut di link halaman
            ->paginate(25)->withQueryString();

        // Tampilkan view
        return view('backup::backup.index', ['daftar' => $daftar]);
    }

    // Form tambah: tanggal & waktu sekarang, belum diuji, petugas = petugas milik akun yang login
    public function create(Request $request): View
    {
        // Catatan kosong dengan nilai bawaan
        $catatan = new CatatanBackup([
            // Hari ini
            'tanggal' => today(),
            // Jam sekarang
            'jam' => now()->format('H:i'),
            // Bawaan belum diuji
            'hasil_restore' => HasilRestore::BelumDiuji,
            // Petugas akun yang login (kalau ada)
            'petugas_id' => $request->user()->petugas?->id,
        ]);

        // Tampilkan form
        return view('backup::backup.form', ['catatan' => $catatan, 'daftarPetugas' => $this->daftarPetugas(), 'daftarJenis' => $this->daftarJenis()]);
    }

    // Simpan catatan baru
    public function store(CatatanBackupRequest $request): RedirectResponse
    {
        // Buat catatan, pencatat = akun yang login
        CatatanBackup::create($request->validated() + ['created_by' => $request->user()->id]);

        // Kembali ke daftar
        return redirect()->route('catatan-backup.index')->with('sukses', 'Catatan backup berhasil disimpan.');
    }

    // Form ubah (mis. mengisi hasil test restore setelah diuji)
    public function edit(CatatanBackup $catatanBackup): View
    {
        // Tampilkan form berisi data lama
        return view('backup::backup.form', ['catatan' => $catatanBackup, 'daftarPetugas' => $this->daftarPetugas(), 'daftarJenis' => $this->daftarJenis()]);
    }

    // Simpan perubahan
    public function update(CatatanBackupRequest $request, CatatanBackup $catatanBackup): RedirectResponse
    {
        // Simpan kolom yang valid (pencatat awal tidak berubah)
        $catatanBackup->update($request->validated());

        // Kembali ke daftar
        return redirect()->route('catatan-backup.index')->with('sukses', 'Catatan backup berhasil diperbarui.');
    }

    // Hapus catatan (soft delete)
    public function destroy(CatatanBackup $catatanBackup): RedirectResponse
    {
        // Soft delete
        $catatanBackup->delete();

        // Kembali ke daftar
        return redirect()->route('catatan-backup.index')->with('sukses', 'Catatan backup dihapus.');
    }

    // Petugas aktif untuk pilihan form ("Belum diisi" nonaktif sehingga tidak ikut)
    private function daftarPetugas()
    {
        // Urut nama, hanya kolom yang dipakai
        return Petugas::aktif()->orderBy('nama')->get(['id', 'nama']);
    }

    // Jenis backup aktif untuk pilihan form ("Belum diisi" nonaktif sehingga tidak ikut, catatan lama wajib memilih jenis saat diubah)
    private function daftarJenis()
    {
        // Urut nama, hanya kolom yang dipakai
        return JenisBackup::aktif()->orderBy('nama')->get(['id', 'nama']);
    }

    // Kembalikan tanggal Y-m-d kalau isian valid, selain itu null
    private function tanggalValid(?string $isian): ?string
    {
        // Harus berpola YYYY-MM-DD dan tanggal sungguhan
        if ($isian && preg_match('/^\d{4}-\d{2}-\d{2}$/', $isian) && checkdate((int) substr($isian, 5, 2), (int) substr($isian, 8, 2), (int) substr($isian, 0, 4))) {
            // Valid
            return $isian;
        }

        // Tidak valid / kosong
        return null;
    }
}
