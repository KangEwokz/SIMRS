<?php

// Lokasi controller inti
namespace App\Http\Controllers;

// Validasi form identitas aplikasi
use App\Http\Requests\IdentitasAplikasiRequest;
// Model setting parameter (tempat menyimpan nilai)
use App\Models\SettingParameter;
// Pembaca & penyimpan identitas aplikasi
use App\Support\Identitas;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Facade storage untuk membaca berkas logo
use Illuminate\Support\Facades\Storage;
// Tipe response halaman view
use Illuminate\View\View;
// Pesan galat kalau berkas bukan gambar
use RuntimeException;
// Response berkas
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Pengaturan › Identitas Aplikasi (langkah 13.1): nama aplikasi, nama RS singkat, logo.
// Nilainya disimpan di setting_parameter (tanpa tabel baru) dan dipakai di login, sidebar, header, judul tab, favicon.
class IdentitasAplikasiController extends Controller
{
    // Form identitas (izin identitas_aplikasi,lihat)
    public function edit(): View
    {
        // Tampilkan form dengan nilai sekarang
        return view('identitas-aplikasi.edit', [
            // Nama aplikasi sekarang
            'nama' => Identitas::nama(),
            // Nama RS singkat sekarang
            'namaRs' => Identitas::namaRs(),
            // Alamat logo sekarang
            'logoUrl' => Identitas::logoUrl(),
            // Alamat logo bawaan (untuk pratinjau "kembalikan ke bawaan")
            'logoBawaan' => asset(Identitas::LOGO_BAWAAN),
            // Apakah sedang memakai logo unggahan
            'logoUnggahan' => Identitas::berkasLogo() !== null,
        ]);
    }

    // Simpan identitas (izin identitas_aplikasi,ubah)
    public function update(IdentitasAplikasiRequest $request): RedirectResponse
    {
        // Akun yang mengubah
        $pengubah = $request->user()->id;
        // Simpan nama aplikasi (dirapikan spasinya)
        $this->simpan('nama_aplikasi', trim($request->validated('nama_aplikasi')), $pengubah);
        // Simpan nama RS singkat
        $this->simpan('nama_rs_singkat', trim($request->validated('nama_rs_singkat')), $pengubah);

        // Logo lama (untuk dihapus kalau diganti)
        $logoLama = Identitas::berkasLogo();

        // Ada logo baru diunggah
        if ($request->hasFile('logo')) {
            // Coba proses gambar
            try {
                // Simpan logo baru (dikecilkan + ditulis ulang sebagai PNG)
                $logoBaru = Identitas::simpanLogo($request->file('logo'));
            } catch (RuntimeException) {
                // Berkas rusak / bukan gambar
                return back()->withInput()->withErrors(['logo' => 'Logo tidak bisa dibaca. Pastikan berkasnya gambar PNG, JPG, atau WebP yang tidak rusak.']);
            }
            // Catat nama berkas baru di parameter
            $this->simpan('logo_aplikasi', $logoBaru, $pengubah);
            // Hapus berkas logo lama
            Identitas::hapusLogo($logoLama);
        } elseif ($request->boolean('logo_bawaan') && $logoLama) {
            // Kembali ke logo bawaan: kosongkan parameter
            $this->simpan('logo_aplikasi', '', $pengubah);
            // Hapus berkas logo lama
            Identitas::hapusLogo($logoLama);
        }

        // Kembali ke form dengan pesan sukses
        return redirect()->route('identitas-aplikasi.edit')->with('sukses', 'Identitas aplikasi berhasil disimpan.');
    }

    // Tampilkan logo unggahan. Terbuka tanpa login (dipakai halaman login & favicon) dan tanpa middleware web (ringan).
    // Nama berkas berubah setiap unggah, jadi browser boleh menyimpannya 1 tahun tanpa bertanya lagi.
    public function logo(string $nama): BinaryFileResponse
    {
        // Lokasi berkas di storage/app/private/identitas
        $path = Storage::disk('local')->path(Identitas::FOLDER.'/'.$nama);

        // Berkas tidak ada (mis. sudah diganti): kirim logo bawaan, disimpan browser sebentar saja
        if (! is_file($path)) {
            // Logo bawaan, cache 5 menit
            return response()->file(public_path(Identitas::LOGO_BAWAAN), ['Cache-Control' => 'public, max-age=300']);
        }

        // Kirim logo PNG
        return response()->file($path, [
            // Jenis isi tetap PNG (berkas selalu ditulis ulang sebagai PNG)
            'Content-Type' => 'image/png',
            // Simpan di browser 1 tahun, tidak berubah selama namanya sama
            'Cache-Control' => 'public, max-age=31536000, immutable',
            // Browser tidak boleh menebak jenis isi
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // Simpan satu parameter lewat model (supaya cache dibuang & perubahan tercatat di Log Audit)
    private function simpan(string $kode, string $value, int $pengubah): void
    {
        // Cari parameter (dibuat kalau belum ada, mis. terhapus)
        $parameter = SettingParameter::firstOrNew(['kode' => $kode], ['tipe' => 'string', 'kelompok' => 'identitas', 'is_sistem' => true]);
        // Tidak berubah → tidak perlu disimpan
        if ($parameter->exists && (string) $parameter->value === $value) {
            // Selesai
            return;
        }
        // Isi nilai baru + akun pengubah
        $parameter->fill(['value' => $value, 'diubah_oleh' => $pengubah]);
        // Parameter baru selalu parameter sistem
        $parameter->is_sistem = true;
        // Simpan (cache dibuang otomatis oleh model)
        $parameter->save();
    }
}
