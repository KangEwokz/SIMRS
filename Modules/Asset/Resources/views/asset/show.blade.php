{{-- Halaman detail aset: data, ubah status, riwayat tiket (dan mutasi, langkah 4.3) --}}
@use('App\Support\Format')
@php
    // Daftar keterangan aset: [label, isi]
    $info = [
        ['Kategori', $asset->kategori],
        ['Jenis', $asset->jenis],
        ['Merk', $asset->merk],
        ['Unit', $asset->unit->nama],
        ['Titik lokasi', $asset->titikLokasi ? $asset->titikLokasi->kode.' · '.$asset->titikLokasi->nama_lokasi : 'Belum ditempatkan'],
        // Peran otomatis (sama dengan Asset per Unit)
        ['Peran di unit', \Modules\Asset\Services\RekapAset::peran($asset)],
        ['Tanggal beli', Format::tanggal($asset->tgl_beli)],
        ['Tanggal distribusi', Format::tanggal($asset->tgl_distribusi)],
        ['Tanggal rusak', Format::tanggal($asset->tgl_rusak)],
    ];
@endphp
<x-app-layout>
    {{-- Judul: kode aset --}}
    <x-slot name="judul">{{ $asset->kode_asset }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › Asset IT</x-slot>
    {{-- Tombol aksi --}}
    <x-slot name="aksi">
        {{-- Cetak label satu aset ini --}}
        @akses('asset', 'cetak')
            <x-secondary-button :href="route('asset.label', ['id' => $asset->id])" target="_blank">Cetak label</x-secondary-button>
        @endakses
        {{-- Pindahkan aset --}}
        @akses('asset', 'ubah')
            <x-secondary-button :href="route('asset.mutasi.create', $asset)">Pindahkan</x-secondary-button>
        @endakses
        {{-- Ubah --}}
        @akses('asset', 'ubah')
            <x-primary-button :href="route('asset.edit', $asset)">Ubah</x-primary-button>
        @endakses
    </x-slot>

    {{-- Dua kolom: data aset (kiri), status (kanan) --}}
    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="flex flex-col gap-6 lg:col-span-2">
            {{-- Kartu data aset --}}
            <x-kartu class="sm:p-6">
                {{-- Jenis + merk dan badge status --}}
                <div class="flex items-start justify-between gap-3">
                    {{-- Judul --}}
                    <h2 class="text-lg font-bold">{{ $asset->jenis }} {{ $asset->merk }}</h2>
                    {{-- Badge status --}}
                    <x-badge :warna="$asset->status->warna()">{{ $asset->status->label() }}</x-badge>
                </div>
                {{-- Spesifikasi --}}
                <p class="mt-1 text-sm text-teks-sekunder">{{ $asset->spesifikasi ?: 'Spesifikasi belum diisi.' }}</p>
                {{-- Daftar keterangan --}}
                <dl class="mt-6 grid gap-x-4 gap-y-3.5 text-sm sm:grid-cols-3">
                    {{-- Ulangi keterangan --}}
                    @foreach ($info as [$label, $isi])
                        <div>
                            {{-- Label --}}
                            <dt class="text-xs text-teks-sekunder">{{ $label }}</dt>
                            {{-- Isi --}}
                            <dd class="mt-0.5 font-semibold">{{ $isi }}</dd>
                        </div>
                    @endforeach
                </dl>
                {{-- Keterangan --}}
                @if ($asset->keterangan)
                    <p class="mt-5 rounded-[10px] bg-latar px-4 py-3 text-sm">{{ $asset->keterangan }}</p>
                @endif
            </x-kartu>

            {{-- Riwayat perpindahan aset --}}
            @include('asset::asset._riwayat-mutasi')

            {{-- Riwayat tiket perbaikan --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <div class="border-b border-garis px-5 py-4">
                    {{-- Judul kartu --}}
                    <h2 class="text-base font-bold">Riwayat perbaikan</h2>
                    {{-- Keterangan --}}
                    <p class="mt-0.5 text-[13px] text-teks-sekunder">{{ $riwayatTiket->count() }} tiket terakhir yang terhubung ke aset ini</p>
                </div>
                {{-- Tabel tiket --}}
                <x-tabel class="min-w-[560px]">
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- No reg + waktu --}}
                        <th>No. Reg / waktu</th>
                        {{-- Masalah --}}
                        <th>Masalah</th>
                        {{-- Petugas --}}
                        <th>Petugas</th>
                        {{-- Status --}}
                        <th>Status</th>
                    </x-slot>
                    {{-- Satu baris per tiket --}}
                    @forelse ($riwayatTiket as $t)
                        <tr>
                            {{-- No reg + waktu --}}
                            <td class="whitespace-nowrap">
                                {{-- Tautan ke tiket --}}
                                <a href="{{ route('tiket.show', $t) }}" class="text-[13px] font-semibold text-aksen underline underline-offset-[3px]">{{ $t->no_reg }}</a>
                                {{-- Waktu --}}
                                <p class="mt-0.5 text-xs text-teks-sekunder">{{ Format::tanggalJam($t->panggil_at) }}</p>
                            </td>
                            {{-- Masalah + detail perbaikan --}}
                            <td>
                                {{-- Masalah --}}
                                <p>{{ $t->problem }}</p>
                                {{-- Detail perbaikan --}}
                                @if ($t->detail_perbaikan)<p class="mt-0.5 text-xs text-teks-sekunder">{{ $t->detail_perbaikan }}</p>@endif
                            </td>
                            {{-- Petugas --}}
                            <td class="whitespace-nowrap">{{ $t->petugas->nama }}</td>
                            {{-- Status --}}
                            <td><x-badge :warna="$t->status->warna()">{{ $t->status->label() }}</x-badge></td>
                        </tr>
                    @empty
                        {{-- Belum pernah diperbaiki --}}
                        <tr><td colspan="4" class="py-8 text-center text-teks-sekunder">Belum ada tiket untuk aset ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>
        </div>

        {{-- Kolom kanan: ubah status + hapus --}}
        <x-kartu>
            {{-- Judul --}}
            <h2 class="text-base font-bold">Ubah status</h2>
            {{-- Form ubah status; tanggal rusak muncul kalau memilih Rusak --}}
            {{-- Hanya untuk grup yang punya izin ubah asset --}}
            @akses('asset', 'ubah')
            <form method="POST" action="{{ route('asset.status', $asset) }}" class="mt-4 space-y-4" x-data="{ status: @js(old('status', $asset->status->value)) }">
                {{-- Token keamanan --}}
                @csrf
                {{-- Method PATCH --}}
                @method('PATCH')
                {{-- Pilihan status --}}
                <x-isian-pilihan label="Status" name="status" required x-model="status">
                    {{-- Satu pilihan per status --}}
                    @foreach ($daftarStatus as $s)
                        <option value="{{ $s->value }}">{{ $s->label() }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Tanggal rusak --}}
                <div x-show="status === 'rusak'">
                    <x-isian label="Tanggal rusak" name="tgl_rusak" type="date" :value="old('tgl_rusak', $asset->tgl_rusak?->format('Y-m-d') ?? now()->format('Y-m-d'))" />
                </div>
                {{-- Keterangan --}}
                <div>
                    {{-- Label --}}
                    <x-input-label for="keterangan" value="Keterangan" />
                    {{-- Kotak teks --}}
                    <x-textarea id="keterangan" name="keterangan" class="mt-1" rows="2" maxlength="2000">{{ old('keterangan', $asset->keterangan) }}</x-textarea>
                </div>
                {{-- Tombol simpan --}}
                <x-primary-button class="w-full">Simpan status</x-primary-button>
            </form>
            @endakses

            {{-- Hapus aset: grup dengan izin hapus aset --}}
            @akses('asset', 'hapus')
                <form method="POST" action="{{ route('asset.destroy', $asset) }}" class="mt-4 text-center" onsubmit="return confirm('Hapus aset {{ $asset->kode_asset }}?')">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Method DELETE --}}
                    @method('DELETE')
                    {{-- Tombol teks merah --}}
                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus aset</button>
                </form>
            @endakses
        </x-kartu>
    </div>
</x-app-layout>
