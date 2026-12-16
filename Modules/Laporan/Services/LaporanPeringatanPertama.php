<?php

// Lokasi layanan rekap modul Laporan
namespace Modules\Laporan\Services;

// Query builder Eloquent
use Illuminate\Database\Eloquent\Builder;
// Model riwayat Peringatan Pertama (tabel pengingat_klien, terpisah total dari penyalahgunaan_internet)
use Modules\Monitoring\Models\PengingatKlien;
// Pembantu periode rentang tanggal awal – akhir
use Modules\Laporan\Support\Periode;

// Layanan rekap Laporan Peringatan Pertama Penyalahgunaan Internet (Tahap 14.6).
// Membaca HANYA dari tabel pengingat_klien (jaminan 0 perubahan pada Modul Penyalahgunaan & Kunci Layar).
class LaporanPeringatanPertama
{
    // Kata kunci pencarian opsional (nama perangkat, IP address, atau temuan URL)
    public readonly string $cari;

    // Simpan periode laporan dan kata kunci pencarian
    public function __construct(public readonly Periode $periode, ?string $cari = null)
    {
        // Rapikan spasi awal/akhir
        $this->cari = trim((string) $cari);
    }

    // Label periode untuk judul halaman, Excel, dan PDF (mis. "17 Des 2026" atau "Desember 2026")
    public function namaPeriode(): string
    {
        // Ambil format nama dari objek Periode
        return $this->periode->nama();
    }

    // Query dasar sesuai rentang tanggal diperingati_at (memakai index) + pencarian opsional (ilike PostgreSQL)
    public function queryDasar(): Builder
    {
        // Filter rentang [awal 00:00, besoknya akhir 00:00) agar index diperingati_at terpakai optimal
        $query = PengingatKlien::query()
            ->where('diperingati_at', '>=', $this->periode->awal)
            ->where('diperingati_at', '<', $this->periode->setelah());

        // Jika ada kata kunci pencarian, cocokkan di nama perangkat, alamat IP, atau temuan URL
        if ($this->cari !== '') {
            // Amankan karakter khusus LIKE (% _ \)
            $pola = '%'.addcslashes($this->cari, '%_\\').'%';
            // Pencarian tanpa beda huruf (ilike PostgreSQL)
            $query->where(function (Builder $q) use ($pola) {
                // Cocok di nama perangkat
                $q->where('nama_perangkat', 'ilike', $pola)
                    // Atau alamat IP
                    ->orWhere('alamat_ip', 'ilike', $pola)
                    // Atau temuan URL
                    ->orWhere('temuan', 'ilike', $pola);
            });
        }

        // Kembalikan builder
        return $query;
    }

    // Ringkasan angka periode ini dalam 1 query agregasi di database (bukan di PHP)
    public function ringkasan(): array
    {
        // Hitung total, jumlah IP unik, selesai ditonton, dan masih aktif sekaligus
        $baris = $this->queryDasar()
            ->toBase()
            ->selectRaw(
                'COUNT(*) AS total, '
                .'COUNT(DISTINCT alamat_ip) AS jumlah_ip, '
                ."SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai, "
                ."SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) AS aktif"
            )
            ->first();

        // Kembalikan array angka bulat
        return [
            // Total peringatan pertama dikirim
            'total' => (int) ($baris->total ?? 0),
            // Jumlah perangkat / IP berbeda yang diperingati
            'jumlah_ip' => (int) ($baris->jumlah_ip ?? 0),
            // Jumlah peringatan yang sudah selesai ditonton (00:00)
            'selesai' => (int) ($baris->selesai ?? 0),
            // Jumlah peringatan yang masih aktif menunggu selesai ditonton
            'aktif' => (int) ($baris->aktif ?? 0),
        ];
    }

    // Query daftar rincian untuk tabel halaman (paginate 25), Excel, dan PDF (terbaru di atas)
    public function queryDaftar(): Builder
    {
        // Pilih kolom yang dibutuhkan laporan, urut terbaru dulu
        return $this->queryDasar()
            ->select([
                'id',
                'nama_perangkat',
                'alamat_ip',
                'diperingati_at',
                'temuan',
                'status',
                'durasi_detik',
                'sisa_detik',
            ])
            ->orderByDesc('diperingati_at')
            ->orderByDesc('id');
    }
}
