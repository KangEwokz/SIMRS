<?php

// Lokasi form request di dalam aplikasi
namespace Modules\ProgramKerja\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi form kegiatan program kerja (khusus admin)
class ProgramKegiatanRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Nama kegiatan wajib
            'nama' => ['required', 'string', 'max:255'],
            // PIC wajib, petugas aktif
            'pic_id' => ['required', 'integer', Rule::exists('petugas', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Tanggal mulai wajib
            'tgl_mulai' => ['required', 'date'],
            // Tanggal selesai wajib, tidak sebelum mulai
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
            // Bobot 1–10 (untuk progres tertimbang)
            'bobot' => ['required', 'integer', 'min:1', 'max:10'],
            // Status wajib
            'status' => ['required', Rule::in(['belum_mulai', 'berjalan', 'berisiko', 'selesai'])],
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['pic_id' => 'PIC', 'tgl_mulai' => 'tanggal mulai', 'tgl_selesai' => 'tanggal selesai', 'bobot' => 'bobot', 'status' => 'status'];
    }
}
