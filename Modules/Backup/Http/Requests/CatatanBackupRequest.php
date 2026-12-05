<?php

// Lokasi form request di dalam aplikasi
namespace Modules\Backup\Http\Requests;

// Enum hasil test restore
use App\Enums\HasilRestore;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi (enum, exists)
use Illuminate\Validation\Rule;

// Validasi form catatan backup (tambah & ubah)
class CatatanBackupRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Kapasitas: koma desimal diubah jadi titik (mis. "850,5" → "850.5"), spasi dibuang
        if ($this->filled('ukuran_mb')) {
            // Ganti isi kolom ukuran_mb
            $this->merge(['ukuran_mb' => str_replace([',', ' '], ['.', ''], (string) $this->input('ukuran_mb'))]);
        }
        // Nama file tanpa spasi di awal/akhir
        if ($this->filled('nama_file')) {
            // Ganti isi kolom nama_file
            $this->merge(['nama_file' => trim((string) $this->input('nama_file'))]);
        }
    }

    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Nama file wajib
            'nama_file' => ['required', 'string', 'max:200'],
            // Jenis backup wajib, harus jenis aktif ("Belum diisi" nonaktif sehingga tidak bisa dipilih)
            'jenis_backup_id' => ['required', 'integer', Rule::exists('jenis_backup', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Tanggal wajib, tidak boleh di masa depan
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            // Waktu wajib, format jam:menit
            'jam' => ['required', 'date_format:H:i'],
            // Kapasitas MB wajib, angka ≥ 0
            'ukuran_mb' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            // Hasil test restore wajib salah satu nilai enum
            'hasil_restore' => ['required', Rule::enum(HasilRestore::class)],
            // Petugas wajib, harus petugas aktif yang belum dihapus
            'petugas_id' => ['required', 'integer', Rule::exists('petugas', 'id')->where('is_active', true)->whereNull('deleted_at')],
        ];
    }

    // Nama tampilan kolom di pesan error
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['nama_file' => 'nama file', 'jenis_backup_id' => 'jenis backup', 'jam' => 'waktu backup', 'ukuran_mb' => 'kapasitas file', 'hasil_restore' => 'hasil test restore', 'petugas_id' => 'petugas'];
    }
}
