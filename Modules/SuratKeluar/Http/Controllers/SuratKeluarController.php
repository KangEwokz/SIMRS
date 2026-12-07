<?php

// Lokasi controller modul Surat Keluar
namespace Modules\SuratKeluar\Http\Controllers;

// Class dasar controller
use App\Http\Controllers\Controller;
// Master jenis surat
use App\Models\JenisSurat;
// Penyaring HTML editor
use App\Support\HtmlAman;
// Pembaca Setting Parameter
use App\Support\Parameter;
// Pembuat PDF
use Barryvdh\DomPDF\Facade\Pdf;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response umum
use Illuminate\Http\Response;
// Penyimpanan file
use Illuminate\Support\Facades\Storage;
// Pesan galat validasi buatan sendiri
use Illuminate\Validation\ValidationException;
// Tipe response halaman view
use Illuminate\View\View;
// Validasi unggah scan
use Modules\SuratKeluar\Http\Requests\ScanSuratRequest;
// Validasi form surat
use Modules\SuratKeluar\Http\Requests\SuratKeluarRequest;
// Pembuat file Word
use Modules\SuratKeluar\Exports\SuratKeluarWord;
// Model surat keluar
use Modules\SuratKeluar\Models\SuratKeluar;
// Model lampiran
use Modules\SuratKeluar\Models\SuratKeluarLampiran;
// Response unduhan file
use Symfony\Component\HttpFoundation\StreamedResponse;
// Response unduhan file biasa
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Modul Surat Keluar (R10 6 Des 2026): daftar, tambah (nomor otomatis), detail, ubah, hapus, cetak PDF & Word, scan TTD, lampiran
class SuratKeluarController extends Controller
{
    // Daftar surat: filter tahun (bawaan tahun ini), jenis, cari nomor / perihal / tujuan, 25 per halaman
    public function index(Request $request): View
    {
        // Tahun terpilih (bawaan tahun ini, "semua" = tanpa saringan)
        $tahun = $request->integer('tahun') ?: (int) now()->year;
        // Kata kunci
        $cari = trim((string) $request->query('cari'));

        // Ambil data sesuai filter
        $daftar = SuratKeluar::query()
            // Nama jenis + tindak lanjut SPA + jumlah lampiran (hindari N+1)
            ->with(['jenis:id,nama,kode,pakai_tindak_lanjut', 'tindakLanjut'])->withCount('berkas')
            // Tahun nomor
            ->when($request->query('tahun') !== 'semua', fn ($q) => $q->where('tahun', $tahun))
            // Jenis
            ->when($request->integer('jenis'), fn ($q, $jenis) => $q->where('jenis_surat_id', $jenis))
            // Cari di nomor, perihal, tujuan
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nomor', 'ilike', "%{$cari}%")->orWhere('perihal', 'ilike', "%{$cari}%")->orWhere('tujuan', 'ilike', "%{$cari}%")))
            // Terbaru di atas
            ->orderByDesc('tanggal')->orderByDesc('id')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Pilihan tahun: tahun yang ada + tahun ini
        $daftarTahun = SuratKeluar::query()->toBase()->whereNull('deleted_at')->distinct()->pluck('tahun')->push((int) now()->year)->unique()->sortDesc()->values();

        // Tampilkan daftar
        return view('surat-keluar::surat.index', [
            'daftar' => $daftar,
            'tahun' => $tahun,
            'daftarTahun' => $daftarTahun,
            // Semua jenis (termasuk nonaktif) untuk filter
            'daftarJenis' => JenisSurat::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
        ]);
    }

    // Form tambah
    public function create(): View
    {
        // Surat kosong: sifat Biasa, Mengetahui bawaan Direktur
        return $this->form(new SuratKeluar(['sifat' => 'biasa', 'mengetahui_kode' => 'direktur_rsbh2pwk']));
    }

    // Simpan surat baru + ambil nomor berikutnya
    public function store(SuratKeluarRequest $request): RedirectResponse
    {
        // Data surat yang sudah dirapikan
        $data = $this->dataSurat($request);
        // Jenis terpilih
        $jenis = JenisSurat::findOrFail($request->integer('jenis_surat_id'));
        // Simpan dengan nomor urut berikutnya (tanggal surat = hari ini)
        $surat = SuratKeluar::buatBernomor($data + ['created_by' => $request->user()->id], $jenis, now());
        // Berita Acara: simpan daftar penanda tangan
        $this->simpanTtd($request, $surat);
        // Simpan berkas lampiran (kalau ada)
        $this->simpanBerkas($request, $surat);

        // Ke halaman detail
        return redirect()->route('surat-keluar.show', $surat)->with('sukses', "Surat {$surat->nomor} berhasil disimpan.");
    }

    // Halaman detail: data surat, pratinjau PDF, cetak, scan TTD, lampiran
    public function show(SuratKeluar $suratKeluar): View
    {
        // Relasi yang ditampilkan
        $suratKeluar->load(['jenis', 'berkas', 'ttd', 'pembuat:id,name', 'pengunggahScan:id,name', 'tindakLanjut.log.pencatat:id,name', 'tindakLanjut.followUp.pencatat:id,name']);

        // Tampilkan detail
        return view('surat-keluar::surat.show', ['surat' => $suratKeluar]);
    }

    // Form ubah
    public function edit(SuratKeluar $suratKeluar): View
    {
        // Form diisi data lama
        return $this->form($suratKeluar->load('jenis', 'berkas', 'ttd'));
    }

    // Simpan perubahan (jenis, tanggal, dan nomor tetap)
    public function update(SuratKeluarRequest $request, SuratKeluar $suratKeluar): RedirectResponse
    {
        // Perbarui isi + penanda tangan terbaru
        $suratKeluar->update($this->dataSurat($request));
        // Berita Acara: ganti daftar penanda tangan
        $this->simpanTtd($request, $suratKeluar);
        // Tambah berkas lampiran (kalau ada)
        $this->simpanBerkas($request, $suratKeluar);

        // Ke halaman detail
        return redirect()->route('surat-keluar.show', $suratKeluar)->with('sukses', "Surat {$suratKeluar->nomor} berhasil diperbarui.");
    }

    // Hapus (soft delete; nomornya tidak dipakai ulang)
    public function destroy(SuratKeluar $suratKeluar): RedirectResponse
    {
        // Soft delete
        $suratKeluar->delete();

        // Kembali ke daftar
        return redirect()->route('surat-keluar.index')->with('sukses', "Surat {$suratKeluar->nomor} dihapus.");
    }

    // Cetak PDF (tampil di browser; ?unduh=1 langsung diunduh)
    public function pdf(Request $request, SuratKeluar $suratKeluar): Response
    {
        // Susun PDF A4 tegak
        $pdf = Pdf::loadView('surat-keluar::pdf.surat', ['surat' => $suratKeluar->load('jenis', 'ttd')])->setPaper('a4', 'portrait');
        // Nama file dari nomor surat
        $namaFile = 'surat-'.str_replace('/', '-', $suratKeluar->nomor).'.pdf';

        // Unduh atau tampil
        return $request->boolean('unduh') ? $pdf->download($namaFile) : $pdf->stream($namaFile);
    }

    // Unduh Word (.docx) yang masih bisa diedit di Microsoft Word
    public function word(SuratKeluar $suratKeluar): BinaryFileResponse
    {
        // Buat file sementara
        $path = (new SuratKeluarWord($suratKeluar->load('jenis', 'ttd')))->simpanSementara();

        // Unduh lalu hapus file sementara
        return response()->download($path, 'surat-'.str_replace('/', '-', $suratKeluar->nomor).'.docx')->deleteFileAfterSend();
    }

    // Unggah / ganti scan surat yang sudah ditandatangani basah
    public function unggahScan(ScanSuratRequest $request, SuratKeluar $suratKeluar): RedirectResponse
    {
        // Simpan file baru
        $path = $request->file('file_scan')->store('surat-keluar/scan/'.now()->format('Y-m'), 'public');
        // File lama dihapus
        if ($suratKeluar->file_scan) {
            // Hapus dari disk
            Storage::disk('public')->delete($suratKeluar->file_scan);
        }
        // Catat
        $suratKeluar->update(['file_scan' => $path, 'scan_oleh' => $request->user()->id, 'scan_at' => now()]);

        // Kembali ke detail
        return back()->with('sukses', 'Scan surat bertanda tangan berhasil diunggah.');
    }

    // Unduh satu berkas lampiran
    public function unduhBerkas(SuratKeluar $suratKeluar, SuratKeluarLampiran $berkas): StreamedResponse
    {
        // Berkas harus milik surat ini
        abort_unless($berkas->surat_keluar_id === $suratKeluar->id, 404);

        // Unduh dengan nama asli
        return Storage::disk('public')->download($berkas->path, $berkas->nama_asli);
    }

    // Hapus satu berkas lampiran
    public function hapusBerkas(SuratKeluar $suratKeluar, SuratKeluarLampiran $berkas): RedirectResponse
    {
        // Berkas harus milik surat ini
        abort_unless($berkas->surat_keluar_id === $suratKeluar->id, 404);
        // Hapus file & baris
        Storage::disk('public')->delete($berkas->path);
        // Hapus baris
        $berkas->delete();

        // Kembali
        return back()->with('sukses', "Lampiran {$berkas->nama_asli} dihapus.");
    }

    // Tampilkan form tambah / ubah
    private function form(SuratKeluar $surat): View
    {
        // Jenis aktif (saat ubah, jenis surat itu tetap ikut walau sudah nonaktif)
        $daftarJenis = JenisSurat::query()->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $surat->jenis_surat_id))->orderBy('nama')->get(['id', 'nama', 'kode', 'format', 'template']);

        // Tampilkan form
        return view('surat-keluar::surat.form', [
            'surat' => $surat,
            'daftarJenis' => $daftarJenis,
            // Pejabat "Mengetahui" dari Setting Parameter
            'pejabat' => Parameter::pejabat(),
        ]);
    }

    // Data surat dari form: HTML isi disaring, penanda tangan diambil dari Setting Parameter
    private function dataSurat(SuratKeluarRequest $request): array
    {
        // Isi editor disaring (anti script)
        $isi = HtmlAman::bersihkan($request->input('isi'));
        // Editor hanya berisi tag kosong → dianggap kosong
        if (trim(html_entity_decode(strip_tags($isi), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\xC2\xA0") === '' && ! str_contains($isi, '<img')) {
            // Tolak
            throw ValidationException::withMessages(['isi' => 'Isi surat wajib diisi.']);
        }

        // Berita Acara: tanpa sifat / tujuan / lamp / Mengetahui, ada hari-tanggal-tempat; TTD di tabel surat_keluar_ttd
        if ($request->beritaAcara()) {
            // Kolom BA
            return [
                // Sifat tidak dipakai (nilai bawaan)
                'sifat' => 'biasa',
                // Judul BA
                'perihal' => trim($request->validated('perihal')),
                // Tidak dipakai BA
                'lampiran' => null, 'tujuan' => null,
                // Isi yang sudah disaring
                'isi' => $isi,
                // "Pada hari … Tanggal … Bulan … Tahun … Di …" (teks bebas, spasi tepi dirapikan)
                'ba_hari' => trim($request->validated('ba_hari')), 'ba_tanggal' => trim($request->validated('ba_tanggal')),
                'ba_bulan' => trim($request->validated('ba_bulan')), 'ba_tahun' => trim($request->validated('ba_tahun')),
                'ba_tempat' => trim($request->validated('ba_tempat')),
                // Mengetahui tidak dipakai; pembuat tetap Kepala Unit IT (untuk arsip)
                'mengetahui_kode' => null, 'mengetahui_nama' => null, 'mengetahui_jabatan' => null,
                'pembuat_nama' => Parameter::ambil('kanit_it'), 'pembuat_jabatan' => Parameter::ambil('jabatan_kanit_it', 'Kepala Unit IT'),
            ];
        }

        // Kolom surat
        return [
            // Sifat
            'sifat' => $request->validated('sifat'),
            // Perihal
            'perihal' => trim($request->validated('perihal')),
            // Lamp (kosong = null, dicetak "-")
            'lampiran' => trim((string) $request->validated('lampiran')) ?: null,
            // Tujuan (baris dirapikan)
            'tujuan' => trim(preg_replace("/\r\n?/", "\n", $request->validated('tujuan'))),
            // Isi yang sudah disaring
            'isi' => $isi,
        ] + SuratKeluar::penandaTangan($request->validated('mengetahui_kode'));
    }

    // Berita Acara: ganti daftar penanda tangan dengan isian form. Nama & jabatan dari Setting Parameter diambil di server
    // (snapshot, arsip tidak berubah kalau pejabat berganti); baris manual memakai ketikan user
    private function simpanTtd(SuratKeluarRequest $request, SuratKeluar $surat): void
    {
        // Bukan BA: tidak ada daftar penanda tangan
        if (! $request->beritaAcara()) {
            // Selesai
            return;
        }
        // Daftar pejabat Setting Parameter
        $pejabat = Parameter::pejabat();
        // Baris lama dihapus
        $surat->ttd()->delete();
        // Baris baru sesuai urutan form
        foreach (array_values($request->validated('ttd')) as $i => $baris) {
            // Kode parameter (kosong = manual)
            $kode = filled($baris['kode'] ?? null) ? mb_strtolower($baris['kode']) : null;
            // Simpan
            $surat->ttd()->create([
                // Urutan tampil
                'urutan' => $i + 1,
                // Peran
                'peran' => trim($baris['peran']),
                // Sumber
                'kode_parameter' => $kode,
                // Nama & jabatan: dari parameter atau ketikan
                'nama' => $kode ? ($pejabat[$kode]['nama'] ?? null) : (trim((string) ($baris['nama'] ?? '')) ?: null),
                'jabatan' => $kode ? ($pejabat[$kode]['jabatan'] ?? null) : (trim((string) ($baris['jabatan'] ?? '')) ?: null),
            ]);
        }
    }

    // Simpan berkas lampiran yang diunggah
    private function simpanBerkas(SuratKeluarRequest $request, SuratKeluar $surat): void
    {
        // Setiap berkas
        foreach ($request->file('berkas', []) as $file) {
            // Simpan ke disk public per bulan
            $path = $file->store('surat-keluar/lampiran/'.now()->format('Y-m'), 'public');
            // Catat
            $surat->berkas()->create(['path' => $path, 'nama_asli' => mb_substr($file->getClientOriginalName(), 0, 200), 'ukuran' => (int) $file->getSize()]);
        }
    }
}
