{{-- Halaman detail kontrak --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul: nama kontrak --}}
    <x-slot name="judul">{{ $kontrak->nama }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › Service Agreement</x-slot>
    {{-- Aksi: ubah + hapus sesuai izin grup --}}
    @if (auth()->user()->boleh('kontrak', 'ubah') || auth()->user()->boleh('kontrak', 'hapus'))
        <x-slot name="aksi">
            {{-- Ubah --}}
            @akses('kontrak', 'ubah')
                <x-secondary-button :href="route('kontrak.edit', $kontrak)">Ubah</x-secondary-button>
            @endakses
            {{-- Hapus --}}
            {{-- Hanya untuk grup yang punya izin hapus kontrak --}}
            @akses('kontrak', 'hapus')
            <form method="POST" action="{{ route('kontrak.destroy', $kontrak) }}" onsubmit="return confirm('Hapus kontrak ini?')">
                {{-- Token keamanan --}}
                @csrf
                {{-- Method DELETE --}}
                @method('DELETE')
                {{-- Tombol merah --}}
                <x-danger-button>Hapus</x-danger-button>
            </form>
            @endakses
        </x-slot>
    @endif

    {{-- Kartu detail --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Layanan + status --}}
        <div class="flex items-start justify-between gap-3">
            {{-- Layanan --}}
            <p class="text-sm text-teks-sekunder">{{ $kontrak->layanan }}</p>
            {{-- Badge status --}}
            <x-badge :warna="$kontrak->warna_status">{{ $kontrak->label_status }}</x-badge>
        </div>

        {{-- Sisa hari besar --}}
        <p class="mt-3 text-3xl font-bold tabular-nums {{ $kontrak->status === 'aktif' ? '' : ($kontrak->status === 'berakhir' ? 'text-rusak' : 'text-antri') }}">
            {{ $kontrak->sisa_hari >= 0 ? $kontrak->sisa_hari.' hari lagi' : 'Berakhir '.abs($kontrak->sisa_hari).' hari lalu' }}
        </p>

        {{-- Daftar keterangan --}}
        <dl class="mt-6 grid gap-x-4 gap-y-3.5 text-sm sm:grid-cols-2">
            {{-- Vendor --}}
            <div><dt class="text-xs text-teks-sekunder">Vendor</dt><dd class="mt-0.5 font-semibold">{{ $kontrak->vendor ?: '—' }}</dd></div>
            {{-- Nomor --}}
            <div><dt class="text-xs text-teks-sekunder">Nomor kontrak</dt><dd class="mt-0.5 font-semibold">{{ $kontrak->no_kontrak ?: '—' }}</dd></div>
            {{-- Mulai --}}
            <div><dt class="text-xs text-teks-sekunder">Tanggal mulai</dt><dd class="mt-0.5 font-semibold">{{ Format::tanggal($kontrak->tgl_mulai) }}</dd></div>
            {{-- Berakhir --}}
            <div><dt class="text-xs text-teks-sekunder">Tanggal berakhir</dt><dd class="mt-0.5 font-semibold">{{ Format::tanggal($kontrak->tgl_berakhir) }}</dd></div>
            {{-- Nilai --}}
            <div><dt class="text-xs text-teks-sekunder">Nilai</dt><dd class="mt-0.5 font-semibold tabular-nums">{{ $kontrak->nilai !== null ? 'Rp '.number_format((float) $kontrak->nilai, 0, ',', '.') : '—' }}</dd></div>
            {{-- Pengingat --}}
            <div><dt class="text-xs text-teks-sekunder">Pengingat</dt><dd class="mt-0.5 font-semibold">H-{{ $kontrak->ingatkan_hari }} ({{ Format::tanggal($kontrak->tgl_berakhir->copy()->subDays($kontrak->ingatkan_hari)) }})</dd></div>
        </dl>

        {{-- Keterangan --}}
        @if ($kontrak->keterangan)
            <p class="mt-5 rounded-[10px] bg-latar px-4 py-3 text-sm">{{ $kontrak->keterangan }}</p>
        @endif

        {{-- Dokumen --}}
        <div class="mt-6">
            {{-- Ada dokumen: tombol buka --}}
            @if ($kontrak->url_dokumen)
                <x-secondary-button :href="$kontrak->url_dokumen" target="_blank">Buka dokumen kontrak</x-secondary-button>
            @else
                {{-- Tidak ada dokumen --}}
                <p class="text-sm text-teks-sekunder">Belum ada dokumen yang diunggah.</p>
            @endif
        </div>
    </x-kartu>
</x-app-layout>
