{{-- Halaman daftar master Hari Libur (R10 6 Des 2026) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Hari libur</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_hari_libur', 'tambah')
            <x-primary-button :href="route('master.hari-libur.create')">+ Tambah hari libur</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Penjelasan singkat kegunaan master ini --}}
    <p class="mb-4 text-sm text-teks-sekunder">Tanggal merah nasional / cuti bersama saat IT libur. Jadwal morning check di tanggal ini dan setiap hari <strong>Minggu</strong> (otomatis, tidak perlu dicatat) tidak dihitung di kepatuhan Pekerjaan Rutin, kecuali jadwal itu tetap diisi. Isi setiap awal tahun dari kalender pemerintah.</p>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status, ditambah filter tahun --}}
        <x-master.filter placeholder="Cari keterangan, mis. Natal…">
            {{-- Filter tahun --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="tahun" class="sr-only">Tahun</label>
                {{-- Dropdown tahun --}}
                <x-select id="tahun" name="tahun">
                    {{-- Satu pilihan per tahun --}}
                    @foreach ($daftarTahun as $t)
                        {{-- Tetap terpilih setelah filter diterapkan --}}
                        <option value="{{ $t }}" @selected(request('tahun') !== 'semua' && $tahun == $t)>{{ $t }}</option>
                    @endforeach
                    {{-- Tanpa saringan tahun --}}
                    <option value="semua" @selected(request('tahun') === 'semua')>Semua tahun</option>
                </x-select>
            </div>
        </x-master.filter>

        {{-- Tabel hari libur --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Tanggal --}}
                <th>Tanggal</th>
                {{-- Nama hari --}}
                <th>Hari</th>
                {{-- Keterangan --}}
                <th>Keterangan</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per hari libur; kalau kosong tampil pesan --}}
            @forelse ($daftar as $libur)
                <tr>
                    {{-- Tanggal --}}
                    <td class="whitespace-nowrap font-semibold tabular-nums">{{ Format::tanggal($libur->tanggal) }}</td>
                    {{-- Nama hari (Senin, Selasa, …) --}}
                    <td class="text-teks-sekunder">{{ $libur->tanggal->translatedFormat('l') }}</td>
                    {{-- Keterangan --}}
                    <td>{{ $libur->keterangan }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$libur->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan --}}
                    <td class="text-right">
                        <x-master.aksi modul="master_hari_libur" :ubah="route('master.hari-libur.edit', $libur)" :status="route('master.hari-libur.status', $libur)" :aktif="$libur->is_active" :nama="'hari libur '.Format::tanggal($libur->tanggal)" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Belum ada hari libur yang dicatat.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
