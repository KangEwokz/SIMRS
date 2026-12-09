<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers;

// Model grup
use App\Models\Grup;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade database (transaksi)
use Illuminate\Support\Facades\DB;
// Tipe response halaman view
use Illuminate\View\View;

// Controller privilege (RBAC): pilih grup, lalu centang modul × fungsi (Lihat, Tambah, Ubah, Hapus, Cetak, Export Excel).
// Daftar modul dan fungsi yang tersedia ada di config/akses.php.
class PrivilegeController extends Controller
{
    // Halaman matriks privilege. ?grup=<id> memilih grup (bawaan: grup non-sistem pertama)
    public function edit(Request $request): View
    {
        // Semua grup untuk pilihan di atas (grup sistem paling atas)
        $daftarGrup = Grup::orderByDesc('is_sistem')->orderBy('nama')->get(['id', 'nama', 'is_sistem', 'is_active', 'satu_perangkat']);
        // Grup terpilih: dari alamat, atau grup non-sistem pertama, atau grup pertama
        $grup = $daftarGrup->firstWhere('id', $request->integer('grup'))
            ?? $daftarGrup->firstWhere('is_sistem', false)
            ?? $daftarGrup->first();

        // Tampilkan matriks
        return view('privilege.edit', [
            // Pilihan grup
            'daftarGrup' => $daftarGrup,
            // Grup terpilih beserta privilege-nya
            'grup' => $grup?->load('privilege'),
            // Modul dikelompokkan per judul kelompok (Utama, Pekerjaan, ...)
            'kelompokModul' => collect(config('akses.modul'))->groupBy('kelompok', preserveKeys: true),
            // Nama 6 fungsi (kolom)
            'daftarAksi' => config('akses.aksi'),
        ]);
    }

    // Simpan matriks privilege satu grup (semua modul sekaligus)
    public function update(Request $request, Grup $grup): RedirectResponse
    {
        // Grup sistem selalu akses penuh, tidak perlu (dan tidak boleh) diatur
        abort_if($grup->is_sistem, 403, 'Grup Administrator selalu punya akses penuh dan tidak bisa diatur.');

        // Isian centang: izin[<modul>][<fungsi>] = 1
        $izin = (array) $request->input('izin', []);

        // Simpan semua modul dalam satu transaksi (semua tersimpan atau tidak sama sekali)
        DB::transaction(function () use ($grup, $izin) {
            // Ulangi setiap modul yang dikenal (modul di luar config diabaikan)
            foreach (config('akses.modul') as $modul => $info) {
                // Kolom fungsi: true hanya kalau dicentang DAN fungsi itu memang ada di modul ini
                $kolom = collect(array_keys(config('akses.aksi')))
                    ->mapWithKeys(fn ($aksi) => [$aksi => in_array($aksi, $info['aksi'], true) && ! empty($izin[$modul][$aksi])])
                    ->all();

                // Buat atau perbarui baris privilege grup + modul ini
                $grup->privilege()->updateOrCreate(['modul' => $modul], $kolom);
            }
        });

        // Kembali ke halaman privilege grup ini
        return redirect()->route('privilege.edit', ['grup' => $grup->id])->with('sukses', "Privilege grup {$grup->nama} berhasil disimpan.");
    }

    // Simpan aturan login satu perangkat untuk satu grup (9 Des 2026).
    // Berlaku juga untuk grup Administrator, supaya admin bebas memilih (bawaan Administrator = bebas)
    public function updateLogin(Request $request, Grup $grup): RedirectResponse
    {
        // Centang = hanya boleh login di satu perangkat
        $satu = $request->boolean('satu_perangkat');
        // Simpan (memicu Log Audit "ubah grup")
        $grup->forceFill(['satu_perangkat' => $satu])->save();

        // Pesan hasil
        $pesan = $satu
            // Diaktifkan
            ? "Akun grup {$grup->nama} sekarang hanya boleh login di satu perangkat."
            // Dimatikan
            : "Akun grup {$grup->nama} sekarang boleh login di beberapa perangkat sekaligus.";

        // Kembali ke halaman privilege grup ini
        return redirect()->route('privilege.edit', ['grup' => $grup->id])->with('sukses', $pesan);
    }
}
