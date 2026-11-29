{{--
    Kartu satu titik lokasi berisi tabel aset (sesuai mockup Asset per Unit).
    Variabel: $kode (kode titik), $nama (nama titik), $keterangan (teks kanan atas), $aset (koleksi Asset)
--}}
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
        {{-- Keterangan (asset care terakhir) --}}
        <span class="text-[13px] text-teks-sekunder">{{ $keterangan }}</span>
    </div>

    {{-- Tabel aset di titik ini --}}
    <x-tabel class="min-w-[620px]">
        {{-- Judul kolom --}}
        <x-slot name="kepala">
            {{-- Kode aset --}}
            <th>Kode aset</th>
            {{-- Jenis + merk --}}
            <th>Jenis &amp; merk</th>
            {{-- Peran --}}
            <th>Peran</th>
            {{-- Status --}}
            <th>Status</th>
            {{-- Aksi (judul tersembunyi) --}}
            <th><span class="sr-only">Aksi</span></th>
        </x-slot>
        {{-- Satu baris per aset --}}
        @forelse ($aset as $a)
            <tr>
                {{-- Kode aset --}}
                <td class="text-[13px] tabular-nums text-teks-menu">{{ $a->kode_asset }}</td>
                {{-- Jenis + merk --}}
                <td>
                    {{-- Jenis --}}
                    <p class="font-semibold">{{ $a->jenis }}</p>
                    {{-- Merk --}}
                    <p class="mt-0.5 text-xs text-teks-sekunder">{{ $a->merk }}</p>
                </td>
                {{-- Peran --}}
                <td class="text-teks-menu">{{ $a->peran ?: '—' }}</td>
                {{-- Badge status --}}
                <td><x-badge :warna="$a->status->warna()">{{ $a->status->label() }}</x-badge></td>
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
            <tr><td colspan="5" class="py-6 text-center text-sm text-teks-sekunder">Belum ada aset di titik ini.</td></tr>
        @endforelse
    </x-tabel>
</section>
