<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Model profil voucher (pola format)
use App\Models\ProfilVoucher;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;
// Validator (untuk cek tambahan setelah aturan dasar)
use Illuminate\Validation\Validator;

// Validasi form tambah / ubah Profil Voucher (langkah 13.7).
// Nama, awalan, dan batas waktu ikut masuk ke perintah MikroTik, jadi hanya karakter aman yang boleh (lihat ProfilVoucher::POLA_*).
// Nama hanya diisi saat tambah (tidak bisa diubah, karena harus sama dengan profil di MikroTik dan tersimpan di riwayat voucher).
class ProfilVoucherRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Profil yang sedang diubah (null = tambah baru)
        $profil = $this->route('profil_voucher');

        // Daftar aturan per kolom
        return [
            // Nama: wajib & unik saat tambah; saat ubah tidak dibaca sama sekali
            'nama' => $profil ? ['exclude'] : ['required', 'string', 'max:50', 'regex:'.ProfilVoucher::POLA_NAMA, Rule::unique('profil_voucher', 'nama')],
            // Awalan username: 2–5 huruf kecil, unik (termasuk profil terhapus supaya username lama tidak bentrok)
            'awalan' => ['required', 'string', 'regex:'.ProfilVoucher::POLA_AWALAN, Rule::unique('profil_voucher', 'awalan')->ignore($profil)],
            // Batas waktu format MikroTik, mis. 3d / 4h / 1d12h
            'batas_waktu' => ['required', 'string', 'max:20', 'regex:'.ProfilVoucher::POLA_BATAS],
            // Keterangan boleh kosong
            'keterangan' => ['nullable', 'string', 'max:100'],
            // Urutan tampil 0–999
            'urutan' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }

    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Nama: spasi ganda dirapikan; awalan & batas waktu huruf kecil tanpa spasi
        $this->merge([
            // Nama profil
            'nama' => preg_replace('/\s+/', ' ', trim((string) $this->input('nama'))),
            // Awalan
            'awalan' => strtolower(trim((string) $this->input('awalan'))),
            // Batas waktu
            'batas_waktu' => strtolower(str_replace(' ', '', (string) $this->input('batas_waktu'))),
        ]);
    }

    // Cek tambahan: batas waktu tidak boleh nol (mis. "0h")
    public function after(): array
    {
        // Daftar cek tambahan
        return [function (Validator $validator) {
            // Hanya kalau format sudah benar dan semua angkanya nol
            if (! $validator->errors()->has('batas_waktu') && ! preg_match('/[1-9]/', (string) $this->input('batas_waktu'))) {
                // Tambah pesan
                $validator->errors()->add('batas_waktu', 'Batas waktu tidak boleh nol.');
            }
        }];
    }

    // Nama kolom yang tampil di pesan galat
    public function attributes(): array
    {
        // Label ramah
        return ['nama' => 'nama profil', 'awalan' => 'awalan username', 'batas_waktu' => 'batas waktu', 'urutan' => 'urutan tampil'];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Pesan per aturan
        return [
            // Format nama
            'nama.regex' => 'Nama profil hanya boleh huruf, angka, spasi, garis bawah (_), dan strip (-).',
            // Nama dipakai
            'nama.unique' => 'Nama profil ini sudah ada.',
            // Format awalan
            'awalan.regex' => 'Awalan harus 2–5 huruf kecil, mis. pnd.',
            // Awalan dipakai
            'awalan.unique' => 'Awalan ini sudah dipakai profil lain.',
            // Format batas waktu
            'batas_waktu.regex' => 'Format batas waktu seperti di MikroTik: angka + w (minggu) / d (hari) / h (jam) / m (menit), mis. 3d, 4h, 1d12h.',
        ];
    }
}
