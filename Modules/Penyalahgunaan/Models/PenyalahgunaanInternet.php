<?php

// Lokasi model modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Models;

// Model akun dari inti aplikasi
use App\Models\User;
// Model unit dari inti aplikasi
use App\Models\Unit;
// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Model perangkat jaringan dari modul Monitoring
use Modules\Monitoring\Models\PerangkatJaringan;
// Model peringatan layar dari modul Monitoring
use Modules\Monitoring\Models\PeringatanKlien;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Fitur soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Facade storage (URL foto)
use Illuminate\Support\Facades\Storage;

// Kasus Penyalahgunaan Internet (tabel penyalahgunaan_internet): PC user yang dikunci layarnya dan/atau diblokir.
// Alur status: aktif (terkunci/terblokir) → terverifikasi (Form Penyalahgunaan Internet diisi) → dibuka.
class PenyalahgunaanInternet extends Model
{
    // Pencarian teks + soft delete
    use BisaDicari, SoftDeletes;

    // Nama tabel di database
    protected $table = 'penyalahgunaan_internet';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        // Pelaku
        'alamat_ip', 'mac', 'nama_perangkat', 'temuan',
        // Tindakan
        'perangkat_jaringan_id', 'peringatan_klien_id', 'blokir_jenis', 'blokir_daftar', 'blokir_komentar', 'blokir_batas_waktu', 'ditindak_oleh', 'ditindak_at',
        // Status
        'status',
        // Form Penyalahgunaan Internet
        'nik', 'nama', 'unit_id', 'keterangan', 'foto', 'diverifikasi_oleh', 'diverifikasi_at',
        // Pembukaan
        'dibuka_oleh', 'dibuka_at',
    ];

    // Pengubah tipe kolom: semua waktu sebagai objek tanggal
    protected function casts(): array
    {
        // Daftar cast
        return ['ditindak_at' => 'datetime', 'diverifikasi_at' => 'datetime', 'dibuka_at' => 'datetime'];
    }

    // Label & warna badge per status
    public const STATUS = [
        // Masih terkunci / terblokir, form belum diisi
        'aktif' => ['label' => 'Terkunci', 'warna' => 'rusak'],
        // Form sudah diisi, tombol buka aktif
        'terverifikasi' => ['label' => 'Siap dibuka', 'warna' => 'antri'],
        // Sudah dibuka
        'dibuka' => ['label' => 'Sudah dibuka', 'warna' => 'selesai'],
    ];

    // Relasi: MikroTik (termasuk yang sudah dihapus, supaya kasus lama tetap terbaca)
    public function perangkat(): BelongsTo
    {
        // penyalahgunaan_internet.perangkat_jaringan_id → perangkat_jaringan.id
        return $this->belongsTo(PerangkatJaringan::class, 'perangkat_jaringan_id')->withTrashed();
    }

    // Relasi: peringatan layar yang mengunci PC
    public function peringatan(): BelongsTo
    {
        // penyalahgunaan_internet.peringatan_klien_id → peringatan_klien.id
        return $this->belongsTo(PeringatanKlien::class, 'peringatan_klien_id');
    }

    // Relasi: unit pelaku
    public function unit(): BelongsTo
    {
        // penyalahgunaan_internet.unit_id → units.id (termasuk unit yang sudah dihapus)
        return $this->belongsTo(Unit::class)->withTrashed();
    }

    // Relasi: petugas yang menindak
    public function penindak(): BelongsTo
    {
        // penyalahgunaan_internet.ditindak_oleh → users.id
        return $this->belongsTo(User::class, 'ditindak_oleh');
    }

    // Relasi: petugas yang mengisi form
    public function pemverifikasi(): BelongsTo
    {
        // penyalahgunaan_internet.diverifikasi_oleh → users.id
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    // Relasi: petugas yang membuka
    public function pembuka(): BelongsTo
    {
        // penyalahgunaan_internet.dibuka_oleh → users.id
        return $this->belongsTo(User::class, 'dibuka_oleh');
    }

    // Kasus yang belum dibuka (masih terkunci / terblokir)
    public function scopeBelumDibuka($query): void
    {
        // Status aktif atau terverifikasi
        $query->whereIn('status', ['aktif', 'terverifikasi']);
    }

    // Peta IP yang sedang ditindak untuk penanda di halaman Monitoring: ['10.11.12.5' => ['id' => 3, 'kunci' => true, 'blokir' => 'ip'], ...]
    // Satu query ringan (hanya kasus yang belum dibuka, memakai index status)
    public static function petaAktif(): array
    {
        // Penampung
        $peta = [];
        // Kasus belum dibuka, kolom seperlunya
        foreach (static::belumDibuka()->orderBy('id')->get(['id', 'alamat_ip', 'peringatan_klien_id', 'blokir_jenis']) as $k) {
            // Gabung kalau satu IP punya beberapa kasus
            $lama = $peta[$k->alamat_ip] ?? ['id' => $k->id, 'kunci' => false, 'blokir' => null];
            // Simpan
            $peta[$k->alamat_ip] = ['id' => $lama['id'], 'kunci' => $lama['kunci'] || $k->peringatan_klien_id !== null, 'blokir' => $lama['blokir'] ?? $k->blokir_jenis];
        }

        // Hasil (objek kosong kalau tidak ada, supaya JSON tetap {})
        return $peta;
    }

    // Label status, mis. "Terkunci"
    public function getLabelStatusAttribute(): string
    {
        // Dari daftar status
        return self::STATUS[$this->status]['label'] ?? $this->status;
    }

    // Warna badge status
    public function getWarnaStatusAttribute(): string
    {
        // Dari daftar status
        return self::STATUS[$this->status]['warna'] ?? 'netral';
    }

    // Ringkasan tindakan, mis. "Kunci layar + Blokir IP"
    public function getLabelTindakanAttribute(): string
    {
        // Kumpulan tindakan
        $tindakan = [];
        // Layar dikunci
        if ($this->peringatan_klien_id) {
            // Tambah
            $tindakan[] = 'Kunci layar';
        }
        // Diblokir
        if ($this->blokir_jenis) {
            // Tambah
            $tindakan[] = 'Blokir '.strtoupper($this->blokir_jenis);
        }

        // Gabung
        return implode(' + ', $tindakan) ?: '—';
    }

    // Alamat foto bukti (null kalau belum ada)
    public function getUrlFotoAttribute(): ?string
    {
        // URL publik
        return $this->foto ? Storage::disk('public')->url($this->foto) : null;
    }
}
