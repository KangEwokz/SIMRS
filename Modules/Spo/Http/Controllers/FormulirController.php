<?php

// Lokasi controller modul SPO
namespace Modules\Spo\Http\Controllers;

// Class dasar controller
use App\Http\Controllers\Controller;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Penyimpanan file
use Illuminate\Support\Facades\Storage;
// Tipe response halaman view
use Illuminate\View\View;
// Ekspor Excel
use Maatwebsite\Excel\Facades\Excel;
// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Validasi form formulir
use Modules\Spo\Http\Requests\FormulirRequest;
// Model formulir
use Modules\Spo\Models\Formulir;
// Response unduhan file
use Symfony\Component\HttpFoundation\BinaryFileResponse;
// Response file dari disk
use Symfony\Component\HttpFoundation\StreamedResponse;

// Register Formulir (langkah 12.1): daftar (cari, filter tahun), tambah (nomor otomatis / diketik), ubah, hapus, buka berkas, Excel
class FormulirController extends Controller
{
    // Daftar formulir, 25 per halaman
    public function index(Request $request): View
    {
        // Data sesuai filter + jumlah SPO yang merujuk
        $daftar = $this->query($request)->withCount('spo')->paginate(25)->withQueryString();

        // Tampilkan daftar
        return view('spo::formulir.index', [
            'daftar' => $daftar,
            // Pilihan tahun: tahun yang ada + tahun ini
            'daftarTahun' => Formulir::query()->toBase()->whereNull('deleted_at')->distinct()->pluck('tahun')->push((int) now()->year)->unique()->sortDesc()->values(),
        ]);
    }

    // Ekspor Excel register formulir sesuai filter
    public function excel(Request $request): BinaryFileResponse
    {
        // Semua baris sesuai filter
        $baris = $this->query($request)->with('spo:spo.id,nomor')->get()->values()
            // Kolom register
            ->map(fn (Formulir $f, $i) => [$i + 1, $f->nomor, $f->nama, $f->tanggal?->format('d/m/Y'), $f->spo->pluck('nomor')->implode('; '), $f->keterangan])->all();

        // Unduh
        return Excel::download(new TabelSheet('Register Formulir', ['No', 'Nomor', 'Nama formulir', 'Tanggal', 'Dipakai di SPO', 'Keterangan'], $baris), 'register-formulir-'.now()->format('Ymd-His').'.xlsx');
    }

    // Form tambah
    public function create(): View
    {
        // Formulir kosong, tanggal hari ini
        return view('spo::formulir.form', ['formulir' => new Formulir(['tanggal' => now()])]);
    }

    // Simpan formulir baru
    public function store(FormulirRequest $request): RedirectResponse
    {
        // Data + berkas
        $data = $request->safe()->only(['nama', 'tanggal', 'keterangan']) + $this->simpanBerkas($request) + ['created_by' => $request->user()->id];
        // Simpan dengan nomor (otomatis berdasarkan tanggal formulir / diketik)
        $formulir = Formulir::simpanBernomor($data, \Illuminate\Support\Carbon::parse($request->validated('tanggal')), $request->input('nomor'));

        // Kembali ke daftar
        return redirect()->route('formulir.index')->with('sukses', "Formulir {$formulir->nomor} berhasil disimpan.");
    }

    // Form ubah
    public function edit(Formulir $formulir): View
    {
        // Form diisi data lama
        return view('spo::formulir.form', ['formulir' => $formulir]);
    }

    // Simpan perubahan
    public function update(FormulirRequest $request, Formulir $formulir): RedirectResponse
    {
        // Berkas baru menggantikan yang lama
        $berkas = $this->simpanBerkas($request);
        if ($berkas && $formulir->file) {
            // Hapus berkas lama
            Storage::disk('public')->delete($formulir->file);
        }
        // Isi kolom
        $formulir->fill($request->safe()->only(['nama', 'tanggal', 'keterangan']) + $berkas);
        // Nomor diketik ulang (koreksi)
        if ($request->filled('nomor') && trim($request->input('nomor')) !== $formulir->nomor) {
            // Ganti nomor
            $formulir->gantiNomor($request->input('nomor'));
        }
        // Simpan
        $formulir->save();

        // Kembali ke daftar
        return redirect()->route('formulir.index')->with('sukses', "Formulir {$formulir->nomor} berhasil diperbarui.");
    }

    // Hapus (soft delete); ditolak kalau masih dirujuk SPO
    public function destroy(Formulir $formulir): RedirectResponse
    {
        // Masih dipakai sebagai Form Terkait
        if ($formulir->spo()->exists()) {
            // Tolak dengan pesan
            return back()->with('gagal', "Formulir {$formulir->nomor} masih dipakai sebagai Form Terkait SPO, lepaskan dulu dari SPO tersebut.");
        }
        // Soft delete (berkas tetap disimpan)
        $formulir->delete();

        // Kembali ke daftar
        return redirect()->route('formulir.index')->with('sukses', "Formulir {$formulir->nomor} dihapus.");
    }

    // Buka berkas formulir (PDF & gambar tampil di browser, Word / Excel diunduh)
    public function berkas(Formulir $formulir): StreamedResponse
    {
        // Belum ada berkas / file hilang
        abort_unless($formulir->file && Storage::disk('public')->exists($formulir->file), 404);

        // Tampil inline dengan nama asli
        return Storage::disk('public')->response($formulir->file, $formulir->nama_file ?: basename($formulir->file));
    }

    // Query daftar sesuai filter: tahun, cari nomor / nama
    private function query(Request $request)
    {
        // Kata kunci
        $cari = trim((string) $request->query('cari'));

        // Susun query
        return Formulir::query()
            // Tahun ("" = semua)
            ->when($request->integer('tahun'), fn ($q, $tahun) => $q->where('formulir.tahun', $tahun))
            // Cari
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nomor', 'ilike', "%{$cari}%")->orWhere('nama', 'ilike', "%{$cari}%")))
            // Terbaru di atas
            ->orderByDesc('formulir.tahun')->orderByDesc('nomor_urut')->orderByDesc('formulir.id');
    }

    // Simpan berkas yang diunggah (kosong = tidak ada berkas baru)
    private function simpanBerkas(FormulirRequest $request): array
    {
        // Tidak ada berkas
        if (! $request->hasFile('file')) {
            // Kosong
            return [];
        }
        // File unggahan
        $file = $request->file('file');

        // Simpan ke disk public per bulan
        return ['file' => $file->store('formulir/'.now()->format('Y-m'), 'public'), 'nama_file' => mb_substr($file->getClientOriginalName(), 0, 200)];
    }
}
