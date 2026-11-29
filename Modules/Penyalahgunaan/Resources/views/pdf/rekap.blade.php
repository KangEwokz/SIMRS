{{-- PDF rekap Penyalahgunaan Internet (A4 mendatar) dengan kop RS dan kolom tanda tangan. Dibuat dompdf --}}
@use('App\Support\Format')
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Rekap Penyalahgunaan Internet</title>
    {{-- Gaya bersama PDF (kop, tabel, tanda tangan) --}}
    @include('pdf._gaya')
    {{-- Gaya khusus rekap: tabel kasus huruf kecil supaya 11 kolom muat di A4 mendatar --}}
    <style>
        /* Sel tabel kasus */
        .lampiran td, .lampiran th { font-size: 7.5pt; padding: 3px 4px; }
    </style>
</head>
<body>
    {{-- Kop surat RS --}}
    @include('pdf._kop')

    {{-- Judul --}}
    <h1>REKAP PENYALAHGUNAAN INTERNET</h1>
    {{-- Filter + waktu cetak --}}
    <div class="subjudul">{{ $keteranganFilter }} · dicetak {{ Format::tanggal(now()) }} {{ now()->format('H.i') }}</div>

    {{-- Ringkasan per status --}}
    <table class="data" style="width: 60%; margin-bottom: 12px;">
        {{-- Judul kolom --}}
        <tr><th>Total kasus</th><th>Masih terkunci</th><th>Siap dibuka</th><th>Sudah dibuka</th></tr>
        {{-- Angka --}}
        <tr><td class="kanan">{{ $daftar->count() }}</td><td class="kanan">{{ $perStatus['aktif'] ?? 0 }}</td><td class="kanan">{{ $perStatus['terverifikasi'] ?? 0 }}</td><td class="kanan">{{ $perStatus['dibuka'] ?? 0 }}</td></tr>
    </table>

    {{-- Daftar kasus --}}
    <table class="data lampiran">
        {{-- Judul kolom --}}
        <tr><th>No</th><th>Ditindak</th><th>IP / MAC</th><th>Temuan</th><th>Tindakan</th><th>NIK / NIP</th><th>Nama</th><th>Unit</th><th>Keterangan</th><th>Status</th><th>Dibuka</th></tr>
        {{-- Satu baris per kasus --}}
        @forelse ($daftar as $i => $k)
            <tr>
                {{-- No --}}
                <td class="kanan">{{ $i + 1 }}</td>
                {{-- Waktu + petugas --}}
                <td>{{ Format::tanggal($k->ditindak_at) }} {{ $k->ditindak_at->format('H.i') }}<br><span class="kecil">{{ $k->penindak?->name }}</span></td>
                {{-- IP + MAC --}}
                <td>{{ $k->alamat_ip }}<br><span class="kecil">{{ $k->mac }}</span></td>
                {{-- Temuan --}}
                <td>{{ $k->temuan ?: '-' }}</td>
                {{-- Tindakan --}}
                <td>{{ $k->label_tindakan }}</td>
                {{-- NIK --}}
                <td>{{ $k->nik ?: '-' }}</td>
                {{-- Nama --}}
                <td>{{ $k->nama ?: '-' }}</td>
                {{-- Unit --}}
                <td>{{ $k->unit?->nama ?? '-' }}</td>
                {{-- Keterangan --}}
                <td>{{ $k->keterangan ?: '-' }}</td>
                {{-- Status --}}
                <td>{{ $k->label_status }}</td>
                {{-- Dibuka --}}
                <td>{{ $k->dibuka_at ? Format::tanggal($k->dibuka_at).' '.$k->dibuka_at->format('H.i') : '-' }}<br><span class="kecil">{{ $k->pembuka?->name }}</span></td>
            </tr>
        @empty
            {{-- Kosong --}}
            <tr><td colspan="11" style="text-align: center;">Tidak ada kasus.</td></tr>
        @endforelse
    </table>

    {{-- Kolom tanda tangan --}}
    <table class="ttd" style="margin-top: 22px;">
        <tr>
            {{-- Dibuat oleh --}}
            <td style="width: 50%;">Dibuat oleh,</td>
            {{-- Diketahui oleh --}}
            <td style="width: 50%;">Diketahui oleh,<br>{{ config('worklog.rs.jabatan_mengetahui') }}</td>
        </tr>
        {{-- Ruang tanda tangan --}}
        <tr><td class="ruang"></td><td class="ruang"></td></tr>
        <tr>
            {{-- Nama pembuat (akun yang mencetak) --}}
            <td><strong>{{ $pembuat->name }}</strong><br><span class="kecil">{{ $pembuat->nama_grup }}</span></td>
            {{-- Nama yang mengetahui (diisi tangan) --}}
            <td><strong>(.................................)</strong></td>
        </tr>
    </table>
</body>
</html>
