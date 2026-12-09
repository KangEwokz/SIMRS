<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form profil voucher
use App\Http\Requests\Master\ProfilVoucherRequest;
// Model profil voucher
use App\Models\ProfilVoucher;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master Profil Voucher (langkah 13.7): profil voucher hotspot yang bisa dibuat (PANDU, HALAYAK UMUM, ...).
// Tambah, ubah, nonaktifkan / aktifkan; tidak dihapus permanen karena nama profil tersimpan di riwayat voucher.
class ProfilVoucherController extends Controller
{
    // Halaman daftar: cari nama / awalan / keterangan, filter status, urut tampil, 25 per halaman
    public function index(Request $request): View
    {
        // Ambil data sesuai filter
        $daftar = ProfilVoucher::query()
            // Cari
            ->cari($request->query('cari'), ['nama', 'awalan', 'keterangan'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urut tampil, lalu nama
            ->orderBy('urutan')->orderBy('nama')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan daftar
        return view('master.profil-voucher.index', ['daftar' => $daftar]);
    }

    // Halaman form tambah
    public function create(): View
    {
        // Profil baru otomatis diberi urutan paling akhir
        $profil = new ProfilVoucher(['urutan' => (ProfilVoucher::max('urutan') ?? 0) + 1]);

        // Form kosong
        return view('master.profil-voucher.form', ['profil' => $profil]);
    }

    // Simpan profil baru (langsung aktif)
    public function store(ProfilVoucherRequest $request): RedirectResponse
    {
        // Buat dari data yang lolos validasi
        $profil = ProfilVoucher::create($request->validated());

        // Kembali ke daftar dengan pengingat menyamakan profil di MikroTik
        return redirect()->route('master.profil-voucher.index')->with('sukses', "Profil {$profil->nama} berhasil ditambahkan. Pastikan user profile \"{$profil->nama}\" sudah ada di MikroTik (IP › Hotspot › User Profiles).");
    }

    // Halaman form ubah
    public function edit(ProfilVoucher $profilVoucher): View
    {
        // Form diisi data lama
        return view('master.profil-voucher.form', ['profil' => $profilVoucher]);
    }

    // Simpan perubahan (nama tidak ikut berubah)
    public function update(ProfilVoucherRequest $request, ProfilVoucher $profilVoucher): RedirectResponse
    {
        // Perbarui dengan data yang lolos validasi
        $profilVoucher->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.profil-voucher.index')->with('sukses', "Profil {$profilVoucher->nama} berhasil diperbarui. Voucher yang sudah dibuat tidak berubah.");
    }

    // Nonaktifkan / aktifkan kembali
    public function status(ProfilVoucher $profilVoucher): RedirectResponse
    {
        // Profil aktif terakhir tidak boleh dimatikan (voucher jadi tidak bisa dibuat)
        if ($profilVoucher->is_active && ProfilVoucher::aktif()->count() <= 1) {
            // Tolak dengan pesan
            return back()->with('gagal', 'Minimal harus ada satu profil aktif, supaya voucher tetap bisa dibuat.');
        }

        // Balik status aktif / nonaktif
        $profilVoucher->update(['is_active' => ! $profilVoucher->is_active]);
        // Teks hasil untuk pesan
        $hasil = $profilVoucher->is_active ? 'diaktifkan kembali' : 'dinonaktifkan (tidak bisa dipilih saat membuat voucher, riwayat tetap ada)';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Profil {$profilVoucher->nama} {$hasil}.");
    }
}
