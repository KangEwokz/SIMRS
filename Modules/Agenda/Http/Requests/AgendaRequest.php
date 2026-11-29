<?php

// Lokasi form request di dalam aplikasi
namespace Modules\Agenda\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi form agenda rapat / kegiatan beserta daftar peserta
class AgendaRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi: buang baris peserta yang namanya kosong
    protected function prepareForValidation(): void
    {
        // Ambil baris peserta, saring yang punya nama
        $peserta = collect($this->input('peserta', []))->filter(fn ($p) => trim((string) ($p['nama'] ?? '')) !== '')->values()->all();

        // Ganti isian peserta
        $this->merge(['peserta' => $peserta]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Judul wajib
            'judul' => ['required', 'string', 'max:255'],
            // Jenis wajib: rapat / kegiatan
            'jenis' => ['required', Rule::in(['rapat', 'kegiatan'])],
            // Tempat wajib
            'tempat' => ['required', 'string', 'max:255'],
            // Tanggal wajib
            'tanggal' => ['required', 'date'],
            // Jam wajib, format HH:MM
            'jam' => ['required', 'date_format:H:i'],
            // Tautan rapat online boleh kosong, harus alamat web
            'link' => ['nullable', 'url', 'max:255'],
            // Status wajib
            'status' => ['required', Rule::in(['terjadwal', 'selesai', 'batal'])],
            // Daftar peserta (boleh kosong)
            'peserta' => ['array'],
            // Nama peserta wajib per baris
            'peserta.*.nama' => ['required', 'string', 'max:100'],
            // Jabatan peserta boleh kosong
            'peserta.*.jabatan' => ['nullable', 'string', 'max:50'],
            // Hadir: ya / tidak
            'peserta.*.hadir' => ['nullable', 'boolean'],
        ];
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['judul' => 'judul', 'jenis' => 'jenis', 'tempat' => 'tempat', 'jam' => 'jam', 'link' => 'tautan', 'peserta.*.nama' => 'nama peserta', 'peserta.*.jabatan' => 'jabatan peserta'];
    }
}
