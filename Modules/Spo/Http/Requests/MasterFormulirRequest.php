<?php

// Lokasi Form Request modul SPO & Formulir
namespace Modules\Spo\Http\Requests;

// Batas ukuran unggahan dari Setting Parameter
use App\Support\Unggahan;
// Form Request dasar
use Illuminate\Foundation\Http\FormRequest;
// Aturan unique / exists
use Illuminate\Validation\Rule;
// Validator (pemeriksaan tambahan)
use Illuminate\Validation\Validator;

// Validasi tambah / ubah Master Formulir (langkah 13.11): kode angka (FORM-<n>), nama, berkas template, keterangan
class MasterFormulirRequest extends FormRequest
{
    // Aturan isian
    public function rules(): array
    {
        // Baris yang diubah (null saat tambah)
        $master = $this->route('master_formulir');

        // Daftar aturan
        return [
            // Angka kode FORM-<n>: unik di antara yang belum dihapus
            'kode_urut' => ['required', 'integer', 'min:1', 'max:999', Rule::unique('master_formulir', 'kode_urut')->whereNull('deleted_at')->ignore($master?->id)],
            // Nama formulir
            'nama' => ['required', 'string', 'max:200'],
            // Berkas template: wajib saat tambah; Word / Excel / PDF
            'file' => [$master?->file ? 'nullable' : 'required', 'file', 'mimes:pdf,doc,docx,xls,xlsx', Unggahan::aturan('dokumen')],
            // Keterangan
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    // Pemeriksaan setelah aturan dasar lolos
    public function after(): array
    {
        // Daftar pemeriksaan
        return [
            function (Validator $validator) {
                // Baris yang diubah
                $master = $this->route('master_formulir');
                // Kode diganti padahal sudah ada arsip yang memakai kode lama di nomornya
                if ($master && (int) $this->input('kode_urut') !== (int) $master->kode_urut && $master->arsip()->withTrashed()->exists()) {
                    // Tolak
                    $validator->errors()->add('kode_urut', "Kode {$master->kode} tidak bisa diganti karena sudah dipakai di nomor arsip formulir.");
                }
            },
        ];
    }

    // Nama isian di pesan error
    public function attributes(): array
    {
        // Label ramah
        return ['kode_urut' => 'kode formulir', 'nama' => 'nama formulir', 'file' => 'berkas formulir kosong'];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Kode sudah dipakai
        return ['kode_urut.unique' => 'Kode FORM-:input sudah dipakai formulir lain.'];
    }
}
