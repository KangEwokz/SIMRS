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

// Controller master IP per Unit (langkah 10.2): daftar + urut A–Z/Z–A, tambah, ubah, nonaktifkan / aktifkan
class IpUnitController extends Controller
{
    // Daftar pilihan urutan yang diizinkan (mencegah sisipan SQL)
    public const PILIHAN_URUT = [
        // IP kecil ke besar (bawaan)
        'ip_asc' => 'IP Address (A–Z)',
        // IP besar ke kecil
        'ip_desc' => 'IP Address (Z–A)',
        // Nama perangkat A–Z (IP Kosong di bawah)
        'nama_asc' => 'Nama perangkat (A–Z)',
        // Nama perangkat Z–A (IP Kosong di bawah)
        'nama_desc' => 'Nama perangkat (Z–A)',
        // MAC address A–Z (MAC Kosong di bawah)
        'mac_asc' => 'MAC Address (A–Z)',
        // MAC address Z–A (MAC Kosong di bawah)
        'mac_desc' => 'MAC Address (Z–A)',
        // Unit A–Z (Unit kosong di bawah)
        'unit_asc' => 'Unit (A–Z)',
        // Unit Z–A (Unit kosong di bawah)
        'unit_desc' => 'Unit (Z–A)',
    ];

    // Halaman daftar: cari IP (yang memuat IP itu) atau nama perangkat / MAC / keterangan, filter unit & status, urut A–Z/Z–A, 25 per halaman
    public function index(Request $request): View
    {
        // Kata kunci pencarian
        $cari = trim((string) $request->query('cari'));
        // Pilihan filter unit ("kosong" = belum punya unit, angka = id unit)
        $filterUnit = (string) $request->query('unit_id', '');
        // Pilihan urutan yang valid (bawaan ip_asc)
        $urut = array_key_exists((string) $request->query('urut'), self::PILIHAN_URUT) ? (string) $request->query('urut') : 'ip_asc';

        // Susun query sesuai filter
        $query = IpUnit::query()
            // Nama unit sekaligus (hindari N+1)
            ->with('unit:id,nama')
            // Kata kunci berupa IPv4 → baris yang memuat IP itu; "mac kosong" → MAC kosong; selain itu cari nama/MAC/keterangan
            ->when($cari !== '', function ($q) use ($cari) {
                // Pencarian alamat IPv4
                if (filter_var($cari, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    // Rentang yang memuat IP tersebut
                    return $q->memuat($cari);
                }
                // Pencarian khusus "mac kosong"
                if (mb_strtolower($cari) === 'mac kosong') {
                    // Baris yang MAC-nya belum terisi
                    return $q->where(fn ($w) => $w->whereNull('mac_address')->orWhere('mac_address', ''));
                }

                // Pencarian teks di nama perangkat, MAC, atau keterangan
                return $q->where(fn ($w) => $w->where('nama_perangkat', 'ilike', '%'.$cari.'%')->orWhere('mac_address', 'ilike', '%'.$cari.'%')->orWhere('keterangan', 'ilike', '%'.$cari.'%'));
            })
            // Saring per unit (atau khusus yang belum punya unit)
            ->when($filterUnit === 'kosong', fn ($q) => $q->whereNull('unit_id'))
            ->when($filterUnit !== '' && $filterUnit !== 'kosong', fn ($q) => $q->where('unit_id', (int) $filterUnit))
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'));

        // Terapkan urutan A–Z / Z–A (sintaks PostgreSQL tanpa join ambigu)
        match ($urut) {
            // IP besar ke kecil
            'ip_desc' => $query->orderBy('ip_awal', 'desc'),
            // Nama perangkat A–Z (kosong & "IP Kosong" ditaruh paling bawah supaya rapi)
            'nama_asc' => $query->orderByRaw("CASE WHEN nama_perangkat IS NULL OR nama_perangkat = '' OR nama_perangkat = '-' OR LOWER(nama_perangkat) = 'ip kosong' THEN 1 ELSE 0 END, LOWER(nama_perangkat) ASC, ip_awal ASC"),
            // Nama perangkat Z–A (kosong & "IP Kosong" tetap paling bawah)
            'nama_desc' => $query->orderByRaw("CASE WHEN nama_perangkat IS NULL OR nama_perangkat = '' OR nama_perangkat = '-' OR LOWER(nama_perangkat) = 'ip kosong' THEN 1 ELSE 0 END, LOWER(nama_perangkat) DESC, ip_awal ASC"),
            // MAC address A–Z (MAC Kosong paling bawah)
            'mac_asc' => $query->orderByRaw("CASE WHEN mac_address IS NULL OR mac_address = '' THEN 1 ELSE 0 END, mac_address ASC, ip_awal ASC"),
            // MAC address Z–A (MAC Kosong tetap paling bawah)
            'mac_desc' => $query->orderByRaw("CASE WHEN mac_address IS NULL OR mac_address = '' THEN 1 ELSE 0 END, mac_address DESC, ip_awal ASC"),
            // Unit A–Z (baris tanpa unit paling bawah)
            'unit_asc' => $query->orderByRaw('CASE WHEN unit_id IS NULL THEN 1 ELSE 0 END')->orderBy(Unit::selectRaw('LOWER(nama)')->whereColumn('units.id', 'ip_unit.unit_id'), 'asc')->orderBy('ip_awal', 'asc'),
            // Unit Z–A (baris tanpa unit tetap paling bawah)
            'unit_desc' => $query->orderByRaw('CASE WHEN unit_id IS NULL THEN 1 ELSE 0 END')->orderBy(Unit::selectRaw('LOWER(nama)')->whereColumn('units.id', 'ip_unit.unit_id'), 'desc')->orderBy('ip_awal', 'asc'),
            // Bawaan: IP kecil ke besar (inet diurutkan sebagai angka)
            default => $query->orderBy('ip_awal', 'asc'),
        };

        // 25 data per halaman dengan mempertahankan filter & urutan
        $daftar = $query->paginate(25)->withQueryString();

        // Tampilkan daftar + pilihan unit & urutan
        return view('master.ip-unit.index', [
            // Data rentang
            'daftar' => $daftar,
            // Unit (tanpa baris khusus) untuk pilihan filter
            'daftarUnit' => Unit::tanpaKhusus()->orderBy('nama')->get(['id', 'nama']),
            // Pilihan urutan A–Z / Z–A
            'pilihanUrut' => self::PILIHAN_URUT,
            // Urutan aktif saat ini
            'urut' => $urut,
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
            // Unit aktif, ditambah unit data ini sendiri bila ada walaupun sudah nonaktif
            'daftarUnit' => Unit::where('is_active', true)->when($ipUnit->unit_id, fn ($q, $id) => $q->orWhere('id', $id))->orderBy('nama')->get(['id', 'nama']),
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
                // Nama unit pemakai IP (aman jika unit masih kosong)
                $namaUnit = $tumpuk->unit?->nama ?? 'Tanpa unit';

                // Batalkan dengan pesan
                return back()->with('gagal', "IP {$ipUnit->rentang} tidak bisa diaktifkan: bertumpuk dengan {$tumpuk->rentang} ({$namaUnit}).");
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
