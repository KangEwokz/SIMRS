<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Kontrak\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Validasi form kontrak
use Modules\Kontrak\Http\Requests\KontrakRequest;
// Model kontrak
use Modules\Kontrak\Models\Kontrak;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe file upload
use Illuminate\Http\UploadedFile;
// Facade storage (hapus dokumen lama)
use Illuminate\Support\Facades\Storage;
// Helper teks (nama file acak)
use Illuminate\Support\Str;
// Tipe response halaman view
use Illuminate\View\View;

// Controller service agreement (kontrak). Daftar & detail untuk semua; tambah/ubah/hapus khusus admin (route role:admin).
class KontrakController extends Controller
{
    // Halaman daftar kontrak: filter status (dihitung dari tanggal), cari; 25 per halaman
    public function index(Request $request): View
    {
        // Ambil kontrak sesuai filter
        $daftar = Kontrak::query()
            // Cari di nama, layanan, vendor, nomor
            ->when($request->filled('cari'), fn ($q) => $q->where(fn ($q) => $q->where('nama', 'ilike', '%'.$request->query('cari').'%')->orWhere('layanan', 'ilike', '%'.$request->query('cari').'%')->orWhere('vendor', 'ilike', '%'.$request->query('cari').'%')->orWhere('no_kontrak', 'ilike', '%'.$request->query('cari').'%')))
            // Saring status
            ->status($request->query('status'))
            // Yang paling cepat berakhir di atas
            ->orderBy('tgl_berakhir')
            // 25 per halaman
            ->paginate(25)->withQueryString();

        // Tampilkan view
        return view('kontrak::kontrak.index', [
            // Data kontrak
            'daftar' => $daftar,
            // Kontrak dalam masa pengingat (H-30 dst.), untuk peringatan di atas tabel
            'segeraHabis' => Kontrak::status('segera_habis')->orderBy('tgl_berakhir')->get(),
        ]);
    }

    // Halaman form tambah kontrak (admin)
    public function create(): View
    {
        // Kontrak baru dengan pengingat bawaan dari Setting Parameter kontrak_ingatkan_hari (bawaan 30 hari)
        return view('kontrak::kontrak.form', ['kontrak' => new Kontrak(['ingatkan_hari' => \App\Support\Parameter::angka('kontrak_ingatkan_hari')])]);
    }

    // Simpan kontrak baru (admin)
    public function store(KontrakRequest $request): RedirectResponse
    {
        // Data valid tanpa file
        $data = collect($request->validated())->except('file_dokumen')->all();
        // Simpan dokumen (kalau ada)
        if ($request->hasFile('file_dokumen')) {
            // Path dokumen
            $data['file_dokumen'] = $this->simpanDokumen($request->file('file_dokumen'));
        }

        // Buat kontrak
        $kontrak = Kontrak::create($data);

        // Ke detail
        return redirect()->route('kontrak.show', $kontrak)->with('sukses', 'Kontrak berhasil ditambahkan.');
    }

    // Halaman detail kontrak
    public function show(Kontrak $kontrak): View
    {
        // Tampilkan view detail
        return view('kontrak::kontrak.show', ['kontrak' => $kontrak]);
    }

    // Halaman form ubah kontrak (admin)
    public function edit(Kontrak $kontrak): View
    {
        // Form diisi data kontrak
        return view('kontrak::kontrak.form', ['kontrak' => $kontrak]);
    }

    // Simpan perubahan kontrak (admin); dokumen lama diganti kalau ada dokumen baru
    public function update(KontrakRequest $request, Kontrak $kontrak): RedirectResponse
    {
        // Data valid tanpa file
        $data = collect($request->validated())->except('file_dokumen')->all();
        // Dokumen baru
        if ($request->hasFile('file_dokumen')) {
            // Hapus dokumen lama
            if ($kontrak->file_dokumen) {
                // Hapus file
                Storage::disk('public')->delete($kontrak->file_dokumen);
            }
            // Simpan dokumen baru
            $data['file_dokumen'] = $this->simpanDokumen($request->file('file_dokumen'));
        }

        // Simpan perubahan
        $kontrak->update($data);

        // Kembali ke detail
        return redirect()->route('kontrak.show', $kontrak)->with('sukses', 'Kontrak berhasil diperbarui.');
    }

    // Hapus kontrak (admin, soft delete; dokumen tetap disimpan)
    public function destroy(Kontrak $kontrak): RedirectResponse
    {
        // Soft delete
        $kontrak->delete();

        // Kembali ke daftar
        return redirect()->route('kontrak.index')->with('sukses', 'Kontrak dihapus.');
    }

    // Simpan dokumen apa adanya (tidak dikompres) di kontrak/YYYY-MM/<acak>.<ekstensi>
    private function simpanDokumen(UploadedFile $file): string
    {
        // Simpan di disk public dengan nama acak
        return $file->storeAs('kontrak/'.now()->format('Y-m'), Str::uuid().'.'.$file->getClientOriginalExtension(), 'public');
    }
}
