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

// Controller persetujuan bersama untuk tiket maintenance, asset care, dan program kerja.
// Alamat: POST /persetujuan/{jenis}/{id}, jenis = alias di AppServiceProvider (mis. tiket_maintenance)
class PersetujuanController extends Controller
{
    // Simpan persetujuan baru untuk data tertentu
    public function store(PersetujuanRequest $request, string $jenis, int $id): RedirectResponse
    {
        // Cari class model dari alias, mis. 'tiket_maintenance' → App\Models\TiketMaintenance
        $kelas = Relation::getMorphedModel($jenis);
        // Alias tidak dikenal: 404
        abort_unless($kelas, 404);

        // Ambil data yang disetujui (404 kalau tidak ada)
        $data = $kelas::findOrFail($id);

        // Simpan persetujuan lewat relasi morphMany "persetujuan" di model tersebut
        $data->persetujuan()->create($request->validated());

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', 'Persetujuan berhasil dicatat.');
    }

    // Hapus persetujuan yang salah input
    public function destroy(Persetujuan $persetujuan): RedirectResponse
    {
        // Hapus baris persetujuan
        $persetujuan->delete();

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', 'Persetujuan dihapus.');
    }
}
