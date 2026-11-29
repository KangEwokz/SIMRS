<?php

// Lokasi model modul Voucher
namespace Modules\Voucher\Models;

// Model akun dari inti aplikasi
use App\Models\User;
// Trait pencarian teks
use App\Models\Concerns\BisaDicari;
// Model perangkat jaringan dari modul Monitoring
use Modules\Monitoring\Models\PerangkatJaringan;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Fitur soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model voucher hotspot MikroTik (tabel voucher_hotspot)
class VoucherHotspot extends Model
{
    // Pencarian teks + soft delete
    use BisaDicari, SoftDeletes;

    // Nama tabel di database
    protected $table = 'voucher_hotspot';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        // MikroTik
        'perangkat_jaringan_id',
        // Username login
        'username',
        // Password login
        'password',
        // Profil MikroTik
        'profil',
        // Label profil
        'label_profil',
        // Batas waktu (limit-uptime)
        'batas_waktu',
        // No. rekam medis
        'no_mr',
        // Nama pasien
        'nama_pasien',
        // Catatan
        'catatan',
        // Kode batch
        'kode_batch',
        // Comment MikroTik
        'komentar',
        // Waktu pertama dipakai
        'pertama_dipakai_at',
        // Akun pembuat
        'created_by',
    ];

    // Pengubah tipe kolom
    protected function casts(): array
    {
        // Waktu pertama dipakai sebagai objek tanggal
        return ['pertama_dipakai_at' => 'datetime'];
    }

    // Relasi: MikroTik tempat voucher dibuat (termasuk perangkat yang sudah dihapus, supaya riwayat tetap terbaca)
    public function perangkat(): BelongsTo
    {
        // voucher_hotspot.perangkat_jaringan_id → perangkat_jaringan.id
        return $this->belongsTo(PerangkatJaringan::class, 'perangkat_jaringan_id')->withTrashed();
    }

    // Relasi: akun pembuat
    public function pembuat(): BelongsTo
    {
        // voucher_hotspot.created_by → users.id
        return $this->belongsTo(User::class, 'created_by');
    }
}
