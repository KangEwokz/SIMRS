<?php

// Lokasi model modul Server Visitor
namespace Modules\ServerVisitor\Models;

// Model Master Petugas (pendamping IT)
use App\Models\Petugas;
// Model akun pencatat
use App\Models\User;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Enum kategori pengunjung
use Modules\ServerVisitor\Enums\KategoriVisitor;

// Model catatan kunjungan ruang server (tabel server_visitor):
// Nama Pengunjung, Kategori (Internal/Eksternal), Instansi/Unit, Keperluan,
// Tanggal In, Pukul In (WIB), Tanggal Out, Pukul Out (WIB), No HP, No KTP/NIP, Pendamping IT.
class ServerVisitor extends Model
{
    use SoftDeletes;

    protected $table = 'server_visitor';

    protected $fillable = [
        'nama_pengunjung',
        'kategori',
        'instansi_unit',
        'keperluan',
        'tanggal_in',
        'pukul_in',
        'tanggal_out',
        'pukul_out',
        'no_hp',
        'no_identitas',
        'petugas_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'kategori' => KategoriVisitor::class,
            'tanggal_in' => 'date',
            'tanggal_out' => 'date',
        ];
    }

    // Pendamping (Petugas IT)
    public function pendamping(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'petugas_id');
    }

    // Akun pencatat
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Pukul In tanpa detik + WIB, mis. "09:15 WIB"
    public function getPukulInTampilAttribute(): string
    {
        return $this->pukul_in ? substr((string) $this->pukul_in, 0, 5).' WIB' : '—';
    }

    // Pukul Out tanpa detik + WIB, mis. "11:30 WIB" atau "—"
    public function getPukulOutTampilAttribute(): string
    {
        return $this->pukul_out ? substr((string) $this->pukul_out, 0, 5).' WIB' : '—';
    }

    // Apakah pengunjung sudah tercatat keluar dari ruang server?
    public function getSudahKeluarAttribute(): bool
    {
        return $this->tanggal_out !== null && filled($this->pukul_out);
    }
}
