{{-- Master Formulir (langkah 13.11): formulir KOSONG milik IT untuk diunduh saat user membutuhkan.
     Variabel: $daftar (dengan arsip_count & spo_count) dari MasterFormulirController::index --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Formulir</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Master Formulir</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tambah formulir kosong --}}
        @akses('master_formulir', 'tambah')
            <x-primary-button :href="route('master-formulir.create')">+ Tambah formulir</x-primary-button>
        @endakses
    </x-slot>

    {{-- Penjelasan alur singkat --}}
    <p class="mb-4 text-sm text-teks-sekunder">Formulir kosong milik IT. User butuh formulir → <strong>Unduh</strong> di sini → user mengisi &amp; tanda tangan → scan, lalu simpan di menu <strong>Formulir</strong> (arsip) dengan nomor otomatis, mis. <span class="font-mono">001/FORM-1/…</span>.</p>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Filter (form GET supaya bisa di-bookmark) --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Kotak cari --}}
            <div class="min-w-[220px] flex-1">
                {{-- Label untuk pembaca layar --}}
                <label for="cari" class="sr-only">Cari</label>
                {{-- Input cari --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari kode, nama, atau keterangan…" class="w-full" />
            </div>
            {{-- Filter status --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="status" class="sr-only">Status</label>
                {{-- Dropdown status --}}
                <x-select id="status" name="status">
                    {{-- Semua --}}
                    <option value="">Semua status</option>
                    {{-- Aktif --}}
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    {{-- Nonaktif --}}
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </x-select>
            </div>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
            {{-- Reset, hanya kalau ada filter --}}
            @if (request()->hasAny(['cari', 'status']))
                <a href="{{ url()->current() }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel master formulir --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Kode --}}
                <th>Kode</th>
                {{-- Nama --}}
                <th>Nama formulir</th>
                {{-- Jumlah arsip --}}
                <th class="text-right">Arsip</th>
                {{-- Dipakai SPO --}}
                <th class="text-right">Di SPO</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per formulir; kalau kosong tampil pesan --}}
            @forelse ($daftar as $m)
                <tr>
                    {{-- Kode + identitas --}}
                    <td class="whitespace-nowrap">
                        {{-- Kode --}}
                        <div class="font-semibold">{{ $m->kode }}</div>
                        {{-- Identitas nomor --}}
                        <div class="font-mono text-[11px] text-teks-sekunder">{{ $m->identitas() }}</div>
                    </td>
                    {{-- Nama + keterangan --}}
                    <td class="min-w-[220px] max-w-md">
                        {{-- Nama --}}
                        <div class="font-semibold">{{ $m->nama }}</div>
                        {{-- Keterangan --}}
                        @if ($m->keterangan)
                            <div class="text-xs text-teks-sekunder">{{ $m->keterangan }}</div>
                        @endif
                    </td>
                    {{-- Jumlah arsip (tautan ke daftar arsip jenis ini) --}}
                    <td class="text-right tabular-nums">
                        @if ($m->arsip_count && auth()->user()->boleh('formulir', 'lihat'))
                            {{-- Tautan --}}
                            <a href="{{ route('formulir.index', ['master' => $m->id]) }}" class="font-semibold text-aksen hover:underline">{{ $m->arsip_count }}</a>
                        @else
                            {{-- Angka / strip --}}
                            {{ $m->arsip_count ?: '—' }}
                        @endif
                    </td>
                    {{-- Jumlah SPO --}}
                    <td class="text-right tabular-nums">{{ $m->spo_count ?: '—' }}</td>
                    {{-- Status --}}
                    <td><x-badge-status :aktif="$m->is_active" /></td>
                    {{-- Aksi --}}
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-3">
                            {{-- Unduh formulir kosong --}}
                            @if ($m->file)
                                <a href="{{ route('master-formulir.unduh', $m) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-aksen hover:underline"><x-ikon nama="panah-bawah" class="size-4" /> Unduh</a>
                            @endif
                            {{-- Arsipkan formulir yang sudah diisi (jenis terpilih) --}}
                            @if ($m->is_active)
                                @akses('formulir', 'tambah')
                                    <a href="{{ route('formulir.create', ['master' => $m->id]) }}" class="text-sm font-semibold text-aksen hover:underline">+ Arsipkan</a>
                                @endakses
                            @endif
                            {{-- Ubah --}}
                            @akses('master_formulir', 'ubah')
                                <a href="{{ route('master-formulir.edit', $m) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                            @endakses
                            {{-- Aktifkan / nonaktifkan --}}
                            @akses('master_formulir', 'hapus')
                                <form method="POST" action="{{ route('master-formulir.status', $m) }}" onsubmit="return confirm(@js(($m->is_active ? 'Nonaktifkan ' : 'Aktifkan ').$m->kode.'?'))">
                                    {{-- Token keamanan --}}
                                    @csrf
                                    {{-- Method PATCH --}}
                                    @method('PATCH')
                                    {{-- Tombol --}}
                                    <button type="submit" class="text-sm font-semibold {{ $m->is_active ? 'text-rusak' : 'text-aksen' }} hover:underline">{{ $m->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            @endakses
                        </div>
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="6" class="py-10 text-center text-teks-sekunder">Belum ada formulir kosong.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
