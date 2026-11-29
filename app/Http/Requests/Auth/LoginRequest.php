<?php

// Lokasi form request di dalam aplikasi
namespace App\Http\Requests\Auth;

// Event "akun dikunci sementara" karena terlalu banyak percobaan login
use Illuminate\Auth\Events\Lockout;
// Tipe aturan validasi
use Illuminate\Contracts\Validation\ValidationRule;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Facade Auth untuk login / logout
use Illuminate\Support\Facades\Auth;
// Pembatas jumlah percobaan login
use Illuminate\Support\Facades\RateLimiter;
// Helper teks
use Illuminate\Support\Str;
// Model akun, untuk mencari nama yang tersimpan
use App\Models\User;
// Exception untuk menampilkan pesan error di form
use Illuminate\Validation\ValidationException;

// Validasi dan proses form login
class LoginRequest extends FormRequest
{
    // Siapa yang boleh mengirim form ini? Semua tamu boleh
    public function authorize(): bool
    {
        // Selalu diizinkan
        return true;
    }

    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Nama pengguna: hapus spasi di awal/akhir
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    // Aturan validasi isian form login
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Nama pengguna wajib diisi (login pakai nama akun, bukan email)
            'name' => ['required', 'string', 'max:255'],
            // Password wajib diisi
            'password' => ['required', 'string'],
        ];
    }

    // Coba login dengan nama pengguna dan password yang diisi
    public function authenticate(): void
    {
        // Tolak dulu kalau sudah terlalu banyak percobaan gagal
        $this->ensureIsNotRateLimited();

        // PostgreSQL membedakan huruf besar/kecil, jadi cari dulu nama akun yang tersimpan tanpa membedakannya
        // (mis. diketik "agung", tersimpan "Agung"). Tidak ketemu: pakai nama apa adanya (nanti gagal login biasa)
        $nama = User::whereRaw('LOWER(name) = ?', [Str::lower($this->string('name'))])->value('name') ?? $this->string('name')->toString();

        // Coba cocokkan nama + password. "Ingat saya" dicentang = sesi tetap tersimpan
        if (! Auth::attempt(['name' => $nama, 'password' => $this->string('password')->toString()], $this->boolean('remember'))) {
            // Gagal: catat satu percobaan gagal
            RateLimiter::hit($this->throttleKey());

            // Tampilkan pesan "nama pengguna atau password salah" di bawah kolom nama
            throw ValidationException::withMessages(['name' => trans('auth.failed')]);
        }

        // Password benar, tetapi akun dinonaktifkan admin: keluarkan lagi
        if (! Auth::user()->is_active) {
            // Batalkan login
            Auth::guard('web')->logout();

            // Tampilkan pesan "akun dinonaktifkan"
            throw ValidationException::withMessages(['name' => trans('auth.nonaktif')]);
        }

        // Berhasil: hapus catatan percobaan gagal
        RateLimiter::clear($this->throttleKey());
    }

    // Pastikan percobaan login belum melewati batas (5 kali)
    public function ensureIsNotRateLimited(): void
    {
        // Masih di bawah 5 kali gagal: boleh lanjut
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            // Keluar dari fungsi tanpa error
            return;
        }

        // Kirim event bahwa login dikunci sementara
        event(new Lockout($this));

        // Hitung sisa detik sampai boleh mencoba lagi
        $seconds = RateLimiter::availableIn($this->throttleKey());

        // Tampilkan pesan "terlalu banyak percobaan, coba lagi dalam ... detik"
        throw ValidationException::withMessages([
            // Pesan dari lang/id/auth.php
            'name' => trans('auth.throttle', [
                // Sisa detik
                'seconds' => $seconds,
                // Sisa menit (dibulatkan ke atas)
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    // Kunci pencatat percobaan login: gabungan nama pengguna + alamat IP
    public function throttleKey(): string
    {
        // Mis. "agung|127.0.0.1"
        return Str::transliterate(Str::lower($this->string('name')).'|'.$this->ip());
    }
}
