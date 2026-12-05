{{--
    Grafik batang tren untuk PDF (langkah 10.11), digambar dengan tabel karena dompdf tidak menjalankan JavaScript.
    Variabel: $tren (Periode::tren() + angka), $nilai (kunci angka, mis. 'jumlah'), $judul (teks judul), $berisiko (opsional: kunci angka bagian merah)
--}}
@php
    // Nilai terbesar (patokan tinggi batang, minimal 1)
    $maksTren = max(1, collect($tren)->max($nilai));
    // Banyak kolom
    $kolomTren = max(1, count($tren));
    // Huruf label makin kecil kalau kolom banyak
    $hurufTren = $kolomTren > 20 ? '5.5pt' : ($kolomTren > 12 ? '6.5pt' : '7.5pt');
@endphp
{{-- Judul --}}
<h2>{{ $judul }}</h2>
<table>
    {{-- Baris batang --}}
    <tr>
        @foreach ($tren as $k)
            {{-- Satu kolom: angka lalu batang setinggi proporsional (maks 70px) --}}
            <td style="height: 90px; vertical-align: bottom; text-align: center; width: {{ round(100 / $kolomTren, 2) }}%; padding: 0 1px;">
                {{-- Angka di atas batang --}}
                <div style="font-size: {{ $hurufTren }}; color: #5B6B76;">{{ $k[$nilai] ?: '' }}</div>
                {{-- Batang tosca (bagian berisiko merah di bawah kalau ada) --}}
                <div style="margin: 0 auto; width: 75%; height: {{ round($k[$nilai] / $maksTren * 70) }}px; background: #0F6E66;">
                    @if (! empty($berisiko) && $k[$nilai])
                        {{-- Bagian berisiko (menempel di dasar batang) --}}
                        <div style="height: {{ round($k[$nilai] / $maksTren * 70) - round($k[$berisiko] / $maksTren * 70) }}px;"></div>
                        <div style="height: {{ round($k[$berisiko] / $maksTren * 70) }}px; background: #B42318;"></div>
                    @endif
                </div>
            </td>
        @endforeach
    </tr>
    {{-- Baris label kelompok, garis atas sebagai sumbu --}}
    <tr>
        @foreach ($tren as $k)
            <td style="text-align: center; border-top: 1px solid #C9D3D9; font-size: {{ $hurufTren }}; color: #5B6B76;">{{ $k['nama'] }}</td>
        @endforeach
    </tr>
</table>
