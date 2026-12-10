<?php

// Lokasi controller modul SPO & Formulir
namespace Modules\Spo\Http\Controllers;

// Controller dasar
// Pilihan perihal
use Modules\Spo\Enums\PerihalFormulir;
use App\Http\Controllers\Controller;
// Model unit (pilihan unit pemohon)
use App\Models\Unit;
// Tipe response redirect
use Illuminate\Http\RedirectResponse;
// Request HTTP
use Illuminate\Http\Request;
// Tanggal
use Illuminate\Support\Carbon;
// Penyimpanan berkas
use Illuminate\Support\Facades\Storage;
// Tipe response halaman
use Illuminate\View\View;
// Ekspor Excel
use Maatwebsite\Excel\Facades\Excel;
// Lembar Excel tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Validasi isian
use Modules\Spo\Http\Requests\FormulirRequest;
// Model arsip formulir
use Modules\Spo\Models\Formulir;
// Model master formulir
use Modules\Spo\Models\MasterFormulir;
// Tipe response unduh Excel
use Symfony\Component\HttpFoundation\BinaryFileResponse;
// Tipe response tampil berkas
use Symfony\Component\HttpFoundation\StreamedResponse;

// Arsip Formulir (langkah 13.11): formulir yang SUDAH DIISI & di-TTD user (hasil scan), berasal dari Master Formulir.
// Nomor 001/FORM-1/SIMRS/RSBH-II/XII/2026 (urut per jenis per tahun). Daftar, cari, filter, tambah, ubah, hapus, View scan, Excel.
class FormulirController extends Controller
{
    // Daftar arsip
    public function index(Request $request): View
    {
        // Query sesuai filter + relasi (tanpa N+1)
        $daftar = $this->query($request)->with(['master:id,kode,nama', 'unit:id,nama'])->paginate(25)->withQueryString();

        // Tampilkan
        return view('spo::formulir.index', ['daftar' => $daftar] + $this->pilihanFilter());
    }

    // Ekspor Excel sesuai filter
    public function excel(Request $request): BinaryFileResponse
    {
        // Baris Excel
        $baris = $this->query($request)->with(['master:id,kode,nama', 'unit:id,nama', 'pembuat:id,name'])->get()->values()
            // Satu baris per arsip
            ->map(fn (Formulir $f, $i) => [$i + 1, $f->nomor, $f->master?->kode.' — '.$f->master?->nama, $f->tanggal?->format('d/m/Y'), $f->unit?->nama, $f->nama_pemohon, $f->perihal?->label(), $f->pembuat?->name])->all();

        // Unduh
        return Excel::download(new TabelSheet('Arsip Formulir', ['No', 'Nomor', 'Jenis formulir', 'Tanggal pembuatan', 'Unit pemohon', 'Nama pemohon', 'Perihal', 'Dicatat oleh'], $baris), 'arsip-formulir-'.now()->format('Ymd-His').'.xlsx');
    }

    // Form tambah (jenis bisa dipilih lebih dulu lewat ?master=<id> dari halaman Master Formulir)
    public function create(Request $request): View
    {
        // Model kosong: tanggal hari ini + jenis dari alamat
        $formulir = new Formulir(['tanggal' => now(), 'master_formulir_id' => $request->integer('master') ?: null]);

        // Tampilkan form
        return view('spo::formulir.form', ['formulir' => $formulir] + $this->pilihanForm(null));
    }

    // Simpan arsip baru (nomor otomatis per jenis per tahun, atau diketik)
    public function store(FormulirRequest $request): RedirectResponse
    {
        // Data isian + berkas scan + pencatat
        $data = $request->safe()->only(['master_formulir_id', 'tanggal', 'unit_id', 'nama_pemohon', 'perihal']) + $this->simpanBerkas($request) + ['created_by' => $request->user()->id];
        // Simpan bernomor
        $formulir = Formulir::simpanBernomor($data, Carbon::parse($request->validated('tanggal')), $request->input('nomor'));

        // Kembali ke daftar
        return redirect()->route('formulir.index')->with('sukses', "Formulir {$formulir->nomor} berhasil diarsipkan.");
    }

    // Form ubah
    public function edit(Formulir $formulir): View
    {
        // Tampilkan form
        return view('spo::formulir.form', ['formulir' => $formulir] + $this->pilihanForm($formulir));
    }

    // Simpan perubahan; nomor otomatis menyesuaikan kalau jenis / tanggal pembuatan diubah
    public function update(FormulirRequest $request, Formulir $formulir): RedirectResponse
    {
        // Keadaan lama (untuk mengenali nomor otomatis)
        $lamaMaster = (int) $formulir->master_formulir_id;
        // Tanggal lama
        $lamaTanggal = $formulir->tanggal->copy();
        // Nomor lama hasil otomatis? (sama persis dengan susunan otomatis dari data lama)
        $nomorOtomatis = $formulir->nomor_urut !== null && $formulir->nomor === Formulir::susunNomor($formulir->nomor_urut, $lamaTanggal, ['master_formulir_id' => $lamaMaster]);

        // Berkas scan baru (kalau diunggah)
        $berkas = $this->simpanBerkas($request);
        // Ada berkas baru & lama → hapus yang lama
        if ($berkas && $formulir->file) {
            // Hapus berkas lama
            Storage::disk('public')->delete($formulir->file);
        }
        // Isi kolom biasa
        $formulir->fill($request->safe()->only(['master_formulir_id', 'tanggal', 'unit_id', 'nama_pemohon', 'perihal']) + $berkas);
        // Tanggal baru
        $tanggal = Carbon::parse($request->validated('tanggal'));
        // Nomor diketik ulang
        $nomorIsian = trim((string) $request->input('nomor'));

        // 1) Nomor diketik berbeda → pakai apa adanya
        if ($nomorIsian !== '' && $nomorIsian !== $formulir->nomor) {
            // Ganti nomor lalu simpan
            $formulir->gantiNomor($nomorIsian);
            // Simpan
            $formulir->save();
        // 2) Nomor otomatis & jenis atau tahun berubah → nomor urut baru di jenis / tahun yang baru
        } elseif ($nomorOtomatis && ((int) $formulir->master_formulir_id !== $lamaMaster || $tanggal->year !== $lamaTanggal->year)) {
            // Simpan isi dulu, lalu beri nomor baru
            $formulir->save();
            // Nomor baru
            $formulir->nomoriUlang($tanggal);
        // 3) Nomor otomatis & hanya bulan berubah → urut tetap, bulan Romawi menyesuaikan
        } elseif ($nomorOtomatis && $tanggal->month !== $lamaTanggal->month) {
            // Susun ulang dengan urut yang sama
            $formulir->nomor = Formulir::susunNomor($formulir->nomor_urut, $tanggal, ['master_formulir_id' => $formulir->master_formulir_id]);
            // Simpan
            $formulir->save();
        // 4) Lainnya → simpan saja
        } else {
            // Simpan
            $formulir->save();
        }

        // Kembali ke daftar
        return redirect()->route('formulir.index')->with('sukses', "Formulir {$formulir->nomor} berhasil diperbarui.");
    }

    // Hapus (lunak; nomor tidak dipakai ulang)
    public function destroy(Formulir $formulir): RedirectResponse
    {
        // Hapus lunak
        $formulir->delete();

        // Kembali dengan pesan
        return redirect()->route('formulir.index')->with('sukses', "Formulir {$formulir->nomor} dihapus.");
    }

    // Tampilkan scan formulir di tab baru
    public function berkas(Formulir $formulir): StreamedResponse
    {
        // Berkas wajib ada
        abort_unless($formulir->file && Storage::disk('public')->exists($formulir->file), 404);

        // Tampil di browser (PDF / gambar)
        return Storage::disk('public')->response($formulir->file, $formulir->nama_file ?: basename($formulir->file));
    }

    // Query daftar sesuai filter: tahun, jenis, unit, perihal, cari nomor / pemohon
    private function query(Request $request)
    {
        // Kata cari
        $cari = trim((string) $request->query('cari'));

        // Query
        return Formulir::query()
            // Tahun nomor
            ->when($request->integer('tahun'), fn ($q, $tahun) => $q->where('formulir.tahun', $tahun))
            // Jenis formulir
            ->when($request->integer('master'), fn ($q, $master) => $q->where('master_formulir_id', $master))
            // Unit pemohon
            ->when($request->integer('unit'), fn ($q, $unit) => $q->where('unit_id', $unit))
            // Perihal (hanya nilai pilihan yang sah)
            ->when(PerihalFormulir::tryFrom((string) $request->query('perihal')), fn ($q, $perihal) => $q->where('perihal', $perihal->value))
            // Cari nomor / nama pemohon
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nomor', 'ilike', "%{$cari}%")->orWhere('nama_pemohon', 'ilike', "%{$cari}%")))
            // Terbaru dulu
            ->orderByDesc('tanggal')->orderByDesc('formulir.id');
    }

    // Pilihan untuk filter daftar
    private function pilihanFilter(): array
    {
        // Tahun, jenis (termasuk nonaktif), unit yang pernah dipakai
        return [
            // Tahun yang ada + tahun ini
            'daftarTahun' => Formulir::query()->toBase()->whereNull('deleted_at')->distinct()->pluck('tahun')->push((int) now()->year)->unique()->sortDesc()->values(),
            // Semua jenis formulir
            'daftarMaster' => MasterFormulir::query()->orderBy('kode_urut')->get(['id', 'kode', 'nama']),
            // Unit yang punya arsip
            'daftarUnit' => Unit::withTrashed()->whereIn('id', Formulir::query()->select('unit_id'))->orderBy('nama')->get(['id', 'nama']),
        ];
    }

    // Pilihan untuk form: jenis aktif & unit aktif (+ yang sedang dipakai baris ini walau sudah nonaktif)
    private function pilihanForm(?Formulir $formulir): array
    {
        // Jenis & unit
        return [
            // Master aktif (+ master baris ini)
            'daftarMaster' => MasterFormulir::query()->where(fn ($q) => $q->where('is_active', true)->when($formulir, fn ($w) => $w->orWhere('id', $formulir->master_formulir_id)))->orderBy('kode_urut')->get(['id', 'kode', 'nama', 'file']),
            // Unit aktif (+ unit baris ini)
            'daftarUnit' => Unit::query()->where(fn ($q) => $q->where('is_active', true)->when($formulir, fn ($w) => $w->orWhere('id', $formulir->unit_id)))->orderBy('nama')->get(['id', 'nama']),
        ];
    }

    // Simpan scan yang diunggah (kosong kalau tidak ada)
    private function simpanBerkas(FormulirRequest $request): array
    {
        // Tidak ada berkas
        if (! $request->hasFile('file')) {
            // Tidak mengubah apa pun
            return [];
        }
        // Berkas unggahan
        $file = $request->file('file');

        // Simpan di folder per bulan + nama asli (dipotong 200 huruf)
        return ['file' => $file->store('formulir/'.now()->format('Y-m'), 'public'), 'nama_file' => mb_substr($file->getClientOriginalName(), 0, 200)];
    }
}
