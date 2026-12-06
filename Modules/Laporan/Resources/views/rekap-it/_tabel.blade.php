{{--
    Satu tabel ringkas Rekap IT di halaman. Variabel: $t (judul, kolom, baris, aksi opsional). Kolom angka (dilihat dari baris pertama) rata kanan.
    $tampilAksi (opsional, dari halaman laporan modul) = kolom "Aksi" berisi tautan per baris ($t['aksi'][i] = label, url, modul akses)
--}}
@use('Modules\Laporan\Services\LaporanRekapIt')
@php
    // Kolom aksi hanya di halaman yang memintanya (mis. Laporan Surat Keluar), tidak di Rekap IT / PDF / Excel
    $adaAksi = ! empty($tampilAksi) && ! empty($t['aksi']);
@endphp
<div class="min-w-0">
    {{-- Judul tabel --}}
    <h3 class="mb-2 text-sm font-semibold">{{ $t['judul'] }}</h3>
    {{-- Tabel (tinggi dibatasi, bisa digulir) --}}
    <div class="max-h-72 overflow-auto rounded-lg border border-garis">
        <table class="w-full text-sm">
            {{-- Judul kolom --}}
            <thead class="sticky top-0 bg-latar-tab text-left text-xs text-teks-sekunder">
                <tr>
                    @foreach ($t['kolom'] as $i => $k)
                        {{-- Kolom angka rata kanan --}}
                        <th class="px-3 py-2 font-semibold {{ LaporanRekapIt::angkaKanan($t['baris'][0][$i] ?? null) ? 'text-right' : '' }}">{{ $k }}</th>
                    @endforeach
                    {{-- Kolom aksi --}}
                    @if ($adaAksi)
                        <th class="px-3 py-2 font-semibold">Aksi</th>
                    @endif
                </tr>
            </thead>
            {{-- Baris --}}
            <tbody>
                @foreach ($t['baris'] as $i => $baris)
                    <tr class="border-t border-garis">
                        @foreach ($baris as $sel)
                            {{-- Angka rata kanan --}}
                            <td class="px-3 py-1.5 {{ LaporanRekapIt::angkaKanan($sel) ? 'text-right tabular-nums' : '' }}">{{ $sel }}</td>
                        @endforeach
                        {{-- Tautan aksi baris (sesuai hak akses modul tujuan) --}}
                        @if ($adaAksi)
                            <td class="whitespace-nowrap px-3 py-1.5">
                                @if (($a = $t['aksi'][$i] ?? null) && auth()->user()->boleh($a['modul'], 'lihat'))
                                    <a href="{{ $a['url'] }}" class="font-semibold text-aksen hover:underline">{{ $a['label'] }}</a>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
