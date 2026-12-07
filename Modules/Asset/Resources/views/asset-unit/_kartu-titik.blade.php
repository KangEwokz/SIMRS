{{--
    Kartu satu titik lokasi berisi tabel aset kondisi baik (sesuai mockup Asset per Unit).
    Variabel: $kode (kode titik), $nama (nama titik), $keterangan (teks kanan atas), $aset (koleksi Asset aktif)
    Peran otomatis (RekapAset::peran): CPU = Main Unit, Monitor/Keyboard/Mouse = Komponen (menjorok di bawah CPU), lainnya = jenisnya.
--}}
@use('Modules\Asset\Services\RekapAset')
@php
    // Urutan: CPU, komponen, lalu barang berdiri sendiri
    $aset = RekapAset::urutkanTitik($aset);
    // Ringkasan perangkat titik ini, mis. "Komputer 1 · Printer 1"
    $perangkatTitik = RekapAset::teksPerangkat(RekapAset::hitungPerangkat($aset));
@endphp
<section class="rounded-xl border border-garis bg-white">
    {{-- Kepala kartu: kode + nama titik, keterangan perawatan --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis px-5 py-4">
        {{-- Kode dan nama --}}
        <div class="flex items-center gap-3">
            {{-- Kode titik dalam kotak abu --}}
            <span class="rounded-md bg-latar-tab px-2.5 py-1 text-xs font-bold tracking-[0.02em] tabular-nums">{{ $kode }}</span>
            {{-- Nama titik --}}
            <h2 class="text-base font-bold">{{ $nama }}</h2>
        </div>
        {{-- Perangkat titik ini + keterangan (asset care terakhir) --}}
        <span class="text-[13px] text-teks-sekunder"><span class="font-semibold text-teks">{{ $perangkatTitik }}</span> · {{ $keterangan }}</span>
    </div>

    {{-- Tabel aset di titik ini --}}
    <x-tabel class="min-w-[620px]">
        {{-- Judul kolom --}}
        <x-slot name="kepala">
            {{-- Kode aset --}}
            <th>Kode aset</th>
            {{-- Jenis + merk --}}
            <th>Jenis &amp; merk</th>
            {{-- Peran otomatis --}}
            <th>Peran</th>
            {{-- Aksi (judul tersembunyi) --}}
            <th><span class="sr-only">Aksi</span></th>
        </x-slot>
        {{-- Satu baris per aset --}}
        @forelse ($aset as $a)
            <tr>
                {{-- Kode aset --}}
                <td class="text-[13px] tabular-nums text-teks-menu">{{ $a->kode_asset }}</td>
                {{-- Jenis + merk (komponen menjorok di bawah CPU) --}}
                <td class="{{ RekapAset::komponen($a) ? 'pl-9' : '' }}">
                    {{-- Jenis --}}
                    <p class="font-semibold">@if (RekapAset::komponen($a))<span class="mr-1 text-teks-sekunder">↳</span>@endif{{ $a->jenis }}</p>
                    {{-- Merk --}}
                    <p class="mt-0.5 text-xs text-teks-sekunder">{{ $a->merk }}</p>
                </td>
                {{-- Peran otomatis: Main Unit / Komponen / jenis --}}
                @php
                    // Peran
                    $peran = RekapAset::peran($a);
                @endphp
                <td><x-badge :warna="$peran === 'Main Unit' ? 'aksen' : ($peran === 'Komponen' ? 'netral' : 'dikerjakan')">{{ $peran }}</x-badge></td>
                {{-- Tombol Riwayat dan Pindahkan --}}
                <td class="whitespace-nowrap text-right">
                    {{-- Ke detail aset (riwayat tiket + mutasi) --}}
                    <a href="{{ route('asset.show', $a) }}" class="inline-flex h-9 items-center rounded-lg border border-garis-input bg-white px-3 text-[13px] font-semibold hover:bg-latar">Riwayat</a>
                    {{-- Ke form pindahkan aset (langkah 4.3) --}}
                    @akses('asset', 'ubah')
                        <a href="{{ route('asset.mutasi.create', $a) }}" class="ml-1.5 inline-flex h-9 items-center rounded-lg border border-garis-input bg-white px-3 text-[13px] font-semibold hover:bg-latar">Pindahkan</a>
                    @endakses
                </td>
            </tr>
        @empty
            {{-- Titik tanpa aset --}}
            <tr><td colspan="4" class="py-6 text-center text-sm text-teks-sekunder">Belum ada aset kondisi baik di titik ini.</td></tr>
        @endforelse
    </x-tabel>
</section>
