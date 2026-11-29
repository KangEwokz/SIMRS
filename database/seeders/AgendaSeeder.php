<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Model agenda
use Modules\Agenda\Models\Agenda;
// Model petugas (PIC)
use App\Models\Petugas;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder 3 agenda dummy (CLAUDE.md bagian 9): 1 rapat selesai + notulen + tindak lanjut, 2 agenda mendatang
class AgendaSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Petugas: kode => id
        $petugas = Petugas::pluck('id', 'kode');
        // Peserta rapat tim IT
        $timIt = [['Andi Pratama', 'Koordinator IT'], ['Dedi Kurnia', 'Staf IT'], ['Siti Rahma', 'Staf IT']];

        // 1. Rapat evaluasi yang sudah selesai (5 hari lalu)
        $evaluasi = Agenda::create([
            // Judul
            'judul' => 'Rapat evaluasi maintenance Oktober',
            // Jenis
            'jenis' => 'rapat',
            // Tempat
            'tempat' => 'Ruang IT',
            // Tanggal 5 hari lalu
            'tanggal' => now()->subDays(5)->toDateString(),
            // Jam
            'jam' => '10:00',
            // Status
            'status' => 'selesai',
            // Notulen
            'notulen' => "1. Tiket Oktober 15, semua selesai. Rata-rata respon 22 menit.\n2. Printer label farmasi dan laboratorium paling sering bermasalah, perlu stok ribbon cadangan.\n3. Rencana peremajaan PC rawat jalan dilanjutkan Desember.",
        ]);
        // Peserta rapat evaluasi (tim IT + kepala instalasi), semua hadir
        foreach ([...$timIt, ['dr. Rina Kusuma', 'Kepala Instalasi IT']] as [$nama, $jabatan]) {
            // Simpan peserta
            $evaluasi->peserta()->create(['nama' => $nama, 'jabatan' => $jabatan, 'hadir' => true]);
        }
        // Tindak lanjut rapat evaluasi
        $evaluasi->tindakLanjut()->createMany([
            // Sudah selesai
            ['uraian' => 'Ajukan pembelian stok ribbon printer label', 'pic_id' => $petugas['PTG-03'], 'tenggat' => now()->subDays(1)->toDateString(), 'status' => 'selesai'],
            // Sedang diproses, ditautkan ke kegiatan program kerja (kalau seeder program sudah jalan)
            ['uraian' => 'Susun jadwal peremajaan PC rawat jalan', 'pic_id' => $petugas['PTG-02'], 'tenggat' => now()->addDays(10)->toDateString(), 'status' => 'proses', 'program_kegiatan_id' => \Modules\ProgramKerja\Models\ProgramKegiatan::where('nama', 'Instalasi bertahap per poli')->value('id')],
            // Belum dikerjakan
            ['uraian' => 'Buat SOP penanganan printer label macet', 'pic_id' => $petugas['PTG-01'], 'tenggat' => now()->addDays(20)->toDateString(), 'status' => 'belum'],
        ]);

        // 2. Rapat koordinasi SIMRS besok
        $simrs = Agenda::create([
            // Judul
            'judul' => 'Rapat koordinasi SIMRS',
            // Jenis
            'jenis' => 'rapat',
            // Tempat
            'tempat' => 'Ruang Rapat Lt. 2',
            // Besok
            'tanggal' => now()->addDay()->toDateString(),
            // Jam
            'jam' => '09:00',
            // Status
            'status' => 'terjadwal',
        ]);
        // Peserta rapat SIMRS (belum hadir)
        foreach ([...$timIt, ['dr. Rina Kusuma', 'Kepala Instalasi IT'], ['Bu Wulan', 'Kepala Rekam Medis'], ['Pak Hendra', 'Kepala Casemix']] as [$nama, $jabatan]) {
            // Simpan peserta
            $simrs->peserta()->create(['nama' => $nama, 'jabatan' => $jabatan, 'hadir' => false]);
        }

        // 3. Kegiatan perawatan mingguan 4 hari lagi
        $perawatan = Agenda::create([
            // Judul
            'judul' => 'Perawatan mingguan seluruh unit',
            // Jenis
            'jenis' => 'kegiatan',
            // Tempat
            'tempat' => 'Semua unit',
            // 4 hari lagi
            'tanggal' => now()->addDays(4)->toDateString(),
            // Jam
            'jam' => '13:00',
            // Status
            'status' => 'terjadwal',
        ]);
        // Peserta kegiatan: tim IT
        foreach ($timIt as [$nama, $jabatan]) {
            // Simpan peserta
            $perawatan->peserta()->create(['nama' => $nama, 'jabatan' => $jabatan, 'hadir' => false]);
        }
    }
}
