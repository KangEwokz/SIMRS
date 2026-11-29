<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model aset
use Modules\Asset\Models\Asset;
// Model titik lokasi
use App\Models\TitikLokasi;
// Model unit
use App\Models\Unit;
// Class dasar seeder
use Illuminate\Database\Seeder;
// Helper tanggal
use Illuminate\Support\Carbon;

// Seeder 60 aset IT: 56 aset di 21 titik lokasi + 4 aset tanpa titik. Harus SETELAH TitikLokasiSeeder.
class AssetSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Kunci pengacak supaya hasil seeder selalu sama
        mt_srand(2026);

        // Pilihan merk + spesifikasi per jenis aset
        $model = [
            // Komputer
            'CPU' => [['HP', 'ProDesk 400 G7, Core i5, RAM 8 GB, SSD 256 GB'], ['Lenovo', 'ThinkCentre M70s, Core i5, RAM 8 GB, SSD 512 GB'], ['Dell', 'OptiPlex 3080, Core i3, RAM 8 GB, SSD 256 GB']],
            // Monitor
            'Monitor' => [['LG', '22MK430H 22 inci'], ['Samsung', 'S22R350 22 inci'], ['Dell', 'E2222H 21,5 inci']],
            // Printer kantor
            'Printer' => [['Epson', 'L3210 Ink Tank'], ['Brother', 'HL-L2370DN Laser']],
            // Printer struk
            'Printer Thermal' => [['Epson', 'TM-T82X Thermal 80 mm']],
            // Printer label obat / sampel
            'Printer Label' => [['Zebra', 'GC420t Label Barcode']],
            // TV untuk display
            'TV Display' => [['Samsung', 'Smart TV 43 inci']],
            // Komputer kecil untuk display
            'Mini PC' => [['Intel', 'NUC 11, Core i3, RAM 8 GB']],
        ];

        // Kategori per jenis
        $kategori = ['CPU' => 'Komputer', 'Monitor' => 'Komputer', 'Mini PC' => 'Komputer', 'Printer' => 'Printer', 'Printer Thermal' => 'Printer', 'Printer Label' => 'Printer', 'TV Display' => 'Display'];

        // Peran aset di titiknya per jenis
        $peran = ['CPU' => 'Main Unit', 'Mini PC' => 'Main Unit', 'Monitor' => 'Display', 'TV Display' => 'Display Antrian', 'Printer' => 'Printer', 'Printer Thermal' => 'Printer Struk', 'Printer Label' => 'Printer Label'];

        // Isi aset setiap titik (kode titik => daftar jenis aset)
        $isiTitik = [
            // Front Office
            'FO-LKT-01' => ['CPU', 'Monitor', 'Printer Thermal'], 'FO-LKT-02' => ['CPU', 'Monitor', 'Printer Thermal'],
            'FO-LKT-03' => ['CPU', 'Monitor', 'Printer Thermal'], 'FO-INF-01' => ['CPU', 'Monitor'],
            // IGD
            'IGD-TRS-01' => ['CPU', 'Monitor', 'Printer'], 'IGD-NRS-01' => ['CPU', 'Monitor', 'Printer'],
            // Poliklinik
            'POL-ANT-01' => ['Mini PC', 'TV Display'], 'POL-DKT-01' => ['CPU', 'Monitor'], 'POL-DKT-02' => ['CPU', 'Monitor'],
            // Farmasi
            'FRJ-PLY-01' => ['CPU', 'Monitor', 'Printer Label'], 'FRI-PLY-01' => ['CPU', 'Monitor', 'Printer'],
            // Laboratorium
            'LAB-ADM-01' => ['CPU', 'Monitor', 'Printer'], 'LAB-LIS-01' => ['CPU', 'Monitor', 'Printer Label'],
            // Radiologi (ruang baca punya 2 monitor)
            'RAD-ADM-01' => ['CPU', 'Monitor'], 'RAD-BCA-01' => ['CPU', 'Monitor', 'Monitor'],
            // Rekam medis dan casemix
            'RM-FLG-01' => ['CPU', 'Monitor'], 'CMX-KLM-01' => ['CPU', 'Monitor', 'Printer'],
            // Kasir
            'KEU-KSR-01' => ['CPU', 'Monitor', 'Printer Thermal'], 'KEU-KSR-02' => ['CPU', 'Monitor', 'Printer Thermal'],
            // Rawat inap dan ICU
            'RI2-NRS-01' => ['CPU', 'Monitor', 'Printer'], 'ICU-MON-01' => ['Mini PC', 'TV Display'],
        ];

        // Ambil semua titik (kode => objek) dan id unit (kode => id)
        $titik = TitikLokasi::all()->keyBy('kode');
        // Pasangan kode unit => id unit
        $idUnit = Unit::pluck('id', 'kode');

        // Nomor urut kode aset
        $urut = 0;

        // Fungsi pembuat satu aset
        $buat = function (string $jenis, int $unitId, ?int $titikId, string $status = 'aktif') use (&$urut, $model, $kategori, $peran) {
            // Naikkan nomor urut
            $urut++;
            // Pilih merk + spesifikasi acak untuk jenis ini
            [$merk, $spesifikasi] = $model[$jenis][mt_rand(0, count($model[$jenis]) - 1)];
            // Tanggal beli acak 2019–2025
            $tglBeli = Carbon::create(mt_rand(2019, 2025), mt_rand(1, 12), mt_rand(1, 28));

            // Simpan aset
            return Asset::create([
                // Kode, mis. AST20230012
                'kode_asset' => 'AST'.$tglBeli->year.str_pad((string) $urut, 4, '0', STR_PAD_LEFT),
                // Merk
                'merk' => $merk,
                // Kategori
                'kategori' => $kategori[$jenis],
                // Jenis
                'jenis' => $jenis,
                // Spesifikasi
                'spesifikasi' => $spesifikasi,
                // Tanggal beli
                'tgl_beli' => $tglBeli,
                // Didistribusikan 3–20 hari setelah dibeli
                'tgl_distribusi' => $tglBeli->copy()->addDays(mt_rand(3, 20)),
                // Status
                'status' => $status,
                // Unit pemilik
                'unit_id' => $unitId,
                // Titik lokasi (boleh null)
                'titik_lokasi_id' => $titikId,
                // Peran (kosong kalau tanpa titik)
                'peran' => $titikId ? $peran[$jenis] : null,
            ]);
        };

        // Buat aset untuk setiap titik
        foreach ($isiTitik as $kodeTitik => $daftarJenis) {
            // Ambil titiknya
            $t = $titik[$kodeTitik];
            // Buat setiap jenis aset di titik ini
            foreach ($daftarJenis as $jenis) {
                // Aset aktif di unit dan titik ini
                $buat($jenis, $t->unit_id, $t->id);
            }
        }

        // 4 aset tanpa titik lokasi (seperti sebagian data lama)
        $buat('CPU', $idUnit['HMS'], null);
        // PC HRD tanpa titik
        $buat('CPU', $idUnit['HRD'], null);
        // Printer cadangan di Front Office
        $buat('Printer Thermal', $idUnit['FO'], null, 'cadangan');
        // Monitor lama yang sudah tidak dipakai di IGD
        $buat('Monitor', $idUnit['IGD'], null, 'tidak_aktif');

        // Riwayat mutasi dummy: 3 aset pernah dipindah dari titik lain di unit yang sama ke titiknya sekarang
        $petugasId = \App\Models\Petugas::where('kode', 'PTG-02')->value('id');
        // Pasangan [kode titik asal, kode titik sekarang, alasan]
        foreach ([['FO-LKT-03', 'FO-LKT-01', 'Rotasi PC antar loket'], ['POL-DKT-02', 'POL-DKT-01', 'Monitor ruang dokter 1 rusak, diganti dari ruang 2'], ['KEU-KSR-02', 'KEU-KSR-01', 'Penataan ulang meja kasir']] as $i => [$asal, $sekarang, $alasan]) {
            // Ambil aset pertama di titik sekarang
            $aset = Asset::where('titik_lokasi_id', $titik[$sekarang]->id)->orderBy('id')->first();
            // Catat mutasi beberapa bulan lalu
            $aset->mutasi()->create([
                // Titik asal
                'dari_titik_id' => $titik[$asal]->id,
                // Titik tujuan = titik sekarang
                'ke_titik_id' => $titik[$sekarang]->id,
                // Tanggal 2–4 bulan lalu
                'tanggal' => now()->subMonths(2 + $i)->toDateString(),
                // Petugas
                'petugas_id' => $petugasId,
                // Alasan
                'alasan' => $alasan,
            ]);
        }

        // Tandai 4 aset sebagai rusak (urutan ke-7, 22, 38, 49) dengan tanggal rusak bulan ini / lalu
        foreach ([7, 22, 38, 49] as $i => $ke) {
            // Ambil aset ke-n (urut id)
            Asset::orderBy('id')->skip($ke - 1)->first()?->update([
                // Status rusak
                'status' => 'rusak',
                // Tanggal rusak 3–40 hari yang lalu
                'tgl_rusak' => now()->subDays(3 + $i * 12)->toDateString(),
                // Keterangan kerusakan
                'keterangan' => 'Menunggu suku cadang / penggantian unit.',
            ]);
        }
    }
}
