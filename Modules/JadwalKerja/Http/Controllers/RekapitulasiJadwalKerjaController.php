<?php

// Lokasi controller modul Rekapitulasi Jadwal Kerja
namespace Modules\JadwalKerja\Http\Controllers;

// Controller dasar
use App\Http\Controllers\Controller;
// Tipe response redirect
use Illuminate\Http\RedirectResponse;
// Request HTTP
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;
// Enum jenis jadwal kerja (Sakit, Cuti, Izin, Alpa)
use Modules\JadwalKerja\Enums\JenisJadwalKerja;
// Validasi form
use Modules\JadwalKerja\Http\Requests\RekapitulasiJadwalKerjaRequest;
// Model Rekapitulasi Jadwal Kerja
use Modules\JadwalKerja\Models\RekapitulasiJadwalKerja;

// Modul Rekapitulasi Jadwal Kerja (kelompok Pekerjaan):
// CRUD catatan No Urut, Nama SDM (Master Petugas aktif + Agung Cipta Jaya & Bayu Kuswara), Jenis (Sakit/Cuti/Izin/Alpa), dan Tanggal.
class RekapitulasiJadwalKerjaController extends Controller
{
    // Daftar catatan Rekapitulasi Jadwal Kerja (filter cari, SDM, jenis, bulan, tahun; 25 per halaman)
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $petugasId = $request->integer('petugas') ?: null;
        $jenis = JenisJadwalKerja::tryFrom((string) $request->query('jenis', ''));
        $bulan = $request->integer('bulan');
        $tahun = $request->integer('tahun');

        $daftar = RekapitulasiJadwalKerja::query()
            ->with(['petugas:id,kode,nama', 'pembuat:id,name'])
            ->when($petugasId, fn ($q) => $q->where('petugas_id', $petugasId))
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis->value))
            ->when($bulan >= 1 && $bulan <= 12, fn ($q) => $q->whereMonth('tanggal', $bulan))
            ->when($tahun >= 2000 && $tahun <= 2100, fn ($q) => $q->whereYear('tanggal', $tahun))
            ->when($cari !== '', function ($q) use ($cari) {
                $pola = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($pola, $cari) {
                    $sub->whereHas('petugas', fn ($p) => $p->where('nama', 'ilike', $pola)->orWhere('kode', 'ilike', $pola));
                    if (ctype_digit($cari)) {
                        $sub->orWhere('no_urut', (int) $cari);
                    }
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('no_urut')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $daftarTahun = RekapitulasiJadwalKerja::query()
            ->toBase()
            ->whereNull('deleted_at')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM tanggal)::int AS tahun')
            ->pluck('tahun')
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('jadwal-kerja::jadwal-kerja.index', [
            'daftar' => $daftar,
            'daftarSdm' => RekapitulasiJadwalKerja::daftarSdm(),
            'daftarJenis' => JenisJadwalKerja::cases(),
            'daftarTahun' => $daftarTahun,
        ]);
    }

    // Form tambah catatan baru
    public function create(): View
    {
        return view('jadwal-kerja::jadwal-kerja.form', [
            'jadwalKerja' => new RekapitulasiJadwalKerja([
                'no_urut' => RekapitulasiJadwalKerja::nomorUrutBerikutnya(),
                'tanggal' => today(),
            ]),
            'daftarSdm' => RekapitulasiJadwalKerja::daftarSdm(),
            'daftarJenis' => JenisJadwalKerja::cases(),
        ]);
    }

    // Simpan catatan baru
    public function store(RekapitulasiJadwalKerjaRequest $request): RedirectResponse
    {
        $valid = $request->validated();

        $catatan = RekapitulasiJadwalKerja::create([
            'no_urut' => $valid['no_urut'] ?? RekapitulasiJadwalKerja::nomorUrutBerikutnya(),
            'petugas_id' => $valid['petugas_id'],
            'jenis' => $valid['jenis'],
            'tanggal' => $valid['tanggal'],
            'created_by' => $request->user()->id,
        ]);

        $catatan->load('petugas:id,nama');

        return redirect()
            ->route('jadwal-kerja.index')
            ->with('sukses', "Catatan {$catatan->jenis->label()} untuk {$catatan->petugas?->nama} berhasil disimpan.");
    }

    // Form ubah catatan
    public function edit(RekapitulasiJadwalKerja $jadwalKerja): View
    {
        return view('jadwal-kerja::jadwal-kerja.form', [
            'jadwalKerja' => $jadwalKerja,
            'daftarSdm' => RekapitulasiJadwalKerja::daftarSdm($jadwalKerja->petugas_id),
            'daftarJenis' => JenisJadwalKerja::cases(),
        ]);
    }

    // Simpan perubahan catatan
    public function update(RekapitulasiJadwalKerjaRequest $request, RekapitulasiJadwalKerja $jadwalKerja): RedirectResponse
    {
        $valid = $request->validated();

        $jadwalKerja->update([
            'no_urut' => $valid['no_urut'] ?? $jadwalKerja->no_urut,
            'petugas_id' => $valid['petugas_id'],
            'jenis' => $valid['jenis'],
            'tanggal' => $valid['tanggal'],
        ]);

        return redirect()
            ->route('jadwal-kerja.index')
            ->with('sukses', "Catatan No. Urut {$jadwalKerja->no_urut} berhasil diperbarui.");
    }

    // Hapus catatan (soft delete)
    public function destroy(RekapitulasiJadwalKerja $jadwalKerja): RedirectResponse
    {
        $noUrut = $jadwalKerja->no_urut;
        $jadwalKerja->delete();

        return redirect()
            ->route('jadwal-kerja.index')
            ->with('sukses', "Catatan No. Urut {$noUrut} dihapus.");
    }
}
