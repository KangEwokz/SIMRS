{{--
    Grafik + tabel satu bagian / kelompok Rekap IT untuk PDF & Print out.
    Variabel: $daftarGrafik (grafik tambahan), $daftarTabel (tabel ringkas), $n (format angka dari dokumen.blade)
--}}
@use('Modules\Laporan\Services\LaporanRekapIt')
{{-- Grafik tambahan: kategori (batang mendatar) atau tren (batang tegak) --}}
@foreach ($daftarGrafik as $g)
    @if ($g['arah'] === 'mendatar' || (count(LaporanRekapIt::seri($g)) > 1 && ! $g['merah']))
        {{-- Mis. tiket per unit / performa MikroTik; tren banyak deret (CPU & RAM, order per profil) digambar mendatar berkelompok --}}
        @include('laporan::pdf._kategori', ['g' => $g])
    @else
        {{-- Mis. kasus penyalahgunaan per hari --}}
        @include('laporan::pdf._tren', ['tren' => $g['baris'], 'nilai' => 'nilai', 'judul' => $g['judul'], 'berisiko' => $g['merah'] ? 'nilai2' : null])
    @endif
@endforeach

{{-- Tabel ringkas --}}
@foreach ($daftarTabel as $t)
    {{-- Judul tabel --}}
    <h2 style="font-size: 9pt; color: #16222B;">{{ $t['judul'] }}</h2>
    <table class="data rapat">
        {{-- Judul kolom --}}
        <tr>@foreach ($t['kolom'] as $i => $k)<th class="{{ LaporanRekapIt::angkaKanan($t['baris'][0][$i] ?? null) ? 'kanan' : '' }}">{{ $k }}</th>@endforeach</tr>
        {{-- Baris --}}
        @foreach ($t['baris'] as $baris)
            <tr>@foreach ($baris as $sel)<td class="{{ LaporanRekapIt::angkaKanan($sel) ? 'kanan' : '' }}">{{ $n($sel) }}</td>@endforeach</tr>
        @endforeach
    </table>
@endforeach
