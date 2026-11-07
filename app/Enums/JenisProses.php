<?php

// Lokasi enum di dalam aplikasi
namespace App\Enums;

// Enum cara pengerjaan tiket. Nilai disimpan di kolom tiket_maintenance.jenis_proses
enum JenisProses: string
{
    // Datang langsung ke unit
    case OnSite = 'on_site';

    // Dikerjakan dari jarak jauh (remote desktop)
    case Remote = 'remote';

    // Dipandu lewat telepon
    case OnCall = 'on_call';

    // Diteruskan ke vendor / pihak luar
    case Eksternal = 'eksternal';

    // Khusus data lama yang kosong, tidak bisa dipilih di form
    case BelumDiisi = 'belum_diisi';

    // Label tampilan
    public function label(): string
    {
        // Ubah nilai enum menjadi teks
        return match ($this) {
            // On site
            self::OnSite => 'On Site',
            // Remote
            self::Remote => 'Remote',
            // On call
            self::OnCall => 'On Call',
            // Eksternal
            self::Eksternal => 'Follow Up Eksternal',
            // Belum diisi
            self::BelumDiisi => 'Belum diisi',
        };
    }

    // Daftar pilihan untuk form (tanpa "Belum diisi")
    public static function pilihanForm(): array
    {
        // Semua case kecuali BelumDiisi
        return array_values(array_filter(self::cases(), fn (self $jenis) => $jenis !== self::BelumDiisi));
    }
}
