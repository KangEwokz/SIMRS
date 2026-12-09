<?php

// Lokasi controller di dalam aplikasi
namespace Modules\ProgramKerja\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Validasi form kegiatan
use Modules\ProgramKerja\Http\Requests\ProgramKegiatanRequest;
// Model kegiatan
use Modules\ProgramKerja\Models\ProgramKegiatan;
// Model program
use Modules\ProgramKerja\Models\ProgramKerja;
// Model petugas (PIC)
use App\Models\Petugas;
// Pembantu simpan + kompres foto
use App\Support\FotoKompres;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade database (transaksi)
use Illuminate\Support\Facades\DB;
// Helper teks (nama file acak)
use Illuminate\Support\Str;
// Tipe response halaman view
use Illuminate\View\View;

// Controller kegiatan program kerja: tambah / ubah / hapus (admin) dan update progres + riwayat (semua)
class ProgramKegiatanController extends Controller
{
    // Halaman form tambah kegiatan di program tertentu (admin)
    public function create(ProgramKerja $programKerja): View
    {
        // Kegiatan baru: bobot 1, belum mulai, rentang mengikuti program
        $kegiatan = new ProgramKegiatan(['bobot' => 1, 'status' => 'belum_mulai', 'tgl_mulai' => $programKerja->tgl_mulai, 'tgl_selesai' => $programKerja->tgl_selesai]);

        // Tampilkan form
        return view('program-kerja::program-kerja.kegiatan-form', ['program' => $programKerja, 'kegiatan' => $kegiatan, 'daftarPetugas' => Petugas::aktif()->orderBy('nama')->get(['id', 'nama'])]);
    }

    // Simpan kegiatan baru (admin)
    public function store(ProgramKegiatanRequest $request, ProgramKerja $programKerja): RedirectResponse
    {
        // Buat kegiatan di program ini
        $programKerja->kegiatan()->create($request->validated());

        // Kembali ke halaman ubah program
        return redirect()->route('program-kerja.edit', $programKerja)->with('sukses', 'Kegiatan ditambahkan.');
    }

    // Halaman form ubah kegiatan (admin)
    public function edit(ProgramKegiatan $kegiatan): View
    {
        // Tampilkan form
        return view('program-kerja::program-kerja.kegiatan-form', ['program' => $kegiatan->programKerja, 'kegiatan' => $kegiatan, 'daftarPetugas' => Petugas::aktif()->orderBy('nama')->get(['id', 'nama'])]);
    }

    // Simpan perubahan kegiatan (admin)
    public function update(ProgramKegiatanRequest $request, ProgramKegiatan $kegiatan): RedirectResponse
    {
        // Perbarui kegiatan
        $kegiatan->update($request->validated());

        // Kembali ke halaman ubah program
        return redirect()->route('program-kerja.edit', $kegiatan->program_kerja_id)->with('sukses', 'Kegiatan diperbarui.');
    }

    // Hapus kegiatan (admin, soft delete)
    public function destroy(ProgramKegiatan $kegiatan): RedirectResponse
    {
        // Simpan id program untuk kembali
        $programId = $kegiatan->program_kerja_id;
        // Soft delete
        $kegiatan->delete();

        // Kembali ke halaman ubah program
        return redirect()->route('program-kerja.edit', $programId)->with('sukses', 'Kegiatan dihapus.');
    }

    // Update progres kegiatan + catat riwayat (admin dan staf IT)
    public function progres(Request $request, ProgramKegiatan $kegiatan): RedirectResponse
    {
        // Validasi isian
        $data = $request->validate([
            // Progres 0–100
            'progres' => ['required', 'integer', 'min:0', 'max:100'],
            // Catatan boleh kosong
            'catatan' => ['nullable', 'string', 'max:2000'],
            // Bukti boleh kosong: foto atau PDF, maks 10 MB
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', \App\Support\Unggahan::aturan('lampiran')],
        ], [], ['progres' => 'progres', 'catatan' => 'catatan', 'bukti' => 'bukti']);

        // Simpan file bukti: gambar dikompres, PDF disimpan apa adanya, di program_kerja/YYYY-MM/
        $bukti = null;
        // Ada file
        if ($request->hasFile('bukti')) {
            // File bukti
            $file = $request->file('bukti');
            // Gambar dikompres, selain itu simpan asli
            $bukti = str_starts_with((string) $file->getMimeType(), 'image/')
                ? FotoKompres::simpan($file, 'program_kerja')
                : $file->storeAs('program_kerja/'.now()->format('Y-m'), Str::uuid().'.pdf', 'public');
        }

        // Status otomatis: 100 = selesai; > 0 = berjalan (berisiko tetap berisiko); 0 = belum mulai
        $status = match (true) {
            // Selesai
            $data['progres'] >= 100 => 'selesai',
            // Tetap berisiko sampai selesai
            $kegiatan->status === 'berisiko' => 'berisiko',
            // Berjalan
            $data['progres'] > 0 => 'berjalan',
            // Belum mulai
            default => 'belum_mulai',
        };

        // Simpan dalam transaksi: riwayat + progres kegiatan
        DB::transaction(function () use ($kegiatan, $data, $bukti, $status, $request) {
            // Catat riwayat
            $kegiatan->log()->create([
                // Tanggal update
                'tanggal' => today(),
                // Progres baru
                'progres' => $data['progres'],
                // Catatan
                'catatan' => $data['catatan'] ?? null,
                // File bukti
                'bukti' => $bukti,
                // Akun yang mengupdate
                'created_by' => $request->user()->id,
            ]);
            // Perbarui progres dan status kegiatan
            $kegiatan->update(['progres' => $data['progres'], 'status' => $status]);
        });

        // Kembali ke halaman program kerja dengan kegiatan ini terpilih
        return redirect()->route('program-kerja.index', ['tahun' => $kegiatan->programKerja->tahun, 'kegiatan' => $kegiatan->id])
            ->with('sukses', "Progres {$kegiatan->nama} diperbarui menjadi {$data['progres']}%.");
    }
}
