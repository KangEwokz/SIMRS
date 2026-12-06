{{--
    Halaman Laporan Rekap IT (langkah 10.13): rekap + grafik semua modul untuk rentang tanggal bebas, tanpa detail.
    Setiap bagian punya tautan "Lihat detail" ke laporan modul dengan rentang yang sama.
    Variabel: $laporan (LaporanRekapIt), $bagian (array bagian seragam, lihat LaporanRekapIt)
--}}
@use('Modules\Laporan\Services\LaporanRekapIt')
@php
    // Nama periode pembanding, mis. "November 2026"
    $namaSebelumnya = $laporan->namaSebelumnya();
@endphp
<x-app-layout>
    {{-- Judul: "Laporan Rekap IT November 2026" --}}
    <x-slot name="judul">Laporan Rekap IT {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Rekap IT</x-slot>
    {{-- Aksi: rentang + Excel + PPT + Print out + PDF --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_rekap_it', 'route' => 'laporan.rekap-it', 'printOut' => true, 'ppt' => true])
    </x-slot>

    {{-- Isi halaman disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Keterangan --}}
        <p class="text-[13px] text-teks-sekunder">Ringkasan semua modul untuk {{ $laporan->namaPeriode() }}. Angka sama dengan laporan modulnya; klik "Lihat detail" untuk riwayat lengkap. Pembanding = periode sebelumnya dengan panjang sama ({{ $namaSebelumnya }}).</p>

        {{-- Ringkasan pembanding: satu kotak per bagian yang punya angka utama --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($bagian as $b)
                @continue(! $b['utama'])
                @php $banding = LaporanRekapIt::pembanding($b['utama']); @endphp
                {{-- Kotak: klik = loncat ke bagian --}}
                <a href="#{{ $b['kunci'] }}" class="rounded-xl border border-garis bg-white p-4 transition hover:border-aksen">
                    {{-- Nama bagian --}}
                    <p class="text-xs font-semibold uppercase tracking-wide text-teks-sekunder">{{ $b['judul'] }}</p>
                    {{-- Label + angka --}}
                    <p class="mt-1 text-[13px] text-teks-sekunder">{{ $b['utama']['label'] }}</p>
                    {{-- Angka --}}
                    <p class="text-2xl font-bold tabular-nums">{{ number_format($b['utama']['nilai'], 0, ',', '.') }}{{ $b['utama']['satuan'] }}</p>
                    {{-- Perubahan: hijau = membaik, merah = memburuk --}}
                    <p class="text-xs {{ $banding['baik'] === true ? 'text-selesai' : ($banding['baik'] === false ? 'text-rusak' : 'text-teks-sekunder') }}">{{ $banding['teks'] }} <span class="text-teks-sekunder">dari {{ $namaSebelumnya }} ({{ $b['utama']['sebelumnya'] === null ? '–' : number_format($b['utama']['sebelumnya'], 0, ',', '.').$b['utama']['satuan'] }})</span></p>
                </a>
            @endforeach
        </section>

        {{-- Satu kartu per bagian --}}
        @foreach ($bagian as $b)
            @include('laporan::rekap-it._bagian', ['b' => $b])
        @endforeach
    </div>
</x-app-layout>
