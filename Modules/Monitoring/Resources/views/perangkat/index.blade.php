{{-- Daftar perangkat jaringan yang dipantau (MikroTik & server Linux). Password SSH tidak pernah ditampilkan --}}
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Perangkat Jaringan</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Perangkat Jaringan</x-slot>
    {{-- Tambah perangkat: hanya grup yang boleh tambah --}}
    @akses('perangkat_jaringan', 'tambah')
        <x-slot name="aksi">
            {{-- Tombol tambah --}}
            <x-primary-button :href="route('perangkat-jaringan.create')">+ Tambah perangkat</x-primary-button>
        </x-slot>
    @endakses

    {{-- Peringatan perangkat yang password SSH-nya belum diisi (hasil salin dari acj_nexus) --}}
    @php($tanpaPassword = $daftar->getCollection()->reject->punyaPassword())
    @if ($tanpaPassword->isNotEmpty())
        <div role="alert" class="mb-6 rounded-xl border border-antri/20 bg-antri-latar px-5 py-4 text-sm text-antri">
            {{-- Judul --}}
            <p class="font-semibold">{{ $tanpaPassword->count() }} perangkat belum punya password SSH</p>
            {{-- Penjelasan --}}
            <p class="mt-1">Password dari aplikasi lama tidak bisa dipindah (terenkripsi kunci aplikasi lama). Klik <strong>Ubah</strong> lalu isi ulang password: {{ $tanpaPassword->pluck('nama')->implode(', ') }}.</p>
        </div>
    @endif

    {{-- Kartu filter + tabel --}}
    <x-kartu :padding="false">
        {{-- Filter --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Cari --}}
            <div class="min-w-[220px] flex-1">
                {{-- Label pembaca layar --}}
                <label for="cari" class="sr-only">Cari perangkat</label>
                {{-- Input --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari nama, IP, server hotspot…" class="w-full" />
            </div>
            {{-- Kategori --}}
            <x-select name="kategori" aria-label="Kategori">
                {{-- Semua --}}
                <option value="">Semua kategori</option>
                {{-- MikroTik --}}
                <option value="mikrotik" @selected(request('kategori') === 'mikrotik')>MikroTik</option>
                {{-- Server Linux --}}
                <option value="server_linux" @selected(request('kategori') === 'server_linux')>Server Linux</option>
            </x-select>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
        </form>

        {{-- Tabel perangkat --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nama + kategori --}}
                <th>Perangkat</th>
                {{-- IP:port --}}
                <th>Alamat SSH</th>
                {{-- Lokasi --}}
                <th>Lokasi</th>
                {{-- Status koneksi --}}
                <th>Koneksi</th>
                {{-- Aktif --}}
                <th>Pemantauan</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>
            {{-- Satu baris per perangkat --}}
            @forelse ($daftar as $p)
                <tr>
                    {{-- Nama + kategori + server hotspot --}}
                    <td>
                        {{-- Nama --}}
                        <p class="font-semibold">{{ $p->nama }}</p>
                        {{-- Kategori + server hotspot --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $p->label_kategori }}@if ($p->isMikrotik()) · {{ $p->server_hotspot }} · {{ $p->voucher_count }} voucher @endif</p>
                    </td>
                    {{-- IP:port + user --}}
                    <td class="whitespace-nowrap">
                        {{-- IP:port --}}
                        <p class="font-mono text-[13px]">{{ $p->alamat_ip }}:{{ $p->ssh_port }}</p>
                        {{-- User SSH + tanda password --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">user {{ $p->ssh_username }} · {{ $p->punyaPassword() ? 'password tersimpan' : 'password belum diisi' }}</p>
                    </td>
                    {{-- Unit --}}
                    <td>{{ $p->unit?->nama ?? '—' }}</td>
                    {{-- Badge status koneksi --}}
                    <td><x-badge :warna="$p->warna_status">{{ $p->label_status }}</x-badge></td>
                    {{-- Aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$p->is_active" /></td>
                    {{-- Aksi --}}
                    <td class="text-right">
                        {{-- Ubah + uji + nonaktifkan (masing-masing sesuai izin) --}}
                        <x-master.aksi modul="perangkat_jaringan" :ubah="route('perangkat-jaringan.edit', $p)" :status="route('perangkat-jaringan.status', $p)" :aktif="$p->is_active" :nama="'perangkat '.$p->nama">
                            {{-- Uji koneksi SSH (= ubah) --}}
                            @akses('perangkat_jaringan', 'ubah')
                                <form method="POST" action="{{ route('perangkat-jaringan.uji', $p) }}" x-data="{ menguji: false }" @submit="menguji = true">
                                    {{-- Token keamanan --}}
                                    @csrf
                                    {{-- Tombol uji; teks berubah selama menunggu SSH (maks. 5 detik) --}}
                                    <button type="submit" class="text-sm font-semibold text-aksen hover:underline disabled:opacity-50" :disabled="menguji" x-text="menguji ? 'Menguji…' : 'Uji koneksi'">Uji koneksi</button>
                                </form>
                            @endakses
                        </x-master.aksi>
                    </td>
                </tr>
            @empty
                {{-- Belum ada perangkat --}}
                <tr><td colspan="6" class="py-10 text-center text-teks-sekunder">Belum ada perangkat jaringan.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
