{{-- Halaman Pengaturan › Setting Parameter (R10 6 Des 2026). Variabel: $daftar, $jumlah [kelompok => n], $kelompok (terpilih / null) dari SettingParameterController::index --}}
{{-- Enum kelompok parameter (langkah 13.2) --}}
@use('App\Enums\KelompokParameter')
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
        {{-- Pilihan kelompok (langkah 13.2): Semua + kelompok yang punya parameter, lengkap dengan jumlahnya --}}
        <nav aria-label="Kelompok parameter" class="flex gap-2 overflow-x-auto border-b border-garis px-4 pt-4 pb-3">
            {{-- Gaya tombol: aktif = tosca, lainnya = garis abu --}}
            @php($gayaChip = fn (bool $aktif) => 'inline-flex h-9 shrink-0 items-center gap-1.5 rounded-full border px-3.5 text-[13px] font-semibold whitespace-nowrap '.($aktif ? 'border-aksen bg-aksen text-white' : 'border-garis bg-white text-teks hover:border-aksen hover:text-aksen'))
            {{-- Semua kelompok (pencarian kode/value tetap dibawa) --}}
            <a href="{{ request()->fullUrlWithQuery(['kelompok' => null, 'page' => null]) }}" class="{{ $gayaChip(! $kelompok) }}" @if (! $kelompok) aria-current="page" @endif>
                {{-- Teks --}}
                Semua <span class="tabular-nums opacity-75">{{ array_sum($jumlah) }}</span>
            </a>
            {{-- Satu tombol per kelompok, urut sesuai enum; kelompok kosong disembunyikan kecuali sedang dipilih --}}
            @foreach (KelompokParameter::cases() as $k)
                @if (($jumlah[$k->value] ?? 0) > 0 || $kelompok === $k)
                    {{-- Tombol kelompok --}}
                    <a href="{{ request()->fullUrlWithQuery(['kelompok' => $k->value, 'page' => null]) }}" class="{{ $gayaChip($kelompok === $k) }}" @if ($kelompok === $k) aria-current="page" @endif>
                        {{-- Nama kelompok + jumlah --}}
                        {{ $k->label() }} <span class="tabular-nums opacity-75">{{ $jumlah[$k->value] ?? 0 }}</span>
                    </a>
                @endif
            @endforeach
        </nav>

        {{-- Pencarian kode & value (form GET supaya bisa di-bookmark) --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Kelompok terpilih ikut terbawa saat mencari --}}
            @if ($kelompok)
                <input type="hidden" name="kelompok" value="{{ $kelompok->value }}">
            @endif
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
                {{-- Judul kelompok setiap kali kelompok berganti (data sudah diurutkan per kelompok di database) --}}
                @if ($loop->first || $daftar[$loop->index - 1]->kelompok !== $p->kelompok)
                    <tr class="bg-latar">
                        {{-- Satu sel selebar tabel --}}
                        <td colspan="6" class="!py-2.5">
                            {{-- Nama kelompok --}}
                            <span class="text-[13px] font-bold text-teks">{{ $p->kelompok->label() }}</span>
                            {{-- Penjelasan kelompok --}}
                            <span class="ml-2 text-xs text-teks-sekunder">{{ $p->kelompok->keterangan() }}</span>
                            {{-- Kelompok identitas: tautan ke menu Identitas Aplikasi (kalau boleh dibuka) --}}
                            @if ($p->kelompok === KelompokParameter::Identitas)
                                @akses('identitas_aplikasi', 'lihat')
                                    <a href="{{ route('identitas-aplikasi.edit') }}" class="ml-1 text-xs font-semibold text-aksen hover:underline">Buka Identitas Aplikasi ›</a>
                                @endakses
                            @endif
                        </td>
                    </tr>
                @endif
                <tr>
                    {{-- Nomor urut lintas halaman --}}
                    <td class="align-top tabular-nums text-teks-sekunder">{{ $daftar->firstItem() + $loop->index }}</td>
                    {{-- Kode + tanda sistem --}}
                    <td class="whitespace-nowrap align-top">
                        {{-- Kode (dirujuk kode program) --}}
                        <span class="font-mono text-[13px] font-semibold">{{ $p->kode }}</span>
                        {{-- Tanda parameter sistem --}}
                        @if ($p->is_sistem) <x-badge warna="aksen">Sistem</x-badge> @endif
                    </td>
                    {{-- Value; kosong ditandai --}}
                    <td class="max-w-sm align-top break-words whitespace-pre-line">{!! filled($p->value) ? e($p->value) : '<span class="text-teks-sekunder">(kosong)</span>' !!}</td>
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
                            {{-- Ubah (logo diganti lewat Identitas Aplikasi, jadi tombol Ubah-nya tidak ditampilkan) --}}
                            @akses('setting_parameter', 'ubah')
                                @if ($p->kode !== 'logo_aplikasi')
                                <a href="{{ route('setting-parameter.edit', $p) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                                @endif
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
