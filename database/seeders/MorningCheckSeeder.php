<?php

// Lokasi seeder di dalam aplikasi
namespace Database\Seeders;

// Enum shift
use App\Enums\Shift;
// Model-model yang dipakai
use App\Models\ChecklistItem;
use App\Models\MorningCheck;
use App\Models\Petugas;
// Class dasar seeder
use Illuminate\Database\Seeder;

// Seeder checklist pekerjaan rutin 30 hari terakhir (CLAUDE.md bagian 9).
// Sebagian besar shift lengkap, beberapa sebagian, dan 3 shift terlewat (tidak ada item dicentang).
class MorningCheckSeeder extends Seeder
{
    // Dijalankan saat "php artisan db:seed"
    public function run(): void
    {
        // Kunci pengacak supaya hasil selalu sama
        mt_srand(2027);

        // Item checklist aktif
        $items = ChecklistItem::aktif()->orderBy('urutan')->pluck('id');
        // Petugas per shift: pagi Dedi, siang Siti, malam Andi
        $petugas = ['pagi' => 'PTG-02', 'siang' => 'PTG-03', 'malam' => 'PTG-01'];
        // Ubah kode petugas menjadi id
        $idPetugas = Petugas::pluck('id', 'kode');
        // Waktu sekarang
        $sekarang = now();

        // Ulangi 30 hari terakhir (29 hari lalu sampai hari ini)
        for ($h = 29; $h >= 0; $h--) {
            // Tanggal hari ke-h
            $tanggal = $sekarang->copy()->subDays($h)->startOfDay();

            // Ulangi setiap shift
            foreach (Shift::cases() as $shift) {
                // Waktu mulai dan selesai shift ini
                $mulai = $shift->mulaiPada($tanggal);
                // Waktu selesai
                $selesai = $shift->selesaiPada($tanggal);

                // Shift yang belum dimulai: lewati
                if ($mulai->greaterThan($sekarang)) {
                    // Lanjut ke shift berikutnya
                    continue;
                }

                // Shift yang sedang berjalan: hanya 2 item pertama yang sudah dicek
                $berjalan = $selesai->greaterThan($sekarang);
                // Angka acak untuk menentukan pola shift
                $acak = mt_rand(1, 100);
                // Pola: 3% terlewat, 10% sebagian, sisanya lengkap
                $jumlahDicek = $berjalan ? min(2, $items->count()) : ($acak <= 3 ? 0 : ($acak <= 13 ? mt_rand(1, $items->count() - 1) : $items->count()));

                // Centang item sebanyak jumlahDicek
                foreach ($items->take($jumlahDicek) as $i => $itemId) {
                    // Jam centang: 5–120 menit setelah shift mulai, tidak melewati waktu sekarang
                    $jam = $mulai->copy()->addMinutes(5 + $i * 7 + mt_rand(0, 110));
                    // Batasi tidak melewati sekarang
                    if ($jam->greaterThan($sekarang)) {
                        // Pakai 1 menit sebelum sekarang
                        $jam = $sekarang->copy()->subMinute();
                    }

                    // Simpan baris checklist selesai
                    MorningCheck::create([
                        // Tanggal shift
                        'tanggal' => $tanggal->toDateString(),
                        // Jam centang
                        'jam' => $jam->format('H:i:s'),
                        // Shift
                        'shift' => $shift->value,
                        // Petugas shift itu
                        'petugas_id' => $idPetugas[$petugas[$shift->value]],
                        // Item
                        'checklist_item_id' => $itemId,
                        // Status selesai
                        'status' => 'selesai',
                    ]);
                }
            }
        }
    }
}
