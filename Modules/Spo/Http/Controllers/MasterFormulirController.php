<?php

// Lokasi controller modul SPO & Formulir
namespace Modules\Spo\Http\Controllers;

// Controller dasar
use App\Http\Controllers\Controller;
// Tipe response redirect
use Illuminate\Http\RedirectResponse;
// Request HTTP
use Illuminate\Http\Request;
// Penyimpanan berkas
use Illuminate\Support\Facades\Storage;
// Tipe response halaman
use Illuminate\View\View;
// Validasi isian
use Modules\Spo\Http\Requests\MasterFormulirRequest;
// Model master formulir
use Modules\Spo\Models\MasterFormulir;
// Tipe response unduh berkas
use Symfony\Component\HttpFoundation\StreamedResponse;

// Master Formulir (langkah 13.11): daftar formulir KOSONG milik IT untuk diunduh saat user membutuhkan.
// Lihat & unduh = master_formulir:lihat (Staf IT); tambah / ubah / nonaktifkan = Administrator.
class MasterFormulirController extends Controller
{
    // Daftar master formulir: cari kode / nama / keterangan, filter status, urut kode
    public function index(Request $request): View
    {
        // Kata cari
        $cari = trim((string) $request->query('cari'));
        // Filter status: '' = semua, 'aktif', 'nonaktif'
        $status = (string) $request->query('status', '');

        // Query + jumlah arsip & SPO (dihitung di database)
        $daftar = MasterFormulir::query()
            // Jumlah arsip (yang belum dihapus) & jumlah SPO yang merujuk
            ->withCount(['arsip', 'spo'])
            // Cari kode / nama / keterangan
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('kode', 'ilike', "%{$cari}%")->orWhere('nama', 'ilike', "%{$cari}%")->orWhere('keterangan', 'ilike', "%{$cari}%")))
            // Status aktif
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            // Status nonaktif
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            // Urut FORM-1, FORM-2, …
            ->orderBy('kode_urut')
            // 25 per halaman
            ->paginate(25)->withQueryString();

        // Tampilkan
        return view('spo::master-formulir.index', ['daftar' => $daftar]);
    }

    // Form tambah: kode disarankan = terbesar + 1
    public function create(): View
    {
        // Model kosong
        $master = new MasterFormulir();
        // Kode saran
        $master->aturKode(MasterFormulir::angkaBerikut());

        // Tampilkan form
        return view('spo::master-formulir.form', ['master' => $master]);
    }

    // Simpan master baru
    public function store(MasterFormulirRequest $request): RedirectResponse
    {
        // Model baru dari isian
        $master = new MasterFormulir($request->safe()->only(['nama', 'keterangan']) + $this->simpanBerkas($request) + ['is_active' => true, 'created_by' => $request->user()->id]);
        // Kode FORM-<n>
        $master->aturKode((int) $request->validated('kode_urut'));
        // Simpan
        $master->save();

        // Kembali ke daftar
        return redirect()->route('master-formulir.index')->with('sukses', "Formulir {$master->kode} berhasil disimpan.");
    }

    // Form ubah
    public function edit(MasterFormulir $masterFormulir): View
    {
        // Tampilkan form + jumlah arsip (kode terkunci kalau sudah ada arsip)
        return view('spo::master-formulir.form', ['master' => $masterFormulir->loadCount(['arsip' => fn ($q) => $q->withTrashed()])]);
    }

    // Simpan perubahan
    public function update(MasterFormulirRequest $request, MasterFormulir $masterFormulir): RedirectResponse
    {
        // Berkas baru (kalau diunggah)
        $berkas = $this->simpanBerkas($request);
        // Ada berkas baru & berkas lama → hapus yang lama
        if ($berkas && $masterFormulir->file) {
            // Hapus berkas lama
            Storage::disk('public')->delete($masterFormulir->file);
        }
        // Isi nama, keterangan, berkas
        $masterFormulir->fill($request->safe()->only(['nama', 'keterangan']) + $berkas);
        // Kode (pengubahan sudah dicegah Form Request kalau ada arsip)
        $masterFormulir->aturKode((int) $request->validated('kode_urut'));
        // Simpan
        $masterFormulir->save();

        // Kembali ke daftar
        return redirect()->route('master-formulir.index')->with('sukses', "Formulir {$masterFormulir->kode} berhasil diperbarui.");
    }

    // Aktifkan / nonaktifkan (nonaktif = tidak tampil untuk dipilih saat mengarsipkan; arsip lama tetap ada)
    public function status(MasterFormulir $masterFormulir): RedirectResponse
    {
        // Balik status
        $masterFormulir->update(['is_active' => ! $masterFormulir->is_active]);

        // Kembali dengan pesan
        return back()->with('sukses', "Formulir {$masterFormulir->kode} ".($masterFormulir->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    // Unduh formulir kosong (nama berkas: "FORM-1 NAMA FORMULIR.docx")
    public function unduh(MasterFormulir $masterFormulir): StreamedResponse
    {
        // Berkas wajib ada
        abort_unless($masterFormulir->file && Storage::disk('public')->exists($masterFormulir->file), 404);

        // Unduh sebagai lampiran
        return Storage::disk('public')->download($masterFormulir->file, $masterFormulir->namaUnduhan());
    }

    // Simpan berkas template yang diunggah (kosong kalau tidak ada)
    private function simpanBerkas(MasterFormulirRequest $request): array
    {
        // Tidak ada berkas
        if (! $request->hasFile('file')) {
            // Tidak mengubah apa pun
            return [];
        }
        // Berkas unggahan
        $file = $request->file('file');

        // Simpan di folder per bulan + nama asli (dipotong 200 huruf)
        return ['file' => $file->store('master-formulir/'.now()->format('Y-m'), 'public'), 'nama_file' => mb_substr($file->getClientOriginalName(), 0, 200)];
    }
}
