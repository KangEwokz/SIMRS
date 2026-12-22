<?php

// Lokasi controller modul Server Visitor
namespace Modules\ServerVisitor\Http\Controllers;

// Controller dasar
use App\Http\Controllers\Controller;
// Model Master Petugas (pendamping IT)
use App\Models\Petugas;
// Model Master Unit (saran pilihan instansi / unit internal)
use App\Models\Unit;
// Tipe response redirect
use Illuminate\Http\RedirectResponse;
// Request HTTP
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;
// Enum kategori pengunjung
use Modules\ServerVisitor\Enums\KategoriVisitor;
// Validasi form Server Visitor
use Modules\ServerVisitor\Http\Requests\ServerVisitorRequest;
// Model Server Visitor
use Modules\ServerVisitor\Models\ServerVisitor;

// Controller CRUD Modul Server Visitor (buku tamu ruang server):
// Daftar + filter (cari, kategori, pendamping, rentang tanggal), tambah, ubah, dan hapus (soft delete).
class ServerVisitorController extends Controller
{
    // Daftar kunjungan ruang server (25 per halaman)
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $kategori = KategoriVisitor::tryFrom((string) $request->query('kategori', ''));
        $petugasId = $request->integer('petugas') ?: null;
        $dari = $this->tanggalValid($request->query('dari'));
        $sampai = $this->tanggalValid($request->query('sampai'));

        $daftar = ServerVisitor::query()
            ->with(['pendamping:id,nama', 'pembuat:id,name'])
            ->when($kategori, fn ($q) => $q->where('kategori', $kategori->value))
            ->when($petugasId, fn ($q) => $q->where('petugas_id', $petugasId))
            ->when($dari, fn ($q) => $q->whereDate('tanggal_in', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal_in', '<=', $sampai))
            ->when($cari !== '', function ($q) use ($cari) {
                $pola = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($pola) {
                    $sub->where('nama_pengunjung', 'ilike', $pola)
                        ->orWhere('instansi_unit', 'ilike', $pola)
                        ->orWhere('keperluan', 'ilike', $pola)
                        ->orWhere('no_hp', 'ilike', $pola)
                        ->orWhere('no_identitas', 'ilike', $pola);
                });
            })
            ->orderByDesc('tanggal_in')
            ->orderByDesc('pukul_in')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('server-visitor::server-visitor.index', [
            'daftar' => $daftar,
            'daftarKategori' => KategoriVisitor::cases(),
            'daftarPetugas' => $this->daftarPetugas(),
        ]);
    }

    // Form tambah kunjungan baru
    public function create(Request $request): View
    {
        $visitor = new ServerVisitor([
            'kategori' => KategoriVisitor::Internal,
            'tanggal_in' => today(),
            'pukul_in' => now()->format('H:i'),
            'petugas_id' => $request->user()->petugas?->id,
        ]);

        return view('server-visitor::server-visitor.form', [
            'visitor' => $visitor,
            'daftarKategori' => KategoriVisitor::cases(),
            'daftarPetugas' => $this->daftarPetugas(),
            'daftarUnit' => $this->daftarUnit(),
        ]);
    }

    // Simpan kunjungan baru
    public function store(ServerVisitorRequest $request): RedirectResponse
    {
        $visitor = ServerVisitor::create($request->validated() + [
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('server-visitor.index')
            ->with('sukses', "Kunjungan ruang server atas nama {$visitor->nama_pengunjung} berhasil disimpan.");
    }

    // Form ubah kunjungan (termasuk melengkapi Tanggal Out & Pukul Out WIB)
    public function edit(ServerVisitor $serverVisitor): View
    {
        return view('server-visitor::server-visitor.form', [
            'visitor' => $serverVisitor,
            'daftarKategori' => KategoriVisitor::cases(),
            'daftarPetugas' => $this->daftarPetugas($serverVisitor->petugas_id),
            'daftarUnit' => $this->daftarUnit(),
        ]);
    }

    // Simpan perubahan kunjungan
    public function update(ServerVisitorRequest $request, ServerVisitor $serverVisitor): RedirectResponse
    {
        $serverVisitor->update($request->validated());

        return redirect()
            ->route('server-visitor.index')
            ->with('sukses', "Data kunjungan atas nama {$serverVisitor->nama_pengunjung} berhasil diperbarui.");
    }

    // Hapus catatan kunjungan (soft delete)
    public function destroy(ServerVisitor $serverVisitor): RedirectResponse
    {
        $nama = $serverVisitor->nama_pengunjung;
        $serverVisitor->delete();

        return redirect()
            ->route('server-visitor.index')
            ->with('sukses', "Data kunjungan atas nama {$nama} dihapus.");
    }

    // Daftar petugas IT aktif (+ petugas lama pada mode ubah jika sudah nonaktif)
    private function daftarPetugas(?int $sertakanId = null)
    {
        return Petugas::query()
            ->where(function ($q) use ($sertakanId) {
                $q->where('is_active', true);
                if ($sertakanId) {
                    $q->orWhere('id', $sertakanId);
                }
            })
            ->where('kode', '<>', Petugas::KODE_BELUM_DIISI)
            ->orderBy('nama')
            ->get(['id', 'nama']);
    }

    // Daftar nama unit aktif untuk saran autocomplete kolom Instansi atau Unit
    private function daftarUnit()
    {
        return Unit::aktif()->orderBy('nama')->pluck('nama');
    }

    // Validasi tanggal filter YYYY-MM-DD
    private function tanggalValid(?string $isian): ?string
    {
        if ($isian && preg_match('/^\d{4}-\d{2}-\d{2}$/', $isian) && checkdate((int) substr($isian, 5, 2), (int) substr($isian, 8, 2), (int) substr($isian, 0, 4))) {
            return $isian;
        }

        return null;
    }
}
