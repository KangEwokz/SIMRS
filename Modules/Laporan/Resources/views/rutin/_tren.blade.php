{{-- Tabel tren kepatuhan per minggu / bulan (dipakai kalau rentang > 31 hari, langkah 10.11). Variabel: $tren dari LaporanRutin::tren() --}}
<x-tabel>
    {{-- Judul kolom --}}
    <x-slot name="kepala">
        {{-- Kelompok --}}
        <th>Periode</th>
        {{-- Persen --}}
        <th class="w-1/3">Kepatuhan</th>
        {{-- Item --}}
        <th class="text-right">Item</th>
        {{-- Lengkap --}}
        <th class="text-right">Lengkap</th>
        {{-- Sebagian --}}
        <th class="text-right">Sebagian</th>
        {{-- Terlewat --}}
        <th class="text-right">Terlewat</th>
    </x-slot>
    {{-- Satu baris per kelompok --}}
    @foreach ($tren as $k)
        <tr>
            {{-- Nama kelompok --}}
            <td class="whitespace-nowrap">{{ $k['nama'] }}</td>
            {{-- Batang persen (kosong = belum ada jadwal yang lewat) --}}
            <td>
                @if ($k['persen'] === null)
                    <span class="text-xs text-teks-sekunder">belum waktunya</span>
                @else
                    <div class="flex items-center gap-2"><div class="h-2 flex-1 rounded-full bg-latar-tab"><div class="h-2 rounded-full {{ $k['persen'] >= 90 ? 'bg-selesai' : ($k['persen'] >= 60 ? 'bg-antri' : 'bg-rusak') }}" style="width: {{ $k['persen'] }}%"></div></div><span class="w-10 text-right text-sm tabular-nums">{{ $k['persen'] }}%</span></div>
                @endif
            </td>
            {{-- Item tercentang / seharusnya --}}
            <td class="text-right tabular-nums">{{ $k['itemSelesai'] }}/{{ $k['itemSeharusnya'] }}</td>
            {{-- Lengkap --}}
            <td class="text-right tabular-nums">{{ $k['lengkap'] }}</td>
            {{-- Sebagian --}}
            <td class="text-right tabular-nums">{{ $k['sebagian'] }}</td>
            {{-- Terlewat (merah kalau ada) --}}
            <td class="text-right tabular-nums {{ $k['terlewat'] ? 'font-semibold text-rusak' : '' }}">{{ $k['terlewat'] }}</td>
        </tr>
    @endforeach
</x-tabel>
