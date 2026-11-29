<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model-model yang dipakai
use Modules\AssetCare\Models\AssetCare;
use App\Models\Petugas;
use App\Models\TitikLokasi;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder asset care 8 minggu terakhir: titik loket/kasir/nurse station dirawat mingguan, lainnya bulanan.
// Sebagian besar sudah disetujui kepala unit.
class AssetCareSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Kunci pengacak supaya hasil selalu sama
        mt_srand(2028);

        // Petugas aktif (kode => id)
        $petugas = Petugas::aktif()->pluck('id', 'kode')->values();
        // Semua titik dengan unitnya
        $titik = TitikLokasi::with('unit')->get();
        // Pilihan keterangan perawatan
        $keterangan = ['Membersihkan debu CPU dan keyboard, cek kabel daya.', 'Update antivirus dan Windows, bersihkan file sementara.', 'Membersihkan printer dan cek sisa tinta / kertas.', 'Cek koneksi jaringan dan kerapian kabel.'];

        // Ulangi setiap titik
        foreach ($titik as $t) {
            // Titik ramai (loket, kasir, nurse station, triase) dirawat mingguan
            $mingguan = (bool) preg_match('/LKT|KSR|NRS|TRS/', $t->kode);
            // Jarak antar perawatan: 7 hari atau 28 hari
            $jarak = $mingguan ? 7 : 28;

            // Mundur dari 1–6 hari lalu sampai 56 hari lalu
            for ($h = mt_rand(1, 6); $h <= 56; $h += $jarak) {
                // Simpan perawatan
                $care = AssetCare::create([
                    // Titik
                    'titik_lokasi_id' => $t->id,
                    // Tanggal h hari lalu
                    'tanggal' => now()->subDays($h)->toDateString(),
                    // Petugas bergiliran
                    'petugas_id' => $petugas[mt_rand(0, $petugas->count() - 1)],
                    // PIC unit
                    'pic_unit' => 'Kepala '.$t->unit->nama,
                    // Periode
                    'periode' => $mingguan ? 'mingguan' : 'bulanan',
                    // Keterangan acak
                    'keterangan' => $keterangan[mt_rand(0, count($keterangan) - 1)],
                ]);

                // 85% perawatan sudah disetujui kepala unit pada hari yang sama
                if (mt_rand(1, 100) <= 85) {
                    // Catat persetujuan
                    $care->persetujuan()->create([
                        // Tanggal sama
                        'tanggal' => $care->tanggal,
                        // Nama penyetuju
                        'nama_penyetuju' => 'Kepala '.$t->unit->nama,
                        // Jabatan
                        'jabatan' => 'Kepala Unit',
                    ]);
                }
            }
        }
    }
}
