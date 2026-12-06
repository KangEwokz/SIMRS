<?php

// Lokasi controller modul Surat Keluar
namespace Modules\SuratKeluar\Http\Controllers;

// Class dasar controller
use App\Http\Controllers\Controller;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Validasi follow up
use Modules\SuratKeluar\Http\Requests\FollowUpRequest;
// Validasi isian tahap
use Modules\SuratKeluar\Http\Requests\TindakLanjutRequest;
// Model surat keluar
use Modules\SuratKeluar\Models\SuratKeluar;
// Penyimpan tindak lanjut
use Modules\SuratKeluar\Services\TindakLanjutSpa;

// Simpan satu tahap Tindak Lanjut SPA dari halaman detail surat (7 Des 2026)
class TindakLanjutController extends Controller
{
    // POST /surat-keluar/{suratKeluar}/tindak-lanjut/{tahap}
    public function simpan(TindakLanjutRequest $request, SuratKeluar $suratKeluar, string $tahap, TindakLanjutSpa $layanan): RedirectResponse
    {
        // Simpan tahap (urutan & kunci diperiksa service)
        $pesan = $layanan->simpan($suratKeluar->load('jenis'), $tahap, $request);

        // Kembali ke detail, gulir ke timeline
        return redirect()->to(route('surat-keluar.show', $suratKeluar).'#tindak-lanjut')->with('sukses', $pesan);
    }

    // POST /surat-keluar/{suratKeluar}/tindak-lanjut-follow-up: catat follow up saat estimasi realisasi lewat
    public function followUp(FollowUpRequest $request, SuratKeluar $suratKeluar, TindakLanjutSpa $layanan): RedirectResponse
    {
        // Simpan follow up (syarat diperiksa service)
        $pesan = $layanan->followUp($suratKeluar->load('jenis'), $request);

        // Kembali ke detail, gulir ke timeline
        return redirect()->to(route('surat-keluar.show', $suratKeluar).'#tindak-lanjut')->with('sukses', $pesan);
    }
}
