<?php

// Lokasi controller di dalam aplikasi
namespace Modules\ProgramKerja\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Validasi form program
use Modules\ProgramKerja\Http\Requests\ProgramKerjaRequest;
// Model kegiatan
use Modules\ProgramKerja\Models\ProgramKegiatan;
// Model program
use Modules\ProgramKerja\Models\ProgramKerja;
// Model petugas (PIC)
use App\Models\Petugas;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller program kerja: halaman utama (ringkasan, daftar/timeline, panel kegiatan) untuk semua;
// tambah / ubah / hapus program khusus admin (route role:admin)
class ProgramKerjaController extends Controller
{
    // Halaman program kerja: ?tahun=2026&kegiatan=ID (kegiatan terpilih di panel kanan)
    public function index(Request $request): View
    {
        // Tahun terpilih (bawaan tahun ini)
        $tahun = $request->integer('tahun', now()->year);

        // Program tahun itu beserta kegiatan dan PIC (eager load)
        $program = ProgramKerja::with(['pic:id,nama', 'kegiatan.pic:id,nama'])->where('tahun', $tahun)->orderBy('tgl_mulai')->get();
        // Semua kegiatan tahun itu
        $semuaKegiatan = $program->flatMap->kegiatan;

        // Kegiatan terpilih: dari parameter, atau kegiatan berjalan / berisiko pertama
        $terpilih = $semuaKegiatan->firstWhere('id', $request->integer('kegiatan'))
            ?? $semuaKegiatan->first(fn ($k) => in_array($k->status, ['berjalan', 'berisiko'], true))
            ?? $semuaKegiatan->first();
        // Ambil riwayat progres kegiatan terpilih
        $terpilih?->load(['log.pembuat:id,name', 'programKerja:id,nama']);

        // Tampilkan view
        return view('program-kerja::program-kerja.index', [
            // Tahun terpilih
            'tahun' => $tahun,
            // Pilihan tahun: tahun data paling awal s.d. tahun depan
            'pilihanTahun' => range(min((int) (ProgramKerja::min('tahun') ?? now()->year), now()->year), now()->year + 1),
            // Daftar program
            'program' => $program,
            // Kegiatan terpilih
            'terpilih' => $terpilih,
            // Ringkasan
            'ringkasan' => [
                // Jumlah program
                'program' => $program->count(),
                // Jumlah kegiatan selesai
                'selesai' => $semuaKegiatan->where('status', 'selesai')->count(),
                // Jumlah kegiatan
                'kegiatan' => $semuaKegiatan->count(),
                // Rata-rata progres program (tertimbang per program)
                'rataProgres' => $program->isNotEmpty() ? (int) round($program->avg('progres')) : 0,
                // Kegiatan berisiko
                'berisiko' => $semuaKegiatan->where('status', 'berisiko')->count(),
            ],
        ]);
    }

    // Halaman form tambah program (admin)
    public function create(Request $request): View
    {
        // Program baru untuk tahun terpilih
        $tahun = $request->integer('tahun', now()->year);

        // Tampilkan form
        return view('program-kerja::program-kerja.form', [
            // Program kosong: setahun penuh
            'program' => new ProgramKerja(['tahun' => $tahun, 'tgl_mulai' => "{$tahun}-01-01", 'tgl_selesai' => "{$tahun}-12-31"]),
            // Petugas aktif
            'daftarPetugas' => Petugas::aktif()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Simpan program baru (admin)
    public function store(ProgramKerjaRequest $request): RedirectResponse
    {
        // Buat program
        $program = ProgramKerja::create($request->validated());

        // Ke halaman ubah program supaya kegiatan bisa langsung ditambahkan
        return redirect()->route('program-kerja.edit', $program)->with('sukses', 'Program dibuat. Tambahkan kegiatannya di bawah.');
    }

    // Halaman ubah program + daftar kegiatan + persetujuan (admin)
    public function edit(ProgramKerja $programKerja): View
    {
        // Ambil kegiatan dan persetujuan
        $programKerja->load(['kegiatan.pic:id,nama', 'persetujuan']);

        // Tampilkan form
        return view('program-kerja::program-kerja.form', [
            // Program
            'program' => $programKerja,
            // Petugas aktif
            'daftarPetugas' => Petugas::aktif()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Simpan perubahan program (admin)
    public function update(ProgramKerjaRequest $request, ProgramKerja $programKerja): RedirectResponse
    {
        // Perbarui program
        $programKerja->update($request->validated());

        // Kembali dengan pesan
        return back()->with('sukses', 'Program diperbarui.');
    }

    // Hapus program (admin, soft delete; kegiatan ikut tersembunyi karena programnya terhapus)
    public function destroy(ProgramKerja $programKerja): RedirectResponse
    {
        // Simpan tahun untuk kembali ke halaman yang sama
        $tahun = $programKerja->tahun;
        // Soft delete
        $programKerja->delete();

        // Kembali ke halaman program kerja
        return redirect()->route('program-kerja.index', ['tahun' => $tahun])->with('sukses', 'Program dihapus.');
    }
}
