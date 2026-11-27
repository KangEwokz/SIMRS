<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers;

// Validasi form grup
use App\Http\Requests\GrupRequest;
// Model grup
use App\Models\Grup;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller grup hak akses (RBAC): daftar, tambah, ubah nama/keterangan, nonaktifkan / aktifkan.
// Grup sistem (Administrator) tidak bisa diubah / dinonaktifkan. Privilege per grup diatur di PrivilegeController.
class GrupController extends Controller
{
    // Halaman daftar grup (pencarian, filter status, 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data grup sesuai filter
        $daftar = Grup::query()
            // Hitung jumlah akun per grup (subquery di database)
            ->withCount('pengguna')
            // Cari di nama dan keterangan
            ->cari($request->query('cari'), ['nama', 'keterangan'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Grup sistem di atas, lalu urut nama
            ->orderByDesc('is_sistem')->orderBy('nama')
            // 25 per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan view daftar grup
        return view('grup.index', ['daftar' => $daftar]);
    }

    // Halaman form tambah grup
    public function create(): View
    {
        // Form yang sama dengan ubah, diisi grup kosong
        return view('grup.form', ['grup' => new Grup()]);
    }

    // Simpan grup baru, lalu langsung ke halaman Privilege untuk mengatur izinnya
    public function store(GrupRequest $request): RedirectResponse
    {
        // Buat grup (tanpa privilege = belum boleh apa-apa)
        $grup = Grup::create($request->validated());

        // Ke halaman privilege grup ini
        return redirect()->route('privilege.edit', ['grup' => $grup->id])->with('sukses', "Grup {$grup->nama} dibuat. Sekarang centang privilege-nya.");
    }

    // Halaman form ubah grup
    public function edit(Grup $grup): View
    {
        // Grup sistem tidak bisa diubah
        $this->tolakSistem($grup);

        // Form diisi data grup
        return view('grup.form', ['grup' => $grup]);
    }

    // Simpan perubahan nama / keterangan
    public function update(GrupRequest $request, Grup $grup): RedirectResponse
    {
        // Grup sistem tidak bisa diubah
        $this->tolakSistem($grup);

        // Perbarui grup
        $grup->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('grup.index')->with('sukses', "Grup {$grup->nama} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali grup
    public function status(Grup $grup): RedirectResponse
    {
        // Grup sistem tidak bisa dinonaktifkan
        $this->tolakSistem($grup);

        // Grup yang masih dipakai akun aktif tidak boleh dinonaktifkan (akunnya akan kehilangan semua akses)
        if ($grup->is_active && $grup->pengguna()->where('is_active', true)->exists()) {
            // Tolak dengan pesan
            return back()->with('gagal', "Grup {$grup->nama} masih dipakai akun aktif. Pindahkan akunnya ke grup lain dulu.");
        }

        // Balik status aktif / nonaktif
        $grup->update(['is_active' => ! $grup->is_active]);

        // Teks hasil untuk pesan
        $hasil = $grup->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali dengan pesan sukses
        return back()->with('sukses', "Grup {$grup->nama} {$hasil}.");
    }

    // Tolak perubahan pada grup sistem (Administrator)
    private function tolakSistem(Grup $grup): void
    {
        // abort_if: tampilkan 403 kalau kondisinya benar
        abort_if($grup->is_sistem, 403, 'Grup Administrator adalah grup sistem dan tidak bisa diubah.');
    }
}
