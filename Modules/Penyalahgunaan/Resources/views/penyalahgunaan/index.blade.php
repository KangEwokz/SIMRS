{{-- Daftar & rekap kasus Penyalahgunaan Internet: kunci layar / blokir dari Monitoring. Kasus yang belum dibuka di atas --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Penyalahgunaan Internet</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Penyalahgunaan Internet</x-slot>
    {{-- Aksi: ekspor sesuai filter --}}
    <x-slot name="aksi">
        {{-- Excel --}}
        @akses('penyalahgunaan', 'ekspor')
            <x-secondary-button :href="route('penyalahgunaan.excel', request()->query())">Ekspor Excel</x-secondary-button>
        @endakses
        {{-- PDF --}}
        @akses('penyalahgunaan', 'cetak')
            <x-primary-button :href="route('penyalahgunaan.pdf', request()->query())" target="_blank"><x-ikon nama="cetak" class="size-4" /> Cetak PDF</x-primary-button>
        @endakses
    </x-slot>

    {{-- Empat kartu ringkasan (mengikuti filter) --}}
    <section aria-label="Ringkasan" class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Masih terkunci --}}
        <x-kpi label="Masih terkunci" keterangan="form belum diisi" ikon="blokir" warna="oranye"><span @class(['text-rusak' => $ringkasan['aktif']])>{{ $ringkasan['aktif'] }}</span></x-kpi>
        {{-- Siap dibuka --}}
        <x-kpi label="Siap dibuka" keterangan="form sudah diisi" ikon="buka-kunci" warna="biru">{{ $ringkasan['terverifikasi'] }}</x-kpi>
        {{-- Sudah dibuka --}}
        <x-kpi label="Sudah dibuka" keterangan="kasus selesai" ikon="rutin" warna="hijau">{{ $ringkasan['dibuka'] }}</x-kpi>
        {{-- Total --}}
        <x-kpi label="Total kasus" :keterangan="$ringkasan['ip'].' IP berbeda'" ikon="monitoring">{{ $ringkasan['total'] }}</x-kpi>
    </section>

    {{-- Kartu filter + tabel --}}
    <x-kartu :padding="false" class="kartu-3d">
        {{-- Filter --}}
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-garis p-4">
            {{-- Cari --}}
            <div class="min-w-[220px] flex-1">
                {{-- Label --}}
                <label for="cari" class="text-[13px] text-teks-sekunder">Cari</label>
                {{-- Input --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="IP, MAC, nama, NIK, temuan…" class="mt-1 w-full" />
            </div>
            {{-- Dari tanggal --}}
            <div>
                {{-- Label --}}
                <label for="dari" class="text-[13px] text-teks-sekunder">Dari</label>
                {{-- Input --}}
                <x-text-input id="dari" name="dari" type="date" :value="request('dari')" class="mt-1 block" />
            </div>
            {{-- Sampai tanggal --}}
            <div>
                {{-- Label --}}
                <label for="sampai" class="text-[13px] text-teks-sekunder">Sampai</label>
                {{-- Input --}}
                <x-text-input id="sampai" name="sampai" type="date" :value="request('sampai')" class="mt-1 block" />
            </div>
            {{-- Unit --}}
            <div class="min-w-[180px]">
                {{-- Label --}}
                <span class="text-[13px] text-teks-sekunder">Unit</span>
                {{-- Pilihan --}}
                <x-select name="unit_id" aria-label="Unit" class="mt-1">
                    <option value="">Semua unit</option>
                    @foreach ($daftarUnit as $u)
                        <option value="{{ $u->id }}" @selected((int) request('unit_id') === $u->id)>{{ $u->nama }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Status --}}
            <div class="min-w-[160px]">
                {{-- Label --}}
                <span class="text-[13px] text-teks-sekunder">Status</span>
                {{-- Pilihan --}}
                <x-select name="status" aria-label="Status" class="mt-1">
                    <option value="">Semua status</option>
                    @foreach (\Modules\Penyalahgunaan\Models\PenyalahgunaanInternet::STATUS as $kunci => $s)
                        <option value="{{ $kunci }}" @selected(request('status') === $kunci)>{{ $s['label'] }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
        </form>

        {{-- Tabel kasus --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Waktu --}}
                <th>Ditindak</th>
                {{-- Pelaku --}}
                <th>PC / pengguna</th>
                {{-- Temuan --}}
                <th>Temuan</th>
                {{-- Tindakan --}}
                <th>Tindakan</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>
            {{-- Satu baris per kasus --}}
            @forelse ($daftar as $k)
                <tr>
                    {{-- Waktu + petugas --}}
                    <td class="whitespace-nowrap">
                        {{-- Tanggal + jam --}}
                        <p class="tabular-nums">{{ Format::tanggal($k->ditindak_at) }} {{ $k->ditindak_at->format('H.i') }}</p>
                        {{-- Petugas --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">oleh {{ $k->penindak?->name ?? '—' }}</p>
                    </td>
                    {{-- IP + nama perangkat / orang --}}
                    <td>
                        {{-- IP --}}
                        <p class="font-mono font-semibold">{{ $k->alamat_ip }}</p>
                        {{-- Nama orang (kalau form sudah diisi) atau nama perangkat --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $k->nama ? $k->nama.' · '.($k->unit?->nama ?? '—') : ($k->nama_perangkat ?: '—') }}</p>
                    </td>
                    {{-- Temuan (dipotong) --}}
                    <td class="max-w-[260px]"><p class="line-clamp-2 text-[13px]" title="{{ $k->temuan }}">{{ $k->temuan ?: '—' }}</p></td>
                    {{-- Tindakan --}}
                    <td class="whitespace-nowrap text-[13px]">{{ $k->label_tindakan }}</td>
                    {{-- Status --}}
                    <td><x-badge :warna="$k->warna_status">{{ $k->label_status }}</x-badge></td>
                    {{-- Aksi --}}
                    <td class="whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-4">
                            {{-- Isi form (kasus terkunci, izin ubah) --}}
                            @if ($k->status === 'aktif')
                                @akses('penyalahgunaan', 'ubah')
                                    <a href="{{ route('penyalahgunaan.edit', $k) }}" class="text-sm font-semibold text-aksen hover:underline">Isi form</a>
                                @endakses
                            @endif
                            {{-- Detail (dan tombol buka di dalamnya) --}}
                            <a href="{{ route('penyalahgunaan.show', $k) }}" class="text-sm font-semibold text-aksen hover:underline">{{ $k->status === 'terverifikasi' ? 'Buka…' : 'Detail' }}</a>
                            {{-- Hapus kasus (soft delete, izin hapus) --}}
                            @akses('penyalahgunaan', 'hapus')
                                <form method="POST" action="{{ route('penyalahgunaan.destroy', $k) }}" onsubmit="return confirm(@js('Hapus kasus '.$k->alamat_ip.($k->nama ? ' ('.$k->nama.')' : '').'?'))">
                                    {{-- Token keamanan form --}}
                                    @csrf
                                    {{-- Method DELETE --}}
                                    @method('DELETE')
                                    {{-- Tombol hapus --}}
                                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                </form>
                            @endakses
                        </div>
                    </td>
                </tr>
            @empty
                {{-- Kosong --}}
                <tr><td colspan="6" class="py-10 text-center text-teks-sekunder">Belum ada kasus penyalahgunaan internet.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
