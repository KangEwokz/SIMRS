{{-- Halaman daftar master IP per Unit (langkah 10.2) --}}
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
        {{-- Kotak cari + filter status, ditambah filter unit --}}
        <x-master.filter placeholder="Cari IP (mis. 10.10.10.25), nama perangkat, MAC, atau keterangan…">
            {{-- Filter unit --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="unit_id" class="sr-only">Unit</label>
                {{-- Dropdown unit --}}
                <x-select id="unit_id" name="unit_id">
                    {{-- Tanpa saringan unit --}}
                    <option value="">Semua unit</option>
                    {{-- Satu pilihan per unit --}}
                    @foreach ($daftarUnit as $unit)
                        {{-- Tetap terpilih setelah filter diterapkan --}}
                        <option value="{{ $unit->id }}" @selected(request('unit_id') == $unit->id)>{{ $unit->nama }}</option>
                    @endforeach
                </x-select>
            </div>
        </x-master.filter>

        {{-- Tabel perangkat --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nama perangkat --}}
                <th>Nama perangkat</th>
                {{-- IP --}}
                <th>IP address</th>
                {{-- MAC --}}
                <th>MAC address</th>
                {{-- Unit --}}
                <th>Unit</th>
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
                    <td class="font-semibold">{{ $ip->nama_perangkat ?: '—' }}</td>
                    {{-- IP (data lama berupa rentang ditulis "awal – akhir"), huruf lebar tetap --}}
                    <td class="whitespace-nowrap font-mono text-[13px]">{{ $ip->rentang }}</td>
                    {{-- MAC --}}
                    <td class="whitespace-nowrap font-mono text-[13px]">{{ $ip->mac_address ?: '—' }}</td>
                    {{-- Nama unit --}}
                    <td>{{ $ip->unit->nama }}</td>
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
