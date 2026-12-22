<?php

// Lokasi controller modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Model unit (pilihan filter & form)
use App\Models\Unit;
// Pembantu simpan + kompres foto (lebar maks. 1280 px)
use App\Support\FotoKompres;
// Pembantu format tanggal
use App\Support\Format;
// Sheet Excel serbaguna (judul kolom tebal, lebar otomatis)
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Validasi Form Penyalahgunaan Internet
use Modules\Penyalahgunaan\Http\Requests\VerifikasiRequest;
// Validasi unggah surat TTD basah
use Modules\Penyalahgunaan\Http\Requests\SuratRequest;
// Facade database (transaksi saat hapus kasus)
use Illuminate\Support\Facades\DB;
// Facade penyimpanan file (surat TTD)
use Illuminate\Support\Facades\Storage;
// Model peringatan layar (hentikan kunci layar aktif bila kasus dihapus)
use Modules\Monitoring\Models\PeringatanKlien;
// Model kasus
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;
// Validasi filter Bukti log DNS
use Modules\Penyalahgunaan\Http\Requests\FilterBuktiLogRequest;
// Penyaring Bukti log DNS (dipakai Detail & lampiran surat)
use Modules\Penyalahgunaan\Services\SaringBuktiLog;
// Service alur kasus
use Modules\Penyalahgunaan\Services\Penindakan;
// Pembuat PDF
use Barryvdh\DomPDF\Facade\Pdf;
// Tipe query builder Eloquent
use Illuminate\Database\Eloquent\Builder;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response umum (PDF)
use Illuminate\Http\Response;
// Helper tanggal
use Illuminate\Support\Carbon;
// Ekspor Excel
use Maatwebsite\Excel\Facades\Excel;
// Tipe response unduhan file
use Symfony\Component\HttpFoundation\BinaryFileResponse;
// Tipe response halaman view
use Illuminate\View\View;

// Modul Penyalahgunaan Internet: rekap kasus, Form Penyalahgunaan Internet, buka kunci/blokir, ekspor Excel & PDF.
// Terpisah dari laporan maintenance (tidak ada hubungan dengan tiket)
class PenyalahgunaanController extends Controller
{
    // Relasi yang selalu dimuat untuk daftar / ekspor (hindari N+1)
    private const RELASI = ['unit:id,nama', 'perangkat:id,nama', 'penindak:id,name', 'pemverifikasi:id,name', 'pembuka:id,name'];

    // Daftar & rekap kasus: filter periode, unit, status, cari; 25 per halaman. Kasus yang belum dibuka di atas
    public function index(Request $request): View
    {
        // Query sesuai filter
        $kueri = $this->kueri($request);

        // Jumlah per status dalam filter yang sama (1 query GROUP BY)
        $perStatus = (clone $kueri)->toBase()->reorder()->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status');

        // Tampilkan view
        return view('penyalahgunaan::penyalahgunaan.index', [
            // Kasus per halaman
            'daftar' => (clone $kueri)->with(self::RELASI)->paginate(25)->withQueryString(),
            // Ringkasan
            'ringkasan' => [
                // Total kasus dalam filter
                'total' => (int) $perStatus->sum(),
                // Masih terkunci
                'aktif' => (int) ($perStatus['aktif'] ?? 0),
                // Siap dibuka
                'terverifikasi' => (int) ($perStatus['terverifikasi'] ?? 0),
                // Sudah dibuka
                'dibuka' => (int) ($perStatus['dibuka'] ?? 0),
                // IP berbeda
                'ip' => (clone $kueri)->toBase()->reorder()->distinct()->count('alamat_ip'),
            ],
            // Pilihan filter unit
            'daftarUnit' => Unit::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Detail kasus + tombol buka (aktif hanya kalau form sudah diisi)
    public function show(FilterBuktiLogRequest $request, PenyalahgunaanInternet $kasus, SaringBuktiLog $saring): View
    {
        // Muat relasi
        $kasus->load([...self::RELASI, 'peringatan:id,judul,pesan,status']);

        // Tampilkan view + Bukti log DNS yang sudah disaring (filter sama dengan halaman Log DNS, 4 Des 2026)
        return view('penyalahgunaan::penyalahgunaan.show', ['kasus' => $kasus, 'bukti' => $saring->siapkan($kasus->log_dns, $request->validated())]);
    }

    // Form Penyalahgunaan Internet (izin ubah). Kasus yang sudah dibuka tidak bisa diubah
    public function edit(PenyalahgunaanInternet $kasus): View|RedirectResponse
    {
        // Sudah dibuka: kembali ke detail
        if ($kasus->status === 'dibuka') {
            // Pesan
            return redirect()->route('penyalahgunaan.show', $kasus)->with('gagal', 'Kasus sudah dibuka, form tidak bisa diubah lagi.');
        }

        // Tampilkan form
        return view('penyalahgunaan::penyalahgunaan.form', ['kasus' => $kasus->load('perangkat:id,nama'), 'daftarUnit' => Unit::where('is_active', true)->orderBy('nama')->get(['id', 'nama'])]);
    }

    // Simpan form: status jadi terverifikasi → tombol buka aktif
    public function update(VerifikasiRequest $request, PenyalahgunaanInternet $kasus): RedirectResponse
    {
        // Sudah dibuka: tolak
        if ($kasus->status === 'dibuka') {
            // Pesan
            return redirect()->route('penyalahgunaan.show', $kasus)->with('gagal', 'Kasus sudah dibuka, form tidak bisa diubah lagi.');
        }

        // Data valid tanpa file
        $data = collect($request->validated())->except('foto')->all();
        // Foto baru: kompres ke lebar maks. 1280 px, simpan di penyalahgunaan/YYYY-MM/, hapus foto lama
        if ($request->hasFile('foto')) {
            // Simpan foto baru
            $data['foto'] = FotoKompres::simpan($request->file('foto'), 'penyalahgunaan');
            // Hapus foto lama
            FotoKompres::hapus($kasus->foto);
        }

        // Simpan form + status terverifikasi + petugas pengisi
        $kasus->update([...$data, 'status' => 'terverifikasi', 'diverifikasi_oleh' => $request->user()->id, 'diverifikasi_at' => now()]);

        // Ke detail: tombol buka sekarang aktif
        return redirect()->route('penyalahgunaan.show', $kasus)->with('sukses', 'Form Penyalahgunaan Internet tersimpan. Tombol "Buka kunci & blokir" sekarang aktif.');
    }

    // Buka kunci layar + hapus blokir MikroTik (izin ubah; hanya kalau form sudah diisi)
    public function buka(Request $request, PenyalahgunaanInternet $kasus, Penindakan $penindakan): RedirectResponse
    {
        // Jalankan
        $hasil = $penindakan->buka($kasus, $request->user());

        // Pesan hijau / merah
        return redirect()->route('penyalahgunaan.show', $kasus)->with($hasil['berhasil'] ? 'sukses' : 'gagal', $hasil['berhasil'] ? $hasil['pesan'] : $hasil['galat']);
    }

    // Ekspor Excel sesuai filter halaman (izin ekspor)
    public function excel(Request $request): BinaryFileResponse
    {
        // Kasus sesuai filter
        $daftar = $this->kueri($request)->with(self::RELASI)->get();
        // Baris Excel
        $baris = $daftar->values()->map(fn (PenyalahgunaanInternet $k, int $i) => [
            // No
            $i + 1,
            // Waktu ditindak
            $k->ditindak_at?->format('Y-m-d H:i'),
            // IP
            $k->alamat_ip,
            // MAC
            $k->mac,
            // Nama perangkat
            $k->nama_perangkat,
            // Temuan
            $k->temuan,
            // Tindakan
            $k->label_tindakan,
            // Status
            $k->label_status,
            // NIK / NIP
            $k->nik,
            // Nama
            $k->nama,
            // Unit
            $k->unit?->nama,
            // Keterangan
            $k->keterangan,
            // Petugas menindak
            $k->penindak?->name,
            // Pengisi form
            $k->pemverifikasi?->name,
            // Pembuka
            $k->pembuka?->name,
            // Waktu dibuka
            $k->dibuka_at?->format('Y-m-d H:i'),
        ])->all();

        // Unduh file .xlsx
        return Excel::download(new TabelSheet('Penyalahgunaan Internet', ['No', 'Waktu ditindak', 'IP', 'MAC', 'Perangkat / user', 'Temuan', 'Tindakan', 'Status', 'NIK / NIP', 'Nama', 'Unit', 'Keterangan', 'Ditindak oleh', 'Form diisi oleh', 'Dibuka oleh', 'Waktu dibuka'], $baris), 'penyalahgunaan-internet-'.now()->format('Ymd-His').'.xlsx');
    }

    // Cetak rekap PDF ber-kop RS sesuai filter halaman (izin cetak)
    public function pdf(Request $request): Response
    {
        // Kasus sesuai filter
        $daftar = $this->kueri($request)->with(self::RELASI)->get();

        // PDF A4 mendatar
        return Pdf::loadView('penyalahgunaan::pdf.rekap', [
            // Kasus
            'daftar' => $daftar,
            // Keterangan filter
            'keteranganFilter' => $this->keteranganFilter($request),
            // Jumlah per status
            'perStatus' => $daftar->countBy('status'),
            // Akun yang mencetak
            'pembuat' => $request->user(),
        ])->setPaper('a4', 'landscape')->stream('penyalahgunaan-internet-'.now()->format('Ymd-His').'.pdf');
    }

    // Cetak Surat Pernyataan untuk satu kasus (izin cetak). Hanya bisa kalau Form sudah diisi (butuh Nama/NIK/Unit).
    // Nomor surat dibuat sekali lalu disimpan (reset ke 001 tiap bulan), jadi cetak ulang tetap bernomor sama.
    public function suratPdf(FilterBuktiLogRequest $request, PenyalahgunaanInternet $kasus, SaringBuktiLog $saring): Response|RedirectResponse
    {
        // Form belum diisi: surat tidak bisa dibuat
        if (! $kasus->diverifikasi_at) {
            // Kembali ke detail dengan pesan
            return redirect()->route('penyalahgunaan.show', $kasus)->with('gagal', 'Isi Form Penyalahgunaan Internet dulu sebelum mencetak Surat Pernyataan.');
        }

        // Pastikan kasus sudah punya nomor surat (buat kalau belum)
        $kasus->pastikanNomorSurat();
        // Muat unit pelaku untuk badan surat
        $kasus->load('unit:id,nama');

        // PDF A4 tegak, aliran di browser (nama berkas memuat nomor surat yang aman untuk nama file)
        // Lampiran log DNS mengikuti filter Bukti log DNS di Detail kasus (dikirim lewat alamat tombol cetak)
        return Pdf::loadView('penyalahgunaan::pdf.surat-pernyataan', ['kasus' => $kasus, 'bukti' => $saring->siapkan($kasus->log_dns, $request->validated())])
            ->setPaper('a4', 'portrait')
            ->stream('surat-pernyataan-'.str_replace('/', '-', (string) $kasus->nomor_surat).'.pdf');
    }

    // Unggah berkas Surat Pernyataan yang sudah TTD basah (izin ubah). Satu berkas per kasus, bisa diganti.
    public function unggahSurat(SuratRequest $request, PenyalahgunaanInternet $kasus): RedirectResponse
    {
        // Simpan berkas baru di storage/app/public/penyalahgunaan/surat/YYYY-MM/ (nama acak, ekstensi asli dipertahankan)
        $path = $request->file('file_surat')->store('penyalahgunaan/surat/'.now()->format('Y-m'), 'public');

        // Hapus berkas lama kalau ada (ganti)
        if ($kasus->file_surat) {
            // Hapus dari disk public
            Storage::disk('public')->delete($kasus->file_surat);
        }

        // Simpan path + pengunggah + waktu
        $kasus->update(['file_surat' => $path, 'surat_oleh' => $request->user()->id, 'surat_at' => now()]);

        // Kembali ke detail
        return redirect()->route('penyalahgunaan.show', $kasus)->with('sukses', 'Surat Pernyataan (TTD basah) tersimpan sebagai bukti fisik kasus ini.');
    }

    // Hapus kasus Penyalahgunaan Internet (soft delete; izin hapus). Berkas foto/surat tetap aman.
    // Jika kasus masih memiliki kunci layar aktif, peringatan layar dihentikan supaya PC tidak terkunci selamanya.
    public function destroy(PenyalahgunaanInternet $kasus): RedirectResponse
    {
        // Simpan info untuk pesan hasil
        $ip = $kasus->alamat_ip;
        // Cek apakah kasus masih punya blokir MikroTik yang belum dibuka
        $masihDiblokir = $kasus->status !== 'dibuka' && (bool) $kasus->blokir_jenis;

        // Jalankan dalam satu transaksi
        DB::transaction(function () use ($kasus) {
            // Hentikan kunci layar yang masih aktif (kalau ada) agar PC tidak terkunci permanen
            if ($kasus->peringatan_klien_id) {
                // Tandai dihentikan
                PeringatanKlien::whereKey($kasus->peringatan_klien_id)
                    ->where('status', '!=', 'dihentikan')
                    ->update(['status' => 'dihentikan', 'dihentikan_at' => now(), 'updated_at' => now()]);
            }
            // Soft delete kasus
            $kasus->delete();
        });

        // Pesan sukses (+ pengingat jika rule blokir MikroTik sebelumnya belum dibuka)
        $pesan = "Kasus {$ip} berhasil dihapus."
            .($masihDiblokir ? ' Catatan: pastikan rule blokir di MikroTik sudah tidak aktif.' : '');

        // Kembali ke tampilan utama daftar kasus
        return redirect()->route('penyalahgunaan.index')->with('sukses', $pesan);
    }

    // Query kasus sesuai filter (dipakai daftar, Excel, PDF supaya hasilnya selalu sama)
    protected function kueri(Request $request): Builder
    {
        // Mulai query
        return PenyalahgunaanInternet::query()
            // Dari tanggal (ditindak)
            ->when($this->tanggal($request->query('dari')), fn ($q, Carbon $t) => $q->where('ditindak_at', '>=', $t->startOfDay()))
            // Sampai tanggal
            ->when($this->tanggal($request->query('sampai')), fn ($q, Carbon $t) => $q->where('ditindak_at', '<=', $t->endOfDay()))
            // Unit
            ->when($request->integer('unit_id'), fn ($q, int $id) => $q->where('unit_id', $id))
            // Status
            ->when(array_key_exists((string) $request->query('status'), PenyalahgunaanInternet::STATUS), fn ($q) => $q->where('status', $request->query('status')))
            // Cari di IP, MAC, nama perangkat, NIK, nama, temuan
            ->cari($request->query('cari'), ['alamat_ip', 'mac', 'nama_perangkat', 'nik', 'nama', 'temuan'])
            // Belum dibuka di atas, lalu terbaru
            ->orderByRaw("CASE status WHEN 'aktif' THEN 0 WHEN 'terverifikasi' THEN 1 ELSE 2 END")
            // Terbaru
            ->orderByDesc('ditindak_at')->orderByDesc('id');
    }

    // Baca tanggal Y-m-d dari filter (null kalau kosong / salah format)
    protected function tanggal(?string $nilai): ?Carbon
    {
        // Format harus Y-m-d
        return $nilai && preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) ? Carbon::createFromFormat('Y-m-d', $nilai) : null;
    }

    // Kalimat filter untuk judul PDF, mis. "1 Nov 2026 – 30 Nov 2026 · Unit IGD · Status Terkunci"
    protected function keteranganFilter(Request $request): string
    {
        // Bagian kalimat
        $bagian = [];
        // Periode
        $dari = $this->tanggal($request->query('dari'));
        $sampai = $this->tanggal($request->query('sampai'));
        // Ada periode
        if ($dari || $sampai) {
            // Tambah
            $bagian[] = ($dari ? Format::tanggal($dari) : 'awal').' – '.($sampai ? Format::tanggal($sampai) : 'sekarang');
        }
        // Unit
        if ($request->integer('unit_id')) {
            // Tambah
            $bagian[] = 'Unit '.(Unit::whereKey($request->integer('unit_id'))->value('nama') ?? '-');
        }
        // Status
        if (isset(PenyalahgunaanInternet::STATUS[(string) $request->query('status')])) {
            // Tambah
            $bagian[] = 'Status '.PenyalahgunaanInternet::STATUS[$request->query('status')]['label'];
        }
        // Kata kunci
        if (filled($request->query('cari'))) {
            // Tambah
            $bagian[] = 'Cari "'.$request->query('cari').'"';
        }

        // Gabung (tanpa filter = semua kasus)
        return $bagian ? implode(' · ', $bagian) : 'Semua kasus';
    }
}
