<?php

// Lokasi class layanan laporan
namespace Modules\Laporan\Services;

// Periode laporan + jalan pintas awal/akhir
use Modules\Laporan\Services\Concerns\PunyaPeriode;
// Koleksi
use Illuminate\Support\Collection;
// Facade database (query rekap)
use Illuminate\Support\Facades\DB;
// Model surat keluar
use Modules\SuratKeluar\Models\SuratKeluar;

// Rekap Laporan Surat Keluar (R10 7 Des 2026, bagian A): jumlah surat per jenis, tren per bulan per jenis, daftar surat
// + kondisi tracking Tindak Lanjut SPA. Periode = tanggal surat. GROUP BY di database.
// Isi bagian laporan disusun LaporanRekapIt::suratKeluar() supaya Laporan Surat Keluar dan Rekap IT persis sama.
class LaporanSuratKeluar
{
    // Periode (rentang tanggal awal – akhir), $awal, $akhir, namaPeriode()
    use PunyaPeriode;

    // Hasil perJenis (disimpan supaya tidak dihitung dua kali)
    private ?Collection $simpanJenis = null;

    // Query dasar surat keluar periode ini (alias s)
    private function querySurat()
    {
        // Tidak terhapus, tanggal surat dalam rentang
        return DB::table('surat_keluar AS s')->whereNull('s.deleted_at')->whereBetween('s.tanggal', $this->periode->teks());
    }

    // Jumlah surat per jenis: semua jenis aktif + jenis nonaktif yang punya surat di periode ini, urut nama
    // Hasil: koleksi {id, nama, kode, jumlah}
    public function perJenis(): Collection
    {
        // Hitung sekali
        return $this->simpanJenis ??= DB::table('jenis_surat AS j')
            // Jumlah surat periode ini per jenis (subquery GROUP BY)
            ->leftJoinSub($this->querySurat()->selectRaw('s.jenis_surat_id, COUNT(*) AS jumlah')->groupBy('s.jenis_surat_id'), 'h', 'h.jenis_surat_id', '=', 'j.id')
            // Jenis yang tidak terhapus
            ->whereNull('j.deleted_at')
            // Aktif, atau nonaktif tapi ada suratnya
            ->where(fn ($q) => $q->where('j.is_active', true)->orWhereNotNull('h.jumlah'))
            // Kolom
            ->selectRaw('j.id, j.nama, j.kode, COALESCE(h.jumlah, 0) AS jumlah')
            // Urut nama
            ->orderBy('j.nama')->get()
            // Angka bulat
            ->map(function ($r) {
                // Jumlah jadi int
                $r->jumlah = (int) $r->jumlah;

                // Baris
                return $r;
            });
    }

    // Total surat periode ini
    public function total(): int
    {
        // Jumlah dari rekap per jenis (tanpa query lagi)
        return (int) $this->perJenis()->sum('jumlah');
    }

    // Tren per jenis: [kunci kelompok => [kode jenis => jumlah]] (kelompok mengikuti periode; untuk grafik bulanan pakai Periode::bulanan())
    public function trenPerJenis(): Collection
    {
        // Kunci kelompok dari tanggal surat
        $kunci = $this->periode->sqlTren('s.tanggal');

        // GROUP BY kelompok + jenis
        return $this->querySurat()->join('jenis_surat AS j', 'j.id', '=', 's.jenis_surat_id')
            ->selectRaw("{$kunci} AS kunci, j.kode, COUNT(*) AS jumlah")->groupByRaw("{$kunci}, j.kode")->get()
            // [kunci => [kode => jumlah]]
            ->groupBy('kunci')->map(fn ($g) => $g->mapWithKeys(fn ($r) => [$r->kode => (int) $r->jumlah]));
    }

    // Daftar surat periode ini (urut tanggal lalu nomor) dengan jenis + tindak lanjut SPA (hindari N+1)
    public function daftar(): Collection
    {
        // Surat + relasi yang ditampilkan
        return SuratKeluar::query()
            // Jenis (kode, pakai tindak lanjut) + baris tindak lanjut
            ->with(['jenis' => fn ($q) => $q->withTrashed()->select('id', 'nama', 'kode', 'pakai_tindak_lanjut'), 'tindakLanjut'])
            // Kolom yang dipakai
            ->select('id', 'jenis_surat_id', 'nomor', 'tanggal', 'perihal', 'tujuan', 'file_scan')
            // Rentang tanggal surat
            ->whereBetween('tanggal', $this->periode->teks())
            // Urut tanggal lalu id
            ->orderBy('tanggal')->orderBy('id')->get();
    }

    // Kondisi tracking satu surat untuk tabel: label posisi Tindak Lanjut SPA, "—" untuk jenis yang tidak dimonitor
    public static function kondisiTracking(SuratKeluar $surat): string
    {
        // Jenis tanpa tindak lanjut (SU, SP)
        if (! $surat->jenis?->pakai_tindak_lanjut) {
            // Strip
            return '—';
        }
        // Label posisi (belum ada baris = belum dikirim)
        [$label] = $surat->tindakLanjut?->statusLabel() ?? \Modules\SuratKeluar\Models\SuratKeluarTindakLanjut::labelKosong();
        // Selesai: hasil akhir (Realisasi / Tidak realisasi / Menggantung) + tanggal selesai
        if ($surat->tindakLanjut?->status === 'selesai') {
            // Hasil akhir dari status di PT (alur lengkap = Realisasi)
            $hasil = \Modules\SuratKeluar\Models\SuratKeluarTindakLanjut::STATUS_PT[$surat->tindakLanjut->status_pt][0] ?? 'Realisasi';
            // Tanggal selesai
            $tanggal = $surat->tindakLanjut->selesai_at?->translatedFormat('j M Y');

            // Mis. "SELESAI · Tidak realisasi (7 Des 2026)"
            return 'SELESAI · '.$hasil.($tanggal ? ' ('.$tanggal.')' : '');
        }
        // Estimasi realisasi (kalau sudah diisi dan masih berjalan)
        $estimasi = $surat->tindakLanjut?->estimasi_realisasi;

        // Label + estimasi
        return $label.($estimasi ? ' (estimasi '.$estimasi->translatedFormat('j M Y').')' : '');
    }
}
