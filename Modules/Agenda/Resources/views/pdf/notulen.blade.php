{{-- PDF notulen rapat (A4): kop, info agenda, peserta, notulen, tindak lanjut, tanda tangan. Variabel: $agenda --}}
@use('App\Support\Format')
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Notulen {{ $agenda->judul }}</title>
    {{-- Gaya bersama PDF --}}
    @include('pdf._gaya')
</head>
<body>
    {{-- Kop surat --}}
    @include('pdf._kop')

    {{-- Judul --}}
    <h1>NOTULEN {{ strtoupper($agenda->jenis) }}</h1>
    {{-- Judul agenda --}}
    <div class="subjudul">{{ $agenda->judul }}</div>

    {{-- Info agenda --}}
    <table class="data">
        {{-- Hari, tanggal --}}
        <tr><td class="label">Hari, tanggal</td><td>{{ $agenda->tanggal->translatedFormat('l, j F Y') }}</td></tr>
        {{-- Jam --}}
        <tr><td class="label">Jam</td><td>{{ $agenda->jam_pendek }} WIB</td></tr>
        {{-- Tempat --}}
        <tr><td class="label">Tempat</td><td>{{ $agenda->tempat }}</td></tr>
        {{-- Status --}}
        <tr><td class="label">Status</td><td>{{ $agenda->label_status }}</td></tr>
    </table>

    {{-- Peserta --}}
    <h2>Peserta ({{ $agenda->peserta->where('hadir', true)->count() }} dari {{ $agenda->peserta->count() }} hadir)</h2>
    <table class="data">
        {{-- Judul kolom --}}
        <tr><th style="width: 6%;">No</th><th>Nama</th><th>Jabatan</th><th style="width: 18%;">Kehadiran</th></tr>
        {{-- Satu baris per peserta --}}
        @forelse ($agenda->peserta as $i => $p)
            <tr><td>{{ $i + 1 }}</td><td>{{ $p->nama }}</td><td>{{ $p->jabatan ?: '—' }}</td><td>{{ $p->hadir ? 'Hadir' : 'Tidak hadir' }}</td></tr>
        @empty
            <tr><td colspan="4">Belum ada peserta.</td></tr>
        @endforelse
    </table>

    {{-- Isi notulen (baris baru dipertahankan) --}}
    <h2>Hasil rapat</h2>
    <div style="border: 1px solid #D5DDE2; padding: 8px 10px; min-height: 80px;">{!! nl2br(e($agenda->notulen ?: 'Notulen belum diisi.')) !!}</div>

    {{-- Tindak lanjut --}}
    <h2>Tindak lanjut</h2>
    <table class="data">
        {{-- Judul kolom --}}
        <tr><th style="width: 6%;">No</th><th>Uraian</th><th style="width: 20%;">PIC</th><th style="width: 16%;">Tenggat</th><th style="width: 12%;">Status</th></tr>
        {{-- Satu baris per tindak lanjut --}}
        @forelse ($agenda->tindakLanjut as $i => $tl)
            <tr><td>{{ $i + 1 }}</td><td>{{ $tl->uraian }}</td><td>{{ $tl->pic?->nama ?? '—' }}</td><td>{{ Format::tanggal($tl->tenggat) }}</td><td>{{ ucfirst($tl->status) }}</td></tr>
        @empty
            <tr><td colspan="5">Tidak ada tindak lanjut.</td></tr>
        @endforelse
    </table>

    {{-- Tanda tangan notulis dan pimpinan rapat --}}
    <table class="ttd" style="margin-top: 26px;">
        <tr><td style="width: 50%;">Notulis,</td><td style="width: 50%;">Pimpinan rapat,</td></tr>
        {{-- Ruang tanda tangan --}}
        <tr><td class="ruang"></td><td class="ruang"></td></tr>
        {{-- Nama diisi tangan --}}
        <tr><td><strong>(.................................)</strong></td><td><strong>(.................................)</strong></td></tr>
    </table>
</body>
</html>
