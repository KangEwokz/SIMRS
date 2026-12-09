{{-- Halaman daftar master Profil Voucher (langkah 13.7) --}}
@use('App\Models\ProfilVoucher')
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Master Data</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Profil voucher</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tombol tambah hanya untuk grup yang boleh menambah --}}
        @akses('master_profil_voucher', 'tambah')
            <x-primary-button :href="route('master.profil-voucher.create')">+ Tambah profil</x-primary-button>
        @endakses
    </x-slot>

    {{-- Tab jenis master data --}}
    <x-master.tab />

    {{-- Penjelasan singkat kegunaan master ini --}}
    <p class="mb-4 text-sm text-teks-sekunder">Profil yang bisa dipilih saat membuat <strong>Voucher Hotspot</strong>. Nama harus <strong>sama persis</strong> dengan user profile hotspot di MikroTik. Mengubah atau menonaktifkan profil tidak mengubah voucher yang sudah dibuat.</p>

    {{-- Kartu berisi filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Kotak cari + filter status --}}
        <x-master.filter placeholder="Cari nama, awalan, keterangan…" />

        {{-- Tabel profil --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Urutan tampil --}}
                <th class="w-16">Urutan</th>
                {{-- Nama --}}
                <th>Nama profil</th>
                {{-- Awalan --}}
                <th>Awalan</th>
                {{-- Batas waktu --}}
                <th>Batas waktu</th>
                {{-- Keterangan --}}
                <th>Keterangan</th>
                {{-- Status --}}
                <th>Status</th>
                {{-- Aksi --}}
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per profil; kalau kosong tampil pesan --}}
            @forelse ($daftar as $profil)
                <tr>
                    {{-- Urutan --}}
                    <td class="tabular-nums text-teks-sekunder">{{ $profil->urutan }}</td>
                    {{-- Nama profil --}}
                    <td class="whitespace-nowrap font-semibold">{{ $profil->nama }}</td>
                    {{-- Contoh username --}}
                    <td class="whitespace-nowrap font-mono text-[13px]">{{ $profil->awalan }}-XXXXX</td>
                    {{-- Batas waktu: kode MikroTik + bahasa sehari-hari --}}
                    <td class="whitespace-nowrap">{{ ProfilVoucher::labelBatas($profil->batas_waktu) }} <span class="text-xs text-teks-sekunder">({{ $profil->batas_waktu }})</span></td>
                    {{-- Keterangan --}}
                    <td class="text-teks-sekunder">{{ $profil->keterangan ?: '—' }}</td>
                    {{-- Badge aktif / nonaktif --}}
                    <td><x-badge-status :aktif="$profil->is_active" /></td>
                    {{-- Tombol ubah dan nonaktifkan --}}
                    <td class="text-right">
                        <x-master.aksi modul="master_profil_voucher" :ubah="route('master.profil-voucher.edit', $profil)" :status="route('master.profil-voucher.status', $profil)" :aktif="$profil->is_active" :nama="'profil '.$profil->nama" />
                    </td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada data --}}
                <tr><td colspan="7" class="py-10 text-center text-teks-sekunder">Belum ada profil voucher.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah data + nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
