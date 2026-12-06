{{--
    Grafik batang mendatar untuk PDF / Print out Rekap IT (grafik kategori, mis. tiket per unit; atau banyak deret,
    mis. performa MikroTik), digambar dengan tabel karena dompdf tidak menjalankan JavaScript.
    Variabel: $g (judul, baris[nama, nilai, nilai2, ...], seri opsional, akhiran opsional) dari LaporanRekapIt
--}}
@use('Modules\Laporan\Services\LaporanRekapIt')
@php
    // Deret (warna + kunci nilai)
    $seriKategori = LaporanRekapIt::seri($g);
    // Akhiran angka, mis. "%"
    $akhiranKategori = $g['akhiran'] ?? '';
    // Patokan panjang batang: 100 untuk persen, selain itu nilai terbesar semua deret (minimal 1)
    $maksKategori = $akhiranKategori === '%' ? 100 : max(1, ...array_map(fn ($d) => collect($g['baris'])->max($d['kunci']) ?? 0, $seriKategori));
    // Format angka: ribuan "." dan desimal ","
    $angkaKategori = fn ($x) => str_replace(',0', '', number_format((float) $x, 1, ',', '.')).$akhiranKategori;
@endphp
{{-- Judul grafik --}}
<h2 style="font-size: 9pt; color: #16222B;">{{ $g['judul'] }}</h2>
{{-- Tanpa data: keterangan saja --}}
@if ($g['baris'] === [])
    <p class="kecil">{{ $g['kosong'] ?? 'Tidak ada data' }}</p>
@endif
{{-- Keterangan warna kalau banyak deret --}}
@if (count($seriKategori) > 1 && $g['baris'] !== [])
    <p class="kecil">
        @foreach ($seriKategori as $d)
            {{-- Kotak warna + nama deret --}}
            <span style="display: inline-block; width: 8px; height: 8px; background: {{ $d['warna'] }};"></span> {{ $d['nama'] }}&nbsp;&nbsp;
        @endforeach
    </p>
@endif
<table style="margin-bottom: 6px;">
    @foreach ($g['baris'] as $k)
        <tr>
            {{-- Nama kategori di kiri (rata kanan, dekat batang) --}}
            <td style="width: 30%; padding: 1px 6px 1px 0; text-align: right; font-size: 7.5pt; color: #3D4C56; {{ count($seriKategori) > 1 ? 'border-bottom: 1px solid #EEF2F4;' : '' }}">{{ $k['nama'] }}</td>
            {{-- Satu batang per deret, panjang proporsional (maks 85% lebar kolom) + angka di kanannya --}}
            <td style="padding: 1px 0; {{ count($seriKategori) > 1 ? 'border-bottom: 1px solid #EEF2F4;' : '' }}">
                {{-- Satu tabel per deret: kolom tabel berbagi lebar antar-baris, jadi batang beberapa deret dalam satu tabel akan sama panjang --}}
                @foreach ($seriKategori as $d)
                    @php
                        // Lebar batang (minimal 1% supaya nilai kecil tetap terlihat, maks. 85%)
                        $lebarBatang = max(1, round(($k[$d['kunci']] ?? 0) / $maksKategori * 85, 1));
                    @endphp
                    <table style="width: 100%;">
                        <tr>
                            {{-- Batang --}}
                            <td style="width: {{ $lebarBatang }}%; height: {{ count($seriKategori) > 1 ? 6 : 9 }}px; background: {{ $d['warna'] }};"></td>
                            {{-- Angka --}}
                            <td style="width: {{ 100 - $lebarBatang }}%; padding-left: 4px; font-size: {{ count($seriKategori) > 1 ? '6.5pt' : '7.5pt' }}; color: #3D4C56;">{{ $angkaKategori($k[$d['kunci']] ?? 0) }}</td>
                        </tr>
                    </table>
                @endforeach
            </td>
        </tr>
    @endforeach
</table>
