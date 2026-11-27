{{-- Halaman daftar agenda rapat / kegiatan: agenda terdekat + semua agenda --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Agenda Rapat</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Agenda Rapat</x-slot>
    {{-- Aksi --}}
    <x-slot name="aksi">
        {{-- Buat agenda --}}
        @akses('agenda', 'tambah')
            <x-primary-button :href="route('agenda.create')">+ Buat agenda</x-primary-button>
        @endakses
    </x-slot>

    {{-- Agenda terdekat (kartu bergaya mockup Dashboard) --}}
    @if ($terdekat->isNotEmpty())
        <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Satu kartu per agenda --}}
            @foreach ($terdekat as $a)
                <a href="{{ route('agenda.show', $a) }}" class="flex gap-3.5 rounded-xl border border-garis bg-white p-4 hover:border-aksen">
                    {{-- Kotak tanggal tosca --}}
                    <div class="w-12 shrink-0 rounded-lg bg-aksen-tint py-1.5 text-center text-aksen">
                        {{-- Bulan pendek kapital --}}
                        <p class="text-[11px] font-semibold uppercase">{{ $a->tanggal->translatedFormat('M') }}</p>
                        {{-- Tanggal --}}
                        <p class="text-lg font-bold">{{ $a->tanggal->format('j') }}</p>
                    </div>
                    {{-- Judul + hari, jam, tempat --}}
                    <div class="min-w-0">
                        {{-- Judul --}}
                        <p class="text-sm font-semibold">{{ $a->judul }}</p>
                        {{-- Keterangan --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $a->tanggal->translatedFormat('l') }}, {{ $a->jam_pendek }} · {{ $a->tempat }}</p>
                    </div>
                </a>
            @endforeach
        </section>
    @endif

    {{-- Kartu filter + tabel --}}
    <x-kartu :padding="false">
        {{-- Filter --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Cari --}}
            <div class="min-w-[220px] flex-1">
                {{-- Label --}}
                <label for="cari" class="sr-only">Cari agenda</label>
                {{-- Input --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari judul atau tempat…" class="w-full" />
            </div>
            {{-- Jenis --}}
            <x-select name="jenis" aria-label="Jenis">
                {{-- Semua --}}
                <option value="">Semua jenis</option>
                {{-- Rapat --}}
                <option value="rapat" @selected(request('jenis') === 'rapat')>Rapat</option>
                {{-- Kegiatan --}}
                <option value="kegiatan" @selected(request('jenis') === 'kegiatan')>Kegiatan</option>
            </x-select>
            {{-- Status --}}
            <x-select name="status" aria-label="Status">
                {{-- Semua --}}
                <option value="">Semua status</option>
                {{-- Pilihan status --}}
                @foreach (['terjadwal' => 'Terjadwal', 'selesai' => 'Selesai', 'batal' => 'Batal'] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
                @endforeach
            </x-select>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
        </form>

        {{-- Tabel agenda --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Tanggal --}}
                <th>Tanggal</th>
                {{-- Judul + tempat --}}
                <th>Agenda</th>
                {{-- Jenis --}}
                <th>Jenis</th>
                {{-- Peserta + tindak lanjut --}}
                <th>Peserta / tindak lanjut</th>
                {{-- Status --}}
                <th>Status</th>
            </x-slot>
            {{-- Satu baris per agenda --}}
            @forelse ($daftar as $a)
                <tr>
                    {{-- Tanggal + jam --}}
                    <td class="whitespace-nowrap tabular-nums">{{ Format::tanggal($a->tanggal) }}<p class="text-xs text-teks-sekunder">{{ $a->jam_pendek }}</p></td>
                    {{-- Judul (tautan) + tempat --}}
                    <td>
                        {{-- Judul --}}
                        <a href="{{ route('agenda.show', $a) }}" class="font-semibold text-aksen hover:underline">{{ $a->judul }}</a>
                        {{-- Tempat --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $a->tempat }}</p>
                    </td>
                    {{-- Jenis --}}
                    <td>{{ ucfirst($a->jenis) }}</td>
                    {{-- Jumlah peserta + tindak lanjut --}}
                    <td class="tabular-nums">{{ $a->peserta_count }} peserta · {{ $a->tindak_lanjut_count }} tindak lanjut</td>
                    {{-- Status --}}
                    <td><x-badge :warna="$a->warna_status">{{ $a->label_status }}</x-badge></td>
                </tr>
            @empty
                {{-- Belum ada agenda --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Belum ada agenda.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
