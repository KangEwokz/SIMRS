<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model-model yang dipakai
use Modules\Asset\Models\Asset;
use App\Models\KategoriPerbaikan;
use App\Models\Perangkat;
use App\Models\Petugas;
use Modules\Maintenance\Models\TiketMaintenance;
use App\Models\Unit;
// Class dasar seeder
use Illuminate\Database\Seeder;
// Helper tanggal
use Illuminate\Support\Carbon;

// Seeder 150 tiket maintenance Feb–Nov 2026 dengan masalah, solusi, dan waktu yang realistis.
// Harus SETELAH seeder master, akun, dan aset.
class TiketSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Kunci pengacak (PHP dan Faker) supaya hasil selalu sama
        mt_srand(2026);
        // Kunci pengacak Faker
        fake()->seed(2026);

        // Pola tiket: [perangkat, kategori, masalah, solusi, jenis proses]
        $pola = [
            // Printer
            ['Printer', 'Hardware', 'Printer tidak menarik kertas', 'Membersihkan roller penarik kertas dan mengatur ulang posisi kertas.', 'on_site'],
            ['Printer', 'Hardware', 'Hasil cetak bergaris dan pudar', 'Head cleaning dan isi ulang tinta.', 'on_site'],
            ['Printer', 'Hardware', 'Printer label macet saat mencetak', 'Membersihkan jalur label dan kalibrasi ulang printer label.', 'on_site'],
            ['Printer', 'Hardware', 'Printer struk tidak mencetak', 'Mengganti kertas thermal dan restart service printer.', 'on_site'],
            ['Printer', 'Jaringan', 'Printer tidak terdeteksi di jaringan', 'Setting ulang IP printer dan menambahkan ulang di PC.', 'remote'],
            // Komputer
            ['CPU', 'Hardware', 'PC lambat saat membuka SIMRS', 'Membersihkan file sementara, menonaktifkan program startup, update browser.', 'on_site'],
            ['CPU', 'Hardware', 'PC mati total, tidak mau menyala', 'Mengganti kabel power dan membersihkan RAM.', 'on_site'],
            ['CPU', 'Hardware', 'PC sering restart sendiri', 'Membersihkan debu dan mengganti pasta prosesor.', 'on_site'],
            ['CPU', 'Hardware', 'Keyboard dan mouse tidak berfungsi', 'Mengganti keyboard dan mouse dengan unit cadangan.', 'on_site'],
            ['CPU', 'Lainnya', 'Memindahkan PC ke meja baru', 'PC dipindahkan dan kabel jaringan disambungkan.', 'on_site'],
            // Monitor
            ['Monitor', 'Hardware', 'Monitor berkedip-kedip', 'Mengganti kabel HDMI.', 'on_site'],
            ['Monitor', 'Hardware', 'Layar monitor tidak tampil', 'Memeriksa adaptor dan kabel daya, monitor kembali normal.', 'on_site'],
            // SIMRS
            ['SIMRS', 'Software', 'Tidak bisa login SIMRS', 'Reset password user SIMRS dan hapus cache browser.', 'on_call'],
            ['SIMRS', 'Software', 'Data pasien tidak muncul di SIMRS', 'Sinkronisasi ulang data dan perbaiki filter tanggal.', 'remote'],
            ['SIMRS', 'Software', 'Error saat menyimpan resep di SIMRS', 'Perbaikan data master obat yang ganda.', 'remote'],
            ['SIMRS', 'Administrasi', 'Pembuatan akun SIMRS untuk pegawai baru', 'Akun dibuat dan hak akses disesuaikan.', 'remote'],
            // EMR
            ['EMR', 'Software', 'EMR tidak bisa membuka riwayat pasien', 'Clear cache aplikasi dan update versi EMR.', 'on_site'],
            ['EMR', 'Software', 'Tanda tangan elektronik EMR gagal', 'Registrasi ulang sertifikat tanda tangan elektronik.', 'remote'],
            // Aplikasi penunjang
            ['Aplikasi Penunjang', 'Software', 'Update patch E-Klaim INA-CBG', 'Patch E-Klaim terpasang dan diuji.', 'remote'],
            ['Aplikasi Penunjang', 'Software', 'Aplikasi antrian error', 'Restart service antrian dan perbaiki koneksi database.', 'on_site'],
            ['Aplikasi Penunjang', 'Software', 'Bridging VClaim BPJS gagal', 'Perbarui token bridging dan cek koneksi ke server BPJS.', 'remote'],
            // Website
            ['WebSite', 'Software', 'Update jadwal dokter di website', 'Jadwal dokter diperbarui.', 'remote'],
            ['WebSite', 'Software', 'Website rumah sakit lambat diakses', 'Optimasi cache dan kompres gambar website.', 'remote'],
            // Jaringan
            ['Jaringan Internet', 'Jaringan', 'Koneksi internet putus-putus', 'Restart switch dan merapikan kabel LAN.', 'on_site'],
            ['Jaringan Internet', 'Jaringan', 'Tidak bisa mengakses jaringan lokal', 'Mengganti konektor RJ45 yang longgar.', 'on_site'],
            ['Jaringan Internet', 'Jaringan', 'WiFi ruangan tidak terdeteksi', 'Reset access point dan konfigurasi ulang SSID.', 'on_site'],
            // Desain grafis
            ['Desain Grafis', 'Desain Grafis', 'Flyer edukasi pasien diabetes, 2 versi', 'Desain flyer 2 versi selesai dan dikirim.', 'on_site'],
            ['Desain Grafis', 'Desain Grafis', 'Banner promosi medical check up', 'Desain banner ukuran 3x1 m selesai.', 'on_site'],
            ['Desain Grafis', 'Desain Grafis', 'Desain ID card karyawan baru', 'ID card selesai didesain dan siap cetak.', 'on_site'],
            // CCTV
            ['CCTV', 'Hardware', 'CCTV tidak merekam', 'Vendor mengganti hard disk DVR.', 'eksternal'],
            ['CCTV', 'Hardware', 'Gambar kamera CCTV buram', 'Membersihkan lensa dan mengatur fokus kamera.', 'on_site'],
        ];

        // Jenis aset yang cocok untuk setiap perangkat (untuk mengisi asset_id)
        $jenisAset = ['Printer' => ['Printer', 'Printer Thermal', 'Printer Label'], 'CPU' => ['CPU', 'Mini PC'], 'Monitor' => ['Monitor', 'TV Display']];

        // Jumlah tiket per bulan (bulan => jumlah), total 150
        $perBulan = [2 => 14, 3 => 15, 4 => 13, 5 => 16, 6 => 14, 7 => 15, 8 => 16, 9 => 14, 10 => 15, 11 => 18];

        // Data master: nama => id
        $idPerangkat = Perangkat::pluck('id', 'nama');
        // Kategori: nama => id
        $idKategori = KategoriPerbaikan::pluck('id', 'nama');
        // Unit: kode => id
        $idUnit = Unit::pluck('id', 'kode');
        // Unit untuk desain grafis
        $unitDesain = [$idUnit['HMS'], $idUnit['HRD']];
        // Unit lain (selain HMS dan HRD)
        $unitLain = $idUnit->except(['HMS', 'HRD'])->values()->all();
        // Petugas aktif (kode => objek), dengan akunnya
        $petugas = Petugas::aktif()->with('user')->get()->keyBy('kode');
        // Aset dikelompokkan per unit
        $asetPerUnit = Asset::get(['id', 'unit_id', 'jenis'])->groupBy('unit_id');

        // Kumpulkan semua tiket dulu, baru disimpan berurutan waktu
        $daftar = [];

        // Ulangi setiap bulan
        foreach ($perBulan as $bulan => $jumlah) {
            // Ulangi sebanyak jumlah tiket bulan ini
            for ($i = 0; $i < $jumlah; $i++) {
                // Hari terakhir yang boleh dipakai (November hanya sampai tanggal 7)
                $hariAkhir = $bulan === 11 ? 7 : Carbon::create(2026, $bulan, 1)->daysInMonth;
                // Waktu panggil acak: jam 07–20
                $panggil = Carbon::create(2026, $bulan, mt_rand(1, $hariAkhir), mt_rand(7, 20), mt_rand(0, 59), mt_rand(0, 59));

                // Pilih pola tiket acak
                [$namaPerangkat, $namaKategori, $masalah, $solusi, $jenis] = $pola[mt_rand(0, count($pola) - 1)];

                // Pilih unit: desain grafis dari Humas/HRD, selain itu dari unit lain
                $unitId = $namaPerangkat === 'Desain Grafis' ? $unitDesain[mt_rand(0, 1)] : $unitLain[mt_rand(0, count($unitLain) - 1)];

                // Pilih petugas: desain grafis biasanya Siti; selain itu Dedi 45%, Siti 35%, Andi 20%
                $acak = mt_rand(1, 100);
                // Tentukan kode petugas
                $kodePetugas = $namaPerangkat === 'Desain Grafis' ? 'PTG-03' : ($acak <= 45 ? 'PTG-02' : ($acak <= 80 ? 'PTG-03' : 'PTG-01'));

                // Cari aset yang cocok di unit itu (kalau perangkatnya fisik)
                $asetId = null;
                // Hanya untuk Printer / CPU / Monitor
                if (isset($jenisAset[$namaPerangkat])) {
                    // Jenis aset yang cocok: printer label / struk lebih spesifik dari printer biasa
                    $jenisCocok = str_contains($masalah, 'label') ? ['Printer Label'] : (str_contains($masalah, 'struk') ? ['Printer Thermal'] : $jenisAset[$namaPerangkat]);
                    // Aset di unit itu yang jenisnya cocok
                    $cocok = ($asetPerUnit[$unitId] ?? collect())->whereIn('jenis', $jenisCocok)->values();
                    // Pilih acak kalau ada
                    $asetId = $cocok->isNotEmpty() ? $cocok[mt_rand(0, $cocok->count() - 1)]->id : null;
                }

                // Simpan rancangan tiket
                $daftar[] = compact('panggil', 'namaPerangkat', 'namaKategori', 'masalah', 'solusi', 'jenis', 'unitId', 'kodePetugas', 'asetId');
            }
        }

        // Urutkan menurut waktu panggil (tiket paling baru di akhir)
        usort($daftar, fn ($a, $b) => $a['panggil'] <=> $b['panggil']);

        // Indeks dua tiket terakhir: yang terakhir masih antri, sebelumnya sedang dikerjakan
        $terakhir = count($daftar) - 1;

        // Simpan setiap tiket
        foreach ($daftar as $i => $t) {
            // Status: antri / dikerjakan untuk dua tiket terakhir, selain itu selesai
            $status = $i === $terakhir ? 'antri' : ($i === $terakhir - 1 ? 'dikerjakan' : 'selesai');
            // Lama respon 3–45 menit
            $mulai = $status === 'antri' ? null : $t['panggil']->copy()->addMinutes(mt_rand(3, 45));
            // Lama pengerjaan: eksternal 1–3 hari, lainnya 10–240 menit
            $selesai = $status !== 'selesai' ? null : ($t['jenis'] === 'eksternal' ? $mulai->copy()->addHours(mt_rand(24, 72)) : $mulai->copy()->addMinutes(mt_rand(10, 240)));
            // Petugas terpilih
            $p = $petugas[$t['kodePetugas']];

            // Simpan tiket (unguarded supaya created_at / updated_at bisa diisi sesuai waktu tiket)
            TiketMaintenance::unguarded(fn () => TiketMaintenance::create([
                // Dicatat 1–5 menit setelah dipanggil
                'created_at' => $t['panggil']->copy()->addMinutes(mt_rand(1, 5)),
                // Terakhir diubah: saat selesai / mulai / dicatat
                'updated_at' => $selesai ?? $mulai ?? $t['panggil'],
                // Nomor registrasi dari waktu panggil
                'no_reg' => TiketMaintenance::buatNoReg($t['panggil']),
                // Waktu panggil
                'panggil_at' => $t['panggil'],
                // Unit pemanggil
                'unit_id' => $t['unitId'],
                // Nama pemanggil, mis. "Bu Yati"
                'nama_pemanggil' => (mt_rand(0, 1) ? 'Bu ' : 'Pak ').fake()->firstName(),
                // Perangkat
                'perangkat_id' => $idPerangkat[$t['namaPerangkat']],
                // Kategori
                'kategori_perbaikan_id' => $idKategori[$t['namaKategori']],
                // Aset (boleh null)
                'asset_id' => $t['asetId'],
                // Masalah
                'problem' => $t['masalah'],
                // Waktu mulai
                'mulai_at' => $mulai,
                // Waktu selesai
                'selesai_at' => $selesai,
                // Petugas
                'petugas_id' => $p->id,
                // Uraian perbaikan (hanya kalau selesai)
                'detail_perbaikan' => $status === 'selesai' ? $t['solusi'] : null,
                // Jenis proses
                'jenis_proses' => $t['jenis'],
                // Status
                'status' => $status,
                // Penginput: akun petugas itu sendiri
                'created_by' => $p->user_id,
            ]));
        }
    }
}
