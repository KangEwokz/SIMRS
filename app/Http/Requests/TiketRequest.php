<?php

// Lokasi form request di dalam aplikasi
namespace App\Http\Requests;

// Enum jenis proses (pilihan form tanpa "Belum diisi")
use App\Enums\JenisProses;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi form tiket maintenance (baru dan ubah).
// Field wajib sesuai CLAUDE.md: panggil_at, unit_id, nama_pemanggil, perangkat_id, kategori_perbaikan_id, problem, petugas_id, jenis_proses
class TiketRequest extends FormRequest
{
    // Gabungkan tanggal + jam panggil menjadi satu nilai panggil_at sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Ambil isian tanggal dan jam
        $tanggal = $this->input('tanggal_panggil');
        // Jam, mis. "10:30"
        $jam = $this->input('jam_panggil');

        // Kalau keduanya terisi, gabungkan jadi "2026-11-07 10:30"
        if ($tanggal && $jam) {
            // Simpan ke field panggil_at
            $this->merge(['panggil_at' => "{$tanggal} {$jam}"]);
        }
    }

    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Tanggal panggil wajib, format YYYY-MM-DD
            'tanggal_panggil' => ['required', 'date_format:Y-m-d'],
            // Jam panggil wajib, format HH:MM
            'jam_panggil' => ['required', 'date_format:H:i'],
            // Gabungan tanggal + jam: tanggal valid dan tidak boleh di masa depan
            'panggil_at' => ['required', 'date', 'before_or_equal:now'],
            // Unit wajib dan harus unit aktif
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Nama pemanggil wajib
            'nama_pemanggil' => ['required', 'string', 'max:100'],
            // Perangkat wajib dan harus aktif
            'perangkat_id' => ['required', 'integer', Rule::exists('perangkat', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Kategori wajib dan harus aktif (kategori "Belum diisi" nonaktif, jadi otomatis ditolak)
            'kategori_perbaikan_id' => ['required', 'integer', Rule::exists('kategori_perbaikan', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Aset boleh kosong; kalau diisi harus aset milik unit yang dipilih
            'asset_id' => ['nullable', 'integer', Rule::exists('assets', 'id')->where('unit_id', $this->integer('unit_id'))->whereNull('deleted_at')],
            // Masalah wajib
            'problem' => ['required', 'string', 'max:2000'],
            // Petugas wajib dan harus aktif (petugas "Belum diisi" nonaktif, jadi otomatis ditolak)
            'petugas_id' => ['required', 'integer', Rule::exists('petugas', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Jenis proses wajib, salah satu pilihan form (tanpa "belum_diisi")
            'jenis_proses' => ['required', Rule::in(array_map(fn (JenisProses $j) => $j->value, JenisProses::pilihanForm()))],
            // Detail perbaikan boleh kosong (diisi saat ubah tiket yang sudah dikerjakan)
            'detail_perbaikan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    // Nama tampilan kolom khusus form ini
    public function attributes(): array
    {
        // Daftar nama kolom
        return [
            // Tanggal panggil
            'tanggal_panggil' => 'tanggal panggil',
            // Jam panggil
            'jam_panggil' => 'jam panggil',
            // Masalah
            'problem' => 'masalah',
            // Aset
            'asset_id' => 'aset',
        ];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Daftar pesan
        return [
            // Waktu panggil di masa depan
            'panggil_at.before_or_equal' => 'Waktu panggil tidak boleh lebih dari waktu sekarang.',
            // Aset bukan milik unit yang dipilih
            'asset_id.exists' => 'Aset yang dipilih bukan milik unit pemanggil.',
        ];
    }

    // Data siap simpan: tanpa field bantu tanggal_panggil dan jam_panggil
    public function dataTiket(): array
    {
        // Ambil data valid kecuali dua field bantu
        return collect($this->validated())->except(['tanggal_panggil', 'jam_panggil'])->all();
    }
}
