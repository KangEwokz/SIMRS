{{-- Halaman daftar tiket maintenance (sesuai mockup Maintenance) --}}
@use('App\Support\Format')
@php
    // Daftar tab status: [nilai, label]; null = semua
    $tabStatus = [[null, 'Semua'], ['antri', 'Antri'], ['dikerjakan', 'Dikerjakan'], ['selesai', 'Selesai']];
    // Class warna badge status (sama dengan komponen x-badge), dihitung sekali untuk semua baris
    $kelasBadge = [
        // Hijau
        'selesai' => 'bg-selesai-latar text-selesai',
        // Biru
        'dikerjakan' => 'bg-dikerjakan-latar text-dikerjakan',
        // Oranye
        'antri' => 'bg-antri-latar text-antri',
        // Abu (bawaan)
        'netral' => 'bg-garis-tipis text-teks-menu',
    ];
@endphp
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Tiket Maintenance</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Maintenance</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        @akses('tiket', 'tambah')
            <x-primary-button :href="Route::has('tiket.create') ? route('tiket.create') : '#'">+ Tiket baru</x-primary-button>
        @endakses
    </x-slot>

    {{-- Peringatan tiket data lama yang belum lengkap --}}
    @if ($jumlahLengkapi > 0)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-antri-latar px-5 py-3 text-[13px] text-antri">
            @if ($lengkapi)
                <p>Daftar tiket data lama yang belum lengkap (petugas, kategori, atau jenis proses). Buka tiketnya, lalu pilih <strong>Ubah</strong>.</p>
                <a href="{{ route('tiket.index') }}" class="font-semibold underline underline-offset-[3px]">Semua tiket</a>
            @else
                <p><strong class="tabular-nums">{{ $jumlahLengkapi }}</strong> tiket data lama belum lengkap (petugas, kategori, atau jenis proses).</p>
                <a href="{{ route('tiket.index', ['lengkapi' => 1]) }}" class="font-semibold underline underline-offset-[3px]">Lihat dan lengkapi</a>
            @endif
        </div>
    @endif

    {{-- Kartu berisi tab, filter, tabel, pagination, dan modal preview foto --}}
    <div x-data="{ fotoPreview: null }" @keydown.escape.window="fotoPreview = null">
        <x-kartu :padding="false">
            {{-- Baris atas: tab status di kiri, filter di kanan --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis px-5 py-4">
                <nav aria-label="Filter status" class="flex flex-wrap gap-1.5 rounded-[10px] bg-latar-tab p-1">
                    @foreach ($tabStatus as [$nilai, $label])
                        @php
                            $dipilih = $status === $nilai;
                            $jumlah = $nilai === null ? $jumlahStatus->sum() : ($jumlahStatus[$nilai] ?? 0);
                        @endphp
                        <a href="{{ request()->fullUrlWithQuery(['status' => $nilai, 'page' => null]) }}"
                           @if ($dipilih) aria-current="page" @endif
                           class="inline-flex h-9 items-center rounded-lg px-3.5 text-[13px] tabular-nums {{ $dipilih ? 'bg-white font-semibold text-teks shadow-[0_1px_2px_rgba(22,34,43,0.12)]' : 'font-medium text-teks-menu hover:text-teks' }}">
                            {{ $label }} · {{ $jumlah }}
                        </a>
                    @endforeach
                </nav>

                {{-- Form filter --}}
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                    @if ($lengkapi)<input type="hidden" name="lengkapi" value="1">@endif

                    <label class="flex items-center gap-2 text-[13px] text-teks-sekunder">
                        Bulan
                        <x-select name="bulan" class="h-10! text-[13px]" onchange="this.form.submit()">
                            <option value="" @selected(! $bulan)>Semua bulan</option>
                            @foreach ($pilihanBulan as $kunci => $teks)
                                <option value="{{ $kunci }}" @selected($bulan === $kunci)>{{ $teks }}</option>
                            @endforeach
                        </x-select>
                    </label>

                    <label class="flex items-center gap-2 text-[13px] text-teks-sekunder">
                        Unit
                        <x-select name="unit_id" class="h-10! text-[13px]" onchange="this.form.submit()">
                            <option value="">Semua unit</option>
                            @foreach ($daftarUnit as $unit)
                                <option value="{{ $unit->id }}" @selected(request('unit_id') == $unit->id)>{{ $unit->nama }}</option>
                            @endforeach
                        </x-select>
                    </label>

                    {{-- Pilihan jumlah baris per halaman (5, 10, 30, 100, Semua); ganti pilihan = kembali ke halaman 1 --}}
                    <label class="flex items-center gap-2 text-[13px] text-teks-sekunder">
                        {{-- Label pilihan --}}
                        Tampilkan
                        {{-- Kirim form saat pilihan diganti --}}
                        <x-select name="per_halaman" class="h-10! text-[13px]" onchange="this.form.submit()">
                            {{-- Satu opsi per pilihan --}}
                            @foreach ($pilihanPerHalaman as $pilihan)
                                {{-- "semua" ditampilkan sebagai "Semua", angka apa adanya --}}
                                <option value="{{ $pilihan }}" @selected($perHalaman === $pilihan)>{{ $pilihan === 'semua' ? 'Semua' : $pilihan }}</option>
                            @endforeach
                        </x-select>
                    </label>

                    <label class="sr-only" for="cari">Cari tiket</label>
                    <x-text-input id="cari" name="cari" type="search" :value="request('cari')" placeholder="Cari no. reg / masalah…" class="h-10! w-56 text-[13px]" />
                </form>
            </div>

            {{-- Tabel tiket (9 kolom: No urut terpisah + thumbnail foto kecil clickable) --}}
            <x-tabel class="w-full">
                <x-slot name="kepala">
                    <th class="w-12 text-center">No</th>
                    <th class="w-28">No. Reg</th>
                    <th class="min-w-44">Pelapor &amp; Unit</th>
                    <th class="min-w-48">Perangkat &amp; Aset</th>
                    <th class="min-w-64 max-w-md">Masalah &amp; Perbaikan</th>
                    <th class="min-w-48">Waktu &amp; Durasi</th>
                    <th class="min-w-40">Petugas &amp; Proses</th>
                    <th class="w-28 text-right">Status</th>
                    <th class="w-28 text-center">Foto</th>
                </x-slot>

                @forelse ($daftar as $tiket)
                    <tr class="align-top">
                        {{-- 1. Nomor urut terpisah --}}
                        <td class="whitespace-nowrap text-center text-[13px] tabular-nums text-teks-sekunder">
                            {{ ($daftar->firstItem() ?? 1) + $loop->index }}
                        </td>

                        {{-- 2. Nomor registrasi --}}
                        <td class="whitespace-nowrap tabular-nums">
                            <a href="{{ Route::has('tiket.show') ? route('tiket.show', $tiket) : '#' }}"
                               class="inline-block text-[13px] font-semibold text-aksen underline underline-offset-[3px]">
                                {{ $tiket->no_reg }}
                            </a>
                        </td>

                        {{-- 3. Unit (ID + Nama) & Pemanggil --}}
                        <td>
                            <div class="font-medium text-teks">
                                <span class="text-xs text-teks-sekunder">[{{ $tiket->unit_id }}]</span>
                                {{ $tiket->unit?->nama ?? '—' }}
                            </div>
                            <div class="mt-0.5 text-xs text-teks-sekunder">
                                Pemanggil: <span class="text-teks">{{ $tiket->nama_pemanggil }}</span>
                            </div>
                        </td>

                        {{-- 4. Perangkat, Kategori, & Aset (lengkap dengan ID) --}}
                        <td class="text-[13px]">
                            <div class="font-medium text-teks">
                                <span class="text-xs text-teks-sekunder">[{{ $tiket->perangkat_id }}]</span>
                                {{ $tiket->perangkat?->nama ?? '—' }}
                            </div>
                            <div class="mt-0.5 text-xs text-teks-sekunder">
                                Kat [{{ $tiket->kategori_perbaikan_id }}]: {{ $tiket->kategoriPerbaikan?->nama ?? '—' }}
                            </div>
                            <div class="mt-0.5 text-xs text-teks-sekunder tabular-nums">
                                Aset:
                                @if ($tiket->asset_id)
                                    <span class="font-medium text-teks">[{{ $tiket->asset_id }}] {{ $tiket->asset?->kode_asset ?? 'Aset tidak ditemukan' }}</span>
                                @else
                                    —
                                @endif
                            </div>
                        </td>

                        {{-- 5. Uraian Problem & Detail Perbaikan --}}
                        <td class="max-w-md whitespace-normal">
                            <p class="text-[13px] leading-snug text-teks">{{ $tiket->problem }}</p>
                            @if ($tiket->detail_perbaikan)
                                <div class="mt-1.5 rounded-lg border border-garis/80 bg-latar-tab/60 px-2.5 py-1.5 text-xs leading-snug text-teks-sekunder">
                                    <span class="font-semibold text-teks">Perbaikan:</span> {{ $tiket->detail_perbaikan }}
                                </div>
                            @else
                                <p class="mt-1 text-xs italic text-teks-sekunder">Belum ada detail perbaikan</p>
                            @endif
                        </td>

                        {{-- 6. Timeline Waktu (Panggil, Mulai, Selesai) & Total Durasi --}}
                        <td class="whitespace-nowrap text-xs tabular-nums">
                            <div class="flex justify-between gap-3">
                                <span class="text-teks-sekunder">Panggil:</span>
                                <span class="text-teks">{{ Format::tanggalJam($tiket->panggil_at) }}</span>
                            </div>
                            <div class="mt-0.5 flex justify-between gap-3">
                                <span class="text-teks-sekunder">Mulai:</span>
                                <span class="text-teks">{{ Format::tanggalJam($tiket->mulai_at) }}</span>
                            </div>
                            <div class="mt-0.5 flex justify-between gap-3">
                                <span class="text-teks-sekunder">Selesai:</span>
                                <span class="text-teks">{{ Format::tanggalJam($tiket->selesai_at) }}</span>
                            </div>
                            <div class="mt-1.5 flex items-center justify-between gap-3 border-t border-garis/70 pt-1 font-semibold text-teks">
                                <span>Durasi:</span>
                                <span>
                                    {{ $tiket->durasi_total }}
                                    @if (! $tiket->selesai_at)
                                        <span class="ml-1 font-normal text-antri">(Berjalan)</span>
                                    @endif
                                </span>
                            </div>
                        </td>

                        {{-- 7. Petugas (ID + Nama) & Jenis Proses --}}
                        <td>
                            <div class="text-[13px] font-medium text-teks">
                                @if ($tiket->petugas_id)
                                    <span class="text-xs text-teks-sekunder">[{{ $tiket->petugas_id }}]</span>
                                    {{ $tiket->petugas?->nama ?? '—' }}
                                @else
                                    <span class="text-teks-sekunder">—</span>
                                @endif
                            </div>
                            <div class="mt-1 text-xs text-teks-sekunder">
                                Proses: <span class="font-medium text-teks">{{ $tiket->jenis_proses?->label() ?? '—' }}</span>
                            </div>
                        </td>

                        {{-- 8. Status --}}
                        <td class="whitespace-nowrap text-right">
                            {{-- Badge ditulis langsung (bukan komponen <x-badge>) supaya cepat saat "Tampilkan: Semua" ratusan baris; class sama dengan komponen badge --}}
                            <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $kelasBadge[$tiket->status->warna()] ?? $kelasBadge['netral'] }}">{{ $tiket->status->label() }}</span>
                        </td>

                        {{-- 9. Foto bukti perbaikan (thumbnail kecil + klik untuk preview besar) --}}
                        <td class="text-center">
                            @if ($tiket->foto->isNotEmpty())
                                <div class="flex flex-wrap justify-center gap-1.5">
                                    @foreach ($tiket->foto as $foto)
                                        {{-- Alamat foto dihitung sekali per foto (dipakai di tombol dan gambar) --}}
                                        @php($urlFoto = $foto->url)
                                        <button type="button"
                                                @click="fotoPreview = '{{ $urlFoto }}'"
                                                title="Klik untuk memperbesar foto"
                                                class="group relative overflow-hidden rounded-md border border-garis focus:outline-none focus:ring-2 focus:ring-aksen">
                                            <img src="{{ $urlFoto }}"
                                                 alt="Foto bukti {{ $tiket->no_reg }}"
                                                 loading="lazy"
                                                 class="h-9 w-9 object-cover transition duration-150 group-hover:scale-110">
                                        </button>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-xs text-teks-sekunder">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="py-10 text-center text-teks-sekunder">Tidak ada tiket untuk filter ini.</td>
                    </tr>
                @endforelse
            </x-tabel>

            {{-- Info jumlah + nomor halaman --}}
            <div class="border-t border-garis px-5 py-4">{{ $daftar->links() }}</div>
        </x-kartu>

        {{-- Modal Preview Foto (Lightbox) --}}
        <div x-show="fotoPreview"
             x-cloak
             @click="fotoPreview = null"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-xs">
            <div class="relative max-h-[90vh] max-w-4xl" @click.stop>
                <button type="button"
                        @click="fotoPreview = null"
                        class="absolute -top-10 right-0 inline-flex items-center gap-1 rounded-lg bg-white/15 px-3 py-1.5 text-xs font-medium text-white hover:bg-white/25">
                    Tutup (Esc) ✕
                </button>
                <img :src="fotoPreview"
                     alt="Preview foto perbaikan"
                     class="max-h-[85vh] max-w-full rounded-xl border border-white/20 object-contain shadow-2xl">
            </div>
        </div>
    </div>
</x-app-layout>
