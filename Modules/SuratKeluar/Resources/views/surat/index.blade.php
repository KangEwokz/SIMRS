{{-- Halaman daftar Surat Keluar (R10 6 Des 2026). Variabel: $daftar, $tahun, $daftarTahun, $daftarJenis (SuratKeluarController::index) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Surat Keluar</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Surat Keluar</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('surat_keluar', 'tambah')
            <x-primary-button :href="route('surat-keluar.create')">+ Buat surat</x-primary-button>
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
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari nomor, perihal, tujuan…" class="w-full" />
            </div>
            {{-- Filter jenis --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="jenis" class="sr-only">Jenis surat</label>
                {{-- Dropdown jenis --}}
                <x-select id="jenis" name="jenis">
                    {{-- Tanpa saringan --}}
                    <option value="">Semua jenis</option>
                    {{-- Satu pilihan per jenis --}}
                    @foreach ($daftarJenis as $j)
                        <option value="{{ $j->id }}" @selected(request('jenis') == $j->id)>{{ $j->nama }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Filter tahun --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="tahun" class="sr-only">Tahun</label>
                {{-- Dropdown tahun --}}
                <x-select id="tahun" name="tahun">
                    {{-- Satu pilihan per tahun --}}
                    @foreach ($daftarTahun as $t)
                        <option value="{{ $t }}" @selected(request('tahun') !== 'semua' && $tahun == $t)>{{ $t }}</option>
                    @endforeach
                    {{-- Semua tahun --}}
                    <option value="semua" @selected(request('tahun') === 'semua')>Semua tahun</option>
                </x-select>
            </div>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
            {{-- Reset, hanya kalau ada filter --}}
            @if (request()->hasAny(['cari', 'jenis', 'tahun']))
                <a href="{{ url()->current() }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel surat --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nomor surat --}}
                <th>Nomor</th>
                {{-- Tanggal --}}
                <th>Tanggal</th>
                {{-- Jenis --}}
                <th>Jenis</th>
                {{-- Perihal + tujuan --}}
                <th>Perihal</th>
                {{-- Sifat --}}
                <th>Sifat</th>
                {{-- Scan TTD --}}
                <th>Scan TTD</th>
                {{-- Posisi tindak lanjut (khusus SPA) --}}
                <th>Tindak lanjut</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per surat; kalau kosong tampil pesan --}}
            @forelse ($daftar as $s)
                <tr>
                    {{-- Nomor (tautan ke detail) --}}
                    <td class="whitespace-nowrap font-semibold tabular-nums"><a href="{{ route('surat-keluar.show', $s) }}" class="text-aksen hover:underline">{{ $s->nomor }}</a></td>
                    {{-- Tanggal surat --}}
                    <td class="whitespace-nowrap tabular-nums">{{ Format::tanggal($s->tanggal) }}</td>
                    {{-- Jenis --}}
                    <td class="whitespace-nowrap">{{ $s->jenis->nama }}</td>
                    {{-- Perihal + tujuan baris pertama --}}
                    <td class="max-w-md">
                        {{-- Perihal --}}
                        <div class="font-semibold">{{ $s->perihal }}</div>
                        {{-- Tujuan + jumlah lampiran --}}
                        <div class="text-xs text-teks-sekunder">{{ filled($s->tujuan) ? 'Kepada '.strtok($s->tujuan, "\n") : 'Berita acara' }}@if ($s->berkas_count) · {{ $s->berkas_count }} lampiran @endif</div>
                    </td>
                    {{-- Sifat: Penting oranye --}}
                    <td>
                        @if ($s->sifat === 'penting')
                            <x-badge warna="antri">Penting</x-badge>
                        @else
                            <x-badge>Biasa</x-badge>
                        @endif
                    </td>
                    {{-- Status scan --}}
                    <td>
                        @if ($s->file_scan)
                            <x-badge warna="selesai">Sudah</x-badge>
                        @else
                            <x-badge warna="rusak">Belum</x-badge>
                        @endif
                    </td>
                    {{-- Tindak lanjut SPA: posisi saat ini; jenis lain tidak dimonitor --}}
                    <td class="whitespace-nowrap">
                        @if ($s->jenis->pakai_tindak_lanjut)
                            @php
                                // Label & warna posisi
                                [$labelTl, $warnaTl] = $s->tindakLanjut?->statusLabel() ?? \Modules\SuratKeluar\Models\SuratKeluarTindakLanjut::labelKosong();
                            @endphp
                            {{-- Estimasi lewat = berkedip --}}
                            <a href="{{ route('surat-keluar.show', $s) }}#tindak-lanjut" @class(['inline-block', 'animate-kedip' => $s->tindakLanjut?->lewatEstimasi()])><x-badge :warna="$warnaTl">{{ $labelTl }}</x-badge></a>
                        @else
                            <span class="text-teks-sekunder">—</span>
                        @endif
                    </td>
                    {{-- Aksi --}}
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-3">
                            {{-- Review: PDF di tab baru --}}
                            @akses('surat_keluar', 'cetak')
                                <a href="{{ route('surat-keluar.pdf', $s) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-aksen hover:underline">Review</a>
                            @endakses
                            {{-- Word --}}
                            @akses('surat_keluar', 'ekspor')
                                <a href="{{ route('surat-keluar.word', $s) }}" class="text-sm font-semibold text-aksen hover:underline">Word</a>
                            @endakses
                            {{-- Ubah --}}
                            @akses('surat_keluar', 'ubah')
                                <a href="{{ route('surat-keluar.edit', $s) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                            @endakses
                            {{-- Hapus --}}
                            @akses('surat_keluar', 'hapus')
                                <form method="POST" action="{{ route('surat-keluar.destroy', $s) }}" onsubmit="return confirm(@js('Hapus surat '.$s->nomor.'? Nomornya tidak dipakai ulang.'))">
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
                <tr><td colspan="8" class="py-10 text-center text-teks-sekunder">Belum ada surat keluar.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
