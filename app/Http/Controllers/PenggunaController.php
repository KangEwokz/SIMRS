<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers;

// Model grup hak akses (pilihan grup akun)
use App\Models\Grup;
// Model petugas (putus tautan user_id saat akun dihapus)
use App\Models\Petugas;
// Model sesi login satu perangkat (hapus saat akun dihapus)
use App\Models\SesiLogin;
// Validasi form buat / ubah akun
use App\Http\Requests\PenggunaRequest;
// Validasi form reset password
use App\Http\Requests\ResetPasswordRequest;
// Model akun pengguna
use App\Models\User;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade database, untuk menghapus sesi login
use Illuminate\Support\Facades\DB;
// Helper teks acak
use Illuminate\Support\Str;
// Tipe response halaman view
use Illuminate\View\View;

// Controller kelola akun pengguna: daftar, buat, ubah, reset password, nonaktifkan / aktifkan, hapus (soft delete).
// Hak akses akun diatur lewat grup (menu Grup & Privilege); di sini akun cukup memilih satu grup.
// Penghapusan memakai soft delete (deleted_at) agar riwayat pencatat data lama (created_by) tetap utuh.
class PenggunaController extends Controller
{
    // Halaman daftar akun (pencarian, filter grup dan status, 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data akun sesuai filter
        $daftar = User::query()
            // Ambil data petugas dan grup sekaligus (eager load)
            ->with(['petugas', 'grup'])
            // Cari di kolom nama dan email
            ->cari($request->query('cari'), ['name', 'email'])
            // Saring grup kalau dipilih
            ->when($request->filled('grup_id'), fn ($q) => $q->where('grup_id', $request->integer('grup_id')))
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urutkan berdasarkan nama
            ->orderBy('name')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan view daftar akun
        return view('pengguna.index', ['daftar' => $daftar, 'daftarGrup' => Grup::orderBy('nama')->get(['id', 'nama'])]);
    }

    // Halaman form buat akun baru
    public function create(): View
    {
        // Akun baru bawaannya grup aktif non-sistem pertama (mis. Staf IT)
        return view('pengguna.form', ['pengguna' => new User(['grup_id' => Grup::bawaan()?->id]), 'daftarGrup' => $this->pilihanGrup()]);
    }

    // Simpan akun baru
    public function store(PenggunaRequest $request): RedirectResponse
    {
        // Buat akun (password otomatis di-hash oleh cast 'hashed' di model User)
        $pengguna = User::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('pengguna.index')
            ->with('sukses', "Akun {$pengguna->name} berhasil dibuat. Beritahukan nama pengguna dan password-nya kepada yang bersangkutan.");
    }

    // Halaman form ubah akun
    public function edit(User $pengguna): View
    {
        // Form diisi data akun yang dipilih
        return view('pengguna.form', ['pengguna' => $pengguna, 'daftarGrup' => $this->pilihanGrup($pengguna->grup_id)]);
    }

    // Simpan perubahan akun (nama, email, grup)
    public function update(PenggunaRequest $request, User $pengguna): RedirectResponse
    {
        // Perbarui akun dengan data yang lolos validasi
        $pengguna->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('pengguna.index')->with('sukses', "Akun {$pengguna->name} berhasil diperbarui.");
    }

    // Halaman form reset password
    public function formReset(User $pengguna): View
    {
        // Tampilkan form untuk akun yang dipilih
        return view('pengguna.reset-password', ['pengguna' => $pengguna]);
    }

    // Simpan password baru dari admin
    public function resetPassword(ResetPasswordRequest $request, User $pengguna): RedirectResponse
    {
        // Simpan password baru (di-hash otomatis) dan ganti token "ingat saya" supaya cookie lama tidak berlaku
        $pengguna->forceFill([
            // Password baru
            'password' => $request->validated('password'),
            // Token "ingat saya" baru
            'remember_token' => Str::random(60),
        ])->save();

        // Keluarkan akun ini dari semua perangkat (hapus sesi login di database), kecuali sesi admin yang sedang dipakai
        if (config('session.driver') === 'database') {
            // Hapus baris sesi milik akun ini
            DB::table('sessions')->where('user_id', $pengguna->id)->where('id', '!=', $request->session()->getId())->delete();
        }

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('pengguna.index')
            ->with('sukses', "Password {$pengguna->name} berhasil direset dan akun ini sudah dikeluarkan dari semua perangkat.");
    }

    // Nonaktifkan / aktifkan kembali akun
    public function status(Request $request, User $pengguna): RedirectResponse
    {
        // Tidak boleh menonaktifkan akun sendiri (supaya tidak terkunci)
        abort_if($pengguna->is($request->user()), 403, 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
        // Administrator aktif terakhir tidak boleh dinonaktifkan (supaya selalu ada yang bisa mengatur aplikasi)
        if ($pengguna->is_active && $pengguna->isAdmin() && Grup::jumlahAdminAktif() <= 1) {
            // Tolak dengan pesan
            return back()->with('gagal', 'Akun ini satu-satunya Administrator aktif dan tidak bisa dinonaktifkan.');
        }

        // Balik status aktif / nonaktif
        $pengguna->update(['is_active' => ! $pengguna->is_active]);

        // Teks hasil untuk pesan
        $hasil = $pengguna->is_active ? 'diaktifkan kembali' : 'dinonaktifkan dan tidak bisa login';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Akun {$pengguna->name} {$hasil}.");
    }

    // Hapus akun (soft delete) supaya riwayat transaksi lama tetap utuh namun akun hilang dari daftar & tidak bisa login
    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        // Tidak boleh menghapus akun sendiri (supaya admin tidak mengunci diri sendiri)
        abort_if($pengguna->is($request->user()), 403, 'Anda tidak bisa menghapus akun Anda sendiri.');
        // Administrator aktif terakhir tidak boleh dihapus (supaya selalu ada yang bisa mengatur aplikasi)
        if ($pengguna->is_active && $pengguna->isAdmin() && Grup::jumlahAdminAktif() <= 1) {
            // Tolak dengan pesan
            return back()->with('gagal', 'Akun ini satu-satunya Administrator aktif dan tidak bisa dihapus.');
        }

        // Jalankan pembersihan sesi + tautan petugas + soft delete dalam satu transaksi database
        DB::transaction(function () use ($pengguna) {
            // Nonaktifkan akun & ganti token "ingat saya" supaya cookie lama langsung mati
            $pengguna->forceFill([
                // Tandai nonaktif
                'is_active' => false,
                // Ganti token "ingat saya"
                'remember_token' => Str::random(60),
            ])->saveQuietly();

            // Putuskan tautan dari master petugas (jika terhubung) agar petugas bisa dihubungkan ke akun baru
            Petugas::where('user_id', $pengguna->id)->update(['user_id' => null]);

            // Hapus catatan perangkat aktif login satu perangkat
            SesiLogin::where('user_id', $pengguna->id)->delete();

            // Keluarkan akun ini dari semua perangkat jika driver sesi memakai database
            if (config('session.driver') === 'database') {
                // Hapus baris sesi milik akun ini
                DB::table('sessions')->where('user_id', $pengguna->id)->delete();
            }

            // Soft delete akun (mengisi deleted_at dan otomatis tercatat di Log Audit)
            $pengguna->delete();
        });

        // Kembali ke daftar pengguna dengan pesan sukses
        return redirect()->route('pengguna.index')->with('sukses', "Akun {$pengguna->name} berhasil dihapus.");
    }

    // Pilihan grup di form: grup aktif, ditambah grup akun ini sendiri walaupun sudah nonaktif
    private function pilihanGrup(?int $grupSekarang = null)
    {
        // Grup aktif atau grup akun yang sedang diubah, urut nama
        return Grup::where(fn ($q) => $q->where('is_active', true)->orWhere('id', $grupSekarang))->orderByDesc('is_sistem')->orderBy('nama')->get(['id', 'nama', 'keterangan', 'is_sistem', 'is_active']);
    }
}
