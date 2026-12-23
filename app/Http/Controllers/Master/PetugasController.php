<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form petugas
use App\Http\Requests\Master\PetugasRequest;
// Model petugas
use App\Models\Petugas;
// Model akun, untuk pilihan akun login
use App\Models\User;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade database untuk transaksi hapus petugas
use Illuminate\Support\Facades\DB;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master petugas: daftar, tambah, ubah, nonaktifkan / aktifkan, hapus (soft delete).
// Baris khusus "Belum diisi" tidak bisa diubah, diaktifkan, atau dihapus.
class PetugasController extends Controller
{
    // Halaman daftar petugas (pencarian, filter status, 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data petugas sesuai filter
        $daftar = Petugas::query()
            // Ambil akun login sekaligus (eager load)
            ->with('user')
            // Cari di kolom kode, nama, dan no HP
            ->cari($request->query('cari'), ['kode', 'nama', 'no_hp'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urutkan berdasarkan kode
            ->orderBy('kode')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan view daftar petugas
        return view('master.petugas.index', ['daftar' => $daftar]);
    }

    // Halaman form tambah petugas
    public function create(): View
    {
        // Form kosong + pilihan akun yang belum dipakai petugas lain
        return view('master.petugas.form', [
            // Objek petugas kosong
            'petugas' => new Petugas(),
            // Akun yang belum terhubung ke petugas mana pun
            'daftarAkun' => User::whereDoesntHave('petugas')->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    // Simpan petugas baru
    public function store(PetugasRequest $request): RedirectResponse
    {
        // Buat petugas dari data yang lolos validasi
        $petugas = Petugas::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.petugas.index')->with('sukses', "Petugas {$petugas->nama} berhasil ditambahkan.");
    }

    // Halaman form ubah petugas
    public function edit(Petugas $petugas): View
    {
        // Tolak kalau ini baris "Belum diisi"
        $this->tolakBelumDiisi($petugas);

        // Form diisi data petugas + pilihan akun
        return view('master.petugas.form', [
            // Petugas yang diubah
            'petugas' => $petugas,
            // Akun yang belum terhubung, ditambah akun petugas ini sendiri
            'daftarAkun' => User::whereDoesntHave('petugas')->orWhere('id', $petugas->user_id)->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    // Simpan perubahan petugas
    public function update(PetugasRequest $request, Petugas $petugas): RedirectResponse
    {
        // Tolak kalau ini baris "Belum diisi"
        $this->tolakBelumDiisi($petugas);

        // Perbarui petugas dengan data yang lolos validasi
        $petugas->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.petugas.index')->with('sukses', "Petugas {$petugas->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali petugas
    public function status(Petugas $petugas): RedirectResponse
    {
        // Tolak kalau ini baris "Belum diisi" (harus tetap nonaktif)
        $this->tolakBelumDiisi($petugas);

        // Balik status aktif / nonaktif
        $petugas->update(['is_active' => ! $petugas->is_active]);

        // Teks hasil untuk pesan
        $hasil = $petugas->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Petugas {$petugas->nama} {$hasil}.");
    }

    // Hapus petugas (soft delete) agar riwayat tiket/pekerjaan lama tetap utuh namun hilang dari daftar
    public function destroy(Petugas $petugas): RedirectResponse
    {
        // Tolak kalau ini baris sistem "Belum diisi"
        $this->tolakBelumDiisi($petugas);

        // Lepas tautan akun login & soft delete dalam satu transaksi database
        DB::transaction(function () use ($petugas) {
            // Nonaktifkan dan lepas user_id (agar akun login bisa dihubungkan ke petugas lain bila perlu)
            $petugas->forceFill([
                // Tandai nonaktif
                'is_active' => false,
                // Putus tautan akun login
                'user_id' => null,
            ])->saveQuietly();

            // Soft delete petugas (mengisi deleted_at dan otomatis tercatat di Log Audit)
            $petugas->delete();
        });

        // Kembali ke daftar petugas dengan pesan sukses
        return redirect()->route('master.petugas.index')->with('sukses', "Petugas {$petugas->nama} berhasil dihapus.");
    }

    // Hentikan proses dengan halaman 403 kalau petugas adalah baris "Belum diisi"
    private function tolakBelumDiisi(Petugas $petugas): void
    {
        // abort_if: tampilkan 403 kalau kondisinya benar
        abort_if($petugas->isBelumDiisi(), 403, 'Petugas "Belum diisi" dipakai sistem untuk data lama dan tidak bisa diubah.');
    }
}
