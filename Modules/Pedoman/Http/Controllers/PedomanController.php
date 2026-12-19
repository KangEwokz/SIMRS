<?php

// Lokasi controller modul Pedoman
namespace Modules\Pedoman\Http\Controllers;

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
// Validasi form Pedoman
use Modules\Pedoman\Http\Requests\PedomanRequest;
// Model Pedoman
use Modules\Pedoman\Models\Pedoman;
// Tipe response buka / unduh PDF
use Symfony\Component\HttpFoundation\StreamedResponse;

// Modul Pedoman (kelompok Pekerjaan): penampung arsip file PDF Pedoman.
// Kolom: No Urut, Kode Pedoman (free text), Nama Pedoman, Tanggal Terbit, Tanggal Exp, dan File PDF.
class PedomanController extends Controller
{
    // Daftar Pedoman (cari kode/nama/no urut + filter status masa berlaku)
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $status = $request->query('status');

        $daftar = Pedoman::query()
            ->with('pembuat:id,name')
            ->status($status)
            ->when($cari !== '', function ($q) use ($cari) {
                $pola = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($pola, $cari) {
                    $sub->where('kode_pedoman', 'ilike', $pola)
                        ->orWhere('nama_pedoman', 'ilike', $pola);
                    if (ctype_digit($cari)) {
                        $sub->orWhere('no_urut', (int) $cari);
                    }
                });
            })
            ->orderBy('no_urut')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('pedoman::pedoman.index', [
            'daftar' => $daftar,
        ]);
    }

    // Form tambah Pedoman (No Urut otomatis terisi urutan berikutnya)
    public function create(): View
    {
        return view('pedoman::pedoman.form', [
            'pedoman' => new Pedoman([
                'no_urut' => Pedoman::nomorUrutBerikutnya(),
                'tanggal_terbit' => today(),
            ]),
        ]);
    }

    // Simpan Pedoman baru + unggah file PDF
    public function store(PedomanRequest $request): RedirectResponse
    {
        $valid = $request->validated();
        $berkas = $request->file('file_pdf');
        $path = $berkas->store('pedoman/'.now()->format('Y-m'), 'public');

        $pedoman = Pedoman::create([
            'no_urut' => $valid['no_urut'] ?? Pedoman::nomorUrutBerikutnya(),
            'kode_pedoman' => $valid['kode_pedoman'],
            'nama_pedoman' => $valid['nama_pedoman'],
            'tanggal_terbit' => $valid['tanggal_terbit'],
            'tanggal_exp' => $valid['tanggal_exp'] ?? null,
            'file_pdf' => $path,
            'nama_file' => mb_substr($berkas->getClientOriginalName(), 0, 200),
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('pedoman.index')
            ->with('sukses', "Pedoman {$pedoman->kode_pedoman} berhasil disimpan.");
    }

    // Form ubah Pedoman
    public function edit(Pedoman $pedoman): View
    {
        return view('pedoman::pedoman.form', [
            'pedoman' => $pedoman,
        ]);
    }

    // Simpan perubahan Pedoman (jika file PDF baru diunggah, file lama dihapus dari disk)
    public function update(PedomanRequest $request, Pedoman $pedoman): RedirectResponse
    {
        $valid = $request->validated();
        $atribut = [
            'no_urut' => $valid['no_urut'] ?? $pedoman->no_urut,
            'kode_pedoman' => $valid['kode_pedoman'],
            'nama_pedoman' => $valid['nama_pedoman'],
            'tanggal_terbit' => $valid['tanggal_terbit'],
            'tanggal_exp' => $valid['tanggal_exp'] ?? null,
        ];

        if ($request->hasFile('file_pdf')) {
            $berkas = $request->file('file_pdf');
            $pathBaru = $berkas->store('pedoman/'.now()->format('Y-m'), 'public');
            if ($pedoman->file_pdf) {
                Storage::disk('public')->delete($pedoman->file_pdf);
            }
            $atribut['file_pdf'] = $pathBaru;
            $atribut['nama_file'] = mb_substr($berkas->getClientOriginalName(), 0, 200);
        }

        $pedoman->update($atribut);

        return redirect()
            ->route('pedoman.index')
            ->with('sukses', "Pedoman {$pedoman->kode_pedoman} berhasil diperbarui.");
    }

    // Hapus Pedoman (soft delete; berkas di penyimpanan tetap aman untuk arsip)
    public function destroy(Pedoman $pedoman): RedirectResponse
    {
        $kode = $pedoman->kode_pedoman;
        $pedoman->delete();

        return redirect()
            ->route('pedoman.index')
            ->with('sukses', "Pedoman {$kode} dihapus.");
    }

    // Buka file PDF Pedoman di tab baru (atau unduh jika ?unduh=1)
    public function pdf(Request $request, Pedoman $pedoman): StreamedResponse
    {
        abort_unless($pedoman->file_pdf && Storage::disk('public')->exists($pedoman->file_pdf), 404);

        $namaUnduh = 'pedoman-'.Str::slug($pedoman->kode_pedoman.'-'.$pedoman->nama_pedoman);
        $namaUnduh = Str::limit($namaUnduh !== 'pedoman-' ? $namaUnduh : 'pedoman-'.$pedoman->id, 100, '').'.pdf';

        if ($request->boolean('unduh')) {
            return Storage::disk('public')->download($pedoman->file_pdf, $namaUnduh, [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return Storage::disk('public')->response($pedoman->file_pdf, $namaUnduh, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
