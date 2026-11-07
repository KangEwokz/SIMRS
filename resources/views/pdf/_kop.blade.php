{{-- Kop surat bersama untuk dokumen PDF. Isi diambil dari config/worklog.php bagian 'rs' --}}
@php
    // Identitas rumah sakit
    $rs = config('worklog.rs');
@endphp
<table class="kop">
    <tr>
        {{-- Kolom logo --}}
        <td style="width: 44px; vertical-align: middle;"><div class="logo">+</div></td>
        {{-- Kolom identitas --}}
        <td style="vertical-align: middle;">
            {{-- Nama rumah sakit --}}
            <div class="kop-nama">{{ $rs['nama'] }}</div>
            {{-- Unit IT --}}
            <div class="kop-kecil">{{ $rs['unit'] }}</div>
            {{-- Alamat dan telepon (kalau diisi di .env) --}}
            @if ($rs['alamat'] || $rs['telepon'])
                <div class="kop-kecil">{{ $rs['alamat'] }}{{ $rs['alamat'] && $rs['telepon'] ? ' · ' : '' }}{{ $rs['telepon'] ? 'Telp. '.$rs['telepon'] : '' }}</div>
            @endif
        </td>
    </tr>
</table>
