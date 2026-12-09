{{-- Halaman Privilege (RBAC): pilih grup, lalu centang modul × fungsi. Daftar modul & fungsi dari config/akses.php --}}
@php
    // Grup sistem (Administrator): semua tercentang dan terkunci
    $sistem = (bool) $grup?->is_sistem;
    // Boleh menyimpan? Grup bukan sistem dan akun punya izin ubah grup
    $bolehSimpan = $grup && ! $sistem && auth()->user()->boleh('grup', 'ubah');
    // Peta izin grup terpilih: [modul => [fungsi => true/false]]
    $peta = $grup?->petaIzin() ?? [];
@endphp
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Privilege</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Privilege</x-slot>
    {{-- Aksi di kanan header: pilih grup --}}
    <x-slot name="aksi">
        {{-- Form GET: ganti grup langsung memuat ulang halaman --}}
        <form method="GET" action="{{ route('privilege.edit') }}" class="flex items-center gap-2">
            {{-- Label --}}
            <label for="pilih_grup" class="text-[13px] text-teks-sekunder">Grup</label>
            {{-- Dropdown grup --}}
            <x-select id="pilih_grup" name="grup" onchange="this.form.submit()">
                {{-- Satu pilihan per grup --}}
                @foreach ($daftarGrup as $g)
                    <option value="{{ $g->id }}" @selected($grup?->id === $g->id)>{{ $g->nama }}{{ $g->is_active ? '' : ' (nonaktif)' }}</option>
                @endforeach
            </x-select>
        </form>
        {{-- Ke daftar grup --}}
        <x-secondary-button :href="route('grup.index')">Kelola grup</x-secondary-button>
    </x-slot>

    @if (! $grup)
        {{-- Belum ada grup sama sekali --}}
        <x-kartu><p class="text-sm text-teks-sekunder">Belum ada grup. Buat grup dulu di menu Grup.</p></x-kartu>
    @else
        {{-- Keterangan grup terpilih --}}
        <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
            {{-- Nama grup --}}
            <span class="font-bold">{{ $grup->nama }}</span>
            {{-- Status --}}
            <x-badge-status :aktif="$grup->is_active" />
            {{-- Penjelasan grup sistem / hanya lihat --}}
            @if ($sistem)
                <span class="text-teks-sekunder">Grup sistem: selalu punya akses penuh ke semua modul dan tidak bisa diubah.</span>
            @elseif (! $bolehSimpan)
                <span class="text-teks-sekunder">Anda hanya bisa melihat privilege (tidak punya izin ubah grup).</span>
            @endif
        </div>

        {{-- Aturan login satu perangkat (9 Des 2026). Berlaku juga untuk grup Administrator supaya admin bebas memilih --}}
        @php
            // Boleh mengubah aturan login? Cukup punya izin ubah grup (grup sistem juga boleh)
            $bolehLogin = auth()->user()->boleh('grup', 'ubah');
            // Saklar utama di Setting Parameter
            $saklarAktif = strtoupper(\App\Support\Parameter::ambil('login_satu_perangkat', 'Y')) === 'Y';
        @endphp
        <x-kartu class="mb-4">
            <form method="POST" action="{{ route('privilege.login', $grup) }}" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                {{-- Token keamanan form --}}
                @csrf
                {{-- Method PUT --}}
                @method('PUT')
                {{-- Kotak centang + penjelasan --}}
                <label class="flex items-start gap-3">
                    {{-- Centang: akun grup ini hanya boleh login di satu perangkat --}}
                    <input type="checkbox" name="satu_perangkat" value="1" class="mt-0.5 size-5 rounded border-garis-input text-aksen focus:ring-aksen disabled:opacity-60"
                           @checked($grup->satu_perangkat) @disabled(! $bolehLogin)>
                    {{-- Penjelasan --}}
                    <span>
                        <span class="block font-semibold">Login satu perangkat</span>
                        <span class="block text-xs text-teks-sekunder">Dicentang: akun di grup {{ $grup->nama }} hanya boleh aktif di satu perangkat. Kalau login di perangkat lain, muncul pertanyaan dulu; jika dilanjutkan, perangkat lama otomatis keluar. Tidak dicentang: bebas login di beberapa perangkat sekaligus.</span>
                        {{-- Peringatan kalau saklar utama dimatikan --}}
                        @unless ($saklarAktif)
                            <span class="mt-1 block text-xs font-semibold text-antri">Saat ini tidak berlaku untuk grup mana pun karena parameter <code>login_satu_perangkat</code> di Setting Parameter bernilai T.</span>
                        @endunless
                    </span>
                </label>
                {{-- Tombol simpan --}}
                @if ($bolehLogin)
                    <x-secondary-button type="submit" class="shrink-0">Simpan aturan login</x-secondary-button>
                @endif
            </form>
        </x-kartu>

        {{-- Form matriks: satu centang per modul × fungsi --}}
        <form method="POST" action="{{ route('privilege.update', $grup) }}">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Method PUT --}}
            @method('PUT')

            {{-- Kartu tabel matriks --}}
            <x-kartu :padding="false">
                <x-tabel>
                    {{-- Judul kolom: modul + 6 fungsi --}}
                    <x-slot name="kepala">
                        {{-- Modul --}}
                        <th class="w-[34%]">Modul</th>
                        {{-- Satu kolom per fungsi --}}
                        @foreach ($daftarAksi as $label)
                            <th class="text-center">{{ $label }}</th>
                        @endforeach
                        {{-- Tombol centang semua per baris --}}
                        <th class="text-right"><span class="sr-only">Centang semua</span></th>
                    </x-slot>

                    {{-- Ulangi setiap kelompok modul (Utama, Pekerjaan, Aset, ...) --}}
                    @foreach ($kelompokModul as $judulKelompok => $daftarModul)
                        {{-- Baris judul kelompok --}}
                        <tr class="bg-latar">
                            <td colspan="{{ count($daftarAksi) + 2 }}" class="py-2! text-[11px] font-semibold uppercase tracking-[0.06em] text-teks-sekunder">{{ $judulKelompok }}</td>
                        </tr>
                        {{-- Satu baris per modul --}}
                        @foreach ($daftarModul as $modul => $info)
                            <tr>
                                {{-- Nama modul + catatan fungsi khusus --}}
                                <td>
                                    {{-- Nama modul --}}
                                    <p class="font-semibold">{{ $info['label'] }}</p>
                                    {{-- Catatan (mis. "Ubah: termasuk mulai/selesai") --}}
                                    @if (! empty($info['catatan']))
                                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ collect($info['catatan'])->map(fn ($teks, $aksi) => $daftarAksi[$aksi].': '.$teks)->implode(' · ') }}</p>
                                    @endif
                                </td>
                                {{-- Satu sel per fungsi --}}
                                @foreach ($daftarAksi as $aksi => $label)
                                    <td class="text-center">
                                        @if (in_array($aksi, $info['aksi'], true))
                                            {{-- Fungsi ada di modul ini: kotak centang (grup sistem selalu tercentang & terkunci) --}}
                                            <input type="checkbox" name="izin[{{ $modul }}][{{ $aksi }}]" value="1"
                                                   aria-label="{{ $info['label'] }} — {{ $label }}"
                                                   class="size-5 rounded border-garis-input text-aksen focus:ring-aksen disabled:opacity-60"
                                                   @checked($sistem || ! empty($peta[$modul][$aksi]))
                                                   @disabled(! $bolehSimpan)>
                                        @else
                                            {{-- Fungsi tidak ada di modul ini --}}
                                            <span class="text-teks-sekunder" aria-label="Tidak tersedia">–</span>
                                        @endif
                                    </td>
                                @endforeach
                                {{-- Centang / kosongkan semua fungsi di baris ini --}}
                                <td class="text-right">
                                    @if ($bolehSimpan)
                                        <button type="button" class="whitespace-nowrap text-xs font-semibold text-aksen hover:underline"
                                                x-data x-on:click="const kotak = [...$el.closest('tr').querySelectorAll('input[type=checkbox]')]; const semua = kotak.every(k => k.checked); kotak.forEach(k => k.checked = ! semua)">Semua</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </x-tabel>
            </x-kartu>

            {{-- Tombol simpan (hanya kalau boleh) --}}
            @if ($bolehSimpan)
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    {{-- Simpan --}}
                    <x-primary-button>Simpan privilege</x-primary-button>
                    {{-- Keterangan --}}
                    <p class="text-xs text-teks-sekunder">Perubahan langsung berlaku untuk {{ $grup->pengguna()->count() }} akun di grup ini pada halaman berikutnya yang mereka buka.</p>
                </div>
            @endif
        </form>
    @endif
</x-app-layout>
