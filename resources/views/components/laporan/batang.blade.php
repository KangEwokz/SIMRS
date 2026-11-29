{{--
    Daftar batang horizontal (gaya mockup Laporan): nama | batang | jumlah.
    Panjang batang relatif terhadap nilai terbesar. Variabel: $data = koleksi {nama, jumlah}
--}}
@props(['data'])

@php
    // Nilai terbesar sebagai patokan 100% (minimal 1 supaya tidak dibagi nol)
    $maks = max(1, (int) $data->max('jumlah'));
@endphp

{{-- Ulangi setiap baris; kalau kosong tampil pesan --}}
@forelse ($data as $baris)
    {{-- Satu baris: 3 kolom (nama, batang, angka) --}}
    <div class="grid grid-cols-[minmax(0,150px)_minmax(0,1fr)_36px] items-center gap-3 py-1.5 text-[13px]">
        {{-- Nama (dipotong kalau terlalu panjang) --}}
        <span class="truncate" title="{{ $baris->nama }}">{{ $baris->nama }}</span>
        {{-- Batang 3D: rel abu cekung (rel-3d) dengan isi tosca seperti tabung (isi-3d), lihat app.css --}}
        <div class="rel-3d h-3.5 rounded bg-garis-tipis"><div class="isi-3d h-full rounded bg-aksen" style="width: {{ round($baris->jumlah / $maks * 100) }}%"></div></div>
        {{-- Angka --}}
        <span class="text-right font-semibold tabular-nums">{{ $baris->jumlah }}</span>
    </div>
@empty
    {{-- Tidak ada data --}}
    <p class="text-sm text-teks-sekunder">Tidak ada data.</p>
@endforelse
