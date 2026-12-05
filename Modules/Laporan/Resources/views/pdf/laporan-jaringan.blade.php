{{--
    PDF Laporan Jaringan & Server (A4, langkah 10.9). Halaman 1: ringkasan penyalahgunaan + per platform/unit/bulan + pelaku & PC berulang
    + inventaris perangkat + voucher + tanda tangan. Lampiran: daftar kasus. Tanpa foto pelaku, log DNS, dan data login SSH.
--}}
@use('App\Support\Format')
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Laporan Jaringan & Server {{ $laporan->namaPeriode() }}</title>
    {{-- Gaya bersama PDF --}}
    @include('pdf._gaya')
    {{-- Gaya khusus laporan ini --}}
    <style>
        /* Kotak angka ringkasan */
        .kpi td { border: 1px solid #E3E8EC; padding: 7px 8px; width: 25%; }
        /* Angka besar */
        .kpi .angka { font-size: 15pt; font-weight: bold; }
        /* Tabel rapat */
        .rapat td, .rapat th { font-size: 8pt; padding: 2px 4px; }
        /* Judul bagian */
        h2.bagian { margin-top: 14px; border-bottom: 1px solid #0F6E66; padding-bottom: 2px; }
    </style>
</head>
<body>
    {{-- Kop surat --}}
    @include('pdf._kop')

    {{-- Judul dan periode --}}
    <h1>LAPORAN JARINGAN &amp; SERVER</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- ===== 1. Penyalahgunaan Internet ===== --}}
    <h2 class="bagian">1. Penyalahgunaan Internet</h2>
    <table class="kpi">
        <tr>
            {{-- Kasus --}}
            <td><div class="kecil">Kasus</div><div class="angka">{{ $kasus['total'] }}</div><div class="kecil">{{ $kasus['ip'] }} PC · {{ $kasus['orang'] }} orang</div></td>
            {{-- Kunci layar --}}
            <td><div class="kecil">Kunci layar</div><div class="angka">{{ $kasus['kunci_layar'] }}</div><div class="kecil">{{ $kasus['blokir'] }} blokir IP/MAC</div></td>
            {{-- Belum dibuka --}}
            <td><div class="kecil">Belum dibuka</div><div class="angka">{{ $kasus['terkunci'] + $kasus['siap_dibuka'] }}</div><div class="kecil">{{ $kasus['terkunci'] }} terkunci · {{ $kasus['siap_dibuka'] }} siap dibuka</div></td>
            {{-- Dibuka --}}
            <td><div class="kecil">Sudah dibuka</div><div class="angka">{{ $kasus['dibuka'] }}</div><div class="kecil">{{ $kasus['surat'] }} surat TTD diunggah</div></td>
        </tr>
    </table>

    {{-- Per platform + per unit berdampingan --}}
    <table>
        <tr>
            {{-- Per platform --}}
            <td style="width: 50%; vertical-align: top; padding-right: 8px;">
                <h2>Kasus per platform</h2>
                <table class="data rapat">
                    {{-- Judul kolom --}}
                    <tr><th>Platform</th><th>Kategori</th><th class="kanan">Kasus</th></tr>
                    {{-- Satu baris per platform --}}
                    @forelse ($kasusPerPlatform as $p)
                        <tr><td>{{ $p->nama }}</td><td>{{ $p->kategori }}</td><td class="kanan">{{ $p->total }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="kecil">Tidak ada kasus.</td></tr>
                    @endforelse
                </table>
                {{-- Catatan --}}
                <p class="kecil">Satu kasus bisa memuat lebih dari satu platform.</p>
            </td>
            {{-- Per unit --}}
            <td style="width: 50%; vertical-align: top;">
                <h2>Kasus per unit</h2>
                <table class="data rapat">
                    {{-- Judul kolom --}}
                    <tr><th>Unit</th><th class="kanan">Kasus</th><th class="kanan">Dibuka</th></tr>
                    {{-- Satu baris per unit --}}
                    @forelse ($kasusPerUnit as $u)
                        <tr><td>{{ $u->nama }}</td><td class="kanan">{{ $u->total }}</td><td class="kanan">{{ $u->dibuka }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="kecil">Tidak ada kasus.</td></tr>
                    @endforelse
                </table>
            </td>
        </tr>
    </table>

    {{-- Per bulan --}}
    <h2>Kasus per bulan {{ $laporan->tahun }}</h2>
    <table class="data rapat">
        {{-- Nama bulan --}}
        <tr>@foreach ($kasusPerBulan as $b)<th class="kanan">{{ $b['nama'] }}</th>@endforeach</tr>
        {{-- Jumlah --}}
        <tr>@foreach ($kasusPerBulan as $b)<td class="kanan">{{ $b['total'] }}</td>@endforeach</tr>
    </table>

    {{-- Pelaku & PC berulang berdampingan --}}
    <table>
        <tr>
            {{-- Pelaku berulang --}}
            <td style="width: 50%; vertical-align: top; padding-right: 8px;">
                <h2>Pelaku berulang (NIK, Jan–{{ $laporan->awal->translatedFormat('M') }})</h2>
                <table class="data rapat">
                    {{-- Judul kolom --}}
                    <tr><th>Nama / NIK</th><th>Unit</th><th class="kanan">Kasus</th></tr>
                    {{-- Satu baris per orang --}}
                    @forelse ($pelakuBerulang as $p)
                        <tr><td>{{ $p->nama ?? '–' }}<br><span class="kecil">{{ $p->kunci }}</span></td><td>{{ $p->unit ?? '–' }}</td><td class="kanan">{{ $p->total }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="kecil">Tidak ada.</td></tr>
                    @endforelse
                </table>
            </td>
            {{-- PC berulang --}}
            <td style="width: 50%; vertical-align: top;">
                <h2>PC berulang (IP, Jan–{{ $laporan->awal->translatedFormat('M') }})</h2>
                <table class="data rapat">
                    {{-- Judul kolom --}}
                    <tr><th>PC / IP</th><th>Unit</th><th class="kanan">Orang</th><th class="kanan">Kasus</th></tr>
                    {{-- Satu baris per IP --}}
                    @forelse ($ipBerulang as $p)
                        <tr><td>{{ $p->nama ?? '–' }}<br><span class="kecil">{{ $p->kunci }}</span></td><td>{{ $p->unit ?? '–' }}</td><td class="kanan">{{ $p->orang }}</td><td class="kanan">{{ $p->total }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="kecil">Tidak ada.</td></tr>
                    @endforelse
                </table>
            </td>
        </tr>
    </table>

    {{-- ===== 2. Perangkat jaringan ===== --}}
    <h2 class="bagian">2. Inventaris perangkat jaringan (saat dicetak)</h2>
    <table class="data rapat">
        {{-- Judul kolom --}}
        <tr><th>Perangkat</th><th>Kategori</th><th>Alamat IP</th><th>Unit</th><th>Kode aset</th><th>Status cek terakhir</th></tr>
        {{-- Satu baris per perangkat --}}
        @forelse ($daftarPerangkat as $d)
            <tr><td>{{ $d->nama }}</td><td>{{ $d->label_kategori }}</td><td>{{ $d->alamat_ip }}</td><td>{{ $d->unit?->nama ?? '–' }}</td><td>{{ $d->asset?->kode_asset ?? '–' }}</td><td>{{ $d->is_active ? $d->label_status : 'Nonaktif' }}</td></tr>
        @empty
            <tr><td colspan="6" class="kecil">Belum ada perangkat jaringan.</td></tr>
        @endforelse
    </table>
    {{-- Rekap singkat --}}
    <p class="kecil">@foreach ($rekapPerangkat as $r){{ $r->label }}: {{ $r->aktif }} aktif ({{ $r->online }} online, {{ $r->offline }} offline). @endforeach Status = hasil cek terakhir lewat tombol Monitoring.</p>

    {{-- ===== 3. Voucher ===== --}}
    <h2 class="bagian">3. Voucher hotspot</h2>
    <p>{{ $voucher['total'] }} voucher dibuat ({{ $voucher['batch'] }} permintaan), {{ $voucher['terpakai'] }} sudah dipakai.@foreach ($voucherPerProfil as $p) {{ $p->profil }}: {{ $p->total }}.@endforeach</p>

    {{-- Tanda tangan --}}
    @include('pdf._ttd')

    {{-- Lampiran: daftar kasus --}}
    <div class="halaman-baru">
        {{-- Judul lampiran --}}
        <h1>LAMPIRAN</h1>
        <div class="subjudul">Daftar kasus penyalahgunaan internet {{ $laporan->namaPeriode() }} ({{ $daftarKasus->count() }})</div>
        @if ($daftarKasus->isEmpty())
            {{-- Tidak ada --}}
            <p class="kecil">Tidak ada kasus bulan ini.</p>
        @else
            <table class="data rapat">
                {{-- Judul kolom --}}
                <tr><th>No</th><th>Ditindak</th><th>PC / IP</th><th>Temuan</th><th>Tindakan</th><th>Pelaku</th><th>Status</th></tr>
                {{-- Satu baris per kasus --}}
                @foreach ($daftarKasus as $n => $c)
                    <tr>
                        {{-- Nomor --}}
                        <td>{{ $n + 1 }}</td>
                        {{-- Waktu --}}
                        <td>{{ Format::tanggalJam($c->ditindak_at) }}</td>
                        {{-- PC --}}
                        <td>{{ $c->nama_perangkat ?? '–' }}<br><span class="kecil">{{ $c->alamat_ip }}</span></td>
                        {{-- Temuan (dipotong) --}}
                        <td>{{ \Illuminate\Support\Str::limit($c->temuan ?? '–', 160) }}</td>
                        {{-- Tindakan --}}
                        <td>{{ $c->label_tindakan }}</td>
                        {{-- Pelaku --}}
                        <td>{{ $c->nama ?? '–' }}<br><span class="kecil">{{ $c->nik }} {{ $c->unit?->nama }}</span></td>
                        {{-- Status --}}
                        <td>{{ $c->label_status }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        {{-- Waktu cetak --}}
        <p class="kecil" style="margin-top: 12px;">Dicetak {{ Format::tanggalJam(now()) }} oleh {{ $pembuat->name }} dari aplikasi {{ config('app.name') }}. Berisi data pribadi pegawai, jangan disebarkan di luar keperluan dinas.</p>
    </div>
</body>
</html>
