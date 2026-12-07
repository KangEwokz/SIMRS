{{-- Surat Keluar (A4 tegak), format surat resmi RSBH II Purwakarta (R10 6 Des 2026).
     Variabel: $surat (relasi jenis & ttd sudah di-load). Kop dari Setting Parameter (kop_*), isi = HTML editor yang sudah disaring.
     Berita Acara (11.2): judul tengah (BERITA ACARA / judul / nomor), isi dengan kalimat hari-tanggal-tempat, TTD daftar penanda tangan
     2 kolom per baris (yang ganjil terakhir di tengah). --}}
@use('App\Support\Parameter')
@php
    // Logo RSBH disisipkan base64 supaya dompdf tidak perlu membaca file saat render
    $logo = base64_encode(file_get_contents(public_path('Theme/assets/img/rsbh_logo.png')));
    // Kota + tanggal surat, mis. "Purwakarta, 6 Desember 2026"
    $tempatTanggal = trim(Parameter::ambil('kop_kota').', '.$surat->tanggal->locale('id')->translatedFormat('j F Y'), ', ');
    // Berita Acara?
    $ba = $surat->beritaAcara();
    // Penanda tangan BA dikelompokkan 2 per baris
    $barisTtd = $ba ? $surat->ttd->chunk(2) : collect();
    // Penanda tangan: [judul, jabatan, nama] kiri (Mengetahui) lalu kanan (Dibuat oleh)
    $penandaTangan = [
        // Kiri: pejabat dari Setting Parameter
        ['Mengetahui,', $surat->mengetahui_jabatan, (string) $surat->mengetahui_nama],
        // Kanan: Kepala Unit IT
        ['Dibuat oleh,', $surat->pembuat_jabatan ?: 'Kepala Unit IT', (string) $surat->pembuat_nama],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Surat {{ $surat->nomor }}</title>
    <style>
        /* Kertas A4, margin surat resmi */
        @page { margin: 14mm 20mm 16mm; }
        /* Font serif 11 pt seperti surat resmi */
        body { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 11pt; color: #000; line-height: 1.45; }
        /* Tabel kop: logo + identitas RS */
        .kop { width: 100%; border-collapse: collapse; }
        /* Logo kiri */
        .kop .logo { width: 90px; vertical-align: middle; text-align: center; }
        .kop .logo img { width: 78px; }
        /* Identitas RS rata tengah */
        .kop .id { text-align: center; vertical-align: middle; }
        /* Nama RS besar hijau */
        .rs-nama { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 20pt; font-weight: bold; color: #2e8b57; letter-spacing: 0.5px; }
        /* Kota */
        .rs-kota { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 13pt; font-weight: bold; color: #2e8b57; margin-top: -2px; }
        /* Alamat kecil */
        .rs-alamat { font-size: 9pt; color: #2e8b57; margin-top: 3px; }
        /* Garis ganda pemisah kop */
        .garis { border-top: 2px solid #2e8b57; border-bottom: 1px solid #2e8b57; height: 3px; margin: 4px 0 14px; }
        /* Tabel Nomor / Sifat / Perihal / Lamp */
        .rincian { border-collapse: collapse; }
        .rincian td { vertical-align: top; padding: 0; }
        .rincian .label { width: 70px; }
        .rincian .pisah { width: 14px; }
        /* Blok tujuan */
        .tujuan { margin-top: 16px; }
        /* Isi surat dari editor */
        .isi { margin-top: 10px; }
        .isi p { margin: 0 0 8px; }
        .isi table { border-collapse: collapse; margin: 2px 0 8px; }
        .isi td, .isi th { padding: 3px 5px; vertical-align: top; }
        .isi ul, .isi ol { margin: 0 0 8px; padding-left: 26px; }
        .isi img { max-width: 100%; }
        /* Blok tanda tangan */
        .ttd { width: 100%; border-collapse: collapse; margin-top: 22px; page-break-inside: avoid; }
        .ttd td { vertical-align: top; width: 50%; text-align: center; }
        /* Ruang tanda tangan basah */
        .ruang { height: 70px; }
        /* Judul Berita Acara: 3 baris tebal di tengah */
        .judul-ba { text-align: center; font-weight: bold; margin: 6px 0 0; }
        /* TTD Berita Acara: satu tabel per baris (2 kolom, atau 1 di tengah) */
        .ttd-ba { width: 100%; border-collapse: collapse; margin-top: 18px; page-break-inside: avoid; }
        .ttd-ba td { vertical-align: top; text-align: center; }
    </style>
</head>
<body>
    {{-- ===== Kop surat ===== --}}
    <table class="kop">
        <tr>
            {{-- Logo --}}
            <td class="logo"><img src="data:image/png;base64,{{ $logo }}" alt="Logo RSBH"></td>
            {{-- Identitas RS --}}
            <td class="id">
                {{-- Nama rumah sakit --}}
                <div class="rs-nama">{{ mb_strtoupper(Parameter::ambil('kop_nama_rs')) }}</div>
                {{-- Kota --}}
                <div class="rs-kota">{{ mb_strtoupper(Parameter::ambil('kop_kota')) }}</div>
                {{-- Alamat + telepon & fax --}}
                <div class="rs-alamat">{{ Parameter::ambil('kop_alamat') }} {{ str_replace(' · ', ' ', Parameter::kontak()) }}</div>
            </td>
        </tr>
    </table>
    {{-- Garis pemisah --}}
    <div class="garis"></div>

    @if ($ba)
    {{-- ===== Judul Berita Acara: BERITA ACARA / judul / nomor ===== --}}
    <p class="judul-ba" style="margin-top: 14px;">{{ mb_strtoupper($surat->jenis->nama) }}</p>
    {{-- Judul BA, mis. PEMANGGILAN MABES POLRI --}}
    <p class="judul-ba">{{ mb_strtoupper($surat->perihal) }}</p>
    {{-- Nomor --}}
    <p class="judul-ba">{{ $surat->nomor }}</p>

    {{-- ===== Isi BA: penanda [HARI_TANGGAL] diganti kalimat hari-tanggal-tempat ===== --}}
    <div class="isi" style="margin-top: 16px;">{!! $surat->isiCetak() !!}</div>

    {{-- ===== Tanda tangan BA: 2 kolom per baris, ganjil terakhir di tengah ===== --}}
    @foreach ($barisTtd as $pasangan)
        <table class="ttd-ba">
            <tr>
                {{-- Baris berisi 1 penanda tangan: kolom kosong 25% kiri & kanan supaya di tengah --}}
                @if ($pasangan->count() === 1)<td style="width: 25%;"></td>@endif
                @foreach ($pasangan as $t)
                    <td style="width: 50%;">
                        {{-- Peran + jabatan --}}
                        {{ $t->peran }},<br>{{ $t->jabatan }}
                        {{-- Ruang tanda tangan basah --}}
                        <div class="ruang"></div>
                        {{-- Nama bergaris bawah, atau garis titik-titik --}}
                        <strong>{!! trim((string) $t->nama) !== '' ? '<u>'.e($t->nama).'</u>' : '(.................................)' !!}</strong>
                    </td>
                @endforeach
                @if ($pasangan->count() === 1)<td style="width: 25%;"></td>@endif
            </tr>
        </table>
    @endforeach
    @else
    {{-- ===== Nomor, sifat, perihal, lamp ===== --}}
    <table class="rincian">
        {{-- Nomor otomatis --}}
        <tr><td class="label">Nomor</td><td class="pisah">:</td><td>{{ $surat->nomor }}</td></tr>
        {{-- Sifat --}}
        <tr><td class="label">Sifat</td><td class="pisah">:</td><td>{{ $surat->labelSifat() }}</td></tr>
        {{-- Perihal --}}
        <tr><td class="label">Perihal</td><td class="pisah">:</td><td>{{ $surat->perihal }}</td></tr>
        {{-- Lamp --}}
        <tr><td class="label">Lamp</td><td class="pisah">:</td><td>{{ $surat->lampiran ?: '-' }}</td></tr>
    </table>

    {{-- ===== Tujuan (teks tetap + tujuan dari user) ===== --}}
    <div class="tujuan">
        {{-- Sapaan tetap --}}
        Yang terhormat.<br>
        {{-- Tujuan, baris baru dipertahankan --}}
        {!! nl2br(e($surat->tujuan)) !!}<br>
        {{-- Tetap --}}
        Di<br>
        {{-- Tetap --}}
        Tempat
    </div>

    {{-- Salam pembuka tetap --}}
    <p style="margin: 14px 0 0;">Dengan hormat,</p>

    {{-- ===== Isi surat (HTML sudah disaring saat disimpan) ===== --}}
    <div class="isi">{!! $surat->isi !!}</div>

    {{-- ===== Tanda tangan ===== --}}
    <table class="ttd">
        {{-- Tempat & tanggal di kolom kanan --}}
        <tr><td></td><td>{{ $tempatTanggal }}</td></tr>
        {{-- Judul + jabatan --}}
        <tr>
            @foreach ($penandaTangan as [$judul, $jabatan])
                {{-- Satu kolom per penanda tangan --}}
                <td>{{ $judul }}<br>{{ $jabatan }}</td>
            @endforeach
        </tr>
        {{-- Ruang tanda tangan --}}
        <tr><td class="ruang"></td><td class="ruang"></td></tr>
        {{-- Nama --}}
        <tr>
            @foreach ($penandaTangan as [, , $nama])
                {{-- Nama bergaris bawah, atau garis titik-titik kalau belum diisi --}}
                <td><strong>{!! trim($nama) !== '' ? '<u>'.e($nama).'</u>' : '(.................................)' !!}</strong></td>
            @endforeach
        </tr>
    </table>
    @endif
</body>
</html>
