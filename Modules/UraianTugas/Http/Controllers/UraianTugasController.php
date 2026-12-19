<?php

// Lokasi controller modul Uraian Tugas / JOBDESK
namespace Modules\UraianTugas\Http\Controllers;

// Class dasar controller
use App\Http\Controllers\Controller;
// Model Master Petugas (daftar Staff IT untuk pilihan SDM Pemegang Jabatan)
use App\Models\Petugas;
// Penyaring HTML editor
use App\Support\HtmlAman;
// Pembaca Setting Parameter (pejabat penanda tangan, termasuk Kepala Unit)
use App\Support\Parameter;
// Tipe response pindah halaman
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response umum (PDF inline)
use Illuminate\Http\Response;
// Koleksi untuk pengelompokan tab Per SDM
use Illuminate\Support\Collection;
// Transaksi database
use Illuminate\Support\Facades\DB;
// Penyimpanan berkas (disk public)
use Illuminate\Support\Facades\Storage;
// Tipe response halaman view
use Illuminate\View\View;
// Ekspor Word (.docx)
use Modules\UraianTugas\Exports\UraianTugasWord;
// Validasi unggah scan TTD & cap basah per SDM
use Modules\UraianTugas\Http\Requests\ScanUraianTugasRequest;
// Validasi tambah cepat SDM di halaman detail
use Modules\UraianTugas\Http\Requests\TambahPemegangRequest;
// Validasi form utama
use Modules\UraianTugas\Http\Requests\UraianTugasRequest;
// Model Uraian Tugas
use Modules\UraianTugas\Models\UraianTugas;
// Model SDM Pemegang Uraian Tugas
use Modules\UraianTugas\Models\UraianTugasPemegang;
// Pembuat PDF A4
use Modules\UraianTugas\Services\CetakUraianTugas;
// Response unduh file Word
use Symfony\Component\HttpFoundation\BinaryFileResponse;
// Response tampilkan file scan inline
use Symfony\Component\HttpFoundation\StreamedResponse;

// Modul Uraian Tugas / JOBDESK (kelompok Pekerjaan):
// 1 dokumen master (1 nomor) dapat dimiliki lebih dari 1 SDM (Staff IT, Kepala Unit / Pejabat, atau manual),
// dilengkapi tab Per Jobdesk & Per SDM, tambah/hapus pemegang di detail, Cetak PDF & Ekspor Word per SDM.
class UraianTugasController extends Controller
{
    // Daftar Uraian Tugas / JOBDESK: tab "Per Jobdesk" (bawaan) & tab "Per SDM" (filter cari & tahun)
    public function index(Request $request): View
    {
        // Tab aktif: jobdesk (bawaan) atau sdm
        $tab = $request->query('tab') === 'sdm' ? 'sdm' : 'jobdesk';
        // Kata kunci pencarian
        $cari = trim((string) $request->query('cari', ''));
        // Filter tahun
        $tahun = $request->query('tahun');

        // Pilihan tahun yang ada + tahun berjalan
        $daftarTahun = UraianTugas::query()
            ->toBase()
            ->whereNull('deleted_at')
            ->distinct()
            ->pluck('tahun')
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        // Daftar per Jobdesk (hanya diquery saat tab jobdesk)
        $daftar = null;
        // Daftar rekap per SDM (hanya diquery saat tab sdm)
        $daftarSdm = collect();

        if ($tab === 'sdm') {
            $daftarSdm = $this->rekapPerSdm($cari, $tahun);
        } else {
            // Query daftar dokumen terbaru di atas beserta pemegang SDM-nya
            $daftar = UraianTugas::query()
                ->with('pemegang')
                ->when($tahun !== null && $tahun !== '', fn ($q) => $q->where('tahun', (int) $tahun))
                ->when($cari !== '', function ($q) use ($cari) {
                    $pola = '%'.addcslashes($cari, '%_\\').'%';
                    $q->where(function ($sub) use ($pola) {
                        $sub->where('nomor', 'ilike', $pola)
                            ->orWhere('judul', 'ilike', $pola)
                            ->orWhere('nama_jabatan', 'ilike', $pola)
                            ->orWhere('lokasi_perusahaan', 'ilike', $pola)
                            ->orWhereHas('pemegang', function ($p) use ($pola) {
                                $p->where('nama', 'ilike', $pola)
                                    ->orWhere('jabatan', 'ilike', $pola);
                            });
                    });
                })
                ->orderByDesc('tahun')
                ->orderByDesc('nomor_urut')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString();
        }

        // Tampilkan halaman daftar
        return view('uraian-tugas::uraian-tugas.index', [
            'tab' => $tab,
            'daftar' => $daftar,
            'daftarSdm' => $daftarSdm,
            'daftarTahun' => $daftarTahun,
        ]);
    }

    // Form tambah Uraian Tugas / JOBDESK
    public function create(): View
    {
        // Bawaan: judul, lokasi perusahaan, dan 3 TTD pengesah dari Setting Parameter › Surat & Dokumen
        return $this->form(new UraianTugas([
            'judul' => 'URAIAN TUGAS (JOBDESK)',
            'lokasi_perusahaan' => UraianTugas::lokasiBawaan(),
        ] + UraianTugas::bawaanTtd()));
    }

    // Simpan Uraian Tugas baru (nomor otomatis 001/JOBDESK/SIMRS/bulan_romawi/tahun bila dikosongkan) + daftar SDM pemegang
    public function store(UraianTugasRequest $request): RedirectResponse
    {
        $dokumen = DB::transaction(function () use ($request): UraianTugas {
            // Data siap simpan
            $data = $this->dataDokumen($request) + ['created_by' => $request->user()->id];
            // Simpan dengan nomor otomatis / manual (reset per tahun, aman transaksi)
            $dokumen = UraianTugas::simpanBernomor($data, now(), $request->input('nomor'));
            // Simpan daftar SDM pemegang jabatan (boleh 0, 1, atau lebih; termasuk berkas TTD jika ikut diunggah)
            $this->sinkronPemegang($request, $dokumen);

            return $dokumen;
        });

        // Hitung jumlah halaman PDF otomatis
        $this->hitungHalaman($dokumen);

        // Ke halaman detail
        return redirect()->route('uraian-tugas.show', $dokumen)->with('sukses', "Uraian Tugas {$dokumen->nomor} berhasil disimpan.");
    }

    // Detail Uraian Tugas / JOBDESK (beserta daftar SDM pemegang, status scan TTD, & form cepat tambah SDM)
    public function show(UraianTugas $uraianTugas): View
    {
        // Muat pembuat, seluruh SDM pemegang jabatan, dan akun pengunggah scan TTD masing-masing
        $uraianTugas->load([
            'pembuat:id,name',
            'pemegang.petugas:id,kode,nama',
            'pemegang.pengunggahScan:id,name',
        ]);

        // Tampilkan detail
        return view('uraian-tugas::uraian-tugas.show', [
            'dokumen' => $uraianTugas,
            'daftarPejabat' => Parameter::pejabat(),
            'daftarPetugas' => $this->daftarPetugasAktif(),
        ]);
    }

    // Form ubah Uraian Tugas / JOBDESK
    public function edit(UraianTugas $uraianTugas): View
    {
        // Muat daftar pemegang agar tampil di form ubah
        $uraianTugas->load('pemegang');

        // Tampilkan form dengan data tersimpan
        return $this->form($uraianTugas);
    }

    // Simpan perubahan Uraian Tugas / JOBDESK beserta daftar SDM pemegangnya
    public function update(UraianTugasRequest $request, UraianTugas $uraianTugas): RedirectResponse
    {
        DB::transaction(function () use ($request, $uraianTugas): void {
            // Isi perubahan
            $uraianTugas->fill($this->dataDokumen($request));
            // Jika nomor diketik ulang (koreksi), perbarui nomor + urut + tahun
            if ($request->filled('nomor') && trim((string) $request->input('nomor')) !== $uraianTugas->nomor) {
                $uraianTugas->gantiNomor((string) $request->input('nomor'));
            }
            // Simpan
            $uraianTugas->save();
            // Sinkronkan daftar SDM pemegang (termasuk berkas TTD jika ikut diunggah)
            $this->sinkronPemegang($request, $uraianTugas);
        });

        // Hitung ulang jumlah halaman PDF
        $this->hitungHalaman($uraianTugas);

        // Ke halaman detail
        return redirect()->route('uraian-tugas.show', $uraianTugas)->with('sukses', "Uraian Tugas {$uraianTugas->nomor} berhasil diperbarui.");
    }

    // Tambah cepat 1 SDM pemegang jabatan langsung dari halaman detail Jobdesk (opsional sekalian upload berkas TTD)
    public function tambahPemegang(TambahPemegangRequest $request, UraianTugas $uraianTugas): RedirectResponse
    {
        $valid = $request->validated();
        $kode = $valid['kode'] ?? null;
        $petugasId = $this->validasiPetugasId($kode);
        $urutan = ((int) $uraianTugas->pemegang()->max('urutan')) + 1;

        $pathScan = $request->hasFile('file_scan')
            ? $request->file('file_scan')->store('uraian-tugas/scan/'.now()->format('Y-m'), 'public')
            : null;

        $pemegang = $uraianTugas->pemegang()->create([
            'petugas_id' => $petugasId,
            'kode' => $kode,
            'nama' => $valid['nama'],
            'jabatan' => ($valid['jabatan'] ?? '') !== '' ? $valid['jabatan'] : 'Pemegang Jabatan',
            'urutan' => $urutan,
            'file_scan' => $pathScan,
            'scan_oleh' => $pathScan ? $request->user()->id : null,
            'scan_at' => $pathScan ? now() : null,
        ]);

        // Sinkronkan kolom ringkasan warisan bila sebelumnya kosong
        $this->sinkronRingkasanPenerima($uraianTugas);

        return redirect()
            ->route('uraian-tugas.show', $uraianTugas)
            ->with('sukses', "{$pemegang->nama} ditambahkan sebagai pemegang Uraian Tugas {$uraianTugas->nomor}.");
    }

    // Hapus 1 SDM pemegang jabatan dari dokumen Jobdesk (opsi simpel: hapus dari daftar pemegang beserta file scan-nya)
    public function hapusPemegang(UraianTugas $uraianTugas, UraianTugasPemegang $pemegang): RedirectResponse
    {
        // Pastikan pemegang benar-benar milik dokumen ini
        abort_if($pemegang->uraian_tugas_id !== $uraianTugas->id, 404);

        $nama = $pemegang->nama;
        if ($pemegang->file_scan) {
            Storage::disk('public')->delete($pemegang->file_scan);
        }
        $pemegang->delete();

        // Perbarui kolom ringkasan warisan
        $this->sinkronRingkasanPenerima($uraianTugas);

        return redirect()
            ->route('uraian-tugas.show', $uraianTugas)
            ->with('sukses', "{$nama} dihapus dari daftar pemegang Uraian Tugas {$uraianTugas->nomor}.");
    }

    // Unggah atau ganti berkas copy scan TTD & cap basah untuk satu SDM pemegang jabatan
    public function unggahScan(ScanUraianTugasRequest $request, UraianTugas $uraianTugas, UraianTugasPemegang $pemegang): RedirectResponse
    {
        abort_if($pemegang->uraian_tugas_id !== $uraianTugas->id, 404);

        // Simpan berkas baru terlebih dahulu; bila gagal berkas lama tetap aman
        $path = $request->file('file_scan')->store('uraian-tugas/scan/'.now()->format('Y-m'), 'public');
        if ($pemegang->file_scan) {
            Storage::disk('public')->delete($pemegang->file_scan);
        }

        $pemegang->update([
            'file_scan' => $path,
            'scan_oleh' => $request->user()->id,
            'scan_at' => now(),
        ]);

        return redirect()
            ->route('uraian-tugas.show', $uraianTugas)
            ->with('sukses', "Berkas TTD & cap basah untuk {$pemegang->nama} berhasil diunggah.");
    }

    // Buka berkas copy TTD & cap basah milik satu SDM inline di tab baru dengan nama file rapi
    public function lihatScan(UraianTugas $uraianTugas, UraianTugasPemegang $pemegang): StreamedResponse
    {
        abort_if($pemegang->uraian_tugas_id !== $uraianTugas->id, 404);
        abort_unless($pemegang->punyaScan() && Storage::disk('public')->exists($pemegang->file_scan), 404);

        $ekstensi = pathinfo($pemegang->file_scan, PATHINFO_EXTENSION) ?: 'pdf';
        $nama = CetakUraianTugas::namaFile($uraianTugas, $ekstensi, $pemegang);

        return Storage::disk('public')->response($pemegang->file_scan, $nama, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // Hapus berkas copy TTD & cap basah milik satu SDM tanpa menghapus SDM dari daftar pemegang
    public function hapusScan(UraianTugas $uraianTugas, UraianTugasPemegang $pemegang): RedirectResponse
    {
        abort_if($pemegang->uraian_tugas_id !== $uraianTugas->id, 404);

        if ($pemegang->file_scan) {
            Storage::disk('public')->delete($pemegang->file_scan);
        }

        $pemegang->update([
            'file_scan' => null,
            'scan_oleh' => null,
            'scan_at' => null,
        ]);

        return redirect()
            ->route('uraian-tugas.show', $uraianTugas)
            ->with('sukses', "Berkas TTD & cap basah milik {$pemegang->nama} dihapus.");
    }

    // Hapus Uraian Tugas (soft delete; nomor urut tidak dipakai ulang)
    public function destroy(UraianTugas $uraianTugas): RedirectResponse
    {
        // Soft delete
        $uraianTugas->delete();

        // Kembali ke daftar
        return redirect()->route('uraian-tugas.index')->with('sukses', "Uraian Tugas {$uraianTugas->nomor} dihapus.");
    }

    // Cetak PDF Uraian Tugas / JOBDESK (tampil inline di tab baru; ?pemegang=<id> untuk SDM tertentu, ?kosong=1 untuk template kosong)
    public function pdf(Request $request, UraianTugas $uraianTugas): Response
    {
        $pemegang = $this->resolusiPemegangCetak($request, $uraianTugas);
        // Render PDF A4
        [$isi] = CetakUraianTugas::buat($uraianTugas, $pemegang);

        // Tampilkan di browser
        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.CetakUraianTugas::namaFile($uraianTugas, 'pdf', $pemegang).'"',
        ]);
    }

    // Unduh Word (.docx) Uraian Tugas / JOBDESK (?pemegang=<id> untuk SDM tertentu, ?kosong=1 untuk template kosong)
    public function word(Request $request, UraianTugas $uraianTugas): BinaryFileResponse
    {
        $pemegang = $this->resolusiPemegangCetak($request, $uraianTugas);
        // Buat file sementara .docx
        $path = (new UraianTugasWord($uraianTugas, $pemegang))->simpanSementara();

        // Unduh lalu hapus file sementara otomatis
        return response()->download($path, CetakUraianTugas::namaFile($uraianTugas, 'docx', $pemegang))->deleteFileAfterSend();
    }

    // Tampilkan view form tambah / ubah dengan pilihan pejabat (Setting Parameter) & Staff IT (Master Petugas)
    private function form(UraianTugas $dokumen): View
    {
        return view('uraian-tugas::uraian-tugas.form', [
            'dokumen' => $dokumen,
            'daftarPejabat' => Parameter::pejabat(),
            'daftarPetugas' => $this->daftarPetugasAktif(),
        ]);
    }

    // Daftar Master Petugas (Staff IT) aktif kecuali baris khusus BELUM-DIISI
    private function daftarPetugasAktif(): Collection
    {
        return Petugas::aktif()
            ->where('kode', '!=', Petugas::KODE_BELUM_DIISI)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);
    }

    // Olah data dari request: saring HTML editor dengan HtmlAman dan rapikan 3 kolom TTD pengesah
    private function dataDokumen(UraianTugasRequest $request): array
    {
        $valid = $request->validated();

        $data = [
            'judul' => $valid['judul'],
            'lokasi_perusahaan' => $valid['lokasi_perusahaan'],
            'nama_jabatan' => $valid['nama_jabatan'],
            'uraian_tugas' => HtmlAman::bersihkan($valid['uraian_tugas']),
            'tanggung_jawab' => HtmlAman::bersihkan($valid['tanggung_jawab']),
            'wewenang' => HtmlAman::bersihkan($valid['wewenang']),
        ];

        // Simpan snapshot 3 penanda tangan pengesah (Direktur, HRD, Kepala Unit)
        foreach (UraianTugas::SLOT_TTD_PENGESAH as $slot) {
            $info = UraianTugas::SLOT_TTD[$slot];
            $data["ttd_{$slot}_kode"] = $valid["ttd_{$slot}_kode"] ?? null;
            $data["ttd_{$slot}_nama"] = $valid["ttd_{$slot}_nama"] ?? null;
            $data["ttd_{$slot}_jabatan"] = $valid["ttd_{$slot}_jabatan"] ?? $info['jabatan_bawaan'];
        }

        return $data;
    }

    // Sinkronkan daftar SDM pemegang jabatan (pertahankan ID lama agar tautan cetak stabil, simpan berkas TTD bila diunggah, hapus yang dibuang)
    private function sinkronPemegang(UraianTugasRequest $request, UraianTugas $dokumen): void
    {
        $daftar = $request->input('pemegang', []);
        if (! is_array($daftar)) {
            $daftar = [];
        }

        // Kumpulkan semua kandidat petugas_id untuk diverifikasi sekali query
        $kandidatPetugas = collect($daftar)
            ->map(fn ($baris) => UraianTugasPemegang::uraiPetugasId($baris['kode'] ?? null))
            ->filter()
            ->unique()
            ->values();

        $petugasSah = $kandidatPetugas->isNotEmpty()
            ? Petugas::whereIn('id', $kandidatPetugas)->pluck('id')->flip()
            : collect();

        $lama = $dokumen->pemegang()->get()->keyBy('id');
        $dipertahankan = [];
        $urutan = 0;

        foreach ($daftar as $indeksAsli => $baris) {
            $urutan++;
            $kode = isset($baris['kode']) && trim((string) $baris['kode']) !== '' ? trim((string) $baris['kode']) : null;
            $kandidatId = UraianTugasPemegang::uraiPetugasId($kode);
            $petugasId = $kandidatId !== null && $petugasSah->has($kandidatId) ? $kandidatId : null;
            $jabatan = trim((string) ($baris['jabatan'] ?? ''));

            $atribut = [
                'petugas_id' => $petugasId,
                'kode' => $kode,
                'nama' => trim((string) $baris['nama']),
                'jabatan' => $jabatan !== '' ? $jabatan : 'Pemegang Jabatan',
                'urutan' => $urutan,
            ];

            // Jika user sekalian mengunggah berkas copy TTD & cap basah pada baris SDM ini
            $berkasBaru = $request->file("pemegang.{$indeksAsli}.file_scan");
            $pathBaru = $berkasBaru
                ? $berkasBaru->store('uraian-tugas/scan/'.now()->format('Y-m'), 'public')
                : null;

            $idBaris = isset($baris['id']) ? (int) $baris['id'] : 0;
            if ($idBaris > 0 && $lama->has($idBaris)) {
                $rekaman = $lama->get($idBaris);
                if ($pathBaru !== null) {
                    if ($rekaman->file_scan) {
                        Storage::disk('public')->delete($rekaman->file_scan);
                    }
                    $atribut['file_scan'] = $pathBaru;
                    $atribut['scan_oleh'] = $request->user()->id;
                    $atribut['scan_at'] = now();
                }
                $rekaman->fill($atribut)->save();
                $dipertahankan[] = $rekaman->id;
            } else {
                if ($pathBaru !== null) {
                    $atribut['file_scan'] = $pathBaru;
                    $atribut['scan_oleh'] = $request->user()->id;
                    $atribut['scan_at'] = now();
                }
                $baru = $dokumen->pemegang()->create($atribut);
                $dipertahankan[] = $baru->id;
            }
        }

        // Hapus pemegang yang dibuang dari daftar (beserta berkas scan-nya; pakai delete per model agar tercatat di Log Audit)
        foreach ($lama as $idLama => $rekaman) {
            if (! in_array($idLama, $dipertahankan, true)) {
                if ($rekaman->file_scan) {
                    Storage::disk('public')->delete($rekaman->file_scan);
                }
                $rekaman->delete();
            }
        }

        // Sinkronkan kolom ringkasan warisan pada tabel uraian_tugas
        $this->sinkronRingkasanPenerima($dokumen);
    }

    // Sinkronkan kolom warisan ttd_penerima_* dengan pemegang pertama (atau null jika kosong)
    private function sinkronRingkasanPenerima(UraianTugas $dokumen): void
    {
        $pertama = $dokumen->pemegang()->first();
        $dokumen->forceFill([
            'ttd_penerima_kode' => $pertama?->kode,
            'ttd_penerima_nama' => $pertama?->nama,
            'ttd_penerima_jabatan' => $pertama?->jabatan ?? 'Pemegang Jabatan',
        ])->save();
    }

    // Validasi apakah kode "petugas:<id>" mengacu pada Petugas yang benar-benar ada
    private function validasiPetugasId(?string $kode): ?int
    {
        $kandidat = UraianTugasPemegang::uraiPetugasId($kode);
        if ($kandidat === null) {
            return null;
        }

        return Petugas::whereKey($kandidat)->exists() ? $kandidat : null;
    }

    // Tentukan SDM pemegang untuk cetak PDF / Word:
    // - ?pemegang=<id> → SDM tersebut (404 jika bukan milik dokumen ini)
    // - ?kosong=1      → null (template master dengan kolom penerima kosong)
    // - tanpa query    → jika pemegang cuma 1 orang, otomatis pakai orang tsb; jika 0 atau >1, template kosong
    private function resolusiPemegangCetak(Request $request, UraianTugas $uraianTugas): ?UraianTugasPemegang
    {
        if ($request->filled('pemegang')) {
            return $uraianTugas->pemegang()->findOrFail($request->integer('pemegang'));
        }

        if ($request->boolean('kosong')) {
            return null;
        }

        $pemegang = $uraianTugas->pemegang()->get();

        return $pemegang->count() === 1 ? $pemegang->first() : null;
    }

    // Susun rekap tab "Per SDM": kelompokkan semua jobdesk aktif berdasarkan SDM pemegangnya
    private function rekapPerSdm(string $cari, mixed $tahun): Collection
    {
        $baris = UraianTugasPemegang::query()
            ->with([
                'uraianTugas:id,nomor,tahun,nomor_urut,nama_jabatan,judul,lokasi_perusahaan,jumlah_halaman,created_at',
                'petugas:id,kode,nama',
            ])
            ->whereHas('uraianTugas', function ($q) use ($tahun) {
                if ($tahun !== null && $tahun !== '') {
                    $q->where('tahun', (int) $tahun);
                }
            })
            ->when($cari !== '', function ($q) use ($cari) {
                $pola = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($pola) {
                    $sub->where('nama', 'ilike', $pola)
                        ->orWhere('jabatan', 'ilike', $pola)
                        ->orWhereHas('uraianTugas', function ($dok) use ($pola) {
                            $dok->where('nomor', 'ilike', $pola)
                                ->orWhere('nama_jabatan', 'ilike', $pola)
                                ->orWhere('judul', 'ilike', $pola);
                        });
                });
            })
            ->get();

        return $baris
            ->groupBy(fn (UraianTugasPemegang $p) => $p->kunciPengelompokan())
            ->map(function (Collection $kelompok): array {
                /** @var UraianTugasPemegang $contoh */
                $contoh = $kelompok->first();
                $urut = $kelompok->sortByDesc(function (UraianTugasPemegang $p) {
                    return sprintf('%04d-%06d-%010d', $p->uraianTugas->tahun ?? 0, $p->uraianTugas->nomor_urut ?? 0, $p->id);
                })->values();

                return [
                    'nama' => $contoh->nama,
                    'sumber' => $contoh->sumberLabel(),
                    'warna_sumber' => $contoh->warnaSumber(),
                    'kode_petugas' => $contoh->petugas?->kode,
                    'item' => $urut,
                ];
            })
            ->sortBy(fn (array $sdm) => mb_strtolower($sdm['nama']))
            ->values();
    }

    // Hitung dan simpan jumlah halaman PDF agar tampil di daftar & detail
    private function hitungHalaman(UraianTugas $dokumen): void
    {
        [, $jumlah] = CetakUraianTugas::buat($dokumen);
        if ($dokumen->jumlah_halaman !== $jumlah) {
            $dokumen->forceFill(['jumlah_halaman' => $jumlah])->save();
        }
    }
}
