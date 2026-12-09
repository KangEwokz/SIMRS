{{-- Halaman daftar master Jadwal Morning Check (langkah 13.6) --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Jadwal morning check</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_jadwal_morning_check', 'tambah')
            <x-primary-button :href="route('master.jadwal-morning-check.create')">+ Tambah jadwal</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Penjelasan singkat kegunaan master ini --}}
    <p class="mb-4 text-sm text-teks-sekunder">Rentang jam pengisian checklist <strong>Pekerjaan Rutin</strong> (tab di halaman checklist, baris di rekap kepatuhan, dan keterangan di header). Jadwal aktif tidak boleh bertabrakan jam; jam selesai lebih kecil dari jam mulai berarti selesai keesokan hari (mis. 21:00–07:00). Jadwal nonaktif tidak muncul di checklist dan tidak dihitung di kepatuhan.</p>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status --}}
        <x-master.filter placeholder="Cari nama jadwal…" />

        {{-- Tabel jadwal --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Urutan tampil --}}
                <th class="w-16">Urutan</th>
                {{-- Nama --}}
                <th>Nama</th>
                {{-- Jam --}}
                <th>Jam</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per jadwal; kalau kosong tampil pesan --}}
            @forelse ($daftar as $jadwal)
                <tr>
                    {{-- Urutan --}}
                    <td class="tabular-nums text-teks-sekunder">{{ $jadwal->urutan }}</td>
                    {{-- Nama jadwal --}}
                    <td class="font-semibold">{{ $jadwal->nama }}</td>
                    {{-- Jam mulai – selesai; tanda kalau melewati tengah malam --}}
                    <td class="whitespace-nowrap tabular-nums">{{ $jadwal->mulai() }}–{{ $jadwal->selesai() }}@if ($jadwal->lewatTengahMalam()) <span class="text-xs text-teks-sekunder">(sampai besok)</span>@endif</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$jadwal->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan --}}
                    <td class="text-right">
                        <x-master.aksi modul="master_jadwal_morning_check" :ubah="route('master.jadwal-morning-check.edit', $jadwal)" :status="route('master.jadwal-morning-check.status', $jadwal)" :aktif="$jadwal->is_active" :nama="'jadwal '.$jadwal->nama" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Belum ada jadwal morning check.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
