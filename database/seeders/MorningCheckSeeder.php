<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Master jadwal morning check (dibuat oleh migration 13.6)
use App\Models\JadwalMorningCheck;
// Model-model yang dipakai
use App\Models\ChecklistItem;
use Modules\Rutin\Models\MorningCheck;
use App\Models\Petugas;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder checklist pekerjaan rutin 30 hari terakhir (CLAUDE.md bagian 9).
// Sebagian besar jadwal lengkap, beberapa sebagian, dan beberapa jadwal terlewat (tidak ada item dicentang).
class MorningCheckSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Kunci pengacak supaya hasil selalu sama
        mt_srand(2027);

        // Item checklist aktif
        $items = ChecklistItem::aktif()->orderBy('urutan')->pluck('id');
        // Petugas per jadwal: pagi Dedi, siang Siti (jadwal lain: Dedi)
        $petugas = ['pagi' => 'PTG-02', 'siang' => 'PTG-03'];
        // Ubah kode petugas menjadi id
        $idPetugas = Petugas::pluck('id', 'kode');
        // Waktu sekarang
        $sekarang = now();

        // Ulangi 30 hari terakhir (29 hari lalu sampai hari ini)
        for ($h = 29; $h >= 0; $h--) {
            // Tanggal hari ke-h
            $tanggal = $sekarang->copy()->subDays($h)->startOfDay();

            // Ulangi setiap jadwal aktif
            foreach (JadwalMorningCheck::daftar() as $jadwal) {
                // Waktu mulai jadwal ini
                $mulai = $jadwal->mulaiPada($tanggal);
                // Waktu selesai
                $selesai = $jadwal->selesaiPada($tanggal);

                // Jadwal yang belum dimulai: lewati
                if ($mulai->greaterThan($sekarang)) {
                    // Lanjut ke jadwal berikutnya
                    continue;
                }

                // Jadwal yang sedang berjalan: hanya 2 item pertama yang sudah dicek
                $berjalan = $selesai->greaterThan($sekarang);
                // Angka acak untuk menentukan pola jadwal
                $acak = mt_rand(1, 100);
                // Pola: 3% terlewat, 10% sebagian, sisanya lengkap
                $jumlahDicek = $berjalan ? min(2, $items->count()) : ($acak <= 3 ? 0 : ($acak <= 13 ? mt_rand(1, $items->count() - 1) : $items->count()));

                // Centang item sebanyak jumlahDicek
                foreach ($items->take($jumlahDicek) as $i => $itemId) {
                    // Jam centang: 5–120 menit setelah jadwal mulai, tidak melewati waktu sekarang
                    $jam = $mulai->copy()->addMinutes(5 + $i * 7 + mt_rand(0, 110));
                    // Batasi tidak melewati sekarang
                    if ($jam->greaterThan($sekarang)) {
                        // Pakai 1 menit sebelum sekarang
                        $jam = $sekarang->copy()->subMinute();
                    }

                    // Simpan baris checklist selesai (created_at = jam centang)
                    MorningCheck::unguarded(fn () => MorningCheck::create([
                        // Waktu dibuat = jam centang
                        'created_at' => $jam,
                        // Waktu diubah = jam centang
                        'updated_at' => $jam,
                        // Tanggal jadwal
                        'tanggal' => $tanggal->toDateString(),
                        // Jam centang
                        'jam' => $jam->format('H:i:s'),
                        // Jadwal
                        'jadwal_morning_check_id' => $jadwal->id,
                        // Petugas jadwal itu
                        'petugas_id' => $idPetugas[$petugas[$jadwal->kode] ?? 'PTG-02'],
                        // Item
                        'checklist_item_id' => $itemId,
                        // Status selesai
                        'status' => 'selesai',
                    ]));
                }
            }
        }

        // 8 temuan dummy pada checklist yang sudah ada: [kode unit, keterangan]
        $daftarTemuan = [
            ['FRJ', 'Ribbon printer etiket hampir habis, stok di logistik kosong.'],
            ['RI2', 'Bed monitoring tidak update sejak 20.00, service di server di-restart.'],
            ['FO', 'Display antrean loket 3 mati, kabel power longgar.'],
            ['IGD', 'PC nurse station tidak bisa login domain.'],
            ['POL', 'Display antrian poli menampilkan nomor lama.'],
            ['LAB', 'Printer label LIS mencetak miring.'],
            ['ICU', 'Bed monitoring ICU tertinggal 5 menit dari jam server.'],
            ['KEU', 'Kabel LAN kasir 2 terkelupas.'],
        ];
        // Unit: kode => id
        $idUnit = \App\Models\Unit::pluck('id', 'kode');
        // Baris checklist selesai, urut dari yang terbaru, ambil tiap ke-9 supaya tersebar
        $checks = MorningCheck::where('status', 'selesai')->orderByDesc('tanggal')->orderByDesc('jam')->get()->nth(9)->values();

        // Buat temuan satu per satu
        foreach ($daftarTemuan as $i => [$kodeUnit, $keterangan]) {
            // Baris checklist tempat temuan menempel
            $check = $checks[$i] ?? null;
            // Lewati kalau data checklist kurang
            if (! $check) {
                // Selesai
                break;
            }

            // Waktu temuan = jam centang
            $waktu = \Illuminate\Support\Carbon::parse($check->tanggal->toDateString().' '.$check->jam);
            // Dua temuan pertama ditautkan ke tiket unit yang sama setelah waktu temuan (kalau ada)
            $tiketId = $i < 2 ? \Modules\Maintenance\Models\TiketMaintenance::where('unit_id', $idUnit[$kodeUnit])->where('panggil_at', '>=', $waktu)->orderBy('panggil_at')->value('id') : null;

            // Simpan temuan dengan waktu sesuai checklist
            \Modules\Rutin\Models\MorningCheckTemuan::unguarded(fn () => $check->temuan()->create([
                // Unit
                'unit_id' => $idUnit[$kodeUnit],
                // Keterangan
                'keterangan' => $keterangan,
                // Tiket terusan
                'tiket_id' => $tiketId,
                // Waktu dibuat
                'created_at' => $waktu,
                // Waktu diubah
                'updated_at' => $waktu,
            ]));
        }
    }
}
