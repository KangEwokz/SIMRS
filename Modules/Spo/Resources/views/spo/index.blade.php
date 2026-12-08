{{-- Register SPO (langkah 12.1). Variabel: $daftar (urut kelompok), $daftarTahun, $daftarKelompok (SpoController::index).
     Baris dikelompokkan per Kelompok SPO seperti register Excel SPO Unit SIMRS. --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">SPO</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › SPO</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Excel register sesuai filter --}}
        @akses('spo', 'ekspor')
            <x-secondary-button :href="route('spo.excel', request()->query())">Excel</x-secondary-button>
        @endakses
        {{-- Tambah SPO --}}
        @akses('spo', 'tambah')
            <x-primary-button :href="route('spo.create')">+ Tambah SPO</x-primary-button>
        @endakses
    </x-slot>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Filter (form GET supaya bisa di-bookmark) --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Kotak cari --}}
            <div class="min-w-[220px] flex-1">
                {{-- Label untuk pembaca layar --}}
                <label for="cari" class="sr-only">Cari</label>
                {{-- Input cari --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari nama SPO atau nomor dokumen…" class="w-full" />
            </div>
            {{-- Filter kelompok --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="kelompok" class="sr-only">Kelompok</label>
                {{-- Dropdown kelompok --}}
                <x-select id="kelompok" name="kelompok">
                    {{-- Tanpa saringan --}}
                    <option value="">Semua kelompok</option>
                    {{-- Satu pilihan per kelompok --}}
                    @foreach ($daftarKelompok as $k)
                        <option value="{{ $k->id }}" @selected(request('kelompok') == $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Filter tahun nomor --}}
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
            @if (request()->hasAny(['cari', 'kelompok', 'tahun']))
                <a href="{{ url()->current() }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel register --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nomor baris --}}
                <th class="w-12">No.</th>
                {{-- Nama SPO --}}
                <th>Nama SPO</th>
                {{-- Nomor dokumen --}}
                <th>No. Dokumen</th>
                {{-- Tanggal terbit --}}
                <th>Tanggal terbit</th>
                {{-- No. Revisi --}}
                <th class="text-center">Revisi</th>
                {{-- Form terkait --}}
                <th>Form terkait</th>
                {{-- Halaman --}}
                <th class="text-right">Hal.</th>
                {{-- Scan TTD --}}
                <th>Scan TTD</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Kelompok sebelumnya (untuk baris judul kelompok) --}}
            @php($kelompokLalu = null)
            {{-- Satu baris per SPO; kalau kosong tampil pesan --}}
            @forelse ($daftar as $s)
                {{-- Baris judul kelompok setiap kali kelompok berganti --}}
                @if ($s->kelompok_spo_id !== $kelompokLalu)
                    <tr class="bg-aksen-tint">
                        <td colspan="9" class="py-2 text-sm font-bold text-aksen">{{ $s->kelompok?->nama ?? '-' }}</td>
                    </tr>
                    @php($kelompokLalu = $s->kelompok_spo_id)
                @endif
                <tr>
                    {{-- Nomor baris lintas halaman --}}
                    <td class="tabular-nums text-teks-sekunder">{{ $daftar->firstItem() + $loop->index }}</td>
                    {{-- Nama SPO (tautan ke detail) + sumber --}}
                    <td class="max-w-md">
                        <a href="{{ route('spo.show', $s) }}" class="font-semibold text-aksen hover:underline">{{ $s->judul }}</a>
                        <div class="text-xs text-teks-sekunder">{{ $s->labelSumber() }}</div>
                    </td>
                    {{-- Nomor dokumen --}}
                    <td class="whitespace-nowrap tabular-nums">{{ $s->nomor }}</td>
                    {{-- Tanggal terbit (kosong = konsep) --}}
                    <td class="whitespace-nowrap tabular-nums">
                        @if ($s->tanggal_terbit)
                            {{ Format::tanggal($s->tanggal_terbit) }}
                        @else
                            <x-badge warna="antri">Konsep</x-badge>
                        @endif
                    </td>
                    {{-- No. Revisi 2 digit --}}
                    <td class="text-center tabular-nums">{{ $s->labelRevisi() }}</td>
                    {{-- Form terkait: nama + nomor --}}
                    <td class="max-w-xs text-xs">
                        @forelse ($s->formulir as $f)
                            <div>{{ $f->nama }} <span class="text-teks-sekunder">({{ $f->nomor }})</span></div>
                        @empty
                            <span class="text-teks-sekunder">—</span>
                        @endforelse
                    </td>
                    {{-- Jumlah halaman --}}
                    <td class="text-right tabular-nums">{{ $s->jumlah_halaman ?? '—' }}</td>
                    {{-- Status scan bertanda tangan --}}
                    <td>
                        @if ($s->file_scan)
                            <x-badge warna="selesai">Sudah</x-badge>
                        @else
                            <x-badge warna="rusak">Belum</x-badge>
                        @endif
                    </td>
                    {{-- Aksi --}}
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-3">
                            {{-- View: scan TTD / PDF / berkas SPO lama di tab baru --}}
                            <a href="{{ route('spo.lihat', $s) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-aksen hover:underline">View</a>
                            {{-- Ubah --}}
                            @akses('spo', 'ubah')
                                <a href="{{ route('spo.edit', $s) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                            @endakses
                        </div>
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="9" class="py-10 text-center text-teks-sekunder">Belum ada SPO.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
