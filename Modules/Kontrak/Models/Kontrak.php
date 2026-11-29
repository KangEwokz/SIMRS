<?php

// Lokasi model di dalam aplikasi
namespace Modules\Kontrak\Models;

// Query builder (scope)
use Illuminate\Database\Eloquent\Builder;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Facade storage (alamat dokumen)
use Illuminate\Support\Facades\Storage;

// Model kontrak / service agreement (tabel kontrak). Berdiri sendiri, tidak terhubung ke tabel lain.
// Status (aktif / segera habis / berakhir) TIDAK disimpan, tetapi dihitung dari tanggal (CLAUDE.md bagian 5).
class Kontrak extends Model
{
    // Pakai soft delete
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'kontrak';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nama', 'layanan', 'vendor', 'no_kontrak', 'nilai', 'tgl_mulai', 'tgl_berakhir', 'ingatkan_hari', 'file_dokumen', 'keterangan'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Tanggal mulai
            'tgl_mulai' => 'date',
            // Tanggal berakhir
            'tgl_berakhir' => 'date',
            // Nilai rupiah, 2 angka di belakang koma
            'nilai' => 'decimal:2',
            // Hari pengingat
            'ingatkan_hari' => 'integer',
        ];
    }

    // Sisa hari sampai berakhir (negatif kalau sudah lewat)
    public function getSisaHariAttribute(): int
    {
        // Selisih hari dari hari ini ke tanggal berakhir
        return (int) today()->diffInDays($this->tgl_berakhir, false);
    }

    // Status dihitung dari tanggal: 'berakhir', 'segera_habis', atau 'aktif'
    public function getStatusAttribute(): string
    {
        // Ambil sisa hari
        $sisa = $this->sisa_hari;

        // Tentukan status
        return match (true) {
            // Sudah lewat tanggal berakhir
            $sisa < 0 => 'berakhir',
            // Masuk masa pengingat (mis. H-30)
            $sisa <= $this->ingatkan_hari => 'segera_habis',
            // Masih jauh
            default => 'aktif',
        };
    }

    // Label status, mis. "Segera habis"
    public function getLabelStatusAttribute(): string
    {
        // Ubah status menjadi teks
        return match ($this->status) {
            // Berakhir
            'berakhir' => 'Berakhir',
            // Segera habis
            'segera_habis' => 'Segera habis',
            // Aktif
            default => 'Aktif',
        };
    }

    // Warna badge status (komponen <x-badge>)
    public function getWarnaStatusAttribute(): string
    {
        // Ubah status menjadi warna
        return match ($this->status) {
            // Berakhir: merah
            'berakhir' => 'rusak',
            // Segera habis: oranye
            'segera_habis' => 'antri',
            // Aktif: hijau
            default => 'selesai',
        };
    }

    // Alamat web dokumen kontrak (null kalau tidak ada)
    public function getUrlDokumenAttribute(): ?string
    {
        // URL dari disk public
        return $this->file_dokumen ? Storage::disk('public')->url($this->file_dokumen) : null;
    }

    // Scope: saring status (dihitung di database, karena status tidak disimpan).
    // Di PostgreSQL tanggal dikurangi tanggal = selisih hari (bilangan bulat), pengganti DATEDIFF MySQL
    public function scopeStatus(Builder $query, ?string $status): void
    {
        // Pilih kondisi sesuai status
        match ($status) {
            // Sudah lewat
            'berakhir' => $query->whereDate('tgl_berakhir', '<', today()),
            // Dalam masa pengingat: 0 ≤ sisa hari ≤ ingatkan_hari
            'segera_habis' => $query->whereRaw('(tgl_berakhir - CAST(? AS date)) BETWEEN 0 AND ingatkan_hari', [today()->toDateString()]),
            // Masih aktif: sisa hari > ingatkan_hari
            'aktif' => $query->whereRaw('(tgl_berakhir - CAST(? AS date)) > ingatkan_hari', [today()->toDateString()]),
            // Selain itu: tidak disaring
            default => null,
        };
    }
}
