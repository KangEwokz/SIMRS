<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Model jadwal morning check
use App\Models\JadwalMorningCheck;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique)
use Illuminate\Validation\Rule;
// Validator (untuk cek tambahan setelah aturan dasar)
use Illuminate\Validation\Validator;

// Validasi form tambah / ubah Jadwal Morning Check (langkah 13.6):
// nama unik, jam format 24 jam, jam mulai ≠ jam selesai (boleh lewat tengah malam), dan jam jadwal aktif tidak boleh bertabrakan
class JadwalMorningCheckRequest extends FormRequest
{
    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Nama wajib, unik di antara jadwal yang belum dihapus (data yang sedang diubah dikecualikan)
            'nama' => ['required', 'string', 'max:50', Rule::unique('jadwal_morning_check', 'nama')->whereNull('deleted_at')->ignore($this->route('jadwal_morning_check'))],
            // Jam mulai wajib, format 24 jam "HH:MM"
            'jam_mulai' => ['required', 'date_format:H:i'],
            // Jam selesai wajib, tidak boleh sama dengan jam mulai (lebih kecil = selesai keesokan hari)
            'jam_selesai' => ['required', 'date_format:H:i', 'different:jam_mulai'],
            // Urutan tampil 0–999
            'urutan' => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }

    // Nama kolom yang tampil di pesan galat
    public function attributes(): array
    {
        // Label ramah
        return ['jam_mulai' => 'jam mulai', 'jam_selesai' => 'jam selesai', 'urutan' => 'urutan tampil'];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Pesan per aturan
        return [
            // Nama sudah dipakai
            'nama.unique' => 'Nama jadwal ini sudah dipakai.',
            // Jam sama
            'jam_selesai.different' => 'Jam selesai tidak boleh sama dengan jam mulai.',
        ];
    }

    // Cek tambahan: jadwal aktif (atau jadwal baru, yang langsung aktif) tidak boleh bertabrakan jam dengan jadwal aktif lain
    public function after(): array
    {
        // Daftar cek tambahan
        return [function (Validator $validator) {
            // Lewati kalau aturan dasar sudah gagal
            if ($validator->errors()->isNotEmpty()) {
                // Berhenti
                return;
            }
            // Jadwal yang sedang diubah (null = tambah baru)
            $lama = $this->route('jadwal_morning_check');
            // Jadwal nonaktif boleh bertabrakan (dicek lagi saat diaktifkan)
            if ($lama && ! $lama->is_active) {
                // Berhenti
                return;
            }
            // Calon jadwal dengan jam baru (tidak disimpan)
            $calon = new JadwalMorningCheck(['jam_mulai' => $this->input('jam_mulai'), 'jam_selesai' => $this->input('jam_selesai')]);
            // Id jadwal yang sedang diubah ikut dipakai supaya tidak dibandingkan dengan dirinya sendiri
            $calon->id = $lama?->id;
            // Cari jadwal aktif lain yang bertabrakan
            if ($bentrok = self::bentrokDengan($calon)) {
                // Tambah pesan galat di jam mulai
                $validator->errors()->add('jam_mulai', "Jam bertabrakan dengan jadwal {$bentrok->nama} ({$bentrok->mulai()}–{$bentrok->selesai()}).");
            }
        }];
    }

    // Jadwal aktif lain yang jamnya bertabrakan dengan jadwal ini (null = aman). Dipakai juga saat mengaktifkan kembali
    public static function bentrokDengan(JadwalMorningCheck $jadwal): ?JadwalMorningCheck
    {
        // Bandingkan dengan semua jadwal aktif selain dirinya (dari cache, tanpa query)
        return JadwalMorningCheck::daftar()->first(fn (JadwalMorningCheck $lain) => $lain->id !== $jadwal->id && $jadwal->tumpangTindih($lain));
    }
}
