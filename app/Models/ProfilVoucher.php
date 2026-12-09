<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Trait scope aktif() dan filterStatus()
use App\Models\Concerns\PunyaStatusAktif;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Kumpulan data
use Illuminate\Support\Collection;

// Master Profil Voucher hotspot (langkah 13.7, menggantikan konstanta VoucherHotspotService::PROFIL).
// Nama harus sama persis dengan user profile hotspot di MikroTik. Nama, awalan, dan batas waktu ikut masuk ke perintah
// MikroTik, jadi formatnya dibatasi ketat di ProfilVoucherRequest (pola di konstanta POLA_*).
class ProfilVoucher extends Model
{
    // Pencarian, status aktif, soft delete
    use BisaDicari, PunyaStatusAktif, SoftDeletes;

    // Nama tabel di database
    protected $table = 'profil_voucher';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nama', 'awalan', 'batas_waktu', 'keterangan', 'urutan', 'is_active'];

    // Pola nama: huruf, angka, spasi, garis bawah, strip (diawali huruf/angka)
    public const POLA_NAMA = '/^[A-Za-z0-9][A-Za-z0-9 _\-]*$/';

    // Pola awalan username: 2–5 huruf kecil
    public const POLA_AWALAN = '/^[a-z]{2,5}$/';

    // Pola batas waktu MikroTik: gabungan minggu/hari/jam/menit berurutan, mis. 3d, 4h, 1d12h, 30m
    public const POLA_BATAS = '/^(?=\d)(\d+w)?(\d+d)?(\d+h)?(\d+m)?$/';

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

    // Profil aktif untuk pilihan form, urut tampil (1 query kecil, hanya di halaman voucher)
    public static function pilihan(): Collection
    {
        // Aktif, urut tampil lalu nama
        return static::aktif()->orderBy('urutan')->orderBy('nama')->get();
    }

    // Label di kartu voucher: spasi diganti garis bawah, mis. "HALAYAK UMUM" → "HALAYAK_UMUM"
    public function label(): string
    {
        // Ganti spasi
        return str_replace(' ', '_', $this->nama);
    }

    // Batas waktu dalam bahasa sehari-hari, mis. "1d12h" → "1 hari 12 jam"
    public static function labelBatas(?string $batas): string
    {
        // Nama satuan
        $satuan = ['w' => 'minggu', 'd' => 'hari', 'h' => 'jam', 'm' => 'menit'];
        // Pecah angka + satuan
        preg_match_all('/(\d+)([wdhm])/', (string) $batas, $bagian, PREG_SET_ORDER);

        // Gabungkan, mis. "3 hari"; kosong kalau format tidak dikenal
        return implode(' ', array_map(fn ($b) => $b[1].' '.$satuan[$b[2]], $bagian)) ?: (string) $batas;
    }
}
