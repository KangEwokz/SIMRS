{{--
    PDF Laporan Asset Care (A4, langkah 10.6). Halaman 1: ringkasan + per unit + per petugas + tanda tangan.
    Lampiran: titik belum dirawat + daftar perawatan dengan persetujuan.
--}}
@use('App\Support\Format')
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Laporan Asset Care {{ $laporan->namaPeriode() }}</title>
    {{-- Gaya bersama PDF --}}
    @include('pdf._gaya')
    {{-- Gaya khusus laporan ini --}}
    <style>
        /* Kotak angka ringkasan */
        .kpi td { border: 1px solid #E3E8EC; padding: 7px 8px; width: 25%; }
        /* Angka besar */
        .kpi .angka { font-size: 15pt; font-weight: bold; }
        /* Tabel rapat */
        .rapat td, .rapat th { font-size: 8pt; padding: 3px 4px; }
    </style>
</head>
<body>
    {{-- Kop surat --}}
    @include('pdf._kop')

    {{-- Judul dan periode --}}
    <h1>LAPORAN ASSET CARE</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- Empat kotak ringkasan --}}
    <table class="kpi">
        <tr>
            {{-- Perawatan --}}
            <td><div class="kecil">Perawatan</div><div class="angka">{{ $ringkasan['perawatan'] }}</div><div class="kecil">{{ $ringkasan['mingguan'] }} mingguan · {{ $ringkasan['bulanan'] }} bulanan</div></td>
            {{-- Cakupan --}}
            <td><div class="kecil">Cakupan titik</div><div class="angka">{{ $ringkasan['cakupan'] }}%</div><div class="kecil">{{ $ringkasan['titikAktifDirawat'] }} dari {{ $ringkasan['titikAktif'] }} titik aktif</div></td>
            {{-- Belum dirawat --}}
            <td><div class="kecil">Titik belum dirawat</div><div class="angka">{{ $ringkasan['titikBelum'] }}</div><div class="kecil">titik aktif</div></td>
            {{-- Disetujui --}}
            <td><div class="kecil">Disetujui</div><div class="angka">{{ $ringkasan['disetujui'] }}</div><div class="kecil">{{ $ringkasan['belumDisetujui'] }} belum disetujui</div></td>
        </tr>
    </table>

    {{-- Per unit --}}
    <h2>Per unit</h2>
    <table class="data rapat">
        {{-- Judul kolom --}}
        <tr><th>Unit</th><th class="kanan">Titik dirawat</th><th class="kanan">Cakupan</th><th class="kanan">Perawatan</th><th class="kanan">Mingguan</th><th class="kanan">Bulanan</th><th class="kanan">Disetujui</th></tr>
        {{-- Satu baris per unit --}}
        @forelse ($perUnit as $u)
            <tr><td>{{ $u->nama }}</td><td class="kanan">{{ $u->dirawat }}/{{ $u->titik_aktif }}</td><td class="kanan">{{ $u->cakupan }}%</td><td class="kanan">{{ $u->perawatan }}</td><td class="kanan">{{ $u->mingguan }}</td><td class="kanan">{{ $u->bulanan }}</td><td class="kanan">{{ $u->disetujui }}</td></tr>
        @empty
            <tr><td colspan="7" class="kecil">Belum ada titik lokasi aktif.</td></tr>
        @endforelse
        {{-- Baris total --}}
        <tr><th>Total</th><th class="kanan">{{ $ringkasan['titikAktifDirawat'] }}/{{ $ringkasan['titikAktif'] }}</th><th class="kanan">{{ $ringkasan['cakupan'] }}%</th><th class="kanan">{{ $ringkasan['perawatan'] }}</th><th class="kanan">{{ $ringkasan['mingguan'] }}</th><th class="kanan">{{ $ringkasan['bulanan'] }}</th><th class="kanan">{{ $ringkasan['disetujui'] }}</th></tr>
    </table>

    {{-- Per petugas --}}
    <h2>Per petugas</h2>
    @if ($perPetugas->isEmpty())
        {{-- Tidak ada --}}
        <p class="kecil">Belum ada perawatan periode ini.</p>
    @else
        <table class="data">
            {{-- Judul kolom --}}
            <tr><th>Petugas</th><th class="kanan">Perawatan</th><th class="kanan">Mingguan</th><th class="kanan">Bulanan</th></tr>
            {{-- Satu baris per petugas --}}
            @foreach ($perPetugas as $p)
                <tr><td>{{ $p->nama }}</td><td class="kanan">{{ $p->jumlah }}</td><td class="kanan">{{ $p->mingguan }}</td><td class="kanan">{{ $p->bulanan }}</td></tr>
            @endforeach
        </table>
    @endif

    {{-- Tanda tangan --}}
    @include('pdf._ttd')

    {{-- Lampiran --}}
    <div class="halaman-baru">
        {{-- Judul lampiran --}}
        <h1>LAMPIRAN</h1>
        <div class="subjudul">{{ $laporan->namaPeriode() }}</div>

        {{-- Titik belum dirawat --}}
        <h2>Titik belum dirawat ({{ $titikBelum->count() }})</h2>
        @if ($titikBelum->isEmpty())
            {{-- Semua dirawat --}}
            <p class="kecil">Semua titik aktif sudah dirawat.</p>
        @else
            <table class="data rapat">
                {{-- Judul kolom --}}
                <tr><th>No</th><th>Kode titik</th><th>Lokasi</th><th>Unit</th><th>Terakhir dirawat</th></tr>
                {{-- Satu baris per titik --}}
                @foreach ($titikBelum as $n => $t)
                    <tr><td>{{ $n + 1 }}</td><td>{{ $t->kode }}</td><td>{{ $t->nama_lokasi }}</td><td>{{ $t->unit }}</td><td>{{ $t->terakhir ? Format::tanggal(\Illuminate\Support\Carbon::parse($t->terakhir)) : 'Belum pernah' }}</td></tr>
                @endforeach
            </table>
        @endif

        {{-- Daftar perawatan --}}
        <h2>Daftar perawatan ({{ $daftarPerawatan->count() }})</h2>
        @if ($daftarPerawatan->isEmpty())
            {{-- Tidak ada --}}
            <p class="kecil">Belum ada perawatan periode ini.</p>
        @else
            {{-- Dipecah per 30 baris: dompdf lambat kalau satu tabel panjang melintasi banyak halaman (rentang setahun) --}}
            @foreach ($daftarPerawatan->chunk(30) as $potongan)
            <table class="data rapat">
                {{-- Judul kolom (diulang tiap potongan) --}}
                <tr><th>No</th><th>Tanggal</th><th>Titik lokasi</th><th>Unit</th><th>Periode</th><th>Petugas</th><th>Disetujui oleh</th></tr>
                {{-- Satu baris per perawatan (kunci asli dipertahankan, nomor urut berlanjut) --}}
                @foreach ($potongan as $n => $c)
                    @php($setuju = $c->persetujuan->first())
                    <tr>
                        {{-- Nomor --}}
                        <td>{{ $n + 1 }}</td>
                        {{-- Tanggal --}}
                        <td>{{ Format::tanggal($c->tanggal) }}</td>
                        {{-- Titik --}}
                        <td>{{ $c->titikLokasi->kode }} – {{ $c->titikLokasi->nama_lokasi }}</td>
                        {{-- Unit --}}
                        <td>{{ $c->titikLokasi->unit->nama }}</td>
                        {{-- Periode --}}
                        <td>{{ $c->label_periode }}</td>
                        {{-- Petugas --}}
                        <td>{{ $c->petugas->nama }}</td>
                        {{-- Persetujuan --}}
                        <td>{{ $setuju ? $setuju->nama_penyetuju.' ('.Format::tanggal($setuju->tanggal).')' : 'Belum disetujui' }}</td>
                    </tr>
                @endforeach
            </table>
            @endforeach
        @endif

        {{-- Waktu cetak --}}
        <p class="kecil" style="margin-top: 12px;">Dicetak {{ Format::tanggalJam(now()) }} oleh {{ $pembuat->name }} dari aplikasi {{ config('app.name') }}.</p>
    </div>
</body>
</html>
