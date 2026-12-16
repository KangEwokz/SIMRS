{{-- Halaman daftar master IP per Unit (langkah 10.2) + Sort A–Z / Z–A --}}
@php
    // Helper membuat tautan urutan kolom (balik A–Z ↔ Z–A sambil mempertahankan filter aktif)
    $tautanUrut = function (string $kolom) use ($urut): string {
        // Jika kolom ini sedang aktif A–Z maka balik ke Z–A, selain itu mulai dari A–Z
        $baru = $urut === $kolom.'_asc' ? $kolom.'_desc' : $kolom.'_asc';

        // Gabungkan dengan query filter aktif (tanpa nomor halaman lama)
        return request()->fullUrlWithQuery(['urut' => $baru, 'page' => null]);
    };
    // Helper penanda panah arah urut pada judul kolom
    $ikonUrut = fn (string $kolom): string => $urut === $kolom.'_asc' ? '↑' : ($urut === $kolom.'_desc' ? '↓' : '↕');
@endphp
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › IP per unit</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_ip_unit', 'tambah')
            <x-primary-button :href="route('master.ip-unit.create')">+ Tambah IP</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Penjelasan singkat kegunaan master ini --}}
    <p class="mb-4 text-sm text-teks-sekunder">Perangkat (IP, MAC address, nama perangkat) setiap unit, dipakai untuk merekap laporan internet (DNS) per unit. IP yang tidak terdaftar tercatat sebagai "Tidak diketahui".</p>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status, ditambah filter unit & pilihan urutan A–Z / Z–A --}}
        <x-master.filter placeholder="Cari IP (mis. 10.11.12.25), nama perangkat, MAC, atau keterangan…">
            {{-- Filter unit --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="unit_id" class="sr-only">Unit</label>
                {{-- Dropdown unit --}}
                <x-select id="unit_id" name="unit_id">
                    {{-- Tanpa saringan unit --}}
                    <option value="">Semua unit</option>
                    {{-- Khusus baris yang unitnya belum diisi --}}
                    <option value="kosong" @selected(request('unit_id') === 'kosong')>Belum ada unit</option>
                    {{-- Satu pilihan per unit --}}
                    @foreach ($daftarUnit as $unit)
                        {{-- Tetap terpilih setelah filter diterapkan --}}
                        <option value="{{ $unit->id }}" @selected(request('unit_id') == $unit->id)>{{ $unit->nama }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Pilihan urutan A–Z / Z–A --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="urut" class="sr-only">Urutkan</label>
                {{-- Dropdown urutan --}}
                <x-select id="urut" name="urut">
                    @foreach ($pilihanUrut as $kodeUrut => $labelUrut)
                        {{-- Tetap terpilih setelah filter diterapkan --}}
                        <option value="{{ $kodeUrut }}" @selected($urut === $kodeUrut)>{{ $labelUrut }}</option>
                    @endforeach
                </x-select>
            </div>
        </x-master.filter>

        {{-- Tabel perangkat --}}
        <x-tabel>
            {{-- Judul kolom (klik untuk urut A–Z / Z–A) --}}
            <x-slot name="kepala">
                {{-- Nama perangkat --}}
                <th><a href="{{ $tautanUrut('nama') }}" class="inline-flex items-center gap-1 hover:text-teks" title="Urutkan nama perangkat A–Z / Z–A"><span>Nama perangkat</span><span class="font-mono">{{ $ikonUrut('nama') }}</span></a></th>
                {{-- IP --}}
                <th><a href="{{ $tautanUrut('ip') }}" class="inline-flex items-center gap-1 hover:text-teks" title="Urutkan IP address A–Z / Z–A"><span>IP address</span><span class="font-mono">{{ $ikonUrut('ip') }}</span></a></th>
                {{-- MAC --}}
                <th><a href="{{ $tautanUrut('mac') }}" class="inline-flex items-center gap-1 hover:text-teks" title="Urutkan MAC address A–Z / Z–A"><span>MAC address</span><span class="font-mono">{{ $ikonUrut('mac') }}</span></a></th>
                {{-- Unit --}}
                <th><a href="{{ $tautanUrut('unit') }}" class="inline-flex items-center gap-1 hover:text-teks" title="Urutkan unit A–Z / Z–A"><span>Unit</span><span class="font-mono">{{ $ikonUrut('unit') }}</span></a></th>
                {{-- Keterangan --}}
                <th>Keterangan</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per perangkat; kalau kosong tampil pesan --}}
            @forelse ($daftar as $ip)
                <tr>
                    {{-- Nama perangkat --}}
                    <td class="font-semibold">
                        @if (mb_strtolower((string) $ip->nama_perangkat) === 'ip kosong')
                            {{-- Penanda stok IP kosong --}}
                            <span class="rounded-full bg-latar px-2 py-0.5 text-xs font-semibold text-teks-sekunder">IP Kosong</span>
                        @else
                            {{-- Nama perangkat biasa --}}
                            {{ $ip->nama_perangkat ?: '—' }}
                        @endif
                    </td>
                    {{-- IP (data lama berupa rentang ditulis "awal – akhir"), huruf lebar tetap --}}
                    <td class="whitespace-nowrap font-mono text-[13px]">{{ $ip->rentang }}</td>
                    {{-- MAC (jika kosong tampil "MAC Kosong") --}}
                    <td class="whitespace-nowrap font-mono text-[13px]">
                        @if ($ip->mac_address)
                            {{-- MAC terisi --}}
                            {{ $ip->mac_address }}
                        @else
                            {{-- Penanda MAC kosong --}}
                            <span class="text-teks-sekunder">MAC Kosong</span>
                        @endif
                    </td>
                    {{-- Nama unit (aman bila unit masih kosong) --}}
                    <td class="{{ $ip->unit ? '' : 'text-teks-sekunder' }}">{{ $ip->unit?->nama ?: '—' }}</td>
                    {{-- Keterangan --}}
                    <td class="text-teks-sekunder">{{ $ip->keterangan ?: '—' }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$ip->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan --}}
                    <td class="text-right">
                        <x-master.aksi modul="master_ip_unit" :ubah="route('master.ip-unit.edit', $ip)" :status="route('master.ip-unit.status', $ip)" :aktif="$ip->is_active" :nama="($ip->nama_perangkat ?: 'IP').' '.$ip->rentang" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="7" class="py-10 text-center text-teks-sekunder">Belum ada perangkat yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
