<?php

// Lokasi model modul Monitoring
namespace Modules\Monitoring\Models;

// Model unit (lokasi perangkat) dari inti aplikasi
use App\Models\Unit;
// Trait pencarian teks (cari di beberapa kolom dengan ilike)
use App\Models\Concerns\BisaDicari;
// Model aset dari modul Asset
use Modules\Asset\Models\Asset;
// Model voucher dari modul Voucher
use Modules\Voucher\Models\VoucherHotspot;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Fitur soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model perangkat jaringan yang dipantau lewat SSH (tabel perangkat_jaringan): MikroTik & server Linux
class PerangkatJaringan extends Model
{
    // Pencarian teks + soft delete
    use BisaDicari, SoftDeletes;

    // Nama tabel di database
    protected $table = 'perangkat_jaringan';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        // Nama perangkat
        'nama',
        // Alamat IP
        'alamat_ip',
        // mikrotik / server_linux
        'kategori',
        // Nama server hotspot (mikrotik)
        'hotspot_server',
        // Port SSH
        'ssh_port',
        // User SSH
        'ssh_username',
        // Password SSH (dienkripsi otomatis)
        'ssh_password',
        // Hasil uji koneksi terakhir
        'status',
        // Lokasi (unit)
        'unit_id',
        // Aset terkait
        'asset_id',
        // Ikut dipantau atau tidak
        'is_active',
    ];

    // Password SSH tidak pernah ikut keluar saat model diubah jadi array / JSON
    protected $hidden = ['ssh_password'];

    // Nama server hotspot bawaan RS (dipakai kalau kolom hotspot_server kosong)
    public const HOTSPOT_SERVER_BAWAAN = 'HOSPOT RS BHAKTI HUSADA II PURWAKARTA';

    // Label kategori untuk tampilan
    public const KATEGORI = ['mikrotik' => 'MikroTik', 'server_linux' => 'Server Linux'];

    // Pengubah tipe kolom
    protected function casts(): array
    {
        // Daftar cast
        return [
            // Password SSH dienkripsi di database (kunci APP_KEY), otomatis dibuka saat dibaca
            'ssh_password' => 'encrypted',
            // Port sebagai angka
            'ssh_port' => 'integer',
            // Aktif sebagai true/false
            'is_active' => 'boolean',
        ];
    }

    // Relasi: lokasi perangkat (unit)
    public function unit(): BelongsTo
    {
        // perangkat_jaringan.unit_id → units.id
        return $this->belongsTo(Unit::class);
    }

    // Relasi: data aset perangkat
    public function asset(): BelongsTo
    {
        // perangkat_jaringan.asset_id → assets.id
        return $this->belongsTo(Asset::class);
    }

    // Relasi: voucher yang dibuat di MikroTik ini
    public function voucher(): HasMany
    {
        // voucher_hotspot.perangkat_jaringan_id → perangkat_jaringan.id
        return $this->hasMany(VoucherHotspot::class);
    }

    // Apakah perangkat ini MikroTik?
    public function isMikrotik(): bool
    {
        // Bandingkan kategori
        return $this->kategori === 'mikrotik';
    }

    // Apakah password SSH sudah diisi? (perangkat hasil salin dari acj_nexus belum punya password)
    public function punyaPassword(): bool
    {
        // Password tidak kosong
        return filled($this->ssh_password);
    }

    // Nama server hotspot yang dipakai (kolom, atau nama bawaan RS)
    public function getServerHotspotAttribute(): string
    {
        // Kolom kalau terisi, selain itu bawaan
        return $this->hotspot_server ?: self::HOTSPOT_SERVER_BAWAAN;
    }

    // Label kategori, mis. "MikroTik"
    public function getLabelKategoriAttribute(): string
    {
        // Ambil dari daftar label
        return self::KATEGORI[$this->kategori] ?? $this->kategori;
    }

    // Warna badge status untuk <x-badge>
    public function getWarnaStatusAttribute(): string
    {
        // online = hijau, offline = merah, belum dicek = abu
        return match ($this->status) {
            // Hijau
            'online' => 'selesai',
            // Merah
            'offline' => 'rusak',
            // Abu
            default => 'netral',
        };
    }

    // Label status untuk tampilan
    public function getLabelStatusAttribute(): string
    {
        // Terjemahan nilai status
        return match ($this->status) {
            // Online
            'online' => 'Online',
            // Offline
            'offline' => 'Offline',
            // Belum pernah dicek
            default => 'Belum dicek',
        };
    }
}
