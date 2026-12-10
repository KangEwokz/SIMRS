{{-- Arsip Formulir (langkah 12.1, jadi arsip sejak 13.11): formulir yang sudah diisi & di-TTD user (hasil scan).
     Variabel: $daftar (relasi master & unit), $daftarTahun, $daftarMaster, $daftarUnit (FormulirController::index) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Arsip Formulir</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Arsip Formulir</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ke formulir kosong (unduh) --}}
        @akses('master_formulir', 'lihat')
            <x-secondary-button :href="route('master-formulir.index')">Master Formulir</x-secondary-button>
        @endakses
        {{-- Excel arsip sesuai filter --}}
        @akses('formulir', 'ekspor')
            <x-secondary-button :href="route('formulir.excel', request()->query())">Excel</x-secondary-button>
        @endakses
        {{-- Arsipkan formulir yang sudah diisi --}}
        @akses('formulir', 'tambah')
            <x-primary-button :href="route('formulir.create', request()->only('master'))">+ Arsipkan formulir</x-primary-button>
        @endakses
    </x-slot>

    {{-- Penjelasan singkat --}}
    <p class="mb-4 text-sm text-teks-sekunder">Arsip formulir yang <strong>sudah diisi &amp; ditandatangani</strong> user (hasil scan). Formulir kosong untuk diunduh ada di <strong>Master Formulir</strong>.</p>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Filter (form GET supaya bisa di-bookmark) --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Kotak cari --}}
            <div class="min-w-[220px] flex-1">
                {{-- Label untuk pembaca layar --}}
                <label for="cari" class="sr-only">Cari</label>
                {{-- Input cari --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari nomor atau nama pemohon…" class="w-full" />
            </div>
            {{-- Filter jenis formulir --}}
            <div class="min-w-0 max-w-full">
                {{-- Label untuk pembaca layar --}}
                <label for="master" class="sr-only">Jenis formulir</label>
                {{-- Dropdown jenis --}}
                <x-select id="master" name="master" class="max-w-full sm:max-w-xs">
                    {{-- Semua jenis --}}
                    <option value="">Semua jenis</option>
                    {{-- Satu pilihan per master --}}
                    @foreach ($daftarMaster as $m)
                        <option value="{{ $m->id }}" @selected(request('master') == $m->id)>{{ $m->kode }} — {{ $m->nama }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Filter perihal --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="perihal" class="sr-only">Perihal</label>
                {{-- Dropdown perihal --}}
                <x-select id="perihal" name="perihal">
                    {{-- Semua perihal --}}
                    <option value="">Semua perihal</option>
                    {{-- Satu pilihan per perihal --}}
                    @foreach (\Modules\Spo\Enums\PerihalFormulir::cases() as $p)
                        <option value="{{ $p->value }}" @selected(request('perihal') === $p->value)>{{ $p->label() }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Filter unit --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="unit" class="sr-only">Unit</label>
                {{-- Dropdown unit --}}
                <x-select id="unit" name="unit">
                    {{-- Semua unit --}}
                    <option value="">Semua unit</option>
                    {{-- Unit yang punya arsip --}}
                    @foreach ($daftarUnit as $u)
                        <option value="{{ $u->id }}" @selected(request('unit') == $u->id)>{{ $u->nama }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Filter tahun --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="tahun" class="sr-only">Tahun</label>
                {{-- Dropdown tahun --}}
                <x-select id="tahun" name="tahun">
                    {{-- Semua tahun (bawaan) --}}
                    <option value="">Semua tahun</option>
                    {{-- Satu pilihan per tahun --}}
                    @foreach ($daftarTahun as $t)
                        <option value="{{ $t }}" @selected(request('tahun') == $t)>{{ $t }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
            {{-- Reset, hanya kalau ada filter --}}
            @if (request()->hasAny(['cari', 'tahun', 'master', 'unit']))
                <a href="{{ url()->current() }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel arsip --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nomor --}}
                <th>Nomor</th>
                {{-- Jenis formulir --}}
                <th>Jenis formulir</th>
                {{-- Tanggal pembuatan --}}
                <th>Tanggal</th>
                {{-- Pemohon + unit --}}
                <th>Pemohon</th>
                {{-- Perihal --}}
                <th>Perihal</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per arsip; kalau kosong tampil pesan --}}
            @forelse ($daftar as $f)
                <tr>
                    {{-- Nomor --}}
                    <td class="whitespace-nowrap font-mono text-[13px] font-semibold">{{ $f->nomor }}</td>
                    {{-- Jenis: kode + nama --}}
                    <td class="min-w-[180px] max-w-xs">
                        {{-- Kode --}}
                        <div class="text-xs font-semibold text-teks-sekunder">{{ $f->master?->kode }}</div>
                        {{-- Nama --}}
                        <div>{{ $f->master?->nama }}</div>
                    </td>
                    {{-- Tanggal pembuatan --}}
                    <td class="whitespace-nowrap tabular-nums">{{ Format::tanggal($f->tanggal) }}</td>
                    {{-- Pemohon + unit --}}
                    <td class="min-w-[150px]">
                        {{-- Nama pemohon --}}
                        <div class="font-semibold">{{ $f->nama_pemohon }}</div>
                        {{-- Unit --}}
                        <div class="text-xs text-teks-sekunder">{{ $f->unit?->nama }}</div>
                    </td>
                    {{-- Perihal --}}
                    <td class="min-w-[180px] max-w-sm">{{ $f->perihal?->label() }}</td>
                    {{-- Aksi --}}
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-3">
                            {{-- View scan di tab baru --}}
                            <a href="{{ route('formulir.berkas', $f) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-aksen hover:underline">View</a>
                            {{-- Ubah --}}
                            @akses('formulir', 'ubah')
                                <a href="{{ route('formulir.edit', $f) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                            @endakses
                            {{-- Hapus --}}
                            @akses('formulir', 'hapus')
                                <form method="POST" action="{{ route('formulir.destroy', $f) }}" onsubmit="return confirm(@js('Hapus arsip formulir '.$f->nomor.'?'))">
                                    {{-- Token keamanan --}}
                                    @csrf
                                    {{-- Method DELETE --}}
                                    @method('DELETE')
                                    {{-- Tombol --}}
                                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                </form>
                            @endakses
                        </div>
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="6" class="py-10 text-center text-teks-sekunder">Belum ada formulir yang diarsipkan.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
