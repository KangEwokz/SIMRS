{{-- Halaman voucher hotspot: form buat voucher + daftar riwayat. Tidak menghubungi MikroTik saat dibuka (cepat) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Voucher Hotspot</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Voucher Hotspot</x-slot>
    {{-- Aksi: cek pemakaian semua voucher (SSH ke MikroTik, hanya saat diklik) --}}
    <x-slot name="aksi">
        <form method="POST" action="{{ route('voucher.cek-pemakaian') }}" x-data="{ cek: false }" @submit="cek = true">
            {{-- Token keamanan --}}
            @csrf
            {{-- Tombol --}}
            <x-secondary-button type="submit" x-bind:disabled="cek"><x-ikon nama="muat-ulang" class="size-4" /><span x-text="cek ? 'Mengecek MikroTik…' : 'Cek pemakaian'">Cek pemakaian</span></x-secondary-button>
        </form>
    </x-slot>

    {{-- Batch yang baru dibuat: siap dicetak --}}
    @if ($batchBaru->isNotEmpty())
        <div role="status" class="mb-6 rounded-xl border border-aksen/20 bg-aksen-tint px-5 py-4">
            {{-- Judul + tombol cetak --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                {{-- Judul --}}
                <p class="font-semibold text-aksen-hover">{{ $batchBaru->count() }} voucher baru · batch {{ $batchBaru->first()->kode_batch }}</p>
                {{-- Cetak --}}
                @akses('voucher', 'cetak')
                    <x-primary-button :href="route('voucher.cetak', $batchBaru->first()->kode_batch)" target="_blank"><x-ikon nama="cetak" class="size-4" /> Cetak kartu voucher</x-primary-button>
                @endakses
            </div>
            {{-- Username + password --}}
            <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($batchBaru as $v)
                    <div class="rounded-lg border border-garis bg-white px-3 py-2 font-mono text-sm"><span class="text-teks-sekunder">user</span> {{ $v->username }} · <span class="text-teks-sekunder">pass</span> {{ $v->password }}</div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Form buat + daftar berdampingan di layar lebar --}}
    <div class="grid items-start gap-6 xl:grid-cols-[380px_minmax(0,1fr)]">
        {{-- Form buat voucher (izin tambah) --}}
        @akses('voucher', 'tambah')
            <x-kartu class="kartu-3d">
                {{-- Judul --}}
                <h2 class="mb-4 text-base font-bold">Buat voucher</h2>
                {{-- Belum ada MikroTik aktif --}}
                @if ($daftarMikrotik->isEmpty())
                    <p class="text-sm text-teks-sekunder">Belum ada MikroTik aktif. Tambahkan dulu di menu Perangkat Jaringan.</p>
                @else
                    {{-- Form --}}
                    <form method="POST" action="{{ route('voucher.store') }}" class="space-y-4" x-data="{ kirim: false }" @submit="kirim = true">
                        {{-- Token keamanan --}}
                        @csrf
                        {{-- MikroTik --}}
                        <x-isian-pilihan label="MikroTik" name="perangkat_jaringan_id" required>
                            @foreach ($daftarMikrotik as $m)
                                <option value="{{ $m->id }}" @selected((int) old('perangkat_jaringan_id', request('perangkat')) === $m->id)>{{ $m->nama }} ({{ $m->alamat_ip }}){{ $m->punyaPassword() ? '' : ' — password SSH belum diisi' }}</option>
                            @endforeach
                        </x-isian-pilihan>
                        {{-- Profil --}}
                        <x-isian-pilihan label="Profil" name="profil" required>
                            {{-- Profil aktif dari Master Data › Profil voucher --}}
                            @foreach ($profil as $p)
                                <option value="{{ $p->nama }}" @selected(old('profil') === $p->nama)>{{ $p->nama }} — {{ $p->keterangan ?: 'aktif '.\App\Models\ProfilVoucher::labelBatas($p->batas_waktu) }}</option>
                            @endforeach
                        </x-isian-pilihan>
                        {{-- No. MR + jumlah --}}
                        <div class="grid grid-cols-[1fr_110px] gap-3">
                            {{-- No. MR --}}
                            <x-isian label="No. MR" name="no_mr" :value="old('no_mr')" required maxlength="50" />
                            {{-- Jumlah --}}
                            <x-isian label="Jumlah" name="jumlah" type="number" :value="old('jumlah', 1)" required min="1" max="50" />
                        </div>
                        {{-- Nama pasien --}}
                        <x-isian label="Nama pasien" name="nama_pasien" :value="old('nama_pasien')" required maxlength="120" />
                        {{-- Catatan --}}
                        <x-isian label="Catatan (dicetak di kartu)" name="catatan" :value="old('catatan')" maxlength="100" petunjuk="Boleh kosong, mis. Kamar 205" />
                        {{-- Simpan --}}
                        <x-primary-button class="w-full" x-bind:disabled="kirim"><span x-text="kirim ? 'Membuat di MikroTik…' : 'Buat voucher'">Buat voucher</span></x-primary-button>
                    </form>
                @endif
            </x-kartu>
        @endakses

        {{-- Daftar voucher --}}
        <x-kartu :padding="false" class="kartu-3d">
            {{-- Filter --}}
            <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
                {{-- Cari --}}
                <div class="min-w-[200px] flex-1">
                    {{-- Label pembaca layar --}}
                    <label for="cari" class="sr-only">Cari voucher</label>
                    {{-- Input --}}
                    <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari username, MR, nama, batch…" class="w-full" />
                </div>
                {{-- MikroTik --}}
                <x-select name="perangkat" aria-label="MikroTik">
                    <option value="">Semua MikroTik</option>
                    @foreach ($daftarMikrotik as $m)
                        <option value="{{ $m->id }}" @selected((int) request('perangkat') === $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </x-select>
                {{-- Profil --}}
                <x-select name="profil" aria-label="Profil">
                    <option value="">Semua profil</option>
                    {{-- Semua profil (termasuk nonaktif) supaya riwayat lama tetap bisa disaring --}}
                    @foreach ($semuaProfil as $p)
                        <option value="{{ $p->nama }}" @selected(request('profil') === $p->nama)>{{ $p->nama }}{{ $p->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </x-select>
                {{-- Status pakai --}}
                <x-select name="pakai" aria-label="Status pakai">
                    <option value="">Semua status</option>
                    <option value="belum" @selected(request('pakai') === 'belum')>Belum dipakai</option>
                    <option value="sudah" @selected(request('pakai') === 'sudah')>Sudah dipakai</option>
                </x-select>
                {{-- Terapkan --}}
                <x-secondary-button type="submit">Terapkan</x-secondary-button>
            </form>

            {{-- Tabel voucher --}}
            <x-tabel>
                {{-- Judul kolom --}}
                <x-slot name="kepala">
                    {{-- Username + password --}}
                    <th>Voucher</th>
                    {{-- Pasien --}}
                    <th>Pasien</th>
                    {{-- Profil --}}
                    <th>Profil</th>
                    {{-- Status pakai --}}
                    <th>Pemakaian</th>
                    {{-- Aksi --}}
                    <th class="text-right">Aksi</th>
                </x-slot>
                {{-- Satu baris per voucher --}}
                @forelse ($daftar as $v)
                    <tr>
                        {{-- Username + password + batch --}}
                        <td>
                            {{-- Username --}}
                            <p class="font-mono font-semibold">{{ $v->username }}</p>
                            {{-- Password + MikroTik --}}
                            <p class="mt-0.5 text-xs text-teks-sekunder">pass <span class="font-mono">{{ $v->password }}</span> · {{ $v->perangkat?->nama ?? '—' }}</p>
                        </td>
                        {{-- Pasien --}}
                        <td>
                            {{-- Nama --}}
                            <p class="font-semibold">{{ $v->nama_pasien ?: '—' }}</p>
                            {{-- MR + catatan --}}
                            <p class="mt-0.5 text-xs text-teks-sekunder">MR {{ $v->no_mr ?: '—' }}{{ $v->catatan ? ' · '.$v->catatan : '' }}</p>
                        </td>
                        {{-- Profil --}}
                        <td>
                            {{-- Badge profil --}}
                            <x-badge warna="aksen">{{ $v->profil }}</x-badge>
                            {{-- Batas waktu --}}
                            <p class="mt-1 text-xs text-teks-sekunder">batas {{ $v->batas_waktu }}</p>
                        </td>
                        {{-- Status pakai --}}
                        <td class="whitespace-nowrap">
                            @if ($v->pertama_dipakai_at)
                                {{-- Sudah dipakai --}}
                                <x-badge warna="selesai">Dipakai</x-badge>
                                {{-- Waktu --}}
                                <p class="mt-1 text-xs text-teks-sekunder">{{ Format::tanggal($v->pertama_dipakai_at) }} {{ $v->pertama_dipakai_at->format('H.i') }}</p>
                            @else
                                {{-- Belum --}}
                                <x-badge>Belum dipakai</x-badge>
                                {{-- Dibuat --}}
                                <p class="mt-1 text-xs text-teks-sekunder">dibuat {{ Format::tanggal($v->created_at) }}</p>
                            @endif
                        </td>
                        {{-- Aksi --}}
                        <td class="whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-4">
                                {{-- Cetak batch --}}
                                @akses('voucher', 'cetak')
                                    <a href="{{ route('voucher.cetak', $v->kode_batch) }}" target="_blank" class="text-sm font-semibold text-aksen hover:underline">Cetak</a>
                                @endakses
                                {{-- Hapus (dari MikroTik + riwayat) --}}
                                @akses('voucher', 'hapus')
                                    <form method="POST" action="{{ route('voucher.destroy', $v) }}" onsubmit="return confirm(@js('Hapus voucher '.$v->username.' dari MikroTik?'))">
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
                    {{-- Kosong --}}
                    <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Belum ada voucher.</td></tr>
                @endforelse
            </x-tabel>

            {{-- Nomor halaman --}}
            <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
        </x-kartu>
    </div>
</x-app-layout>
