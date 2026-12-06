<?php

// Lokasi controller inti
namespace App\Http\Controllers;

// Validasi form preferences
use App\Http\Requests\PreferensiRequest;
// Pengaturan kunci → nilai
use App\Models\Pengaturan;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Tipe response halaman view
use Illuminate\View\View;

// Halaman Pengaturan › Preferences (R10 / langkah 10.15): nama & jabatan penanda tangan laporan + kop surat
class PreferensiController extends Controller
{
    // Tampilkan semua preference beserta nilai tersimpan
    public function edit(): View
    {
        // Daftar preference dikelompokkan (Tanda tangan, Kop surat)
        $kelompok = collect(config('preferensi'))
            // Tambah nilai tersimpan (tanpa bawaan, supaya kosong tetap terlihat kosong)
            ->map(fn ($p, $nama) => ['nama' => $nama, 'label' => $p[1], 'keterangan' => $p[2], 'bawaan' => $p[3], 'maks' => $p[4], 'nilai' => (string) Pengaturan::ambil($nama, ''), 'kelompok' => $p[0]])
            // Per kelompok
            ->groupBy('kelompok');

        // Tampilkan form
        return view('preferensi.edit', ['kelompok' => $kelompok]);
    }

    // Simpan semua preference sekaligus
    public function update(PreferensiRequest $request): RedirectResponse
    {
        // Nilai yang lolos validasi (kosong = pakai bawaan), dirapikan spasi
        $nilai = collect(config('preferensi'))->keys()->mapWithKeys(fn ($nama) => [$nama => trim((string) $request->validated($nama))])->all();
        // Simpan + buang cache
        Pengaturan::simpan($nilai, $request->user()->id);

        // Kembali dengan pesan sukses
        return redirect()->route('preferensi.edit')->with('sukses', 'Preferences berhasil disimpan. Berlaku untuk laporan yang dicetak setelah ini.');
    }
}
