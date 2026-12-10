<?php

// Lokasi Form Request modul SPO & Formulir
namespace Modules\Spo\Http\Requests;

// Batas ukuran unggahan dari Setting Parameter
// Pilihan perihal
use Modules\Spo\Enums\PerihalFormulir;
use App\Support\Unggahan;
// Form Request dasar
use Illuminate\Foundation\Http\FormRequest;
// Aturan unique / exists
use Illuminate\Validation\Rule;

// Validasi tambah / ubah Arsip Formulir (langkah 13.11): formulir yang sudah diisi & di-TTD user
class FormulirRequest extends FormRequest
{
    // Aturan isian
    public function rules(): array
    {
        // Baris yang diubah (null saat tambah)
        $formulir = $this->route('formulir');

        // Daftar aturan
        return [
            // Asal formulir: master yang aktif (saat ubah, master lama tetap boleh walau sudah nonaktif); kondisi aktif/lama dikurung supaya tidak lolos dari syarat belum dihapus
            'master_formulir_id' => ['required', 'integer', Rule::exists('master_formulir', 'id')->whereNull('deleted_at')->where(fn ($q) => $q->where(fn ($w) => $w->where('is_active', true)->when($formulir, fn ($x) => $x->orWhere('id', $formulir->master_formulir_id))))],
            // Tanggal pembuatan (tanggal formulir diisi user), tidak boleh di masa depan
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            // Unit pemohon: unit aktif (saat ubah, unit lama tetap boleh)
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')->where(fn ($q) => $q->where(fn ($w) => $w->where('is_active', true)->when($formulir, fn ($x) => $x->orWhere('id', $formulir->unit_id))))],
            // Nama pemohon
            'nama_pemohon' => ['required', 'string', 'max:150'],
            // Perihal = salah satu pilihan tetap
            'perihal' => ['required', Rule::enum(PerihalFormulir::class)],
            // Nomor: kosong = otomatis; diketik = nomor asli formulir lama
            'nomor' => ['nullable', 'string', 'max:80', Rule::unique('formulir', 'nomor')->whereNull('deleted_at')->ignore($formulir?->id)],
            // Scan formulir ber-TTD: wajib saat tambah; PDF / JPG / PNG
            'file' => [$formulir?->file ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', Unggahan::aturan('scan')],
        ];
    }

    // Nama isian di pesan error
    public function attributes(): array
    {
        // Label ramah
        return ['master_formulir_id' => 'jenis formulir', 'tanggal' => 'tanggal pembuatan', 'unit_id' => 'unit pemohon', 'nama_pemohon' => 'nama pemohon', 'file' => 'scan formulir'];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Pesan
        return [
            // Nomor sudah dipakai
            'nomor.unique' => 'Nomor ini sudah dipakai arsip formulir lain.',
            // Tanggal di masa depan
            'tanggal.before_or_equal' => 'Tanggal pembuatan tidak boleh melewati hari ini.',
        ];
    }
}
