{{-- Halaman Pengaturan › Setting Parameter (R10 6 Des 2026). Variabel: $daftar (SettingParameterController::index) --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Setting Parameter</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Setting Parameter</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('setting_parameter', 'tambah')
            <x-primary-button :href="route('setting-parameter.create')">+ Tambah parameter</x-primary-button>
        @endakses
    </x-slot>

    {{-- Penjelasan singkat --}}
    <p class="mb-4 max-w-4xl text-sm text-teks-sekunder">Parameter rujukan yang dipakai dokumen & laporan. Contoh: semua dokumen yang butuh TTD Direktur mengambil nama dari <span class="font-mono font-semibold">direktur_rsbh2pwk</span>, jadi cukup diganti di sini kalau direkturnya berganti. Parameter bertanda <strong>Sistem</strong> sudah dipakai aplikasi: value boleh diubah, kodenya terkunci dan tidak bisa dihapus. Parameter baru yang ditambahkan baru terpakai setelah dirujuk di kode dokumen.</p>

    {{-- Kartu berisi pencarian, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Pencarian kode & value (form GET supaya bisa di-bookmark) --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Cari kode --}}
            <div class="min-w-[200px] flex-1">
                {{-- Label untuk pembaca layar --}}
                <label for="kode" class="sr-only">Setting kode</label>
                {{-- Input kode --}}
                <x-text-input id="kode" name="kode" type="search" :value="request('kode')" placeholder="Setting kode" class="w-full" />
            </div>
            {{-- Cari value --}}
            <div class="min-w-[200px] flex-1">
                {{-- Label untuk pembaca layar --}}
                <label for="value" class="sr-only">Setting value</label>
                {{-- Input value --}}
                <x-text-input id="value" name="value" type="search" :value="request('value')" placeholder="Setting value" class="w-full" />
            </div>
            {{-- Tombol cari --}}
            <x-secondary-button type="submit">Cari</x-secondary-button>
            {{-- Reset, hanya kalau ada pencarian --}}
            @if (request()->hasAny(['kode', 'value']))
                {{-- Kembali tanpa pencarian --}}
                <a href="{{ url()->current() }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        {{-- Tabel parameter --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nomor urut --}}
                <th class="w-12">No.</th>
                {{-- Kode --}}
                <th>Setting kode</th>
                {{-- Value --}}
                <th>Setting value</th>
                {{-- Tipe --}}
                <th>Tipe</th>
                {{-- Keterangan --}}
                <th>Keterangan</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per parameter; kalau kosong tampil pesan --}}
            @forelse ($daftar as $p)
                <tr>
                    {{-- Nomor urut lintas halaman --}}
                    <td class="tabular-nums text-teks-sekunder">{{ $daftar->firstItem() + $loop->index }}</td>
                    {{-- Kode + tanda sistem --}}
                    <td class="whitespace-nowrap align-top">
                        {{-- Kode (dirujuk kode program) --}}
                        <span class="font-mono text-[13px] font-semibold">{{ $p->kode }}</span>
                        {{-- Tanda parameter sistem --}}
                        @if ($p->is_sistem) <x-badge warna="aksen">Sistem</x-badge> @endif
                    </td>
                    {{-- Value; kosong ditandai --}}
                    <td class="max-w-sm align-top break-words">{!! filled($p->value) ? e($p->value) : '<span class="text-teks-sekunder">(kosong)</span>' !!}</td>
                    {{-- Tipe --}}
                    <td class="whitespace-nowrap align-top text-teks-sekunder">{{ $p->tipe->label() }}</td>
                    {{-- Keterangan + pengubah terakhir --}}
                    <td class="max-w-md align-top text-sm">
                        {{-- Keterangan --}}
                        <div>{{ $p->keterangan }}</div>
                        {{-- Pengubah terakhir --}}
                        @if ($p->pengubah)
                            <div class="mt-0.5 text-xs text-teks-sekunder">Diubah {{ $p->pengubah->name }} · {{ \App\Support\Format::tanggal($p->updated_at) }}</div>
                        @endif
                    </td>
                    {{-- Tombol ubah & hapus --}}
                    <td class="whitespace-nowrap text-right align-top">
                        <div class="inline-flex items-center gap-3">
                            {{-- Ubah --}}
                            @akses('setting_parameter', 'ubah')
                                <a href="{{ route('setting-parameter.edit', $p) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                            @endakses
                            {{-- Hapus: hanya parameter tambahan (bukan sistem) --}}
                            @if (! $p->is_sistem)
                                @akses('setting_parameter', 'hapus')
                                    {{-- Form hapus dengan konfirmasi --}}
                                    <form method="POST" action="{{ route('setting-parameter.destroy', $p) }}" onsubmit="return confirm(@js('Hapus parameter '.$p->kode.'?'))">
                                        {{-- Token keamanan --}}
                                        @csrf
                                        {{-- Method DELETE --}}
                                        @method('DELETE')
                                        {{-- Tombol --}}
                                        <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                    </form>
                                @endakses
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="6" class="py-10 text-center text-teks-sekunder">Tidak ada parameter yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
