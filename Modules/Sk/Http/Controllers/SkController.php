<?php

// Lokasi controller modul SK
namespace Modules\Sk\Http\Controllers;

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
// Validasi form SK
use Modules\Sk\Http\Requests\SkRequest;
// Model SK
use Modules\Sk\Models\Sk;
// Tipe response buka / unduh PDF
use Symfony\Component\HttpFoundation\StreamedResponse;

// Modul SK / Surat Keputusan (kelompok Pekerjaan): penampung arsip file PDF SK.
// Kolom: No Urut, Kode SK (free text), Nama SK, Tanggal Terbit, Tanggal Exp, dan File PDF.
class SkController extends Controller
{
    // Daftar SK (cari kode/nama/no urut + filter status masa berlaku)
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $status = $request->query('status');

        $daftar = Sk::query()
            ->with('pembuat:id,name')
            ->status($status)
            ->when($cari !== '', function ($q) use ($cari) {
                $pola = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($pola, $cari) {
                    $sub->where('kode_sk', 'ilike', $pola)
                        ->orWhere('nama_sk', 'ilike', $pola);
                    if (ctype_digit($cari)) {
                        $sub->orWhere('no_urut', (int) $cari);
                    }
                });
            })
            ->orderBy('no_urut')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('sk::sk.index', [
            'daftar' => $daftar,
        ]);
    }

    // Form tambah SK (No Urut otomatis terisi urutan berikutnya)
    public function create(): View
    {
        return view('sk::sk.form', [
            'sk' => new Sk([
                'no_urut' => Sk::nomorUrutBerikutnya(),
                'tanggal_terbit' => today(),
            ]),
        ]);
    }

    // Simpan SK baru + unggah file PDF
    public function store(SkRequest $request): RedirectResponse
    {
        $valid = $request->validated();
        $berkas = $request->file('file_pdf');
        $path = $berkas->store('sk/'.now()->format('Y-m'), 'public');

        $sk = Sk::create([
            'no_urut' => $valid['no_urut'] ?? Sk::nomorUrutBerikutnya(),
            'kode_sk' => $valid['kode_sk'],
            'nama_sk' => $valid['nama_sk'],
            'tanggal_terbit' => $valid['tanggal_terbit'],
            'tanggal_exp' => $valid['tanggal_exp'] ?? null,
            'file_pdf' => $path,
            'nama_file' => mb_substr($berkas->getClientOriginalName(), 0, 200),
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('sk.index')
            ->with('sukses', "SK {$sk->kode_sk} berhasil disimpan.");
    }

    // Form ubah SK
    public function edit(Sk $sk): View
    {
        return view('sk::sk.form', [
            'sk' => $sk,
        ]);
    }

    // Simpan perubahan SK (jika file PDF baru diunggah, file lama dihapus dari disk)
    public function update(SkRequest $request, Sk $sk): RedirectResponse
    {
        $valid = $request->validated();
        $atribut = [
            'no_urut' => $valid['no_urut'] ?? $sk->no_urut,
            'kode_sk' => $valid['kode_sk'],
            'nama_sk' => $valid['nama_sk'],
            'tanggal_terbit' => $valid['tanggal_terbit'],
            'tanggal_exp' => $valid['tanggal_exp'] ?? null,
        ];

        if ($request->hasFile('file_pdf')) {
            $berkas = $request->file('file_pdf');
            $pathBaru = $berkas->store('sk/'.now()->format('Y-m'), 'public');
            if ($sk->file_pdf) {
                Storage::disk('public')->delete($sk->file_pdf);
            }
            $atribut['file_pdf'] = $pathBaru;
            $atribut['nama_file'] = mb_substr($berkas->getClientOriginalName(), 0, 200);
        }

        $sk->update($atribut);

        return redirect()
            ->route('sk.index')
            ->with('sukses', "SK {$sk->kode_sk} berhasil diperbarui.");
    }

    // Hapus SK (soft delete; berkas di penyimpanan tetap aman untuk arsip)
    public function destroy(Sk $sk): RedirectResponse
    {
        $kode = $sk->kode_sk;
        $sk->delete();

        return redirect()
            ->route('sk.index')
            ->with('sukses', "SK {$kode} dihapus.");
    }

    // Buka file PDF SK di tab baru (atau unduh jika ?unduh=1)
    public function pdf(Request $request, Sk $sk): StreamedResponse
    {
        abort_unless($sk->file_pdf && Storage::disk('public')->exists($sk->file_pdf), 404);

        $namaUnduh = 'sk-'.Str::slug($sk->kode_sk.'-'.$sk->nama_sk);
        $namaUnduh = Str::limit($namaUnduh !== 'sk-' ? $namaUnduh : 'sk-'.$sk->id, 100, '').'.pdf';

        if ($request->boolean('unduh')) {
            return Storage::disk('public')->download($sk->file_pdf, $namaUnduh, [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return Storage::disk('public')->response($sk->file_pdf, $namaUnduh, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
