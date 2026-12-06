{{-- Kop surat bersama untuk dokumen PDF. Isi diambil dari Pengaturan › Preferences (R10 / langkah 10.15) --}}
@use('App\Support\Preferensi')
@php
    // Identitas rumah sakit dari preferences
    $rs = Preferensi::kop();
    // Baris telepon + fax
    $kontak = Preferensi::kontak();
@endphp
<table class="kop">
    <tr>
        {{-- Kolom logo: gambar logo SIMRS, disisipkan sebagai base64 supaya dompdf tidak perlu membaca file/URL --}}
        <td style="width: 44px; vertical-align: middle;"><img class="logo" src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('Theme/assets/img/logosimrsaja.png'))) }}" alt="Logo"></td>
        {{-- Kolom identitas --}}
        <td style="vertical-align: middle;">
            {{-- Nama rumah sakit + kota --}}
            <div class="kop-nama">{{ Preferensi::namaRs() }}</div>
            {{-- Unit IT --}}
            <div class="kop-kecil">{{ $rs['unit'] }}</div>
            {{-- Alamat (kalau diisi) --}}
            @if ($rs['alamat'] !== '')
                <div class="kop-kecil">{{ $rs['alamat'] }}</div>
            @endif
            {{-- Telepon & fax (yang diisi saja) --}}
            @if ($kontak !== '')
                <div class="kop-kecil">{{ $kontak }}</div>
            @endif
        </td>
    </tr>
</table>
