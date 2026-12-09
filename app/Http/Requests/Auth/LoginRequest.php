<?php

// Lokasi form request di dalam aplikasi
namespace App\Http\Requests\Auth;

// Event "akun dikunci sementara" karena terlalu banyak percobaan login
use Illuminate\Auth\Events\Lockout;
// Event "login gagal" (dicatat Log Audit)
use Illuminate\Auth\Events\Failed;
// Jenis aktivitas Log Audit
use App\Enums\AktivitasAudit;
// Penampung Log Audit
use App\Support\Audit\PencatatAudit;
// Pembaca Setting Parameter (batas salah password & lama blokir, langkah 13.3)
use App\Support\Parameter;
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

    // Periksa nama pengguna + password TANPA langsung login, lalu kembalikan akunnya.
    // Login sungguhan dilakukan controller lewat SesiTunggal::masuk(), karena kalau akun masih aktif di perangkat lain
    // pengguna ditanya dulu "Ya / Tidak" (fitur login satu perangkat, 9 Des 2026).
    public function authenticate(): User
    {
        // Tolak dulu kalau sudah terlalu banyak percobaan gagal
        $this->ensureIsNotRateLimited();

        // PostgreSQL membedakan huruf besar/kecil, jadi cari dulu nama akun yang tersimpan tanpa membedakannya
        // (mis. diketik "agung", tersimpan "Agung"). Tidak ketemu: pakai nama apa adanya (nanti gagal login biasa)
        $nama = User::whereRaw('LOWER(name) = ?', [Str::lower($this->string('name'))])->value('name') ?? $this->string('name')->toString();
        // Data yang dicocokkan
        $kredensial = ['name' => $nama, 'password' => $this->string('password')->toString()];
        // Penjaga login bawaan (web)
        $guard = Auth::guard('web');

        // Cocokkan nama + password tanpa login
        if (! $guard->validate($kredensial)) {
            // Gagal: catat satu percobaan gagal; catatan berlaku selama lama blokir (Setting Parameter login_blokir_menit)
            RateLimiter::hit($this->throttleKey(), Parameter::angka('login_blokir_menit') * 60);
            // Kabarkan login gagal (dicatat Log Audit sebagai "Nama atau password salah")
            event(new Failed('web', $guard->getLastAttempted(), $kredensial));

            // Tampilkan pesan "nama pengguna atau password salah" di bawah kolom nama
            throw ValidationException::withMessages(['name' => trans('auth.failed')]);
        }

        // Akun yang cocok
        /** @var User $user */
        $user = $guard->getLastAttempted();

        // Password benar, tetapi akun dinonaktifkan admin
        if (! $user->is_active) {
            // Catat sebagai login gagal di Log Audit
            app(PencatatAudit::class)->catat(AktivitasAudit::LoginGagal, 'Akun nonaktif', ['user_id' => $user->id, 'nama_akun' => $user->name]);

            // Tampilkan pesan "akun dinonaktifkan"
            throw ValidationException::withMessages(['name' => trans('auth.nonaktif')]);
        }

        // Perbarui hash password kalau standar hash berubah (sama seperti Auth::attempt bawaan)
        $guard->getProvider()->rehashPasswordIfRequired($user, $kredensial);
        // Berhasil: hapus catatan percobaan gagal
        RateLimiter::clear($this->throttleKey());

        // Akun yang lolos pemeriksaan
        return $user;
    }

    // Pastikan percobaan login belum melewati batas (Setting Parameter login_batas_gagal, bawaan 5 kali)
    public function ensureIsNotRateLimited(): void
    {
        // Masih di bawah batas salah password: boleh lanjut
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), Parameter::angka('login_batas_gagal'))) {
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
