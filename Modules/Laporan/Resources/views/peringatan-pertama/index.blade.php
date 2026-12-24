{{-- Halaman Laporan Peringatan Pertama Penyalahgunaan Internet (Tahap 14.6) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul halaman beserta periode aktif --}}
    <x-slot name="judul">Laporan Peringatan Pertama Penyalahgunaan Internet {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb kembali ke halaman induk Laporan --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Peringatan Pertama Penyalahgunaan Internet</x-slot>
    {{-- Aksi: filter rentang tanggal + pintas + Ekspor Excel + Cetak PDF --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_peringatan_pertama', 'route' => 'laporan.peringatan-pertama'])
    </x-slot>

    {{-- Isi laporan disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Kartu ringkasan angka periode ini --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Total peringatan pertama --}}
            <x-kpi label="Total peringatan pertama" keterangan="pada periode terpilih">{{ $ringkasan['total'] }}</x-kpi>
            {{-- Jumlah IP / perangkat unik --}}
            <x-kpi label="Perangkat / IP berbeda" keterangan="yang diperingati periode ini">{{ $ringkasan['jumlah_ip'] }}</x-kpi>
            {{-- Sudah selesai ditonton --}}
            <x-kpi label="Selesai ditonton" keterangan="hitung mundur mencapai 00:00">{{ $ringkasan['selesai'] }}</x-kpi>
            {{-- Masih aktif --}}
            <x-kpi label="Masih aktif" keterangan="menunggu waktu tampil habis"><span class="{{ $ringkasan['aktif'] ? 'text-antri' : '' }}">{{ $ringkasan['aktif'] }}</span></x-kpi>
        </section>

        {{-- Kartu tabel daftar Peringatan Pertama (5 kolom wajib sesuai kesepakatan) --}}
        <x-kartu :padding="false">
            {{-- Kepala kartu + kotak cari nama perangkat / IP / temuan URL --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis px-5 py-4">
                {{-- Judul tabel --}}
                <div>
                    <h2 class="text-base font-bold">Daftar Peringatan Pertama Penyalahgunaan Internet</h2>
                    <p class="text-xs text-teks-sekunder">Riwayat pengiriman tombol <strong>Peringatkan</strong> di Monitoring (terpisah dari kasus Kunci Layar / Modul Penyalahgunaan).</p>
                </div>
                {{-- Form pencarian cepat yang mempertahankan rentang tanggal awal–akhir --}}
                <form method="GET" action="{{ route('laporan.peringatan-pertama') }}" class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    {{-- Pertahankan tanggal awal --}}
                    <input type="hidden" name="awal" value="{{ $laporan->periode->awal->toDateString() }}">
                    {{-- Pertahankan tanggal akhir --}}
                    <input type="hidden" name="akhir" value="{{ $laporan->periode->akhir->toDateString() }}">
                    {{-- Kotak pencarian --}}
                    <x-text-input type="search" name="cari" :value="$laporan->cari" placeholder="Cari perangkat / IP / temuan URL…" class="w-full sm:w-64" aria-label="Cari laporan peringatan pertama" />
                    {{-- Tombol cari --}}
                    <x-secondary-button type="submit">Cari</x-secondary-button>
                    {{-- Tautan reset jika sedang mencari --}}
                    @if ($laporan->cari !== '')
                        <a href="{{ route('laporan.peringatan-pertama', $laporan->periode->parameter()) }}" class="text-sm font-semibold text-aksen hover:underline">Reset</a>
                    @endif
                </form>
            </div>

            {{-- Tabel responsif 5 kolom wajib + kolom Aksi Hapus khusus tampilan web (tidak ikut Excel/PDF) --}}
            @php
                // Cek sekali apakah akun aktif punya izin hapus riwayat Peringatan Pertama
                $bolehHapus = (bool) auth()->user()?->boleh('laporan_peringatan_pertama', 'hapus');
            @endphp
            <x-tabel>
                {{-- Judul kolom persis sesuai kesepakatan (+ Aksi hanya di tampilan web bagi yang punya izin hapus) --}}
                <x-slot name="kepala">
                    {{-- 1. No. Urut --}}
                    <th class="w-16">No. Urut</th>
                    {{-- 2. Nama Perangkat --}}
                    <th>Nama Perangkat</th>
                    {{-- 3. IP Address --}}
                    <th>IP Address</th>
                    {{-- 4. Tanggal dan Jam Diperingati --}}
                    <th>Tanggal &amp; Jam Diperingati</th>
                    {{-- 5. Temuan (berisikan temuan URL) --}}
                    <th>Temuan</th>
                    {{-- 6. Aksi Hapus (khusus halaman web, tidak ikut ekspor Excel & cetak PDF) --}}
                    @if ($bolehHapus)
                        <th class="text-right">Aksi</th>
                    @endif
                </x-slot>

                {{-- Satu baris per catatan Peringatan Pertama --}}
                @forelse ($daftar as $i => $item)
                    <tr>
                        {{-- Nomor urut berlanjut sesuai halaman pagination --}}
                        <td class="whitespace-nowrap tabular-nums text-teks-sekunder">{{ $daftar->firstItem() + $i }}</td>
                        {{-- Nama perangkat --}}
                        <td class="font-semibold text-teks">{{ $item->nama_perangkat ?: '—' }}</td>
                        {{-- IP Address --}}
                        <td class="whitespace-nowrap font-mono text-teks-sekunder">{{ $item->alamat_ip }}</td>
                        {{-- Tanggal & jam diperingati (WIB) --}}
                        <td class="whitespace-nowrap tabular-nums text-teks-sekunder">{{ Format::tanggalJam($item->diperingati_at) }} WIB</td>
                        {{-- Temuan (berisikan temuan URL) --}}
                        <td class="text-sm text-teks">{{ $item->temuan ?: '—' }}</td>
                        {{-- Tombol Hapus (soft delete) khusus tampilan web --}}
                        @if ($bolehHapus)
                            <td class="whitespace-nowrap text-right">
                                <form method="POST" action="{{ route('laporan.peringatan-pertama.destroy', $item) }}" onsubmit="return confirm(@js('Hapus catatan peringatan pertama untuk '.($item->nama_perangkat ?: $item->alamat_ip).'?'))">
                                    {{-- Token keamanan CSRF --}}
                                    @csrf
                                    {{-- Metode HTTP DELETE --}}
                                    @method('DELETE')
                                    {{-- Tombol hapus merah --}}
                                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    {{-- Pesan kosong --}}
                    <tr><td colspan="{{ $bolehHapus ? 6 : 5 }}" class="py-10 text-center text-teks-sekunder">Belum ada data peringatan pertama pada periode ini.</td></tr>
                @endforelse
            </x-tabel>

            {{-- Navigasi halaman pagination --}}
            <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
        </x-kartu>
    </div>
</x-app-layout>
