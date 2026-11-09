{{-- Halaman daftar tiket maintenance (sesuai mockup Maintenance) --}}
@use('App\Support\Format')
@php
    // Daftar tab status: [nilai, label]; null = semua
    $tabStatus = [[null, 'Semua'], ['antri', 'Antri'], ['dikerjakan', 'Dikerjakan'], ['selesai', 'Selesai']];
@endphp
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Tiket Maintenance</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Maintenance</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ke form tiket baru (langkah 2.2) --}}
        <x-primary-button :href="Route::has('tiket.create') ? route('tiket.create') : '#'">+ Tiket baru</x-primary-button>
    </x-slot>

    {{-- Peringatan tiket data lama yang belum lengkap (langkah 8.2) --}}
    @if ($jumlahLengkapi > 0)
        {{-- Kotak peringatan --}}
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-antri-latar px-5 py-3 text-[13px] text-antri">
            {{-- Isi tergantung sedang di daftar khusus atau tidak --}}
            @if ($lengkapi)
                {{-- Petunjuk cara melengkapi --}}
                <p>Daftar tiket data lama yang belum lengkap (petugas, kategori, atau jenis proses). Buka tiketnya, lalu pilih <strong>Ubah</strong>.</p>
                {{-- Kembali ke daftar biasa --}}
                <a href="{{ route('tiket.index') }}" class="font-semibold underline underline-offset-[3px]">Semua tiket</a>
            @else
                {{-- Jumlah tiket yang belum lengkap --}}
                <p><strong class="tabular-nums">{{ $jumlahLengkapi }}</strong> tiket data lama belum lengkap (petugas, kategori, atau jenis proses).</p>
                {{-- Ke daftar khusus --}}
                <a href="{{ route('tiket.index', ['lengkapi' => 1]) }}" class="font-semibold underline underline-offset-[3px]">Lihat dan lengkapi</a>
            @endif
        </div>
    @endif

    {{-- Kartu berisi tab, filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Baris atas: tab status di kiri, filter di kanan --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis px-5 py-4">
            {{-- Tab status dengan jumlah tiket --}}
            <nav aria-label="Filter status" class="flex flex-wrap gap-1.5 rounded-[10px] bg-latar-tab p-1">
                {{-- Ulangi setiap tab --}}
                @foreach ($tabStatus as [$nilai, $label])
                    @php
                        // Tab ini sedang dipilih?
                        $dipilih = $status === $nilai;
                        // Jumlah tiket: total semua status, atau jumlah status ini
                        $jumlah = $nilai === null ? $jumlahStatus->sum() : ($jumlahStatus[$nilai] ?? 0);
                    @endphp
                    {{-- Tautan tab: ganti status, kembali ke halaman 1, filter lain tetap --}}
                    <a href="{{ request()->fullUrlWithQuery(['status' => $nilai, 'page' => null]) }}"
                       @if ($dipilih) aria-current="page" @endif
                       class="inline-flex h-9 items-center rounded-lg px-3.5 text-[13px] tabular-nums {{ $dipilih ? 'bg-white font-semibold text-teks shadow-[0_1px_2px_rgba(22,34,43,0.12)]' : 'font-medium text-teks-menu hover:text-teks' }}">
                        {{-- Mis. "Antri · 1" --}}
                        {{ $label }} · {{ $jumlah }}
                    </a>
                @endforeach
            </nav>

            {{-- Form filter: bulan, unit, cari. Pilihan berubah = langsung dikirim --}}
            <form method="GET" class="flex flex-wrap items-center gap-2">
                {{-- Pertahankan tab status yang dipilih --}}
                @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                {{-- Pertahankan daftar khusus "perlu dilengkapi" --}}
                @if ($lengkapi)<input type="hidden" name="lengkapi" value="1">@endif

                {{-- Pilihan bulan --}}
                <label class="flex items-center gap-2 text-[13px] text-teks-sekunder">
                    {{-- Label --}}
                    Bulan
                    {{-- Dropdown bulan --}}
                    <x-select name="bulan" class="h-10! text-[13px]" onchange="this.form.submit()">
                        {{-- Semua bulan --}}
                        <option value="" @selected(! $bulan)>Semua bulan</option>
                        {{-- 12 bulan terakhir --}}
                        @foreach ($pilihanBulan as $kunci => $teks)
                            {{-- Satu bulan --}}
                            <option value="{{ $kunci }}" @selected($bulan === $kunci)>{{ $teks }}</option>
                        @endforeach
                    </x-select>
                </label>

                {{-- Pilihan unit --}}
                <label class="flex items-center gap-2 text-[13px] text-teks-sekunder">
                    {{-- Label --}}
                    Unit
                    {{-- Dropdown unit --}}
                    <x-select name="unit_id" class="h-10! text-[13px]" onchange="this.form.submit()">
                        {{-- Semua unit --}}
                        <option value="">Semua unit</option>
                        {{-- Satu pilihan per unit --}}
                        @foreach ($daftarUnit as $unit)
                            {{-- Satu unit --}}
                            <option value="{{ $unit->id }}" @selected(request('unit_id') == $unit->id)>{{ $unit->nama }}</option>
                        @endforeach
                    </x-select>
                </label>

                {{-- Kotak cari (Enter untuk mencari) --}}
                <label class="sr-only" for="cari">Cari tiket</label>
                {{-- Input cari --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari no. reg / masalah…" class="h-10! w-56 text-[13px]" />
            </form>
        </div>

        {{-- Tabel tiket --}}
        <x-tabel class="min-w-[760px]">
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- No. reg dan waktu panggil --}}
                <th>No. Reg / Waktu</th>
                {{-- Unit dan pemanggil --}}
                <th>Unit &amp; pemanggil</th>
                {{-- Masalah + perangkat · kategori --}}
                <th>Masalah</th>
                {{-- Petugas --}}
                <th>Petugas</th>
                {{-- Status --}}
                <th>Status</th>
            </x-slot>

            {{-- Satu baris per tiket; kalau kosong tampil pesan --}}
            @forelse ($daftar as $tiket)
                <tr>
                    {{-- No. reg (tautan ke detail kalau sudah ada) dan waktu panggil --}}
                    <td class="whitespace-nowrap">
                        {{-- Tautan no. reg --}}
                        <a href="{{ Route::has('tiket.show') ? route('tiket.show', $tiket) : '#' }}" class="text-[13px] font-semibold text-aksen underline underline-offset-[3px]">{{ $tiket->no_reg }}</a>
                        {{-- Waktu panggil --}}
                        <p class="mt-0.5 text-xs tabular-nums text-teks-sekunder">{{ Format::tanggalJam($tiket->panggil_at) }}</p>
                    </td>
                    {{-- Unit dan nama pemanggil --}}
                    <td class="whitespace-nowrap">
                        {{-- Nama unit --}}
                        <p class="font-semibold">{{ $tiket->unit->nama }}</p>
                        {{-- Nama pemanggil --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $tiket->nama_pemanggil }}</p>
                    </td>
                    {{-- Masalah --}}
                    <td>
                        {{-- Uraian masalah --}}
                        <p>{{ $tiket->problem }}</p>
                        {{-- Perangkat · kategori --}}
                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $tiket->perangkat->nama }} · {{ $tiket->kategoriPerbaikan->nama }}</p>
                    </td>
                    {{-- Nama petugas --}}
                    <td class="whitespace-nowrap">{{ $tiket->petugas->nama }}</td>
                    {{-- Badge status --}}
                    <td><x-badge :warna="$tiket->status->warna()">{{ $tiket->status->label() }}</x-badge></td>
                </tr>
            @empty
                {{-- Pesan kalau tidak ada tiket --}}
                <tr><td colspan="5" class="py-10 text-center text-teks-sekunder">Tidak ada tiket untuk filter ini.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Info jumlah + nomor halaman --}}
        <div class="border-t border-garis px-5 py-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
