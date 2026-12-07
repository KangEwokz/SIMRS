{{--
    Halaman Laporan Aset (8 Des 2026). Isinya PERSIS bagian "Aset" di Laporan Rekap IT (partial yang sama):
    A. per item per kondisi (sumber Asset IT), B. perangkat kondisi baik per unit kerja (sumber Asset per Unit).
    Variabel: $laporan (LaporanRekapIt, periode), $b (bagian Aset dari LaporanRekapIt::aset())
--}}
<x-app-layout>
    {{-- Judul: "Laporan Aset Desember 2026" --}}
    <x-slot name="judul">Laporan Aset {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb: kembali ke halaman induk Laporan --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Aset</x-slot>
    {{-- Aksi: periode + Excel + PDF --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_aset', 'route' => 'laporan.aset'])
    </x-slot>

    {{-- Isi halaman --}}
    <div class="flex flex-col gap-6">
        {{-- Keterangan --}}
        <p class="text-[13px] text-teks-sekunder">Jumlah aset = keadaan saat laporan dibuka; periode hanya dipakai untuk "item rusak baru". Isi laporan ini sama persis dengan bagian Aset di Laporan Rekap IT.</p>
        {{-- Bagian yang sama dengan Rekap IT (tanpa tautan "Lihat detail" ke halaman ini sendiri) --}}
        @include('laporan::rekap-it._bagian', ['b' => $b, 'tanpaDetail' => true])
    </div>
</x-app-layout>
