<?php

// Lokasi form request modul Uraian Tugas / JOBDESK
namespace Modules\UraianTugas\Http\Requests;

// Helper batas ukuran unggahan dari Setting Parameter (unggah_scan_mb)
use App\Support\Unggahan;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi unggah berkas copy scan TTD & Cap Basah untuk satu SDM pemegang Uraian Tugas / JOBDESK
class ScanUraianTugasRequest extends FormRequest
{
    // Aturan validasi (sama dengan ScanSpoRequest & ScanSuratRequest: PDF/JPG/PNG, maks. unggah_scan_mb)
    public function rules(): array
    {
        return [
            'file_scan' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', Unggahan::aturan('scan')],
        ];
    }

    // Nama kolom ramah bahasa Indonesia
    public function attributes(): array
    {
        return [
            'file_scan' => 'berkas scan TTD & cap basah',
        ];
    }
}
