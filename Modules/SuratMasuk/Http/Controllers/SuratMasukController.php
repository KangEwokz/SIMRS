<?php

// Lokasi controller modul Surat Masuk
namespace Modules\SuratMasuk\Http\Controllers;

// Controller dasar
use App\Http\Controllers\Controller;
// Tipe response redirect
use Illuminate\Http\RedirectResponse;
// Request HTTP
use Illuminate\Http\Request;
// Penyimpanan berkas (disk public)
use Illuminate\Support\Facades\Storage;
// Helper slug nama file
use Illuminate\Support\Str;
// Tipe response halaman view
use Illuminate\View\View;
// Validasi form Surat Masuk
use Modules\SuratMasuk\Http\Requests\SuratMasukRequest;
// Model Surat Masuk
use Modules\SuratMasuk\Models\SuratMasuk;
// Tipe response buka / unduh PDF
use Symfony\Component\HttpFoundation\StreamedResponse;

// Modul Surat Masuk (kelompok Pekerjaan): penampung arsip file PDF surat / dokumen masuk.
// Kolom: No Urut, Tanggal & Waktu Surat Masuk, Kode Surat/Dokumen, Nama Surat/Dokumen, Nama Penanggung Jawab, Nama Penerima, File PDF.
class SuratMasukController extends Controller
{
    // Daftar Surat Masuk (cari kode/nama/penanggung jawab/penerima/no urut + filter tahun)
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $tahun = $request->query('tahun');

        $daftar = SuratMasuk::query()
            ->with('pembuat:id,name')
            ->when($tahun !== null && $tahun !== '', fn ($q) => $q->whereYear('waktu_masuk', (int) $tahun))
            ->when($cari !== '', function ($q) use ($cari) {
                $pola = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($pola, $cari) {
                    $sub->where('kode_surat', 'ilike', $pola)
                        ->orWhere('nama_surat', 'ilike', $pola)
                        ->orWhere('nama_penanggung_jawab', 'ilike', $pola)
                        ->orWhere('nama_penerima', 'ilike', $pola);
                    if (ctype_digit($cari)) {
                        $sub->orWhere('no_urut', (int) $cari);
                    }
                });
            })
            ->orderByDesc('waktu_masuk')
            ->orderByDesc('no_urut')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $daftarTahun = SuratMasuk::query()
            ->toBase()
            ->whereNull('deleted_at')
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM waktu_masuk)::int AS tahun')
            ->pluck('tahun')
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('surat-masuk::surat-masuk.index', [
            'daftar' => $daftar,
            'daftarTahun' => $daftarTahun,
        ]);
    }

    // Form tambah Surat Masuk (No Urut otomatis terisi urutan berikutnya & waktu masuk = sekarang)
    public function create(): View
    {
        return view('surat-masuk::surat-masuk.form', [
            'suratMasuk' => new SuratMasuk([
                'no_urut' => SuratMasuk::nomorUrutBerikutnya(),
                'waktu_masuk' => now(),
            ]),
        ]);
    }

    // Simpan Surat Masuk baru + unggah file PDF
    public function store(SuratMasukRequest $request): RedirectResponse
    {
        $valid = $request->validated();
        $berkas = $request->file('file_pdf');
        $path = $berkas->store('surat-masuk/'.now()->format('Y-m'), 'public');

        $suratMasuk = SuratMasuk::create([
            'no_urut' => $valid['no_urut'] ?? SuratMasuk::nomorUrutBerikutnya(),
            'waktu_masuk' => $valid['waktu_masuk'],
            'kode_surat' => $valid['kode_surat'],
            'nama_surat' => $valid['nama_surat'],
            'nama_penanggung_jawab' => $valid['nama_penanggung_jawab'],
            'nama_penerima' => $valid['nama_penerima'],
            'file_pdf' => $path,
            'nama_file' => mb_substr($berkas->getClientOriginalName(), 0, 200),
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('surat-masuk.index')
            ->with('sukses', "Surat Masuk {$suratMasuk->kode_surat} berhasil disimpan.");
    }

    // Form ubah Surat Masuk
    public function edit(SuratMasuk $suratMasuk): View
    {
        return view('surat-masuk::surat-masuk.form', [
            'suratMasuk' => $suratMasuk,
        ]);
    }

    // Simpan perubahan Surat Masuk (jika file PDF baru diunggah, file lama dihapus dari disk)
    public function update(SuratMasukRequest $request, SuratMasuk $suratMasuk): RedirectResponse
    {
        $valid = $request->validated();
        $atribut = [
            'no_urut' => $valid['no_urut'] ?? $suratMasuk->no_urut,
            'waktu_masuk' => $valid['waktu_masuk'],
            'kode_surat' => $valid['kode_surat'],
            'nama_surat' => $valid['nama_surat'],
            'nama_penanggung_jawab' => $valid['nama_penanggung_jawab'],
            'nama_penerima' => $valid['nama_penerima'],
        ];

        if ($request->hasFile('file_pdf')) {
            $berkas = $request->file('file_pdf');
            $pathBaru = $berkas->store('surat-masuk/'.now()->format('Y-m'), 'public');
            if ($suratMasuk->file_pdf) {
                Storage::disk('public')->delete($suratMasuk->file_pdf);
            }
            $atribut['file_pdf'] = $pathBaru;
            $atribut['nama_file'] = mb_substr($berkas->getClientOriginalName(), 0, 200);
        }

        $suratMasuk->update($atribut);

        return redirect()
            ->route('surat-masuk.index')
            ->with('sukses', "Surat Masuk {$suratMasuk->kode_surat} berhasil diperbarui.");
    }

    // Hapus Surat Masuk (soft delete; berkas di penyimpanan tetap aman untuk arsip)
    public function destroy(SuratMasuk $suratMasuk): RedirectResponse
    {
        $kode = $suratMasuk->kode_surat;
        $suratMasuk->delete();

        return redirect()
            ->route('surat-masuk.index')
            ->with('sukses', "Surat Masuk {$kode} dihapus.");
    }

    // Buka file PDF Surat Masuk di tab baru (atau unduh jika ?unduh=1)
    public function pdf(Request $request, SuratMasuk $suratMasuk): StreamedResponse
    {
        abort_unless($suratMasuk->file_pdf && Storage::disk('public')->exists($suratMasuk->file_pdf), 404);

        $namaUnduh = 'surat-masuk-'.Str::slug($suratMasuk->kode_surat.'-'.$suratMasuk->nama_surat);
        $namaUnduh = Str::limit($namaUnduh !== 'surat-masuk-' ? $namaUnduh : 'surat-masuk-'.$suratMasuk->id, 100, '').'.pdf';

        if ($request->boolean('unduh')) {
            return Storage::disk('public')->download($suratMasuk->file_pdf, $namaUnduh, [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return Storage::disk('public')->response($suratMasuk->file_pdf, $namaUnduh, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
