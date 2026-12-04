{{--
    Kolom tanda tangan bersama untuk PDF laporan (langkah 10.4): "Dibuat oleh" (akun yang mencetak) dan "Diketahui oleh".
    Variabel: $pembuat (User yang mencetak)
--}}
<table class="ttd" style="margin-top: 22px;">
    <tr>
        {{-- Dibuat oleh --}}
        <td style="width: 50%;">Dibuat oleh,</td>
        {{-- Diketahui oleh + jabatan dari config --}}
        <td style="width: 50%;">Diketahui oleh,<br>{{ config('worklog.rs.jabatan_mengetahui') }}</td>
    </tr>
    {{-- Ruang tanda tangan --}}
    <tr><td class="ruang"></td><td class="ruang"></td></tr>
    <tr>
        {{-- Nama pembuat (akun yang mencetak) + grup --}}
        <td><strong>{{ $pembuat->name }}</strong><br><span class="kecil">{{ $pembuat->nama_grup }}</span></td>
        {{-- Nama yang mengetahui (diisi tangan) --}}
        <td><strong>(.................................)</strong></td>
    </tr>
</table>
