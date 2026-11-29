<?php

// Lokasi model di dalam aplikasi
namespace Modules\Agenda\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model agenda rapat / kegiatan tim IT (tabel agenda), beserta notulen
class Agenda extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'agenda';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['judul', 'jenis', 'tempat', 'tanggal', 'jam', 'link', 'notulen', 'status'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Tanggal sebagai objek tanggal
        return ['tanggal' => 'date'];
    }

    // Relasi: peserta agenda
    public function peserta(): HasMany
    {
        // Lewat agenda_peserta.agenda_id, urut input
        return $this->hasMany(AgendaPeserta::class, 'agenda_id')->orderBy('id');
    }

    // Relasi: tindak lanjut hasil rapat
    public function tindakLanjut(): HasMany
    {
        // Lewat agenda_tindak_lanjut.agenda_id, urut input
        return $this->hasMany(AgendaTindakLanjut::class, 'agenda_id')->orderBy('id');
    }

    // Label status, mis. "Terjadwal"
    public function getLabelStatusAttribute(): string
    {
        // Huruf depan kapital
        return ucfirst($this->status);
    }

    // Warna badge status
    public function getWarnaStatusAttribute(): string
    {
        // Ubah status menjadi warna
        return match ($this->status) {
            // Selesai: hijau
            'selesai' => 'selesai',
            // Batal: merah
            'batal' => 'rusak',
            // Terjadwal: biru
            default => 'dikerjakan',
        };
    }

    // Jam pendek, mis. "09.00"
    public function getJamPendekAttribute(): string
    {
        // Ambil HH:MM lalu ganti titik dua dengan titik
        return str_replace(':', '.', substr((string) $this->jam, 0, 5));
    }
}
