<?php

// Lokasi model di dalam modul Monitoring
namespace Modules\Monitoring\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik"
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model ringkasan performa harian perangkat jaringan (tabel performa_harian, revisi Rekap IT 5 Des 2026).
// Diisi PencatatPerforma setiap kali resource diambil lewat tombol / halaman Monitoring. Rata-rata = jumlah ÷ sampel.
class PerformaHarian extends Model
{
    // Nama tabel di database
    protected $table = 'performa_harian';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['perangkat_jaringan_id', 'tanggal', 'sampel', 'cpu_jumlah', 'cpu_maks', 'ram_persen_jumlah', 'disk_persen_jumlah', 'ram_total_mb', 'ram_pakai_mb', 'disk_total_mb', 'disk_pakai_mb', 'terakhir_at'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return ['tanggal' => 'date', 'terakhir_at' => 'datetime'];
    }

    // Perangkat pemilik baris
    public function perangkat(): BelongsTo
    {
        // performa_harian.perangkat_jaringan_id → perangkat_jaringan.id
        return $this->belongsTo(PerangkatJaringan::class, 'perangkat_jaringan_id');
    }
}
