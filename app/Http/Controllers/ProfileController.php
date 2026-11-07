<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers;

// Form request validasi ubah profil
use App\Http\Requests\ProfileUpdateRequest;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller halaman profil pengguna yang sedang login.
// Hapus akun sendiri sengaja tidak disediakan: akun dikelola admin.
class ProfileController extends Controller
{
    // Tampilkan form profil
    public function edit(Request $request): View
    {
        // View resources/views/profile/edit.blade.php, kirim data pengguna yang login
        return view('profile.edit', [
            // Pengguna yang sedang login
            'user' => $request->user(),
        ]);
    }

    // Simpan perubahan nama dan email
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // Isi nama dan email dari data yang sudah lolos validasi, lalu simpan
        $request->user()->fill($request->validated())->save();

        // Kembali ke halaman profil dengan tanda "tersimpan"
        return redirect()->route('profile.edit')->with('status', 'profile-updated');
    }
}
