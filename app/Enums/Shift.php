<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Tipe tanggal/waktu Carbon, dipakai untuk membaca jam
use Carbon\CarbonInterface;
// Helper tanggal Laravel
use Illuminate\Support\Carbon;

// Enum shift kerja tim IT. Nilai disimpan di database sebagai string lowercase.
enum Shift: string
{
    // Shift pagi (jam diatur di config/worklog.php)
    case Pagi = 'pagi';

    // Shift siang (shift terakhir; tidak ada shift malam sejak 27 Nov 2026)
    case Siang = 'siang';

    // Label yang ditampilkan ke pengguna, mis. "Pagi"
    public function label(): string
    {
        // Ubah setiap nilai enum menjadi teks tampilan
        return match ($this) {
            // Nilai 'pagi' tampil sebagai "Pagi"
            self::Pagi => 'Pagi',
            // Nilai 'siang' tampil sebagai "Siang"
            self::Siang => 'Siang',
        };
    }

    // Jam mulai dan selesai dari config, mis. ['mulai' => '07:00', 'selesai' => '14:00']
    public function jam(): array
    {
        // Baca config/worklog.php
        return config("worklog.shift.{$this->value}");
    }

    // Label jam pendek, mis. "07–14"
    public function labelJam(): string
    {
        // Ambil jam mulai dan selesai
        ['mulai' => $mulai, 'selesai' => $selesai] = $this->jam();

        // Dua digit jam mulai – dua digit jam selesai
        return substr($mulai, 0, 2).'–'.substr($selesai, 0, 2);
    }

    // Waktu mulai shift ini untuk tanggal tertentu, mis. 7 Nov + malam = 7 Nov 21:00
    public function mulaiPada(CarbonInterface $tanggal): Carbon
    {
        // Gabungkan tanggal dengan jam mulai
        return Carbon::parse($tanggal->toDateString().' '.$this->jam()['mulai']);
    }

    // Waktu selesai shift ini untuk tanggal tertentu (malam selesai keesokan harinya)
    public function selesaiPada(CarbonInterface $tanggal): Carbon
    {
        // Ambil jam mulai dan selesai
        ['mulai' => $mulai, 'selesai' => $selesai] = $this->jam();
        // Gabungkan tanggal dengan jam selesai
        $akhir = Carbon::parse($tanggal->toDateString().' '.$selesai);

        // Shift lewat tengah malam: selesai di hari berikutnya
        return $selesai <= $mulai ? $akhir->addDay() : $akhir;
    }

    // Cari shift yang sedang berjalan pada waktu tertentu (kalau kosong: waktu sekarang)
    public static function padaWaktu(?CarbonInterface $waktu = null): self
    {
        // Ambil jam dan menit, mis. "08:15"
        $jam = ($waktu ?? now())->format('H:i');

        // Periksa setiap shift satu per satu
        foreach (self::cases() as $shift) {
            // Baca jam mulai dan jam selesai shift ini dari config/worklog.php
            ['mulai' => $mulai, 'selesai' => $selesai] = $shift->jam();

            // Shift biasa (mulai < selesai): jam harus di antara mulai dan selesai
            if ($mulai < $selesai && $jam >= $mulai && $jam < $selesai) {
                // Jam berada di dalam shift ini
                return $shift;
            }

            // Shift lewat tengah malam (mulai > selesai): jam >= mulai ATAU jam < selesai
            if ($mulai > $selesai && ($jam >= $mulai || $jam < $selesai)) {
                // Jam berada di dalam shift ini
                return $shift;
            }
        }

        // Di luar jam kerja (21.00–07.00) tidak ada shift: pakai shift terakhir, yaitu siang
        // (jam 22.00 = siang hari ini, jam 03.00 = siang kemarin, lihat tanggalUntuk())
        return self::Siang;
    }

    // Tanggal shift untuk waktu tertentu: jam 03.00 dini hari masih menampilkan shift siang TANGGAL KEMARIN
    public static function tanggalUntuk(?CarbonInterface $waktu = null): Carbon
    {
        // Waktu acuan
        $waktu = Carbon::instance($waktu ?? now());
        // Shift yang sedang berjalan
        $shift = self::padaWaktu($waktu);

        // Kalau shift itu "mulai" hari ini masih di masa depan, berarti shift-nya dimulai kemarin
        return $shift->mulaiPada($waktu)->greaterThan($waktu) ? $waktu->copy()->subDay()->startOfDay() : $waktu->copy()->startOfDay();
    }
}
