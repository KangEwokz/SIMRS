{{-- Halaman daftar Catatan Backup (langkah 10.1): filter + tabel, no. urut = nomor baris --}}
@use('App\Enums\HasilRestore')
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Catatan Backup</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Catatan Backup</x-slot>
    {{-- Tambah catatan: grup dengan izin tambah backup --}}
    @akses('backup', 'tambah')
        <x-slot name="aksi">
            {{-- Tombol tambah --}}
            <x-primary-button :href="route('catatan-backup.create')">+ Catat backup</x-primary-button>
        </x-slot>
    @endakses

    {{-- Kartu filter + tabel --}}
    <x-kartu :padding="false">
        {{-- Filter --}}
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-garis p-4">
            {{-- Cari nama file --}}
            <div class="min-w-[200px] flex-1">
                {{-- Label --}}
                <label for="cari" class="mb-1 block text-xs font-semibold text-teks-sekunder">Nama file</label>
                {{-- Input --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari nama file…" class="w-full" />
            </div>
            {{-- Tanggal awal --}}
            <div>
                {{-- Label --}}
                <label for="dari" class="mb-1 block text-xs font-semibold text-teks-sekunder">Dari tanggal</label>
                {{-- Input tanggal --}}
                <x-text-input id="dari" name="dari" type="date" :value="request('dari')" />
            </div>
            {{-- Tanggal akhir --}}
            <div>
                {{-- Label --}}
                <label for="sampai" class="mb-1 block text-xs font-semibold text-teks-sekunder">Sampai tanggal</label>
                {{-- Input tanggal --}}
                <x-text-input id="sampai" name="sampai" type="date" :value="request('sampai')" />
            </div>
            {{-- Hasil test restore --}}
            <div>
                {{-- Label --}}
                <label for="hasil" class="mb-1 block text-xs font-semibold text-teks-sekunder">Hasil test restore</label>
                {{-- Pilihan --}}
                <x-select id="hasil" name="hasil">
                    {{-- Semua --}}
                    <option value="">Semua</option>
                    {{-- Satu pilihan per nilai enum --}}
                    @foreach (HasilRestore::cases() as $h)
                        <option value="{{ $h->value }}" @selected(request('hasil') === $h->value)>{{ $h->label() }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
        </form>

        {{-- Tabel catatan --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Nomor urut --}}
                <th class="w-12">No.</th>
                {{-- Nama file --}}
                <th>Nama file</th>
                {{-- Jenis backup --}}
                <th>Jenis</th>
                {{-- Tanggal --}}
                <th>Tanggal backup</th>
                {{-- Waktu --}}
                <th>Waktu</th>
                {{-- Kapasitas --}}
                <th class="text-right">Kapasitas</th>
                {{-- Hasil test restore --}}
                <th>Hasil test restore</th>
                {{-- Petugas --}}
                <th>Petugas</th>
                {{-- Aksi (hanya grup dengan izin ubah) --}}
                @akses('backup', 'ubah')
                    <th class="text-right">Aksi</th>
                @endakses
            </x-slot>
            {{-- Satu baris per catatan --}}
            @forelse ($daftar as $c)
                <tr>
                    {{-- No. urut berlanjut antar halaman --}}
                    <td class="tabular-nums text-teks-sekunder">{{ $daftar->firstItem() + $loop->index }}</td>
                    {{-- Nama file, huruf lebar tetap supaya mudah dibaca --}}
                    <td class="break-all font-mono text-[13px]">{{ $c->nama_file }}</td>
                    {{-- Jenis backup --}}
                    <td>{{ $c->jenis->nama }}</td>
                    {{-- Tanggal --}}
                    <td class="whitespace-nowrap tabular-nums">{{ Format::tanggal($c->tanggal) }}</td>
                    {{-- Waktu --}}
                    <td class="tabular-nums">{{ $c->jam_tampil }}</td>
                    {{-- Kapasitas --}}
                    <td class="whitespace-nowrap text-right tabular-nums">{{ $c->ukuran_tampil }}</td>
                    {{-- Hasil test restore --}}
                    <td><x-badge :warna="$c->hasil_restore->warna()">{{ $c->hasil_restore->label() }}</x-badge></td>
                    {{-- Petugas --}}
                    <td>{{ $c->petugas->nama }}</td>
                    {{-- Ubah --}}
                    @akses('backup', 'ubah')
                        <td class="text-right"><a href="{{ route('catatan-backup.edit', $c) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a></td>
                    @endakses
                </tr>
            @empty
                {{-- Tidak ada catatan --}}
                <tr><td colspan="9" class="py-10 text-center text-teks-sekunder">Belum ada catatan backup.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
