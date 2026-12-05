{{--
    Grafik batang mendatar untuk PDF / Print out Rekap IT (grafik kategori, mis. tiket per unit), digambar dengan tabel
    karena dompdf tidak menjalankan JavaScript. Variabel: $g (judul, baris[nama, nilai]) dari LaporanRekapIt::grafikKategori()
--}}
@php
    // Nilai terbesar (patokan panjang batang, minimal 1)
    $maksKategori = max(1, collect($g['baris'])->max('nilai'));
@endphp
{{-- Judul grafik --}}
<h2 style="font-size: 9pt; color: #16222B;">{{ $g['judul'] }}</h2>
{{-- Tanpa data: keterangan saja --}}
@if ($g['baris'] === [])
    <p class="kecil">{{ $g['kosong'] ?? 'Tidak ada data' }}</p>
@endif
<table style="margin-bottom: 6px;">
    @foreach ($g['baris'] as $k)
        <tr>
            {{-- Nama kategori di kiri (rata kanan, dekat batang) --}}
            <td style="width: 30%; padding: 1px 6px 1px 0; text-align: right; font-size: 7.5pt; color: #3D4C56;">{{ $k['nama'] }}</td>
            {{-- Batang tosca sepanjang proporsional (maks 85% lebar kolom) + angka di kanannya --}}
            <td style="padding: 1px 0;">
                <table style="width: 100%;">
                    <tr>
                        {{-- Batang (lebar minimal 1% supaya nilai kecil tetap terlihat) --}}
                        <td style="width: {{ max(1, round($k['nilai'] / $maksKategori * 85, 1)) }}%; height: 9px; background: #0F6E66;"></td>
                        {{-- Angka --}}
                        <td style="padding-left: 4px; font-size: 7.5pt; color: #3D4C56;">{{ number_format($k['nilai'], 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    @endforeach
</table>
