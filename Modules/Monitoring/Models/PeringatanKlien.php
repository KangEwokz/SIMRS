<?php

// Lokasi model modul Monitoring
namespace Modules\Monitoring\Models;

// Model akun dari inti aplikasi
use App\Models\User;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Fitur soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model peringatan layar ke PC user (tabel peringatan_klien). Dibaca agent PowerShell lewat API.
class PeringatanKlien extends Model
{
    // Soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'peringatan_klien';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        // IP PC tujuan
        'alamat_ip',
        // Nama perangkat / user tujuan
        'nama_perangkat',
        // Judul pop-up
        'judul',
        // Isi pesan
        'pesan',
        // sekali / terus
        'mode',
        // aktif / dibaca / dihentikan
        'status',
        // Akun pengirim
        'created_by',
        // Waktu diterima agent
        'dibaca_at',
        // Waktu dihentikan
        'dihentikan_at',
    ];

    // Pengubah tipe kolom
    protected function casts(): array
    {
        // Kolom waktu sebagai objek tanggal
        return ['dibaca_at' => 'datetime', 'dihentikan_at' => 'datetime'];
    }

    // Nilai lama (acj_nexus) yang dipakai agent PowerShell: mode
    public const MODE_AGENT = ['sekali' => 'once', 'terus' => 'persistent'];

    // Nilai lama (acj_nexus) yang dipakai agent PowerShell: status
    public const STATUS_AGENT = ['aktif' => 'active', 'dibaca' => 'read', 'dihentikan' => 'stopped'];

    // Relasi: akun pengirim
    public function pengirim(): BelongsTo
    {
        // peringatan_klien.created_by → users.id
        return $this->belongsTo(User::class, 'created_by');
    }

    // Bentuk data untuk agent PowerShell: nama kolom & nilai SAMA PERSIS dengan acj_nexus (client_alerts),
    // supaya agent yang sudah terpasang di PC user tetap jalan tanpa diubah
    public function untukAgent(): array
    {
        // Kolom lama => nilai
        return [
            // Id peringatan (dipakai agent untuk ack)
            'id' => $this->id,
            // IP tujuan
            'target_ip' => $this->alamat_ip,
            // Nama perangkat
            'device_name' => $this->nama_perangkat,
            // Judul
            'title' => $this->judul,
            // Pesan
            'message' => $this->pesan,
            // once / persistent
            'mode' => self::MODE_AGENT[$this->mode] ?? 'persistent',
            // active / read / stopped
            'status' => self::STATUS_AGENT[$this->status] ?? 'active',
            // Id akun pengirim
            'created_by' => $this->created_by,
            // Waktu diterima (format JSON standar Laravel, UTC)
            'acknowledged_at' => $this->dibaca_at?->toJSON(),
            // Waktu dihentikan
            'stopped_at' => $this->dihentikan_at?->toJSON(),
            // Waktu dibuat: ditampilkan agent apa adanya di layar ("Waktu: ..."), jadi ditulis WIB yang mudah dibaca
            'created_at' => $this->created_at ? $this->created_at->translatedFormat('j M Y H.i').' WIB' : null,
            // Waktu diubah
            'updated_at' => $this->updated_at?->toJSON(),
        ];
    }
}
