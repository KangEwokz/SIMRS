<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form IP per unit
use App\Http\Requests\Master\IpUnitRequest;
// Model IP per unit
use App\Models\IpUnit;
// Model unit, untuk pilihan unit
use App\Models\Unit;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master IP per Unit (langkah 10.2): daftar, tambah, ubah, nonaktifkan / aktifkan
class IpUnitController extends Controller
{
    // Halaman daftar: cari IP (yang memuat IP itu) atau nama perangkat / MAC / keterangan, filter unit & status, 25 per halaman
    public function index(Request $request): View
    {
        // Kata kunci pencarian
        $cari = trim((string) $request->query('cari'));

        // Ambil data sesuai filter
        $daftar = IpUnit::query()
            // Nama unit sekaligus (hindari N+1)
            ->with('unit:id,nama')
            // Kata kunci berupa IPv4 → baris yang memuat IP itu; selain itu cari di nama perangkat, MAC, keterangan
            ->when($cari !== '', fn ($q) => filter_var($cari, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                // Rentang yang memuat IP
                ? $q->memuat($cari)
                // Keterangan mengandung kata
                : $q->where(fn ($w) => $w->where('nama_perangkat', 'ilike', '%'.$cari.'%')->orWhere('mac_address', 'ilike', '%'.$cari.'%')->orWhere('keterangan', 'ilike', '%'.$cari.'%')))
            // Saring per unit
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->integer('unit_id')))
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urut alamat IP (inet diurutkan sebagai angka, bukan teks)
            ->orderBy('ip_awal')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan daftar + pilihan unit untuk filter
        return view('master.ip-unit.index', [
            // Data rentang
            'daftar' => $daftar,
            // Unit (tanpa baris khusus) untuk pilihan filter
            'daftarUnit' => Unit::tanpaKhusus()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Halaman form tambah
    public function create(): View
    {
        // Form kosong + pilihan unit aktif
        return view('master.ip-unit.form', [
            // Objek kosong
            'ipUnit' => new IpUnit(),
            // Hanya unit aktif
            'daftarUnit' => Unit::aktif()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Simpan rentang baru
    public function store(IpUnitRequest $request): RedirectResponse
    {
        // Buat dari data yang lolos validasi
        $ipUnit = IpUnit::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.ip-unit.index')->with('sukses', "IP {$ipUnit->rentang} berhasil ditambahkan.");
    }

    // Halaman form ubah
    public function edit(IpUnit $ipUnit): View
    {
        // Form diisi data lama + pilihan unit
        return view('master.ip-unit.form', [
            // Data yang diubah
            'ipUnit' => $ipUnit,
            // Unit aktif, ditambah unit data ini sendiri walaupun sudah nonaktif
            'daftarUnit' => Unit::where('is_active', true)->orWhere('id', $ipUnit->unit_id)->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Simpan perubahan
    public function update(IpUnitRequest $request, IpUnit $ipUnit): RedirectResponse
    {
        // Perbarui dengan data yang lolos validasi
        $ipUnit->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.ip-unit.index')->with('sukses', "IP {$ipUnit->rentang} berhasil diperbarui.");
    }

    // Nonaktifkan / aktifkan kembali; mengaktifkan ditolak kalau bertumpuk dengan rentang aktif lain
    public function status(IpUnit $ipUnit): RedirectResponse
    {
        // Akan diaktifkan: cek tumpukan dulu
        if (! $ipUnit->is_active) {
            // Rentang aktif lain yang bertumpuk
            $tumpuk = IpUnit::aktif()->bertumpuk($ipUnit->ip_awal, $ipUnit->ip_akhir)->whereKeyNot($ipUnit->id)->with('unit:id,nama')->first();
            // Ada yang bertumpuk
            if ($tumpuk) {
                // Batalkan dengan pesan
                return back()->with('gagal', "IP {$ipUnit->rentang} tidak bisa diaktifkan: bertumpuk dengan {$tumpuk->rentang} ({$tumpuk->unit->nama}).");
            }
        }

        // Balik status aktif / nonaktif
        $ipUnit->update(['is_active' => ! $ipUnit->is_active]);
        // Teks hasil untuk pesan
        $hasil = $ipUnit->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "IP {$ipUnit->rentang} {$hasil}.");
    }
}
