<?php

// Lokasi form request modul Uraian Tugas / JOBDESK
namespace Modules\UraianTugas\Http\Requests;

// Helper batas ukuran unggahan dari Setting Parameter (unggah_scan_mb)
use App\Support\Unggahan;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Validator untuk cek duplikat pemegang
use Illuminate\Validation\Validator;
// Model Uraian Tugas
use Modules\UraianTugas\Models\UraianTugas;

// Validasi tambah cepat SDM pemegang jabatan dari halaman detail Uraian Tugas / JOBDESK
class TambahPemegangRequest extends FormRequest
{
    // Dokumen Uraian Tugas induk dari parameter route
    public function uraianTugas(): UraianTugas
    {
        return $this->route('uraianTugas');
    }

    // Rapikan spasi sebelum divalidasi
    protected function prepareForValidation(): void
    {
        $kode = trim((string) $this->input('kode', ''));
        $nama = trim((string) $this->input('nama', ''));
        $jabatan = trim((string) $this->input('jabatan', ''));

        $this->merge([
            'kode' => $kode === '' ? null : $kode,
            'nama' => $nama,
            'jabatan' => $jabatan === '' ? 'Pemegang Jabatan' : $jabatan,
        ]);
    }

    // Aturan validasi
    public function rules(): array
    {
        return [
            'kode' => ['nullable', 'string', 'max:100'],
            'nama' => ['required', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'file_scan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', Unggahan::aturan('scan')],
        ];
    }

    // Cegah menambahkan SDM yang sama dua kali pada satu jobdesk
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $dokumen = $this->uraianTugas();
                $kode = $this->input('kode');
                $nama = (string) $this->input('nama');

                $sudahAda = $dokumen->pemegang()
                    ->where(function ($q) use ($kode, $nama) {
                        if ($kode !== null && $kode !== '') {
                            $q->whereRaw('LOWER(kode) = ?', [mb_strtolower($kode)]);
                        } else {
                            $q->whereNull('kode')
                                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)]);
                        }
                    })
                    ->exists();

                if ($sudahAda) {
                    $validator->errors()->add('nama', 'SDM ini sudah terdaftar sebagai pemegang Uraian Tugas ini.');
                }
            },
        ];
    }

    // Nama kolom ramah bahasa Indonesia
    public function attributes(): array
    {
        return [
            'kode' => 'pilihan SDM',
            'nama' => 'nama SDM pemegang jabatan',
            'jabatan' => 'jabatan pada TTD',
            'file_scan' => 'berkas copy TTD & cap basah',
        ];
    }
}
