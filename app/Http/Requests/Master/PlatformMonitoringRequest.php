<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Model kamus platform (pola kata kunci, pilihan warna)
use App\Models\PlatformMonitoring;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique, in)
use Illuminate\Validation\Rule;
// Validator (untuk cek tambahan setelah aturan dasar)
use Illuminate\Validation\Validator;

// Validasi form tambah / ubah Kamus Platform Monitoring (langkah 13.8).
// Kata kunci dipakai mengenali domain (dan hasilnya dipakai untuk mengunci layar PC), jadi kata yang terlalu pendek ditolak
// supaya tidak salah cocok dengan alamat CDN acak, dan kata yang sudah dipakai platform aktif lain ditolak (tidak akan pernah cocok).
class PlatformMonitoringRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Nama wajib, unik di antara yang belum dihapus (data yang sedang diubah dikecualikan)
            'nama' => ['required', 'string', 'max:60', Rule::unique('platform_monitoring', 'nama')->whereNull('deleted_at')->ignore($this->route('platform_monitoring'))],
            // Kategori wajib, mis. "Streaming video"
            'kategori' => ['required', 'string', 'max:40'],
            // Warna salah satu pilihan
            'warna' => ['required', Rule::in(array_keys(PlatformMonitoring::WARNA))],
            // Kata kunci wajib (dicek per baris di after())
            'kata_kunci' => ['required', 'string', 'max:2000'],
            // Urutan cocok 0–9999
            'urutan' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
    }

    // Rapikan kata kunci sebelum divalidasi: huruf kecil, buang spasi / http:// / www. / garis miring, satu per baris, tanpa dobel
    protected function prepareForValidation(): void
    {
        // Pecah per baris atau koma
        $kata = preg_split('/[\r\n,]+/', strtolower((string) $this->input('kata_kunci')));
        // Rapikan setiap kata
        $kata = array_map(fn ($k) => trim(preg_replace('#^(https?://)?(www\.)?#', '', trim($k)), " /"), $kata);
        // Gabung lagi tanpa baris kosong / dobel
        $this->merge(['kata_kunci' => implode("\n", array_values(array_unique(array_filter($kata, fn ($k) => $k !== '')))), 'nama' => trim((string) $this->input('nama')), 'kategori' => trim((string) $this->input('kategori'))]);
    }

    // Cek tambahan per kata kunci
    public function after(): array
    {
        // Daftar cek tambahan
        return [function (Validator $validator) {
            // Lewati kalau kata kunci kosong / sudah gagal
            if ($validator->errors()->has('kata_kunci')) {
                // Berhenti
                return;
            }
            // Daftar kata
            $kata = explode("\n", (string) $this->input('kata_kunci'));
            // Batas jumlah kata per platform
            if (count($kata) > 50) {
                // Pesan
                $validator->errors()->add('kata_kunci', 'Maksimal 50 kata kunci per platform.');

                // Berhenti
                return;
            }
            // Format salah: hanya huruf kecil, angka, titik, strip
            $salah = array_filter($kata, fn ($k) => ! preg_match(PlatformMonitoring::POLA_KATA, $k));
            // Ada yang salah
            if ($salah) {
                // Pesan menyebut kata yang salah
                $validator->errors()->add('kata_kunci', 'Kata kunci hanya boleh huruf, angka, titik, dan strip. Salah: '.implode(', ', array_slice($salah, 0, 5)).'.');

                // Berhenti
                return;
            }
            // Terlalu pendek (tanpa titik < 3 huruf) → bisa cocok dengan alamat acak
            $pendek = array_filter($kata, fn ($k) => ! str_contains($k, '.') && strlen($k) < 3);
            // Ada yang pendek
            if ($pendek) {
                // Pesan
                $validator->errors()->add('kata_kunci', 'Kata tanpa titik minimal 3 huruf supaya tidak salah cocok dengan alamat acak. Terlalu pendek: '.implode(', ', $pendek).'.');

                // Berhenti
                return;
            }
            // Id platform yang sedang diubah (null = tambah)
            $id = $this->route('platform_monitoring')?->id;
            // Kata yang sudah dipakai platform aktif lain (dari cache kamus, tanpa query)
            foreach (PlatformMonitoring::kamus() as $p) {
                // Lewati diri sendiri (dibandingkan lewat nama lama)
                if ($id && $p['nama'] === $this->route('platform_monitoring')->getOriginal('nama')) {
                    // Lanjut
                    continue;
                }
                // Kata yang sama
                $sama = array_intersect($kata, $p['kata']);
                // Ada yang sama
                if ($sama) {
                    // Pesan menyebut platform pemiliknya
                    $validator->errors()->add('kata_kunci', 'Kata kunci '.implode(', ', $sama).' sudah dipakai platform '.$p['nama'].'.');

                    // Berhenti
                    return;
                }
            }
        }];
    }

    // Nama kolom yang tampil di pesan galat
    public function attributes(): array
    {
        // Label ramah
        return ['nama' => 'nama platform', 'kata_kunci' => 'kata kunci', 'urutan' => 'urutan cocok'];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Nama dipakai
        return ['nama.unique' => 'Nama platform ini sudah ada.'];
    }
}
