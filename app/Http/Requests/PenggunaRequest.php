<?php

// Lokasi form request di dalam aplikasi
namespace App\Http\Requests;

// Model grup hak akses
use App\Models\Grup;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique, exists, in)
use Illuminate\Validation\Rule;
// Aturan password (minimal 8 karakter)
use Illuminate\Validation\Rules\Password;

// Validasi form buat / ubah akun pengguna (halaman Pengguna). Akun cukup memilih satu grup hak akses.
class PenggunaRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Email: hapus spasi di awal/akhir dan jadikan huruf kecil; nama: hapus spasi di awal/akhir
        $this->merge(['email' => strtolower(trim((string) $this->input('email'))), 'name' => trim((string) $this->input('name'))]);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Akun yang sedang diubah (null saat buat akun baru)
        $pengguna = $this->route('pengguna');
        // Apakah sedang mengubah akunnya sendiri?
        $akunSendiri = $pengguna && $pengguna->is($this->user());

        // Daftar aturan per kolom
        return [
            // Nama wajib, maksimal 255 karakter, tidak boleh sama dengan akun aktif lain (dipakai untuk login)
            'name' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->whereNull('deleted_at')->ignore($pengguna?->id)],
            // Email wajib, format email, tidak boleh sama dengan akun aktif lain
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')->ignore($pengguna?->id)],
            // Grup wajib, harus grup aktif. Akun sendiri: grup tidak bisa diganti (supaya tidak mengunci diri sendiri)
            'grup_id' => array_filter([
                // Wajib
                'required',
                // Angka
                'integer',
                // Grup aktif yang belum dihapus
                Rule::exists('grup', 'id')->where('is_active', true)->whereNull('deleted_at'),
                // Akun sendiri: harus tetap grup yang sekarang
                $akunSendiri ? Rule::in([$pengguna->grup_id]) : null,
                // Akun lain: Administrator terakhir yang aktif tidak boleh dipindah ke grup lain
                ! $akunSendiri && $pengguna ? $this->jagaAdminTerakhir($pengguna) : null,
            ]),
            // Password hanya diisi saat buat akun baru: wajib, standar Password::defaults() (min. 8, huruf + angka), sama dengan konfirmasinya.
            // Saat ubah akun, password tidak dipakai (ganti lewat Reset password)
            'password' => $pengguna ? ['prohibited'] : ['required', Password::defaults(), 'confirmed'],
        ];
    }

    // Aturan: kalau akun ini satu-satunya Administrator aktif, grupnya tidak boleh diganti ke grup non-sistem
    private function jagaAdminTerakhir($pengguna): \Closure
    {
        // Fungsi validasi: $gagal dipanggil kalau melanggar
        return function (string $attribute, mixed $nilai, \Closure $gagal) use ($pengguna) {
            // Grup tujuan
            $tujuan = Grup::find($nilai);
            // Akun ini Administrator aktif, dipindah ke grup biasa, dan tidak ada Administrator aktif lain
            if ($pengguna->isAdmin() && $pengguna->is_active && $tujuan && ! $tujuan->is_sistem && Grup::jumlahAdminAktif() <= 1) {
                // Tolak
                $gagal('Akun ini satu-satunya Administrator aktif. Buat / aktifkan Administrator lain dulu.');
            }
        };
    }

    // Nama tampilan kolom
    public function attributes(): array
    {
        // Grup
        return ['grup_id' => 'grup'];
    }

    // Pesan khusus untuk aturan tertentu
    public function messages(): array
    {
        // Daftar pesan
        return [
            // Pesan kalau mencoba mengganti grup akunnya sendiri
            'grup_id.in' => 'Grup akun Anda sendiri tidak bisa diubah.',
            // Grup nonaktif / tidak ditemukan
            'grup_id.exists' => 'Grup yang dipilih tidak aktif.',
            // Pesan kalau password dikirim saat ubah akun
            'password.prohibited' => 'Password diganti lewat menu Reset password.',
            // Pesan kalau nama sudah dipakai akun lain
            'name.unique' => 'Nama sudah dipakai akun lain. Nama dipakai untuk login, jadi harus berbeda.',
        ];
    }
}
