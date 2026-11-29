<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model-model yang dipakai
use App\Models\Petugas;
use Modules\ProgramKerja\Models\ProgramKerja;
use App\Models\User;
// Class dasar seeder
use Illuminate\Database\Seeder;
// Helper tanggal
use Illuminate\Support\Carbon;

// Seeder 4 program kerja 2026 dengan 15 kegiatan (CLAUDE.md bagian 9), sesuai data mockup Program Kerja
class ProgramKerjaSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Tahun program
        $tahun = 2026;
        // Petugas: kode => id
        $petugas = Petugas::pluck('id', 'kode');
        // Akun per kode petugas (pencatat riwayat progres)
        $akun = Petugas::whereNotNull('user_id')->pluck('user_id', 'kode');

        // Data: [nama program, kode PIC, [[nama kegiatan, bulan mulai, bulan selesai, progres, berisiko?], ...]]
        $data = [
            ['Migrasi sistem report IT', 'PTG-01', [
                ['Analisa database lama', 9, 9, 100],
                ['Rancangan ERD & mockup', 10, 11, 40],
                ['Pengembangan modul maintenance & laporan', 11, 12, 0],
                ['Migrasi data & uji coba', 12, 12, 0],
            ]],
            ['Peremajaan PC rawat jalan', 'PTG-02', [
                ['Pendataan PC usia > 5 tahun', 3, 3, 100],
                ['Pengadaan 20 unit PC', 4, 7, 100],
                ['Instalasi bertahap per poli', 8, 11, 40, true],
                ['Penarikan PC lama', 11, 12, 0],
            ]],
            ['Penataan jaringan Lt. 3', 'PTG-02', [
                ['Survei & desain jaringan', 6, 6, 100],
                ['Penarikan kabel', 7, 9, 100],
                ['Konfigurasi switch & VLAN', 10, 11, 60],
                ['Dokumentasi topologi', 11, 11, 60],
            ]],
            ['Backup harian server SIMRS', 'PTG-01', [
                ['Pengadaan NAS', 2, 2, 100],
                ['Script backup otomatis', 3, 3, 100],
                ['Uji restore berkala', 4, 5, 100],
            ]],
        ];

        // Buat setiap program
        foreach ($data as [$namaProgram, $kodePic, $kegiatan]) {
            // Bulan mulai paling awal dan selesai paling akhir dari kegiatannya
            $awal = min(array_column($kegiatan, 1));
            // Bulan selesai paling akhir
            $akhir = max(array_column($kegiatan, 2));

            // Simpan program
            $program = ProgramKerja::create([
                // Tahun
                'tahun' => $tahun,
                // Nama
                'nama' => $namaProgram,
                // PIC
                'pic_id' => $petugas[$kodePic],
                // Tanggal 1 bulan mulai
                'tgl_mulai' => Carbon::create($tahun, $awal, 1)->toDateString(),
                // Akhir bulan selesai
                'tgl_selesai' => Carbon::create($tahun, $akhir, 1)->endOfMonth()->toDateString(),
            ]);

            // Simpan setiap kegiatan
            foreach ($kegiatan as $k) {
                // Uraikan data kegiatan
                [$nama, $mulai, $selesai, $progres] = $k;
                // Tanda berisiko (opsional)
                $berisiko = $k[4] ?? false;

                // Simpan kegiatan
                $baru = $program->kegiatan()->create([
                    // Nama
                    'nama' => $nama,
                    // PIC sama dengan PIC program
                    'pic_id' => $petugas[$kodePic],
                    // Tanggal 1 bulan mulai
                    'tgl_mulai' => Carbon::create($tahun, $mulai, 1)->toDateString(),
                    // Akhir bulan selesai
                    'tgl_selesai' => Carbon::create($tahun, $selesai, 1)->endOfMonth()->toDateString(),
                    // Bobot 1
                    'bobot' => 1,
                    // Progres
                    'progres' => $progres,
                    // Status sesuai progres
                    'status' => $progres >= 100 ? 'selesai' : ($berisiko ? 'berisiko' : ($progres > 0 ? 'berjalan' : 'belum_mulai')),
                ]);

                // Riwayat progres untuk kegiatan yang sudah berjalan / selesai
                if ($progres > 0) {
                    // Tanggal update terakhir: akhir jadwal (kalau sudah lewat) atau 4 hari lalu
                    $tglAkhir = min(Carbon::create($tahun, $selesai, 1)->endOfMonth(), now()->subDays(4));
                    // Riwayat awal: setengah progres, 3 minggu sebelumnya
                    $baru->log()->create(['tanggal' => $tglAkhir->copy()->subWeeks(3)->toDateString(), 'progres' => (int) (floor($progres / 2 / 5) * 5), 'catatan' => 'Mulai dikerjakan.', 'created_by' => $akun[$kodePic]]);
                    // Riwayat terakhir: progres sekarang
                    $baru->log()->create(['tanggal' => $tglAkhir->toDateString(), 'progres' => $progres, 'catatan' => $progres >= 100 ? 'Selesai dan diverifikasi.' : ($berisiko ? 'Tertunda menunggu jadwal poli, perlu percepatan.' : 'Pekerjaan berjalan sesuai rencana.'), 'created_by' => $akun[$kodePic]]);
                }
            }
        }
    }
}
