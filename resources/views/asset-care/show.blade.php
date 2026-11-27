{{-- Halaman detail asset care: data, foto sebelum/sesudah, aset di titik, persetujuan --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Perawatan {{ $care->titikLokasi->kode }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › Asset Care › {{ Format::tanggal($care->tanggal) }}</x-slot>
    {{-- Aksi --}}
    <x-slot name="aksi">
        {{-- Ubah --}}
        @akses('asset_care', 'ubah')
            <x-secondary-button :href="route('asset-care.edit', $care)">Ubah</x-secondary-button>
        @endakses
        {{-- Hapus: grup dengan izin hapus asset care --}}
        @akses('asset_care', 'hapus')
            <form method="POST" action="{{ route('asset-care.destroy', $care) }}" onsubmit="return confirm('Hapus data perawatan ini?')">
                {{-- Token keamanan --}}
                @csrf
                {{-- Method DELETE --}}
                @method('DELETE')
                {{-- Tombol merah --}}
                <x-danger-button>Hapus</x-danger-button>
            </form>
        @endakses
    </x-slot>

    {{-- Dua kolom: isi (kiri), persetujuan (kanan) --}}
    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="flex flex-col gap-6 lg:col-span-2">
            {{-- Kartu data perawatan --}}
            <x-kartu class="sm:p-6">
                {{-- Titik + badge periode --}}
                <div class="flex items-start justify-between gap-3">
                    {{-- Titik dan unit --}}
                    <div>
                        {{-- Nama titik --}}
                        <h2 class="text-lg font-bold">{{ $care->titikLokasi->kode }} · {{ $care->titikLokasi->nama_lokasi }}</h2>
                        {{-- Unit --}}
                        <p class="mt-0.5 text-sm text-teks-sekunder">{{ $care->titikLokasi->unit->nama }}</p>
                    </div>
                    {{-- Periode --}}
                    <x-badge :warna="$care->periode === 'mingguan' ? 'aksen' : 'dikerjakan'">{{ $care->label_periode }}</x-badge>
                </div>
                {{-- Keterangan data --}}
                <dl class="mt-6 grid gap-x-4 gap-y-3.5 text-sm sm:grid-cols-3">
                    {{-- Tanggal --}}
                    <div><dt class="text-xs text-teks-sekunder">Tanggal</dt><dd class="mt-0.5 font-semibold">{{ Format::tanggal($care->tanggal) }}</dd></div>
                    {{-- Petugas --}}
                    <div><dt class="text-xs text-teks-sekunder">Petugas</dt><dd class="mt-0.5 font-semibold">{{ $care->petugas->nama }}</dd></div>
                    {{-- PIC unit --}}
                    <div><dt class="text-xs text-teks-sekunder">PIC unit</dt><dd class="mt-0.5 font-semibold">{{ $care->pic_unit ?: '—' }}</dd></div>
                </dl>
                {{-- Keterangan --}}
                <p class="mt-5 text-sm text-teks-menu">{{ $care->keterangan ?: 'Tanpa keterangan.' }}</p>

                {{-- Foto sebelum dan sesudah berdampingan --}}
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    {{-- Ulangi dua foto --}}
                    @foreach (['Sebelum' => $care->url_sebelum, 'Sesudah' => $care->url_sesudah] as $label => $url)
                        <figure>
                            {{-- Judul foto --}}
                            <figcaption class="mb-1.5 text-xs font-semibold text-teks-sekunder">{{ $label }}</figcaption>
                            {{-- Foto atau kotak kosong --}}
                            @if ($url)
                                <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="Foto {{ strtolower($label) }}" class="aspect-[4/3] w-full rounded-[10px] border border-garis object-cover"></a>
                            @else
                                <div class="flex aspect-[4/3] items-center justify-center rounded-[10px] border border-dashed border-[#B9C6CD] bg-[#F9FBFB] text-[13px] text-teks-sekunder">Tidak ada foto</div>
                            @endif
                        </figure>
                    @endforeach
                </div>
            </x-kartu>

            {{-- Aset di titik ini --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Aset di titik ini</h2>
                {{-- Daftar aset --}}
                @forelse ($care->titikLokasi->assets as $a)
                    <div class="mt-3 flex items-center justify-between gap-3 border-t border-garis-tipis pt-3 text-sm">
                        {{-- Kode + jenis --}}
                        <a href="{{ route('asset.show', $a) }}" class="font-semibold text-aksen hover:underline">{{ $a->kode_asset }} · {{ $a->jenis }} {{ $a->merk }}</a>
                        {{-- Status --}}
                        <x-badge :warna="$a->status->warna()">{{ $a->status->label() }}</x-badge>
                    </div>
                @empty
                    {{-- Tidak ada aset --}}
                    <p class="mt-2 text-sm text-teks-sekunder">Belum ada aset di titik ini.</p>
                @endforelse
            </x-kartu>
        </div>

        {{-- Kolom kanan: persetujuan unit --}}
        @include('partials.persetujuan', ['model' => $care, 'jenis' => 'asset_care'])
    </div>
</x-app-layout>
