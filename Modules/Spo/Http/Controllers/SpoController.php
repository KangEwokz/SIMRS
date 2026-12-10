<?php

// Lokasi controller modul SPO
namespace Modules\Spo\Http\Controllers;

// Class dasar controller
use App\Http\Controllers\Controller;
// Master kelompok SPO
use App\Models\KelompokSpo;
// Penyaring HTML editor
use App\Support\HtmlAman;
// Pembaca Setting Parameter
use App\Support\Parameter;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response umum
use Illuminate\Http\Response;
// Query builder & transaksi
use Illuminate\Support\Facades\DB;
// Penyimpanan file
use Illuminate\Support\Facades\Storage;
// Pesan galat validasi buatan sendiri
use Illuminate\Validation\ValidationException;
// Tipe response halaman view
use Illuminate\View\View;
// Ekspor Excel
use Maatwebsite\Excel\Facades\Excel;
// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Ekspor Word
use Modules\Spo\Exports\SpoWord;
// Validasi buat revisi
use Modules\Spo\Http\Requests\RevisiSpoRequest;
// Validasi unggah scan
use Modules\Spo\Http\Requests\ScanSpoRequest;
// Validasi form SPO
use Modules\Spo\Http\Requests\SpoRequest;
// Model master formulir (Form Terkait, langkah 13.11)
use Modules\Spo\Models\MasterFormulir;
// Model SPO
use Modules\Spo\Models\Spo;
// Model riwayat revisi
use Modules\Spo\Models\SpoRevisi;
// Pembuat PDF SPO
use Modules\Spo\Services\CetakSpo;
// Response unduhan file
use Symfony\Component\HttpFoundation\BinaryFileResponse;
// Response file dari disk
use Symfony\Component\HttpFoundation\StreamedResponse;

// Modul SPO (langkah 12.1): register (cari, filter tahun & kelompok), tambah (buat di sistem / unggah SPO lama), detail,
// ubah, hapus, cetak PDF & Word, scan TTD, revisi (nomor tetap, No. Revisi naik, versi lama disimpan), Excel register
class SpoController extends Controller
{
    // Register SPO: filter tahun (bawaan semua), kelompok, cari nomor / judul; dikelompokkan per kelompok SPO, 25 per halaman
    public function index(Request $request): View
    {
        // Data sesuai filter
        $daftar = $this->query($request)
            // Kelompok + form terkait (hindari N+1)
            ->with(['kelompok:id,nama', 'formulir:master_formulir.id,kode,kode_urut,nama'])
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan register
        return view('spo::spo.index', [
            'daftar' => $daftar,
            // Pilihan tahun: tahun yang ada + tahun ini
            'daftarTahun' => Spo::query()->toBase()->whereNull('deleted_at')->distinct()->pluck('tahun')->push((int) now()->year)->unique()->sortDesc()->values(),
            // Semua kelompok untuk filter
            'daftarKelompok' => KelompokSpo::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Ekspor Excel register sesuai filter yang sedang dipakai
    public function excel(Request $request): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        // Semua baris sesuai filter (tanpa halaman)
        $baris = $this->query($request)->with(['kelompok:id,nama', 'formulir:master_formulir.id,kode,kode_urut,nama'])->get()
            // Kolom register
            ->values()->map(fn (Spo $s, $i) => [
                $i + 1, $s->kelompok?->nama, $s->judul, $s->nomor, $s->tanggal_terbit?->format('d/m/Y'), $s->labelRevisi(),
                $s->formulir->map->labelLengkap()->implode('; '), $s->jumlah_halaman, $s->labelSumber(), $s->file_scan ? 'Sudah' : 'Belum',
            ])->all();

        // Unduh
        return Excel::download(new TabelSheet('Register SPO', ['No', 'Kelompok', 'Nama SPO', 'No. Dokumen', 'Tanggal terbit', 'No. Revisi', 'Form terkait', 'Halaman', 'Sumber', 'Scan TTD'], $baris), 'register-spo-'.now()->format('Ymd-His').'.xlsx');
    }

    // Form tambah: bawaan buat di sistem, Kebijakan & Unit Terkait terisi contoh
    public function create(): View
    {
        // SPO kosong dengan isi bawaan
        return $this->form(new Spo([
            'sumber' => 'sistem',
            'revisi' => 0,
            'kebijakan' => Parameter::ambil('spo_kebijakan'),
            'unit_terkait' => '<ol><li>Unit SIMRS</li></ol>',
        ]));
    }

    // Simpan SPO baru (nomor otomatis kalau kosong)
    public function store(SpoRequest $request): RedirectResponse
    {
        // Data dari form
        $data = $this->dataSpo($request) + ['sumber' => $request->sumber(), 'revisi' => $request->sumber() === 'sistem' ? 0 : $request->integer('revisi'), 'created_by' => $request->user()->id];
        // Berkas SPO lama
        if ($request->hasFile('file_dokumen')) {
            // Simpan ke disk public per bulan
            $data['file_dokumen'] = $request->file('file_dokumen')->store('spo/dokumen/'.now()->format('Y-m'), 'public');
            $data['nama_file_dokumen'] = mb_substr($request->file('file_dokumen')->getClientOriginalName(), 0, 200);
        }
        // Simpan dengan nomor (otomatis berdasarkan hari ini / diketik)
        $spo = Spo::simpanBernomor($data, now(), $request->input('nomor'));
        // Form terkait
        $spo->formulir()->sync($request->validated('formulir') ?? []);
        // Hitung jumlah halaman PDF (SPO sistem)
        $this->hitungHalaman($spo);

        // Ke detail
        return redirect()->route('spo.show', $spo)->with('sukses', "SPO {$spo->nomor} berhasil disimpan.");
    }

    // Detail SPO + riwayat revisi
    public function show(Spo $spo): View
    {
        // Relasi yang ditampilkan
        $spo->load(['kelompok', 'formulir', 'pembuat:id,name', 'pengunggahScan:id,name', 'riwayat.pembuat:id,name']);

        // Tampilkan
        return view('spo::spo.show', ['spo' => $spo]);
    }

    // Form ubah
    public function edit(Spo $spo): View
    {
        // Form diisi data lama
        return $this->form($spo->load('formulir:master_formulir.id'));
    }

    // Simpan perubahan
    public function update(SpoRequest $request, Spo $spo): RedirectResponse
    {
        // Data dari form
        $data = $this->dataSpo($request);
        // No. Revisi hanya boleh dikoreksi untuk SPO lama (SPO sistem naik lewat Buat revisi)
        if (! $spo->buatanSistem() && $request->filled('revisi')) {
            // Pakai isian
            $data['revisi'] = $request->integer('revisi');
        }
        // Berkas baru menggantikan berkas versi sekarang (berkas versi lama aman di riwayat)
        if ($request->hasFile('file_dokumen')) {
            // Hapus berkas lama versi ini
            if ($spo->file_dokumen) {
                // Dari disk
                Storage::disk('public')->delete($spo->file_dokumen);
            }
            // Simpan berkas baru
            $data['file_dokumen'] = $request->file('file_dokumen')->store('spo/dokumen/'.now()->format('Y-m'), 'public');
            $data['nama_file_dokumen'] = mb_substr($request->file('file_dokumen')->getClientOriginalName(), 0, 200);
        }
        // Isi kolom
        $spo->fill($data);
        // Nomor diketik ulang (koreksi) → urut & tahun ikut dibaca ulang
        if ($request->filled('nomor') && trim($request->input('nomor')) !== $spo->nomor) {
            // Ganti nomor
            $spo->gantiNomor($request->input('nomor'));
        }
        // Simpan
        $spo->save();
        // Form terkait
        $spo->formulir()->sync($request->validated('formulir') ?? []);
        // Hitung ulang jumlah halaman
        $this->hitungHalaman($spo);

        // Ke detail
        return redirect()->route('spo.show', $spo)->with('sukses', "SPO {$spo->nomor} berhasil diperbarui.");
    }

    // Hapus (soft delete; nomor tidak dipakai ulang)
    public function destroy(Spo $spo): RedirectResponse
    {
        // Soft delete
        $spo->delete();

        // Kembali ke register
        return redirect()->route('spo.index')->with('sukses', "SPO {$spo->nomor} dihapus.");
    }

    // Tombol "View" di register: scan bertanda tangan → PDF sistem → berkas SPO lama
    public function lihat(Spo $spo): Response|StreamedResponse|RedirectResponse
    {
        // Sudah ada scan TTD
        if ($spo->file_scan) {
            // Buka scan
            return $this->berkas($spo, 'scan');
        }
        // SPO buatan sistem → PDF
        if ($spo->buatanSistem()) {
            // Cetak (butuh hak cetak; tanpa hak cetak → detail)
            return auth()->user()->boleh('spo', 'cetak') ? $this->pdf($spo) : redirect()->route('spo.show', $spo);
        }

        // SPO lama → berkasnya
        return $this->berkas($spo, 'dokumen');
    }

    // Cetak PDF SPO buatan sistem (tampil di browser)
    public function pdf(Spo $spo): Response
    {
        // Hanya SPO sistem yang punya isi
        abort_unless($spo->buatanSistem(), 404);
        // Buat PDF
        [$isi] = CetakSpo::buat($spo);

        // Tampil di browser
        return response($isi, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.CetakSpo::namaFile($spo).'"']);
    }

    // Unduh Word (.docx) SPO buatan sistem
    public function word(Spo $spo): BinaryFileResponse
    {
        // Hanya SPO sistem yang punya isi
        abort_unless($spo->buatanSistem(), 404);
        // Buat file sementara
        $path = (new SpoWord($spo))->simpanSementara();

        // Unduh lalu hapus file sementara
        return response()->download($path, CetakSpo::namaFile($spo, 'docx'))->deleteFileAfterSend();
    }

    // Buka berkas dokumen SPO lama / scan TTD (PDF & gambar tampil di browser, Word diunduh)
    public function berkas(Spo $spo, string $jenis): StreamedResponse
    {
        // Path sesuai jenis
        $path = $jenis === 'scan' ? $spo->file_scan : $spo->file_dokumen;
        // Belum ada berkas / file hilang
        abort_unless($path && Storage::disk('public')->exists($path), 404);
        // Nama file tampilan
        $nama = $jenis === 'scan' ? CetakSpo::namaFile($spo, pathinfo($path, PATHINFO_EXTENSION)) : ($spo->nama_file_dokumen ?: basename($path));

        // Tampil inline
        return Storage::disk('public')->response($path, $nama);
    }

    // Unggah / ganti scan SPO bertanda tangan
    public function unggahScan(ScanSpoRequest $request, Spo $spo): RedirectResponse
    {
        // Simpan file baru
        $path = $request->file('file_scan')->store('spo/scan/'.now()->format('Y-m'), 'public');
        // Scan lama versi ini dihapus (scan versi lama aman di riwayat)
        if ($spo->file_scan) {
            // Dari disk
            Storage::disk('public')->delete($spo->file_scan);
        }
        // Catat
        $spo->update(['file_scan' => $path, 'scan_oleh' => $request->user()->id, 'scan_at' => now()]);

        // Kembali ke detail
        return back()->with('sukses', 'Scan SPO bertanda tangan berhasil diunggah.');
    }

    // Buat revisi: versi sekarang (isi + berkas) disimpan ke riwayat, No. Revisi naik, nomor tetap, lalu ke form ubah
    public function revisi(RevisiSpoRequest $request, Spo $spo): RedirectResponse
    {
        // Satu transaksi
        DB::transaction(function () use ($request, $spo) {
            // Kunci baris supaya dua klik bersamaan tidak membuat revisi ganda
            Spo::query()->whereKey($spo->id)->lockForUpdate()->first();
            // Salinan versi sekarang
            SpoRevisi::create([
                'spo_id' => $spo->id,
                'revisi' => $spo->revisi,
                'data' => $spo->load('kelompok', 'formulir')->salinan(),
                'file_dokumen' => $spo->file_dokumen,
                'nama_file_dokumen' => $spo->nama_file_dokumen,
                'file_scan' => $spo->file_scan,
                'catatan' => trim($request->validated('catatan')),
                'created_by' => $request->user()->id,
            ]);
            // Versi baru: No. Revisi naik, scan & berkas lama pindah ke riwayat, tanggal terbit diisi ulang saat terbit
            $spo->update([
                'revisi' => $spo->revisi + 1,
                'tanggal_terbit' => null,
                'file_dokumen' => null, 'nama_file_dokumen' => null,
                'file_scan' => null, 'scan_oleh' => null, 'scan_at' => null,
            ]);
        });

        // Ke form ubah untuk mengisi perubahan
        return redirect()->route('spo.edit', $spo)->with('sukses', "Revisi {$spo->labelRevisi()} dibuat. Versi sebelumnya tersimpan di riwayat; silakan ubah isi SPO lalu simpan.");
    }

    // Lihat versi lama dari riwayat: scan TTD versi itu → PDF isi versi itu → berkas versi itu
    public function lihatRevisi(Spo $spo, SpoRevisi $revisi): Response|StreamedResponse
    {
        // Riwayat harus milik SPO ini
        abort_unless($revisi->spo_id === $spo->id, 404);
        // Bentuk ulang versi lama
        $lama = Spo::dariRevisi($spo, $revisi);
        // Berkas yang dibuka (scan dulu, lalu dokumen)
        $path = $revisi->file_scan ?: (! $lama->buatanSistem() ? $revisi->file_dokumen : null);
        // Ada berkas
        if ($path) {
            // File hilang dari disk
            abort_unless(Storage::disk('public')->exists($path), 404);

            // Tampil inline
            return Storage::disk('public')->response($path, $revisi->file_scan ? CetakSpo::namaFile($lama, pathinfo($path, PATHINFO_EXTENSION)) : ($revisi->nama_file_dokumen ?: basename($path)));
        }
        // SPO sistem tanpa berkas → cetak isi versi itu
        abort_unless($lama->buatanSistem(), 404);
        [$isi] = CetakSpo::buat($lama);

        // Tampil di browser
        return response($isi, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.CetakSpo::namaFile($lama).'"']);
    }

    // Query register sesuai filter (dipakai daftar & Excel): urut kelompok lalu nomor
    private function query(Request $request)
    {
        // Kata kunci
        $cari = trim((string) $request->query('cari'));

        // Susun query
        return Spo::query()
            // Tahun nomor ("" = semua)
            ->when($request->integer('tahun'), fn ($q, $tahun) => $q->where('spo.tahun', $tahun))
            // Kelompok
            ->when($request->integer('kelompok'), fn ($q, $k) => $q->where('kelompok_spo_id', $k))
            // Cari di nomor & judul
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nomor', 'ilike', "%{$cari}%")->orWhere('judul', 'ilike', "%{$cari}%")))
            // Urut nama kelompok (register dikelompokkan), lalu tahun & nomor urut
            ->orderBy(KelompokSpo::query()->select('nama')->whereColumn('kelompok_spo.id', 'spo.kelompok_spo_id'))
            ->orderBy('spo.tahun')->orderBy('nomor_urut')->orderBy('spo.id');
    }

    // Tampilkan form tambah / ubah
    private function form(Spo $spo): View
    {
        // Tampilkan form
        return view('spo::spo.form', [
            'spo' => $spo,
            // Kelompok aktif (+ kelompok SPO ini walau sudah nonaktif)
            'daftarKelompok' => KelompokSpo::query()->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $spo->kelompok_spo_id))->orderBy('nama')->get(['id', 'nama']),
            // Master Formulir aktif (+ yang sudah tercentang di SPO ini walau nonaktif) untuk Form Terkait, urut FORM-1, FORM-2, …
            'daftarFormulir' => MasterFormulir::query()->where(fn ($q) => $q->where('is_active', true)->when($spo->exists, fn ($w) => $w->orWhereIn('id', $spo->formulir()->pluck('master_formulir.id'))))->orderBy('kode_urut')->get(['id', 'kode', 'nama']),
            // Contoh penanda tangan dari Setting Parameter
            'penandaTangan' => Spo::penandaTangan(),
        ]);
    }

    // Data SPO dari form: isi editor disaring, penanda tangan dari Setting Parameter (SPO sistem)
    private function dataSpo(SpoRequest $request): array
    {
        // Kolom umum
        $data = [
            'kelompok_spo_id' => $request->integer('kelompok_spo_id'),
            'judul' => trim($request->validated('judul')),
            'tanggal_terbit' => $request->validated('tanggal_terbit'),
        ];

        // SPO lama: jumlah halaman diketik, tanpa isi
        if ($request->sumber() !== 'sistem') {
            // Jumlah halaman
            return $data + ['jumlah_halaman' => $request->validated('jumlah_halaman')];
        }

        // Lima bagian disaring (anti script) dan tidak boleh hanya tag kosong
        $galat = [];
        foreach (Spo::BAGIAN as $kolom => $judul) {
            // Saring
            $data[$kolom] = HtmlAman::bersihkan($request->input($kolom));
            // Tanpa teks & tanpa gambar = kosong
            if (trim(html_entity_decode(strip_tags($data[$kolom]), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\xC2\xA0") === '' && ! str_contains($data[$kolom], '<img')) {
                // Catat galat
                $galat[$kolom] = "Bagian {$judul} wajib diisi.";
            }
        }
        // Ada bagian kosong
        if ($galat) {
            // Tolak
            throw ValidationException::withMessages($galat);
        }

        // Penanda tangan terbaru dari Setting Parameter
        return $data + Spo::penandaTangan();
    }

    // SPO sistem: hitung jumlah halaman dari hasil cetak PDF lalu simpan (tanpa memicu event model)
    private function hitungHalaman(Spo $spo): void
    {
        // Hanya SPO sistem
        if (! $spo->buatanSistem()) {
            // Selesai
            return;
        }
        // Cetak untuk menghitung halaman
        [, $jumlah] = CetakSpo::buat($spo);
        // Simpan diam-diam
        $spo->forceFill(['jumlah_halaman' => $jumlah])->saveQuietly();
    }
}
