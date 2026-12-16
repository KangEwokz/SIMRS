<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Query builder (scope)
use Illuminate\Database\Eloquent\Builder;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master IP per Unit (tabel ip_unit, langkah 10.2): perangkat (IP + MAC + nama perangkat) → unit.
// Sejak 7 Des 2026 form hanya mengisi satu IP per baris (ip_akhir otomatis = ip_awal); kolom ip_awal & ip_akhir bertipe
// inet PostgreSQL, jadi pencocokan IP dilakukan di database (data lama berupa rentang tetap terbaca).
class IpUnit extends Model
{
    // Scope aktif + soft delete
    use PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'ip_unit';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['unit_id', 'nama_perangkat', 'ip_awal', 'ip_akhir', 'mac_address', 'keterangan', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // is_active dibaca sebagai true / false
        return ['is_active' => 'boolean'];
    }

    // Relasi: unit pemilik rentang
    public function unit(): BelongsTo
    {
        // ip_unit.unit_id → units.id
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    // Scope: rentang yang memuat IP tertentu, mis. IpUnit::memuat('10.10.10.25')
    public function scopeMemuat(Builder $query, string $ip): void
    {
        // ip_awal ≤ ip ≤ ip_akhir (dibandingkan sebagai inet)
        $query->whereRaw('CAST(? AS inet) BETWEEN ip_awal AND ip_akhir', [$ip]);
    }

    // Scope: rentang yang bertumpuk dengan rentang lain (awal..akhir)
    public function scopeBertumpuk(Builder $query, string $awal, string $akhir): void
    {
        // Dua rentang bertumpuk kalau awal ini ≤ akhir lain dan akhir ini ≥ awal lain
        $query->whereRaw('ip_awal <= CAST(? AS inet) AND ip_akhir >= CAST(? AS inet)', [$akhir, $awal]);
    }

    // Jumlah alamat dalam rentang, mis. 10.10.10.1–10.10.10.50 = 50
    public function getJumlahAlamatAttribute(): int
    {
        // Selisih nilai angka IPv4 + 1
        return (int) (ip2long($this->ip_akhir) - ip2long($this->ip_awal)) + 1;
    }

    // Teks rentang: satu IP ditulis sekali, rentang ditulis "awal – akhir"
    public function getRentangAttribute(): string
    {
        // Sama = satu IP
        return $this->ip_awal === $this->ip_akhir ? $this->ip_awal : $this->ip_awal.' – '.$this->ip_akhir;
    }

    // Rapikan nama perangkat: abaikan nilai kosong, "-", atau stok "IP Kosong" (sama dengan aturan Laporan Platform Internet)
    public static function namaPerangkatBersih(?string $nama): ?string
    {
        // Buang spasi di awal/akhir
        $bersih = trim((string) $nama);
        // Kosong, strip, atau penanda stok IP Kosong tidak dianggap nama perangkat
        if ($bersih === '' || $bersih === '-' || mb_strtolower($bersih) === 'ip kosong') {
            // Tidak punya nama perangkat
            return null;
        }

        // Nama perangkat yang sah
        return $bersih;
    }

    // Peta IP → nama perangkat (cadangan nama unit untuk rentang lama) dari Master IP per Unit aktif dalam 1 query.
    // Dipakai halaman Jaringan › Log DNS untuk menampilkan nama perangkat per baris IP (maks. 25 IP per halaman)
    public static function petaNamaPerangkat(array $daftarIp): array
    {
        // Ambil hanya alamat IPv4 yang sah dan unik
        $ipValid = array_values(array_unique(array_filter(
            $daftarIp,
            fn ($ip) => is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
        )));
        // Tidak ada IP yang perlu dicari: 0 query
        if ($ipValid === []) {
            // Kosong
            return [];
        }

        // Ambil baris Master IP per Unit aktif yang memuat salah satu IP (1 query + eager load unit)
        $baris = self::aktif()
            // Muat unit sekaligus sebagai cadangan jika nama perangkat kosong (hindari N+1)
            ->with('unit:id,nama')
            // Cocokkan setiap IP terhadap rentang ip_awal..ip_akhir (inet PostgreSQL)
            ->where(function (Builder $q) use ($ipValid) {
                // Setiap IP unik pada halaman ini
                foreach ($ipValid as $ip) {
                    // IP berada di dalam rentang baris ini
                    $q->orWhereRaw('CAST(? AS inet) BETWEEN ip_awal AND ip_akhir', [$ip]);
                }
            })
            // Kolom minimal yang dibutuhkan
            ->get(['id', 'unit_id', 'nama_perangkat', 'ip_awal', 'ip_akhir']);

        // Siapkan batas biner setiap baris master supaya pencocokan cepat dan aman di 32/64-bit
        $daftarMaster = [];
        // Ubah tiap baris master menjadi batas awal–akhir + label
        foreach ($baris as $item) {
            // Utamakan nama perangkat bersih, cadangan nama unit
            $label = self::namaPerangkatBersih($item->nama_perangkat) ?? $item->unit?->nama;
            // Lewati baris stok kosong yang juga belum punya unit
            if ($label === null) {
                // Lanjut baris berikutnya
                continue;
            }
            // Rapikan akhiran /32 bila ada dari tipe inet PostgreSQL
            $awal = inet_pton(explode('/', (string) $item->ip_awal)[0]);
            // Batas akhir rentang
            $akhir = inet_pton(explode('/', (string) $item->ip_akhir)[0]);
            // Simpan jika kedua alamat sah
            if ($awal !== false && $akhir !== false) {
                // Simpan ke daftar pencocokan
                $daftarMaster[] = ['awal' => $awal, 'akhir' => $akhir, 'label' => $label];
            }
        }

        // Hasil akhir: ['10.10.10.25' => 'PC Kasir 1', ...]
        $peta = [];
        // Cocokkan tiap IP unik dengan daftar master
        foreach ($ipValid as $ip) {
            // Representasi biner IP
            $bin = inet_pton($ip);
            // Lewati jika gagal konversi
            if ($bin === false) {
                // Lanjut
                continue;
            }
            // Cari baris master yang memuat IP ini
            foreach ($daftarMaster as $m) {
                // IP berada dalam rentang master
                if ($bin >= $m['awal'] && $bin <= $m['akhir']) {
                    // Simpan label perangkat
                    $peta[$ip] = $m['label'];
                    // Cukup satu kecocokan (rentang aktif tidak bertumpuk)
                    break;
                }
            }
        }

        // Kembalikan peta IP → nama perangkat
        return $peta;
    }

    // Daftar pilihan perangkat aktif (1 IP per perangkat + nama perangkat terisi) untuk dropdown filter Log DNS, urut A–Z
    public static function daftarPilihanPerangkat(): array
    {
        // Ambil baris aktif satu IP yang sudah punya nama perangkat bersih (bukan kosong / "-" / "IP Kosong")
        return self::aktif()
            // Hanya baris 1 IP (bukan rentang lama)
            ->whereColumn('ip_awal', 'ip_akhir')
            // Wajib punya nama perangkat yang bukan stok kosong
            ->whereNotNull('nama_perangkat')
            ->whereRaw("TRIM(nama_perangkat) NOT IN ('', '-') AND LOWER(TRIM(nama_perangkat)) <> 'ip kosong'")
            // Urut nama perangkat A–Z lalu IP kecil ke besar
            ->orderByRaw('LOWER(TRIM(nama_perangkat)) ASC, ip_awal ASC')
            // Ambil alamat IP bersih (tanpa /32) dan nama perangkat bersih
            ->selectRaw('HOST(ip_awal) AS ip, TRIM(nama_perangkat) AS nama')
            // Query ringan tanpa hidrasi relasi
            ->toBase()
            // Jalankan
            ->get()
            // Ubah jadi array sederhana untuk view
            ->map(fn ($r) => ['ip' => (string) $r->ip, 'nama' => (string) $r->nama])
            ->all();
    }
}
