<?php

// Lokasi form request di dalam aplikasi
namespace Modules\ProgramKerja\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi form program kerja (khusus admin)
class ProgramKerjaRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Tahun wajib 2020–2100
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            // Nama program wajib
            'nama' => ['required', 'string', 'max:255'],
            // Deskripsi boleh kosong
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            // Target boleh kosong
            'target' => ['nullable', 'string', 'max:5000'],
            // PIC wajib, petugas aktif
            'pic_id' => ['required', 'integer', Rule::exists('petugas', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Tanggal mulai wajib
            'tgl_mulai' => ['required', 'date'],
            // Tanggal selesai wajib, tidak sebelum tanggal mulai
            'tgl_selesai' => ['required', 'date', 'after_or_equal:tgl_mulai'],
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['tahun' => 'tahun', 'deskripsi' => 'deskripsi', 'target' => 'target', 'pic_id' => 'PIC', 'tgl_mulai' => 'tanggal mulai', 'tgl_selesai' => 'tanggal selesai'];
    }
}
