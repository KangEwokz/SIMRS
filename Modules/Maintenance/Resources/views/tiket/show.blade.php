{{-- Halaman detail tiket maintenance (sesuai panel detail di mockup) --}}
@use('App\Support\Format')
@php
    // Status tiket dalam bentuk teks, untuk pengecekan tombol
    $status = $tiket->status->value;
    // Daftar keterangan tiket: [label, isi]
    $info = [
        ['Unit', $tiket->unit->nama],
        ['Pemanggil', $tiket->nama_pemanggil],
        ['Perangkat', $tiket->perangkat->nama],
        ['Kategori', $tiket->kategoriPerbaikan->nama],
        ['Petugas', $tiket->petugas->nama],
        ['Proses', $tiket->jenis_proses->label()],
        ['Dampak layanan', $tiket->dampak_layanan->label()],
        ['Aset', $tiket->asset ? $tiket->asset->label.($tiket->asset->titikLokasi ? ' — '.$tiket->asset->titikLokasi->kode : '') : '—'],
        ['Dicatat oleh', $tiket->pembuat->name.' · '.Format::tanggalJam($tiket->created_at)],
    ];
    // Langkah timeline: [judul, waktu, sudah terjadi?]
    $timeline = [
        ['Dipanggil', $tiket->panggil_at, true],
        ['Mulai dikerjakan', $tiket->mulai_at, (bool) $tiket->mulai_at],
        ['Selesai', $tiket->selesai_at, (bool) $tiket->selesai_at],
    ];
@endphp
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Detail tiket</x-slot>
    {{-- Breadcrumb dengan no. reg --}}
    <x-slot name="breadcrumb">Pekerjaan › Maintenance › {{ $tiket->no_reg }}</x-slot>
    {{-- Tombol aksi di header --}}
    <x-slot name="aksi">
        {{-- Kembali ke daftar --}}
        <x-secondary-button :href="route('tiket.index')">Kembali</x-secondary-button>
    </x-slot>

    {{-- Dua kolom di layar lebar: isi tiket (kiri) dan aksi + persetujuan (kanan) --}}
    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri: isi tiket --}}
        <x-kartu class="lg:col-span-2 sm:p-6">
            {{-- No. reg, masalah, dan badge status --}}
            <div class="flex items-start justify-between gap-3">
                {{-- No. reg dan masalah --}}
                <div>
                    {{-- No. reg --}}
                    <p class="text-[13px] text-teks-sekunder">{{ $tiket->no_reg }}</p>
                    {{-- Masalah sebagai judul --}}
                    <h2 class="mt-1 text-lg font-bold">{{ $tiket->problem }}</h2>
                </div>
                {{-- Badge status (+ badge Downtime kalau layanan berhenti) --}}
                <div class="flex shrink-0 flex-wrap justify-end gap-1.5">
                    {{-- Badge downtime merah --}}
                    @if ($tiket->dampak_layanan === \App\Enums\DampakLayanan::Downtime)
                        <x-badge :warna="$tiket->dampak_layanan->warna()">{{ $tiket->dampak_layanan->label() }}</x-badge>
                    @endif
                    {{-- Badge status --}}
                    <x-badge :warna="$tiket->status->warna()">{{ $tiket->status->label() }}</x-badge>
                </div>
            </div>

            {{-- Daftar keterangan dua kolom --}}
            <dl class="my-6 grid gap-x-4 gap-y-3.5 text-sm sm:grid-cols-2">
                {{-- Ulangi setiap keterangan --}}
                @foreach ($info as [$label, $isi])
                    <div>
                        {{-- Label kecil --}}
                        <dt class="text-xs text-teks-sekunder">{{ $label }}</dt>
                        {{-- Isi tebal --}}
                        <dd class="mt-0.5 font-semibold">{{ $isi }}</dd>
                    </div>
                @endforeach
            </dl>

            {{-- Timeline waktu pengerjaan --}}
            <h3 class="mb-2.5 text-sm font-bold">Waktu pengerjaan</h3>
            <ol class="mb-6">
                {{-- Ulangi setiap langkah --}}
                @foreach ($timeline as $i => [$judul, $waktu, $terjadi])
                    {{-- Satu langkah: garis kiri (kecuali langkah terakhir) dan titik bulat --}}
                    <li class="relative ml-[7px] pl-4 {{ $loop->last ? '' : 'border-l-2 border-[#C9DCD9] pb-3.5' }}">
                        {{-- Titik: tosca kalau sudah terjadi, abu kalau belum --}}
                        <span class="absolute top-0.5 size-3 rounded-full {{ $loop->last ? '-left-[5px]' : '-left-[7px]' }} {{ $terjadi ? 'bg-aksen' : 'bg-garis-input' }}"></span>
                        {{-- Judul langkah --}}
                        <p class="text-[13px] font-semibold">{{ $judul }}</p>
                        {{-- Waktu langkah --}}
                        <p class="mt-0.5 text-[13px] text-teks-sekunder tabular-nums">{{ Format::tanggalJam($waktu) }}</p>
                    </li>
                @endforeach
            </ol>

            {{-- Ringkasan durasi --}}
            <div class="mb-6 grid gap-3 sm:grid-cols-2">
                {{-- Waktu respon --}}
                <div class="rounded-[10px] bg-latar px-4 py-3">
                    {{-- Label --}}
                    <p class="text-xs text-teks-sekunder">Waktu respon (panggil → mulai)</p>
                    {{-- Nilai --}}
                    <p class="mt-1 font-bold tabular-nums">{{ Format::durasi($tiket->menit_respon) }}</p>
                </div>
                {{-- Waktu penyelesaian --}}
                <div class="rounded-[10px] bg-latar px-4 py-3">
                    {{-- Label --}}
                    <p class="text-xs text-teks-sekunder">Waktu penyelesaian (mulai → selesai)</p>
                    {{-- Nilai --}}
                    <p class="mt-1 font-bold tabular-nums">{{ Format::durasi($tiket->menit_selesai) }}</p>
                </div>
            </div>

            {{-- Detail perbaikan --}}
            <h3 class="mb-1.5 text-sm font-bold">Detail perbaikan</h3>
            <p class="mb-6 text-sm text-teks-menu">{{ $tiket->detail_perbaikan ?: 'Belum diisi.' }}</p>

            {{-- Foto progres --}}
            <h3 class="mb-2 text-sm font-bold">Foto progres</h3>
            {{-- Grid foto yang sudah diunggah --}}
            @if ($tiket->foto->isNotEmpty())
                <div class="mb-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    {{-- Ulangi setiap foto --}}
                    @foreach ($tiket->foto as $foto)
                        {{-- Satu foto --}}
                        <figure class="overflow-hidden rounded-[10px] border border-garis">
                            {{-- Gambar; klik untuk membuka ukuran penuh --}}
                            <a href="{{ $foto->url }}" target="_blank" rel="noopener"><img src="{{ $foto->url }}" alt="{{ $foto->keterangan ?: 'Foto progres' }}" class="aspect-[4/3] w-full object-cover" loading="lazy"></a>
                            {{-- Keterangan + tombol hapus --}}
                            <figcaption class="flex items-center justify-between gap-2 px-2.5 py-2 text-xs">
                                {{-- Keterangan --}}
                                <span class="truncate text-teks-sekunder">{{ $foto->keterangan ?: 'Tanpa keterangan' }}</span>
                                {{-- Hapus foto --}}
                                {{-- Hanya untuk grup yang punya izin ubah tiket --}}
                                @akses('tiket', 'ubah')
                                <form method="POST" action="{{ route('tiket.foto.destroy', [$tiket, $foto]) }}" onsubmit="return confirm('Hapus foto ini?')">
                                    {{-- Token keamanan --}}
                                    @csrf
                                    {{-- Method DELETE --}}
                                    @method('DELETE')
                                    {{-- Tombol --}}
                                    <button type="submit" class="font-semibold text-rusak hover:underline">Hapus</button>
                                </form>
                                @endakses
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif
            {{-- Form unggah foto (bisa langsung dari kamera HP) --}}
            {{-- Hanya untuk grup yang punya izin ubah tiket --}}
            @akses('tiket', 'ubah')
            <form method="POST" action="{{ route('tiket.foto.store', $tiket) }}" enctype="multipart/form-data" class="rounded-[10px] border border-dashed border-[#B9C6CD] bg-[#F9FBFB] p-4">
                {{-- Token keamanan --}}
                @csrf
                {{-- Pilih file: beberapa sekaligus, gambar saja --}}
                <label for="foto" class="block text-[13px] text-teks-sekunder">Unggah foto (maks. 6 sekaligus, otomatis dikecilkan ke lebar 1280 px)</label>
                {{-- Input file --}}
                <input id="foto" name="foto[]" type="file" accept="image/*" multiple required class="mt-2 block w-full text-sm file:mr-3 file:h-9 file:rounded-lg file:border-0 file:bg-aksen-tint file:px-3 file:font-semibold file:text-aksen">
                {{-- Keterangan + tombol unggah --}}
                <div class="mt-3 flex flex-wrap gap-2">
                    {{-- Keterangan foto --}}
                    <x-text-input name="keterangan" placeholder="Keterangan (opsional)" maxlength="255" class="h-10! flex-1 min-w-[180px]" />
                    {{-- Tombol unggah --}}
                    <x-secondary-button type="submit" class="h-10!">Unggah</x-secondary-button>
                </div>
                {{-- Pesan error unggah --}}
                <x-input-error :messages="array_merge($errors->get('foto'), $errors->get('foto.*'))" class="mt-2" />
            </form>
            @endakses
        </x-kartu>

        {{-- Kolom kanan: aksi dan persetujuan --}}
        <div class="flex flex-col gap-6">
            {{-- Kartu aksi --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Aksi</h2>

                {{-- Tiket antri: tombol mulai kerjakan --}}
                @if ($status === 'antri' && auth()->user()->boleh('tiket', 'ubah'))
                    <form method="POST" action="{{ route('tiket.mulai', $tiket) }}" class="mt-4">
                        {{-- Token keamanan --}}
                        @csrf
                        {{-- Method PATCH --}}
                        @method('PATCH')
                        {{-- Tombol utama selebar kartu --}}
                        <x-primary-button class="w-full">Mulai kerjakan</x-primary-button>
                    </form>
                @endif

                {{-- Tiket belum selesai: form tandai selesai dengan detail perbaikan --}}
                @if ($status !== 'selesai' && auth()->user()->boleh('tiket', 'ubah'))
                    <form method="POST" action="{{ route('tiket.selesai', $tiket) }}" class="mt-4 space-y-3">
                        {{-- Token keamanan --}}
                        @csrf
                        {{-- Method PATCH --}}
                        @method('PATCH')
                        {{-- Label --}}
                        <x-input-label for="detail_perbaikan">Detail perbaikan <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                        {{-- Kotak teks detail perbaikan --}}
                        <x-textarea id="detail_perbaikan" name="detail_perbaikan" rows="3" required maxlength="2000" placeholder="Apa yang dikerjakan?">{{ old('detail_perbaikan') }}</x-textarea>
                        {{-- Pesan error --}}
                        <x-input-error :messages="$errors->get('detail_perbaikan')" />
                        {{-- Tombol: utama kalau sedang dikerjakan, sekunder kalau masih antri --}}
                        @if ($status === 'dikerjakan')
                            {{-- Tombol utama --}}
                            <x-primary-button class="w-full">Tandai selesai</x-primary-button>
                        @else
                            {{-- Tombol sekunder (langsung selesai tanpa klik mulai) --}}
                            <x-secondary-button type="submit" class="w-full">Langsung tandai selesai</x-secondary-button>
                        @endif
                    </form>
                @endif

                {{-- Tombol ubah dan cetak bukti --}}
                <div class="mt-4 grid grid-cols-2 gap-2">
                    {{-- Ke form ubah --}}
                    @akses('tiket', 'ubah')
                        <x-secondary-button :href="route('tiket.edit', $tiket)">Ubah</x-secondary-button>
                    @endakses
                    {{-- Cetak bukti pekerjaan (PDF, langkah 2.4) --}}
                    @akses('tiket', 'cetak')
                        <x-secondary-button :href="route('tiket.cetak', $tiket)" target="_blank">Cetak bukti</x-secondary-button>
                    @endakses
                </div>

                {{-- Hapus tiket: grup dengan izin hapus tiket. Setelah dihapus kembali ke Pekerjaan › Maintenance --}}
                @akses('tiket', 'hapus')
                    <form method="POST" action="{{ route('tiket.destroy', $tiket) }}" class="mt-4 border-t border-garis-tipis pt-4" onsubmit="return confirm('Hapus tiket {{ $tiket->no_reg }}? Tiket tidak akan muncul lagi di daftar dan laporan.')">
                        {{-- Token keamanan --}}
                        @csrf
                        {{-- Method DELETE --}}
                        @method('DELETE')
                        {{-- Tombol merah selebar kartu --}}
                        <x-danger-button class="w-full">Hapus tiket</x-danger-button>
                    </form>
                @endakses
            </x-kartu>

            {{-- Kartu persetujuan unit --}}
            @include('partials.persetujuan', ['model' => $tiket, 'jenis' => 'tiket_maintenance'])
        </div>
    </div>
</x-app-layout>
