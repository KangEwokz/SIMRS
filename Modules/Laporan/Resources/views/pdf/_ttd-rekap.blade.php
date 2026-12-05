{{--
    Kolom tanda tangan Laporan Rekap IT (langkah 10.13): Dibuat oleh (akun yang mencetak), Diketahui oleh Kepala IT dan Direktur.
    Sementara jabatan + garis kosong; nama & jabatan dinamis lewat Preferences di langkah 10.15.
    Variabel: $pembuat (User yang mencetak)
--}}
<table class="ttd" style="margin-top: 22px; page-break-inside: avoid;">
    {{-- Baris jabatan --}}
    <tr>
        {{-- Pembuat --}}
        <td style="width: 33%;">Dibuat oleh,</td>
        {{-- Kepala IT (jabatan dari config worklog.rs.jabatan_mengetahui) --}}
        <td style="width: 34%;">Diketahui oleh,<br>{{ config('worklog.rs.jabatan_mengetahui') }}</td>
        {{-- Direktur --}}
        <td style="width: 33%;">Mengetahui,<br>Direktur</td>
    </tr>
    {{-- Ruang tanda tangan --}}
    <tr><td class="ruang"></td><td class="ruang"></td><td class="ruang"></td></tr>
    {{-- Baris nama --}}
    <tr>
        {{-- Nama akun + grup --}}
        <td><strong>{{ $pembuat->name }}</strong><br><span class="kecil">{{ $pembuat->nama_grup }}</span></td>
        {{-- Garis kosong --}}
        <td><strong>(.................................)</strong></td>
        {{-- Garis kosong --}}
        <td><strong>(.................................)</strong></td>
    </tr>
</table>
