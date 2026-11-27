{{-- Halaman daftar master titik lokasi --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Titik lokasi</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ke form tambah titik --}}
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_titik_lokasi', 'tambah')
            <x-primary-button :href="route('master.titik-lokasi.create')">+ Tambah titik</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status, ditambah filter unit --}}
        <x-master.filter placeholder="Cari kode atau nama lokasi…">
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
                        {{-- Pilihan unit, tetap terpilih setelah filter diterapkan --}}
                        <option value="{{ $unit->id }}" @selected(request('unit_id') == $unit->id)>{{ $unit->nama }}</option>
                    @endforeach
                </x-select>
            </div>
        </x-master.filter>

        {{-- Tabel titik lokasi --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Kolom kode --}}
                <th>Kode</th>
                {{-- Kolom nama lokasi --}}
                <th>Nama lokasi</th>
                {{-- Kolom unit --}}
                <th>Unit</th>
                {{-- Kolom status --}}
                <th>Status</th>
                {{-- Kolom aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per titik; kalau kosong tampil pesan --}}
            @forelse ($daftar as $titik)
                <tr>
                    {{-- Kode titik --}}
                    <td class="font-semibold whitespace-nowrap">{{ $titik->kode }}</td>
                    {{-- Nama lokasi --}}
                    <td>{{ $titik->nama_lokasi }}</td>
                    {{-- Nama unit (dari relasi yang sudah di-eager load) --}}
                    <td>{{ $titik->unit->nama }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$titik->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan --}}
                    <td class="text-right">
                        <x-master.aksi modul="master_titik_lokasi" :ubah="route('master.titik-lokasi.edit', $titik)" :status="route('master.titik-lokasi.status', $titik)" :aktif="$titik->is_active" :nama="'titik '.$titik->kode" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Tidak ada titik lokasi yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
