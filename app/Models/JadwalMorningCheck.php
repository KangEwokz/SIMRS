<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Tanggal & waktu
use Carbon\CarbonInterface;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Tanggal & waktu (Laravel)
use Illuminate\Support\Carbon;
// Kumpulan data
use Illuminate\Support\Collection;
// Facade cache
use Illuminate\Support\Facades\Cache;

// Master Jadwal Morning Check (langkah 13.6, menggantikan enum App\Enums\Shift): rentang jam pengisian checklist
// Pekerjaan Rutin, mis. Pagi 07:00–14:00, Siang 14:00–21:00. Sengaja TIDAK dinamai "shift" supaya istilah shift kosong
// untuk HRIS nanti (shift kerja pegawai: jam masuk, toleransi, jadwal per pegawai — jauh lebih kompleks).
// Daftar jadwal aktif dibaca di SETIAP halaman (header), jadi disimpan di cache file dan dibuang setiap ada perubahan.
class JadwalMorningCheck extends Model
{
    // Pencarian, status aktif, soft delete
    use BisaDicari, PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'jadwal_morning_check';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['kode', 'nama', 'jam_mulai', 'jam_selesai', 'urutan', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar konversi
        return [
            // Urutan sebagai angka
            'urutan' => 'integer',
            // Aktif sebagai true / false
            'is_active' => 'boolean',
        ];
    }

    // Kunci cache daftar jadwal aktif
    private const KUNCI_CACHE = 'jadwal_morning_check:aktif';

    // Kunci salinan di memori selama satu request
    private const KUNCI_MEMORI = 'jadwal_morning_check.memori';

    // Tempat cache: file (tanpa query database). Saat test memakai array supaya tidak terbawa antar test
    private static function cache(): \Illuminate\Contracts\Cache\Repository
    {
        // Pilih store
        return Cache::store(app()->runningUnitTests() ? 'array' : 'file');
    }

    // Jadwal AKTIF, urut tampil (urutan, lalu id). Urutan baca: memori request → cache file → database (1× query saat cache kosong)
    public static function daftar(): Collection
    {
        // Container aplikasi (baru setiap request / test)
        $app = app();
        // Sudah dibaca di request ini
        if ($app->bound(self::KUNCI_MEMORI)) {
            // Salinan memori
            return $app->make(self::KUNCI_MEMORI);
        }
        // Dari cache file atau database. Cache berisi ARRAY biasa (bukan objek model), karena config/cache.php
        // 'serializable_classes' => false menolak membuka objek dari cache (pengaman keamanan)
        $baris = self::cache()->rememberForever(self::KUNCI_CACHE, fn () => static::query()->aktif()->orderBy('urutan')->orderBy('id')->get()->map->getAttributes()->all());
        // Ubah array kembali menjadi objek model (tanpa query)
        $daftar = static::hydrate($baris);
        // Simpan salinan untuk sisa request
        $app->instance(self::KUNCI_MEMORI, $daftar);

        // Daftar jadwal aktif
        return $daftar;
    }

    // Buang cache (dipanggil setiap kali data berubah)
    public static function lupakanCache(): void
    {
        // Buang salinan memori
        app()->forgetInstance(self::KUNCI_MEMORI);
        // Buang cache file
        self::cache()->forget(self::KUNCI_CACHE);
    }

    // Setiap simpan / hapus otomatis membuang cache
    protected static function booted(): void
    {
        // Setelah disimpan
        static::saved(fn () => self::lupakanCache());
        // Setelah dihapus
        static::deleted(fn () => self::lupakanCache());
    }

    // Jadwal aktif berdasarkan kode (mis. ?jadwal=pagi di alamat halaman), null kalau tidak ada / nonaktif
    public static function dariKode(?string $kode): ?self
    {
        // Cari di daftar aktif (tanpa query)
        return self::daftar()->firstWhere('kode', (string) $kode);
    }

    // Jam mulai "HH:MM" (PostgreSQL menyimpan "HH:MM:SS")
    public function mulai(): string
    {
        // Lima karakter pertama
        return substr((string) $this->jam_mulai, 0, 5);
    }

    // Jam selesai "HH:MM"
    public function selesai(): string
    {
        // Lima karakter pertama
        return substr((string) $this->jam_selesai, 0, 5);
    }

    // Label tampilan, mis. "Pagi"
    public function label(): string
    {
        // Nama jadwal
        return $this->nama;
    }

    // Label jam pendek, mis. "07–14"
    public function labelJam(): string
    {
        // Dua digit jam mulai – dua digit jam selesai
        return substr($this->mulai(), 0, 2).'–'.substr($this->selesai(), 0, 2);
    }

    // Apakah jadwal ini melewati tengah malam (mis. 21:00–07:00)?
    public function lewatTengahMalam(): bool
    {
        // Selesai lebih awal dari mulai
        return $this->selesai() <= $this->mulai();
    }

    // Waktu mulai jadwal ini untuk tanggal tertentu, mis. 7 Nov + Pagi = 7 Nov 07:00
    public function mulaiPada(CarbonInterface $tanggal): Carbon
    {
        // Gabungkan tanggal dengan jam mulai
        return Carbon::parse($tanggal->toDateString().' '.$this->mulai());
    }

    // Waktu selesai jadwal ini untuk tanggal tertentu (jadwal lewat tengah malam selesai keesokan harinya)
    public function selesaiPada(CarbonInterface $tanggal): Carbon
    {
        // Gabungkan tanggal dengan jam selesai
        $akhir = Carbon::parse($tanggal->toDateString().' '.$this->selesai());

        // Lewat tengah malam: selesai di hari berikutnya
        return $this->lewatTengahMalam() ? $akhir->addDay() : $akhir;
    }

    // Apakah jam "HH:MM" berada di dalam jadwal ini?
    public function memuatJam(string $jam): bool
    {
        // Jam mulai & selesai
        [$mulai, $selesai] = [$this->mulai(), $this->selesai()];

        // Jadwal biasa: di antara mulai dan selesai; lewat tengah malam: >= mulai ATAU < selesai
        return $mulai < $selesai ? ($jam >= $mulai && $jam < $selesai) : ($jam >= $mulai || $jam < $selesai);
    }

    // Jadwal aktif yang sedang berjalan pada waktu tertentu (kosong: sekarang).
    // Di luar semua jadwal (mis. 21.00–07.00 kalau tidak ada jadwal malam) dipakai jadwal terakhir (urutan terbesar).
    // Null hanya kalau tidak ada jadwal aktif sama sekali.
    public static function padaWaktu(?CarbonInterface $waktu = null): ?self
    {
        // Jam dan menit, mis. "08:15"
        $jam = ($waktu ?? now())->format('H:i');
        // Jadwal aktif
        $daftar = self::daftar();

        // Yang memuat jam ini, atau jadwal terakhir
        return $daftar->first(fn (self $j) => $j->memuatJam($jam)) ?? $daftar->last();
    }

    // Tanggal jadwal untuk waktu tertentu: jam 03.00 dini hari masih menampilkan jadwal terakhir TANGGAL KEMARIN
    public static function tanggalUntuk(?CarbonInterface $waktu = null): Carbon
    {
        // Waktu acuan
        $waktu = Carbon::instance($waktu ?? now());
        // Jadwal yang sedang berjalan
        $jadwal = self::padaWaktu($waktu);

        // Tanpa jadwal: hari ini. Kalau "mulai" jadwal itu hari ini masih di masa depan, berarti jadwalnya dimulai kemarin
        return $jadwal && $jadwal->mulaiPada($waktu)->greaterThan($waktu) ? $waktu->copy()->subDay()->startOfDay() : $waktu->copy()->startOfDay();
    }

    // Rentang menit dalam sehari [[awal, akhir), ...]; jadwal lewat tengah malam dipecah dua (dipakai cek tumpang tindih)
    public function rentangMenit(): array
    {
        // Ubah "HH:MM" ke menit sejak tengah malam
        $menit = fn (string $j) => (int) substr($j, 0, 2) * 60 + (int) substr($j, 3, 2);
        // Menit mulai & selesai
        [$a, $b] = [$menit($this->mulai()), $menit($this->selesai())];

        // Biasa: satu rentang; lewat tengah malam: [mulai, 24:00) + [00:00, selesai)
        return $a < $b ? [[$a, $b]] : array_values(array_filter([[$a, 1440], [0, $b]], fn ($r) => $r[0] < $r[1]));
    }

    // Apakah jam jadwal ini tumpang tindih dengan jadwal lain?
    public function tumpangTindih(self $lain): bool
    {
        // Bandingkan setiap pasangan rentang
        foreach ($this->rentangMenit() as [$a1, $b1]) {
            // Rentang jadwal lain
            foreach ($lain->rentangMenit() as [$a2, $b2]) {
                // Dua rentang beririsan
                if ($a1 < $b2 && $a2 < $b1) {
                    // Tumpang tindih
                    return true;
                }
            }
        }

        // Tidak ada irisan
        return false;
    }
}
