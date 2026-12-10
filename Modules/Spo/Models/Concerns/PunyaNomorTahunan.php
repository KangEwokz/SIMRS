<?php

// Lokasi trait model modul SPO
namespace Modules\Spo\Models\Concerns;

// Tanggal
use Illuminate\Support\Carbon;
// Query builder & transaksi
use Illuminate\Support\Facades\DB;

// Nomor dokumen urut per tahun (SPO & Formulir, langkah 12.1):
//   - kosong di form  → nomor otomatis = nomor urut terbesar tahun itu + 1 (termasuk nomor lama yang diketik & yang dihapus)
//   - diketik (dokumen lama) → disimpan apa adanya; angka pertama = nomor urut, 4 angka terakhir = tahun
// Model pemakai wajib punya kolom tahun, nomor_urut, nomor, dan method static susunNomor(int $urut, Carbon $tanggal, array $data = []).
// Hitungan bisa dipisah per kelompok (mis. arsip formulir per jenis) dengan menimpa lingkupNomor() (langkah 13.11).
trait PunyaNomorTahunan
{
    // Angka bulan (1–12) ke angka Romawi
    public static function bulanRomawi(int $bulan): string
    {
        // Daftar Romawi
        return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$bulan];
    }

    // Kolom pemisah hitungan nomor (bawaan: satu hitungan per tahun untuk seluruh tabel)
    protected static function lingkupNomor(array $data): array
    {
        // Tidak dipisah
        return [];
    }

    // Nomor urut otomatis berikutnya (terbesar + 1 di tahun & lingkup itu, termasuk yang dihapus supaya tidak dipakai ulang)
    protected static function urutBerikut(int $tahun, array $lingkup, ?int $kecualiId = null): int
    {
        // Terbesar + 1 (baris yang sedang dinomori ulang tidak ikut dihitung)
        return (int) static::withTrashed()->where('tahun', $tahun)->where($lingkup)->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))->max('nomor_urut') + 1;
    }

    // Simpan baris baru bernomor. $nomorManual kosong = nomor otomatis berdasarkan $tanggal (bulan Romawi & tahun)
    public static function simpanBernomor(array $data, Carbon $tanggal, ?string $nomorManual = null): static
    {
        // Satu transaksi supaya dua penyimpanan bersamaan tidak mendapat nomor sama
        return DB::transaction(function () use ($data, $tanggal, $nomorManual) {
            // Kunci khusus tabel ini sampai transaksi selesai (antre)
            DB::select('SELECT pg_advisory_xact_lock(?)', [crc32((new static())->getTable().'-nomor')]);

            // Nomor diketik (dokumen lama)
            if (filled($nomorManual)) {
                // Rapikan spasi
                $nomor = trim(preg_replace('/\s+/', ' ', $nomorManual));

                // Simpan apa adanya; urut & tahun dibaca dari nomornya
                return static::buatBaris($data + ['nomor' => $nomor, 'nomor_urut' => static::urutDariNomor($nomor), 'tahun' => static::tahunDariNomor($nomor) ?? $tanggal->year]);
            }

            // Nomor urut berikutnya di tahun (dan lingkup, mis. jenis formulir) itu
            $urut = static::urutBerikut($tanggal->year, static::lingkupNomor($data));

            // Simpan dengan nomor otomatis
            return static::buatBaris($data + ['nomor' => static::susunNomor($urut, $tanggal, $data), 'nomor_urut' => $urut, 'tahun' => $tanggal->year]);
        });
    }

    // Simpan baris baru (forceFill: kolom nomor, nomor_urut, tahun sengaja tidak ada di $fillable supaya tidak bisa diisi dari form)
    private static function buatBaris(array $kolom): static
    {
        // Model baru
        $model = new static();
        // Isi semua kolom lalu simpan
        $model->forceFill($kolom)->save();

        // Model tersimpan
        return $model;
    }

    // Beri nomor otomatis baru untuk baris yang SUDAH ada (mis. jenis / tahun diubah saat Ubah), lalu simpan
    public function nomoriUlang(Carbon $tanggal): void
    {
        // Satu transaksi + kunci yang sama dengan simpanBernomor
        DB::transaction(function () use ($tanggal) {
            // Antre
            DB::select('SELECT pg_advisory_xact_lock(?)', [crc32($this->getTable().'-nomor')]);
            // Data baris ini (untuk lingkup & susunan nomor)
            $data = $this->getAttributes();
            // Nomor urut berikutnya
            $urut = static::urutBerikut($tanggal->year, static::lingkupNomor($data), $this->getKey());
            // Isi nomor baru lalu simpan
            $this->forceFill(['nomor' => static::susunNomor($urut, $tanggal, $data), 'nomor_urut' => $urut, 'tahun' => $tanggal->year])->save();
        });
    }

    // Perbarui nomor diketik saat Ubah (urut & tahun ikut dibaca ulang)
    public function gantiNomor(string $nomor): void
    {
        // Rapikan spasi
        $nomor = trim(preg_replace('/\s+/', ' ', $nomor));
        // Simpan
        $this->forceFill(['nomor' => $nomor, 'nomor_urut' => static::urutDariNomor($nomor), 'tahun' => static::tahunDariNomor($nomor) ?? $this->tahun]);
    }

    // Angka pertama di nomor, mis. "012/SPO/..." → 12, "FORM-3/..." → 3 (null kalau tidak ada angka)
    public static function urutDariNomor(string $nomor): ?int
    {
        // Cari angka pertama
        return preg_match('/(\d+)/', $nomor, $m) ? (int) $m[1] : null;
    }

    // Tahun = 4 angka di akhir nomor, mis. ".../IX/2026" → 2026 (null kalau tidak ada)
    public static function tahunDariNomor(string $nomor): ?int
    {
        // Cari 4 angka terakhir yang masuk akal sebagai tahun
        return preg_match('/((?:19|20)\d{2})\D*$/', $nomor, $m) ? (int) $m[1] : null;
    }
}
