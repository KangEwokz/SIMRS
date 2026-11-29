<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers;

// Validasi form persetujuan
use App\Http\Requests\PersetujuanRequest;
// Model persetujuan
use App\Models\Persetujuan;
// Pengatur alias relasi polymorphic
use Illuminate\Database\Eloquent\Relations\Relation;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;

// Controller persetujuan bersama untuk tiket maintenance, asset care, dan program kerja.
// Alamat: POST /persetujuan/{jenis}/{id}, jenis = alias di AppServiceProvider (mis. tiket_maintenance).
// Hak akses: persetujuan = mengubah data induknya, jadi dicek izin "ubah" modul induk (lihat MODUL_INDUK)
class PersetujuanController extends Controller
{
    // Alias jenis data → [modul hak akses, fungsi] yang dibutuhkan untuk mencatat / menghapus persetujuan.
    // Public supaya kartu persetujuan (partials/persetujuan) bisa menyembunyikan tombol dengan aturan yang sama
    public const MODUL_INDUK = [
        // Persetujuan tiket = ubah tiket
        'tiket_maintenance' => ['tiket', 'ubah'],
        // Persetujuan asset care = ubah asset care
        'asset_care' => ['asset_care', 'ubah'],
        // Persetujuan program kerja = sub-fungsi progres kegiatan
        'program_kerja' => ['progres_kegiatan', 'ubah'],
    ];

    // Simpan persetujuan baru untuk data tertentu
    public function store(PersetujuanRequest $request, string $jenis, int $id): RedirectResponse
    {
        // Cari class model dari alias, mis. 'tiket_maintenance' → Modules\Maintenance\Models\TiketMaintenance
        $kelas = Relation::getMorphedModel($jenis);
        // Alias tidak dikenal: 404
        abort_unless($kelas !== null && isset(self::MODUL_INDUK[$jenis]), 404);
        // Cek izin modul induk
        $this->cekIzin($request, $jenis);

        // Ambil data yang disetujui (404 kalau tidak ada)
        $data = $kelas::findOrFail($id);

        // Simpan persetujuan lewat relasi morphMany "persetujuan" di model tersebut
        $data->persetujuan()->create($request->validated());

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', 'Persetujuan berhasil dicatat.');
    }

    // Hapus persetujuan yang salah input
    public function destroy(Request $request, Persetujuan $persetujuan): RedirectResponse
    {
        // Cek izin modul induk persetujuan ini
        $this->cekIzin($request, $persetujuan->approvable_type);

        // Hapus baris persetujuan
        $persetujuan->delete();

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', 'Persetujuan dihapus.');
    }

    // Tolak (403) kalau grup akun tidak punya izin ubah di modul induk
    private function cekIzin(Request $request, string $jenis): void
    {
        // Modul + fungsi yang dibutuhkan (jenis tak dikenal: modul kosong → ditolak)
        [$modul, $aksi] = self::MODUL_INDUK[$jenis] ?? ['', 'ubah'];
        // Tanya hak akses grup
        abort_unless($request->user()->boleh($modul, $aksi), 403, 'Anda tidak punya akses untuk mencatat persetujuan di modul ini.');
    }
}
