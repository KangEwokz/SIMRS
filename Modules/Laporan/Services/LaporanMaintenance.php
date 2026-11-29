<?php

// Lokasi class layanan (service) aplikasi
namespace Modules\Laporan\Services;

// Enum jenis proses (urutan tampil)
use App\Enums\JenisProses;
// Enum status tiket (urutan tampil)
use App\Enums\StatusTiket;
// Model tiket
use Modules\Maintenance\Models\TiketMaintenance;
// Query builder dasar (tanpa model)
use Illuminate\Database\Query\Builder;
// Helper tanggal
use Illuminate\Support\Carbon;
// Kumpulan data (collection)
use Illuminate\Support\Collection;

// Hitung semua rekap laporan bulanan maintenance (CLAUDE.md bagian 7).
// Semua rekap memakai filter panggil_at yang SAMA (rentang 1 bulan), dan dihitung dengan GROUP BY di database,
// sehingga total setiap rekap selalu identik.
class LaporanMaintenance
{
    // Tanggal 1 bulan terpilih jam 00:00
    public readonly Carbon $awal;

    // Simpanan hasil ringkasan & per status, supaya tidak dihitung ulang saat dipakai beberapa kali
    // (mis. Excel memakai ringkasan di beberapa sheet)
    private array $simpanan = [];

    // Simpan tahun dan bulan terpilih
    public function __construct(public readonly int $tahun, public readonly int $bulan)
    {
        // Awal bulan terpilih
        $this->awal = Carbon::create($tahun, $bulan, 1, 0, 0, 0);
    }

    // Nama bulan + tahun, mis. "Oktober 2026"
    public function namaPeriode(): string
    {
        // Nama bulan bahasa Indonesia
        return $this->awal->translatedFormat('F Y');
    }

    // Query dasar: tiket (tanpa yang dihapus) yang dipanggil di bulan terpilih
    private function dasar(?Carbon $awal = null): Builder
    {
        // Awal rentang (bawaan: bulan terpilih)
        $awal ??= $this->awal;

        // toBase(): pakai query builder biasa, tetapi scope soft delete tetap diterapkan
        return TiketMaintenance::query()->toBase()
            // panggil_at >= awal bulan
            ->where('tiket_maintenance.panggil_at', '>=', $awal)
            // panggil_at < awal bulan berikutnya
            ->where('tiket_maintenance.panggil_at', '<', $awal->copy()->addMonth());
    }

    // Ringkasan angka: total, per status, bulan lalu, rata-rata respon dan penyelesaian (menit)
    public function ringkasan(): array
    {
        // Sudah pernah dihitung: pakai hasil yang tersimpan
        return $this->simpanan['ringkasan'] ??= $this->hitungRingkasan();
    }

    // Hitung ringkasan (dipanggil sekali per objek oleh ringkasan())
    private function hitungRingkasan(): array
    {
        // Jumlah per status
        $status = $this->perStatus();
        // Total tiket bulan ini
        $total = (int) $status->sum();

        // Kumpulan angka ringkasan
        return [
            // Total tiket
            'total' => $total,
            // Jumlah selesai
            'selesai' => $status['selesai'],
            // Jumlah dikerjakan
            'dikerjakan' => $status['dikerjakan'],
            // Jumlah antri
            'antri' => $status['antri'],
            // Persen selesai (0 kalau tidak ada tiket)
            'persenSelesai' => $total ? (int) round($status['selesai'] / $total * 100) : 0,
            // Total bulan sebelumnya, untuk perbandingan
            'totalBulanLalu' => $this->dasar($this->awal->copy()->subMonth())->count(),
            // Rata-rata menit panggil → mulai (tiket yang sudah mulai)
            'rataRespon' => $this->rataMenit('panggil_at', 'mulai_at'),
            // Rata-rata menit mulai → selesai (tiket yang sudah selesai)
            'rataSelesai' => $this->rataMenit('mulai_at', 'selesai_at'),
        ];
    }

    // Rata-rata selisih menit antara dua kolom waktu (dihitung di PostgreSQL: selisih detik / 60)
    private function rataMenit(string $dari, string $sampai): ?float
    {
        // Hanya tiket yang kedua kolomnya terisi
        $rata = $this->dasar()->whereNotNull($dari)->whereNotNull($sampai)
            // Rata-rata selisih menit. EXTRACT(EPOCH ...) = selisih dalam detik; TRUNC = menit penuh (sama dengan TIMESTAMPDIFF MySQL lama)
            ->selectRaw("AVG(TRUNC(EXTRACT(EPOCH FROM ({$sampai} - {$dari})) / 60)) AS rata")
            // Ambil satu nilai
            ->value('rata');

        // null kalau tidak ada data, selain itu angka desimal
        return $rata === null ? null : (float) $rata;
    }

    // Rekap per unit pemanggil (GROUP BY unit_id)
    public function perUnit(): Collection
    {
        // Gabung ke tabel units, kelompokkan per unit
        return $this->rekapMaster('units', 'unit_id');
    }

    // Rekap per perangkat (GROUP BY perangkat_id)
    public function perPerangkat(): Collection
    {
        // Gabung ke tabel perangkat
        return $this->rekapMaster('perangkat', 'perangkat_id');
    }

    // Rekap per kategori perbaikan (GROUP BY kategori_perbaikan_id)
    public function perKategori(): Collection
    {
        // Gabung ke tabel kategori_perbaikan
        return $this->rekapMaster('kategori_perbaikan', 'kategori_perbaikan_id');
    }

    // Rekap per petugas (GROUP BY petugas_id)
    public function perPetugas(): Collection
    {
        // Gabung ke tabel petugas
        return $this->rekapMaster('petugas', 'petugas_id');
    }

    // Rekap jumlah tiket per baris master: hasil [{nama, jumlah}] urut terbanyak
    private function rekapMaster(string $tabel, string $kolomFk): Collection
    {
        // Query dasar bulan ini
        return $this->dasar()
            // Gabung ke tabel master (termasuk master yang sudah dihapus, supaya total tetap sama)
            ->join($tabel, "{$tabel}.id", '=', "tiket_maintenance.{$kolomFk}")
            // Nama master dan jumlah tiket
            ->selectRaw("{$tabel}.nama AS nama, COUNT(*) AS jumlah")
            // Kelompokkan per baris master
            ->groupBy("{$tabel}.id", "{$tabel}.nama")
            // Terbanyak di atas, lalu urut nama
            ->orderByDesc('jumlah')->orderBy('nama')
            // Ambil hasil
            ->get()
            // Ubah jumlah menjadi angka bulat
            ->map(fn ($baris) => (object) ['nama' => $baris->nama, 'jumlah' => (int) $baris->jumlah]);
    }

    // Rekap per status (GROUP BY status): ['antri' => n, 'dikerjakan' => n, 'selesai' => n], status kosong = 0
    public function perStatus(): Collection
    {
        // Hitung per status di database (sekali per objek, hasilnya disimpan)
        $hasil = $this->simpanan['status'] ??= $this->dasar()->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status');

        // Susun sesuai urutan enum, isi 0 untuk status yang tidak ada
        return collect(StatusTiket::cases())->mapWithKeys(fn (StatusTiket $s) => [$s->value => (int) ($hasil[$s->value] ?? 0)]);
    }

    // Rekap per jenis proses: [label => n] untuk jenis yang ada tiketnya
    public function perJenisProses(): Collection
    {
        // Hitung per jenis proses di database
        $hasil = $this->dasar()->selectRaw('jenis_proses, COUNT(*) AS jumlah')->groupBy('jenis_proses')->pluck('jumlah', 'jenis_proses');

        // Susun sesuai urutan enum, hanya jenis yang punya tiket, kunci = label
        return collect(JenisProses::cases())
            // Buang jenis yang tidak ada tiketnya
            ->filter(fn (JenisProses $j) => isset($hasil[$j->value]))
            // Label => jumlah
            ->mapWithKeys(fn (JenisProses $j) => [$j->label() => (int) $hasil[$j->value]]);
    }

    // Total per bulan Jan–Des untuk tahun terpilih (GROUP BY bulan dari panggil_at): [1 => n, ..., 12 => n]
    public function perBulan(): Collection
    {
        // Awal tahun terpilih
        $awalTahun = Carbon::create($this->tahun, 1, 1, 0, 0, 0);

        // Hitung per bulan di database
        $hasil = TiketMaintenance::query()->toBase()
            // Rentang 1 tahun (memakai index panggil_at)
            ->where('panggil_at', '>=', $awalTahun)->where('panggil_at', '<', $awalTahun->copy()->addYear())
            // Nomor bulan (EXTRACT = fungsi PostgreSQL, ::int supaya hasilnya bilangan bulat) dan jumlah tiket
            ->selectRaw('EXTRACT(MONTH FROM panggil_at)::int AS bulan, COUNT(*) AS jumlah')
            // Kelompokkan per bulan
            ->groupByRaw('EXTRACT(MONTH FROM panggil_at)::int')
            // Hasil: [nomor bulan => jumlah]
            ->pluck('jumlah', 'bulan');

        // Isi 12 bulan, 0 untuk bulan tanpa tiket
        return collect(range(1, 12))->mapWithKeys(fn (int $b) => [$b => (int) ($hasil[$b] ?? 0)]);
    }

    // Top 10 aset paling sering diperbaiki bulan ini: [{kode_asset, jenis, merk, unit, jumlah}]
    public function topAset(): Collection
    {
        // Query dasar bulan ini, hanya tiket yang punya aset
        return $this->dasar()->whereNotNull('tiket_maintenance.asset_id')
            // Gabung ke tabel aset
            ->join('assets', 'assets.id', '=', 'tiket_maintenance.asset_id')
            // Gabung ke unit pemilik aset
            ->join('units', 'units.id', '=', 'assets.unit_id')
            // Kolom yang ditampilkan + jumlah tiket
            ->selectRaw('assets.kode_asset, assets.jenis, assets.merk, units.nama AS unit, COUNT(*) AS jumlah')
            // Kelompokkan per aset
            ->groupBy('assets.id', 'assets.kode_asset', 'assets.jenis', 'assets.merk', 'units.nama')
            // Terbanyak di atas, lalu kode
            ->orderByDesc('jumlah')->orderBy('assets.kode_asset')
            // Maksimal 10
            ->limit(10)
            // Ambil hasil
            ->get();
    }

    // Daftar tiket mentah bulan ini (untuk lampiran PDF dan sheet Excel), relasi sudah di-load
    public function daftarTiket(): Collection
    {
        // Tiket bulan ini dengan relasi yang dicetak
        return TiketMaintenance::query()
            // Rentang bulan terpilih
            ->bulan($this->awal->format('Y-m'))
            // Eager load relasi
            ->with(['unit:id,nama', 'perangkat:id,nama', 'kategoriPerbaikan:id,nama', 'petugas:id,nama', 'asset:id,kode_asset'])
            // Urut waktu panggil
            ->orderBy('panggil_at')
            // Ambil semua
            ->get();
    }
}
