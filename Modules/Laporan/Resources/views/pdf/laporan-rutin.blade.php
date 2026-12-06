{{--
    PDF Laporan Pekerjaan Rutin (A4, langkah 10.4, rentang tanggal 10.11). Grid harian hanya untuk rentang ≤31 hari, selebihnya tren. Halaman 1: ringkasan + kepatuhan harian + per petugas + per item + temuan per unit + tanda tangan.
    Lampiran: daftar temuan + shift terlewat. Tanpa JavaScript (dompdf), grid ditulis sebagai tabel.
--}}
@use('App\Enums\Shift')
@use('App\Support\Format')
@php
    // Warna latar per status sel kepatuhan
    $warnaStatus = ['lengkap' => '#D4EDDC', 'sebagian' => '#FBE3CC', 'terlewat' => '#F8D4D0', 'berjalan' => '#E3F1EF', 'belum' => '#F5F7F8', 'libur' => '#E3E8EC'];
    // Sel per tanggal: [Y-m-d => [shift => sel]]
    $perTanggal = [];
    // Isi dari baris KepatuhanRutin
    foreach ($rekap['baris'] as $shift => $daftarSel) {
        // Setiap sel
        foreach ($daftarSel as $sel) {
            // Simpan per tanggal + shift
            $perTanggal[$sel['tanggal']->format('Y-m-d')][$shift] = $sel;
        }
    }
    // Pecah tanggal jadi 2 kolom tabel (1–16, 17–akhir) supaya muat satu halaman
    $duaKolom = array_chunk($perTanggal, (int) ceil(count($perTanggal) / 2), true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Laporan Pekerjaan Rutin {{ $laporan->namaPeriode() }}</title>
    {{-- Gaya bersama PDF --}}
    @include('pdf._gaya')
    {{-- Gaya khusus laporan ini --}}
    <style>
        /* Kotak angka ringkasan */
        .kpi td { border: 1px solid #E3E8EC; padding: 7px 8px; width: 25%; }
        /* Angka besar */
        .kpi .angka { font-size: 15pt; font-weight: bold; }
        /* Tabel kepatuhan harian: huruf kecil, rata tengah */
        .harian td, .harian th { font-size: 8pt; padding: 2px 4px; text-align: center; }
        /* Batang persen */
        .batang { background: #EEF2F4; height: 9px; }
        /* Isi batang */
        .isi { background: #0F6E66; height: 9px; }
        /* Tabel lampiran */
        .lampiran td, .lampiran th { font-size: 7.5pt; padding: 3px 4px; }
    </style>
</head>
<body>
    {{-- Kop surat --}}
    @include('pdf._kop')

    {{-- Judul dan periode --}}
    <h1>LAPORAN PEKERJAAN RUTIN IT</h1>
    <div class="subjudul">Periode {{ $laporan->namaPeriode() }}</div>

    {{-- Empat kotak ringkasan --}}
    <table class="kpi">
        <tr>
            {{-- Kepatuhan --}}
            <td><div class="kecil">Kepatuhan</div><div class="angka">{{ $ringkasan['persen'] }}%</div><div class="kecil">{{ $ringkasan['itemSelesai'] }} dari {{ $ringkasan['itemSeharusnya'] }} item</div></td>
            {{-- Lengkap --}}
            <td><div class="kecil">Shift lengkap</div><div class="angka">{{ $ringkasan['lengkap'] }}</div><div class="kecil">{{ $ringkasan['sebagian'] }} sebagian · {{ $ringkasan['shiftSelesai'] }} shift lewat{{ $ringkasan['libur'] ? ' · '.$ringkasan['libur'].' libur tidak dihitung' : '' }}</div></td>
            {{-- Terlewat --}}
            <td><div class="kecil">Shift terlewat</div><div class="angka">{{ $ringkasan['terlewat'] }}</div><div class="kecil">tidak ada item dicentang</div></td>
            {{-- Temuan --}}
            <td><div class="kecil">Temuan</div><div class="angka">{{ $ringkasan['temuan'] }}</div><div class="kecil">{{ $ringkasan['temuanTiket'] }} jadi tiket</div></td>
        </tr>
    </table>

    {{-- Pekerjaan rutin per SDM (R10 6 Des 2026): patokan teguran --}}
    <h2>Pekerjaan rutin per SDM</h2>
    <table class="data">
        {{-- Judul kolom --}}
        <tr><th>SDM</th><th>Hari kerja</th><th>Submit</th><th>Tidak melakukan</th><th>Tanggal tidak submit</th></tr>
        {{-- Satu baris per SDM --}}
        @forelse ($perSdm as $s)
            <tr><td>{{ $s->nama }}</td><td>{{ $s->wajib }}</td><td>{{ $s->submit }}</td><td><strong style="color: {{ $s->tidak ? '#B42318' : '#1A6B35' }};">{{ $s->tidak }} kali</strong></td><td class="kecil">{{ \Modules\Laporan\Services\LaporanRutin::teksTanggal($s->tanggalLewat) }}</td></tr>
        @empty
            <tr><td colspan="5" class="kecil">Belum ada SDM bertanda "Wajib pekerjaan rutin".</td></tr>
        @endforelse
    </table>
    {{-- Penjelasan --}}
    <p class="kecil">Hari kerja = hari tanpa Minggu & tanggal merah (hari libur yang tetap submit ikut dihitung). Tidak melakukan = hari kerja tanpa submit checklist sama sekali.</p>

    @if ($laporan->periode->satuanTren() === 'hari')
    {{-- Kepatuhan harian: 2 kolom tabel berdampingan --}}
        <h2>Kepatuhan harian (item dicentang / {{ $rekap['totalItem'] }} item per shift)</h2>
        <table>
            <tr>
                {{-- Setiap kolom tanggal --}}
                @foreach ($duaKolom as $bagian)
                    <td style="width: 50%; vertical-align: top; padding-right: 6px;">
                        <table class="data harian">
                            {{-- Judul kolom --}}
                            <tr><th>Tanggal</th>@foreach (Shift::cases() as $s)<th>{{ $s->label() }}</th>@endforeach</tr>
                            {{-- Satu baris per tanggal --}}
                            @foreach ($bagian as $tgl => $selShift)
                                <tr>
                                    {{-- Tanggal --}}
                                    <td>{{ Format::tanggal(\Illuminate\Support\Carbon::parse($tgl)) }}</td>
                                    {{-- Satu sel per shift, berwarna sesuai status --}}
                                    @foreach (Shift::cases() as $s)
                                        @php($sel = $selShift[$s->value])
                                        <td style="background: {{ $warnaStatus[$sel['status']] }};">{{ match ($sel['status']) { 'belum' => '–', 'libur' => 'L', default => $sel['jumlah'] } }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </table>
                    </td>
                @endforeach
            </tr>
        </table>
    {{-- Keterangan warna --}}
    <p class="kecil">Hijau = lengkap · oranye = sebagian · merah = terlewat · abu = belum waktunya · L = libur (Minggu / tanggal merah, tidak dihitung kecuali diisi).</p>
    @else
        {{-- Rentang panjang: tren kepatuhan per minggu / bulan --}}
        <h2>Kepatuhan {{ $laporan->periode->judulTren() }}</h2>
        <table class="data harian">
            {{-- Judul kolom --}}
            <tr><th>Periode</th><th>Kepatuhan</th><th>Item</th><th>Lengkap</th><th>Sebagian</th><th>Terlewat</th></tr>
            {{-- Satu baris per kelompok --}}
            @foreach ($tren as $k)
                <tr><td>{{ $k['nama'] }}</td><td>{{ $k['persen'] === null ? '–' : $k['persen'].'%' }}</td><td>{{ $k['itemSelesai'] }}/{{ $k['itemSeharusnya'] }}</td><td>{{ $k['lengkap'] }}</td><td>{{ $k['sebagian'] }}</td><td>{{ $k['terlewat'] }}</td></tr>
            @endforeach
        </table>
    @endif

    {{-- Per petugas + per item berdampingan --}}
    <table>
        <tr>
            {{-- Per petugas --}}
            <td style="width: 50%; vertical-align: top; padding-right: 8px;">
                <h2>Per petugas</h2>
                <table class="data">
                    {{-- Judul kolom --}}
                    <tr><th>Petugas</th><th class="kanan">Item</th><th class="kanan">Shift</th></tr>
                    {{-- Satu baris per petugas --}}
                    @forelse ($perPetugas as $p)
                        <tr><td>{{ $p->nama }}</td><td class="kanan">{{ $p->item }}</td><td class="kanan">{{ $p->shift }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="kecil">Belum ada checklist dicentang.</td></tr>
                    @endforelse
                </table>
            </td>
            {{-- Per item --}}
            <td style="width: 50%; vertical-align: top;">
                <h2>Per item checklist</h2>
                <table class="data">
                    {{-- Judul kolom --}}
                    <tr><th>Item</th><th style="width: 30%;"></th><th class="kanan">%</th></tr>
                    {{-- Satu baris per item --}}
                    @foreach ($perItem as $i)
                        <tr>
                            {{-- Nama + angka --}}
                            <td>{{ $i->nama }}<br><span class="kecil">{{ $i->jumlah }}/{{ $i->seharusnya }}</span></td>
                            {{-- Batang --}}
                            <td style="vertical-align: middle;"><div class="batang"><div class="isi" style="width: {{ $i->persen }}%;"></div></div></td>
                            {{-- Persen --}}
                            <td class="kanan">{{ $i->persen }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    {{-- Temuan per unit --}}
    <h2>Temuan per unit</h2>
    @if ($temuanPerUnit->isEmpty())
        {{-- Tidak ada --}}
        <p class="kecil">Tidak ada temuan periode ini.</p>
    @else
        <table class="data">
            {{-- Judul kolom --}}
            <tr><th>Unit</th><th class="kanan">Temuan</th><th class="kanan">Jadi tiket</th></tr>
            {{-- Satu baris per unit --}}
            @foreach ($temuanPerUnit as $u)
                <tr><td>{{ $u->nama }}</td><td class="kanan">{{ $u->jumlah }}</td><td class="kanan">{{ $u->jadi_tiket }}</td></tr>
            @endforeach
        </table>
    @endif

    {{-- Tanda tangan --}}
    @include('pdf._ttd')

    {{-- Lampiran: daftar temuan + shift terlewat --}}
    <div class="halaman-baru">
        {{-- Judul lampiran --}}
        <h1>LAMPIRAN</h1>
        <div class="subjudul">{{ $laporan->namaPeriode() }}</div>

        {{-- Daftar temuan --}}
        <h2>Daftar temuan ({{ $daftarTemuan->count() }})</h2>
        @if ($daftarTemuan->isEmpty())
            {{-- Tidak ada --}}
            <p class="kecil">Tidak ada temuan.</p>
        @else
            <table class="data lampiran">
                {{-- Judul kolom --}}
                <tr><th>No</th><th>Tanggal</th><th>Shift</th><th>Petugas</th><th>Unit</th><th>Aset</th><th>Keterangan</th><th>No. tiket</th></tr>
                {{-- Satu baris per temuan --}}
                @foreach ($daftarTemuan as $n => $t)
                    <tr>
                        {{-- Nomor --}}
                        <td>{{ $n + 1 }}</td>
                        {{-- Tanggal --}}
                        <td>{{ Format::tanggal($t->morningCheck->tanggal) }}</td>
                        {{-- Shift --}}
                        <td>{{ $t->morningCheck->shift->label() }}</td>
                        {{-- Petugas --}}
                        <td>{{ $t->morningCheck->petugas->nama }}</td>
                        {{-- Unit --}}
                        <td>{{ $t->unit->nama }}</td>
                        {{-- Aset --}}
                        <td>{{ $t->asset?->kode_asset ?? '–' }}</td>
                        {{-- Keterangan --}}
                        <td>{{ $t->keterangan }}</td>
                        {{-- No. tiket --}}
                        <td>{{ $t->tiket?->no_reg ?? '–' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        {{-- Shift terlewat --}}
        <h2>Shift terlewat ({{ $shiftTerlewat->count() }})</h2>
        <p>{{ $shiftTerlewat->isEmpty() ? 'Tidak ada.' : $shiftTerlewat->map(fn ($s) => Format::tanggal($s['tanggal']).' '.$s['shift']->label())->implode(' · ') }}</p>

        {{-- Waktu cetak --}}
        <p class="kecil" style="margin-top: 12px;">Dicetak {{ Format::tanggalJam(now()) }} oleh {{ $pembuat->name }} dari aplikasi {{ config('app.name') }}.</p>
    </div>
</body>
</html>
