{{--
    Halaman Monitoring jaringan (asal: Monitoring Perangkat acj_nexus), memakai template SIMRS.
    Halaman ini hanya membaca daftar perangkat dari database (cepat). Data tiap perangkat diambil lewat SSH di belakang layar
    oleh komponen Alpine "monitoringJaringan" (resources/js/monitoring.js), di-cache 15 detik, segar otomatis tiap 30 detik.
--}}
@php
    // Hak akses tombol untuk komponen Alpine
    $izin = [
        // Kirim Peringatan Pertama / tombol Peringatkan (monitoring,ubah)
        'peringatkan' => auth()->user()->boleh('monitoring', 'ubah'),
        // Kunci layar & blokir (penyalahgunaan,tambah) — tercatat di menu Penyalahgunaan Internet
        'tindak' => auth()->user()->boleh('penyalahgunaan', 'tambah'),
    ];
    // Alamat tindakan Monitoring (Peringatkan + Temuan Log DNS) & modul Penyalahgunaan (Kunci layar & Blokir — 0 perubahan)
    $urlTindakan = [
        'peringatkan' => route('monitoring.peringatkan'),
        'temuanDns' => route('monitoring.peringatkan.temuan-dns'),
        'kunci' => route('penyalahgunaan.kunci'),
        'blokir' => route('penyalahgunaan.blokir'),
    ];
    // Kelas tombol kecil putih
    $tombolKecil = 'inline-flex h-9 shrink-0 items-center whitespace-nowrap gap-1.5 rounded-lg border border-garis-input bg-white px-3 text-[13px] font-semibold text-teks hover:bg-latar disabled:opacity-50';
    // Kelas tombol ikon di tabel
    $tombolIkon = 'inline-flex size-8 items-center justify-center rounded-lg border border-garis-input bg-white hover:bg-latar';
@endphp

{{-- Komponen Alpine halaman ini dimuat sebelum app.js (lihat layouts/head.blade.php) --}}
@push('skrip-awal')
    @vite('resources/js/monitoring.js')
@endpush

<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Monitoring Jaringan</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Monitoring</x-slot>

    {{-- Seluruh isi dikendalikan komponen Alpine. Esc menutup pop-up --}}
    <div x-data="monitoringJaringan(@js($perangkatJs), @js($izin), @js($kasusAktif), @js($urlTindakan), @js($masterPengingat), @js($peringatanBulanIni))" @keydown.escape.window="tutupModal()" class="flex flex-col gap-6">

        {{-- Belum ada perangkat aktif --}}
        @if ($daftar->isEmpty())
            <x-kartu class="text-center text-teks-sekunder">
                {{-- Pesan --}}
                <p>Belum ada perangkat aktif untuk dipantau.</p>
                {{-- Tautan ke perangkat jaringan --}}
                @akses('perangkat_jaringan', 'tambah')
                    <a href="{{ route('perangkat-jaringan.create') }}" class="mt-2 inline-block font-semibold text-aksen hover:underline">+ Tambah perangkat jaringan</a>
                @endakses
            </x-kartu>
        @endif

        {{-- Bilah alat: filter, detail teknis, segarkan --}}
        <div class="flex flex-wrap items-center gap-2">
            {{-- Filter kategori (tombol berkelompok) --}}
            <div class="inline-flex overflow-hidden rounded-[10px] border border-garis-input bg-white">
                {{-- Setiap pilihan filter --}}
                @foreach (['semua' => 'Semua', 'mikrotik' => 'MikroTik', 'server_linux' => 'Server Linux'] as $kunci => $label)
                    <button type="button" @click="filter = '{{ $kunci }}'" class="h-10 px-4 text-sm font-semibold" :class="filter === '{{ $kunci }}' ? 'bg-aksen text-white' : 'text-teks hover:bg-latar'">{{ $label }}</button>
                @endforeach
            </div>
            {{-- Detail teknis (keluaran CLI mentah) --}}
            <button type="button" @click="mentahSemua = ! mentahSemua" class="{{ $tombolKecil }} h-10" :class="mentahSemua && 'border-teks bg-teks text-white hover:bg-teks'">
                {{-- Ikon --}}
                <x-ikon nama="terminal" class="size-4" />
                {{-- Teks --}}
                <span x-text="mentahSemua ? 'Detail teknis: on' : 'Detail teknis: off'"></span>
            </button>
            {{-- Segarkan paksa semua perangkat --}}
            <button type="button" @click="muatSemua(true)" class="{{ $tombolKecil }} h-10 ml-auto">
                {{-- Ikon --}}
                <x-ikon nama="muat-ulang" class="size-4" />
                {{-- Teks --}}
                Segarkan paksa
            </button>
        </div>

        {{-- Empat kartu ringkasan --}}
        <section aria-label="Ringkasan" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Status perangkat --}}
            <div class="kartu-3d rounded-xl border border-garis bg-white p-5">
                {{-- Label --}}
                <p class="text-[13px] text-teks-sekunder">Status perangkat</p>
                {{-- Angka --}}
                <p class="mt-2 text-2xl font-bold tabular-nums"><span x-text="jumlahOnline"></span> online <span class="text-base font-semibold text-teks-sekunder">/ <span x-text="jumlahOffline"></span> offline</span></p>
                {{-- Keterangan --}}
                <p class="mt-1 text-[13px]" :class="jumlahOffline ? 'text-rusak' : 'text-selesai'" x-text="selesai.length < perangkat.length ? 'Memeriksa…' : (jumlahOffline ? 'Perlu dicek' : 'Semua normal')"></p>
            </div>
            {{-- User online --}}
            <div class="kartu-3d rounded-xl border border-garis bg-white p-5">
                {{-- Label --}}
                <p class="text-[13px] text-teks-sekunder">Pengguna terhubung</p>
                {{-- Angka --}}
                <p class="mt-2 text-2xl font-bold tabular-nums" x-text="mikrotikOnline.length ? (totalHotspot + totalArp) + ' perangkat' : '—'"></p>
                {{-- Keterangan --}}
                <p class="mt-1 text-[13px] text-teks-sekunder" x-text="'Hotspot ' + totalHotspot + ' · LAN (ARP) ' + totalArp"></p>
            </div>
            {{-- CPU MikroTik --}}
            <div class="kartu-3d rounded-xl border border-garis bg-white p-5">
                {{-- Label --}}
                <p class="text-[13px] text-teks-sekunder">Beban CPU MikroTik (tertinggi)</p>
                {{-- Angka --}}
                <p class="mt-2 text-2xl font-bold tabular-nums" x-text="cpuMikrotik === null ? '—' : cpuMikrotik + '%'"></p>
                {{-- Keterangan --}}
                <p class="mt-1 text-[13px] text-teks-sekunder" x-text="mikrotikOnline[0]?.h.d.uptime ? 'Menyala ' + mikrotikOnline[0].h.d.uptime : 'Normal < 60%'"></p>
            </div>
            {{-- Sinkron terakhir --}}
            <div class="kartu-3d rounded-xl border border-garis bg-white p-5">
                {{-- Label --}}
                <p class="text-[13px] text-teks-sekunder">Sinkron terakhir</p>
                {{-- Jam --}}
                <p class="mt-2 text-2xl font-bold tabular-nums" x-text="terakhir"></p>
                {{-- Keterangan --}}
                <p class="mt-1 text-[13px] text-teks-sekunder">WIB · segar otomatis tiap 30 detik</p>
            </div>
        </section>

        {{-- Ringkasan kondisi dalam bahasa awam --}}
        <div class="rounded-xl border border-aksen/20 bg-aksen-tint px-5 py-3 text-sm text-aksen-hover">
            {{-- Judul --}}
            <strong>Ringkasan kondisi:</strong>
            {{-- Kalimat --}}
            <span x-text="kalimatRingkasan"></span>
        </div>

        {{-- Satu kartu per perangkat --}}
        <template x-for="p in perangkatTampil" :key="p.id">
            <section class="kartu-3d rounded-xl border border-garis bg-white">
                {{-- Kepala kartu: status, nama, alamat, tombol --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis px-5 py-4">
                    {{-- Kiri: status + nama --}}
                    <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                        {{-- Badge status --}}
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="warnaStatus(p.id)" x-text="labelStatus(p.id)"></span>
                        {{-- Nama + jenis --}}
                        <h2 class="text-base font-bold">
                            {{-- Jenis --}}
                            <span class="text-teks-sekunder" x-text="p.kategori === 'mikrotik' ? 'MikroTik —' : 'Server Linux —'"></span>
                            {{-- Nama --}}
                            <span x-text="p.nama"></span>
                        </h2>
                        {{-- IP:port + lokasi --}}
                        <p class="text-[13px] text-teks-sekunder"><span class="font-mono" x-text="p.ip + ':' + p.port"></span> · <span x-text="p.unit"></span></p>
                    </div>
                    {{-- Kanan: tombol aksi perangkat --}}
                    <div class="flex flex-wrap items-center gap-2">
                        {{-- Ping & port --}}
                        <button type="button" @click="cekJaringan(p)" class="{{ $tombolKecil }}"><x-ikon nama="sinyal" class="size-4" /> Ping & port</button>
                        {{-- Khusus Linux: log & update --}}
                        <template x-if="p.kategori === 'server_linux'">
                            <div class="flex gap-2">
                                {{-- Log --}}
                                <button type="button" @click="bacaLog(p)" class="{{ $tombolKecil }}"><x-ikon nama="log" class="size-4" /> Log</button>
                                {{-- Update --}}
                                <button type="button" @click="cekUpdate(p)" class="{{ $tombolKecil }}"><x-ikon nama="update" class="size-4" /> Cek update</button>
                            </div>
                        </template>
                        {{-- Keluaran mentah perangkat ini --}}
                        <button type="button" @click="mentahBuka[p.id] = ! mentahBuka[p.id]" class="{{ $tombolIkon }} size-9" title="Detail teknis (CLI mentah)"><x-ikon nama="terminal" class="size-4" /><span class="sr-only">Detail teknis</span></button>
                        {{-- Segarkan perangkat ini --}}
                        <button type="button" @click="muat(p, true)" class="{{ $tombolIkon }} size-9" title="Segarkan perangkat ini"><x-ikon nama="muat-ulang" class="size-4" /><span class="sr-only">Segarkan</span></button>
                    </div>
                </div>

                {{-- Isi kartu --}}
                <div class="p-5">
                    {{-- Memuat pertama kali: kerangka abu berkedip --}}
                    <template x-if="! hasil[p.id] || (hasil[p.id].status === 'memuat' && ! hasil[p.id].d)">
                        <div class="space-y-3 animate-pulse" aria-hidden="true">
                            {{-- Baris kerangka --}}
                            <div class="h-4 w-4/5 rounded bg-garis-tipis"></div>
                            <div class="h-4 w-3/5 rounded bg-garis-tipis"></div>
                            <div class="h-4 w-2/3 rounded bg-garis-tipis"></div>
                        </div>
                    </template>

                    {{-- Offline / error --}}
                    <template x-if="hasil[p.id] && ['offline', 'error'].includes(hasil[p.id].status)">
                        <div role="alert" class="rounded-xl border border-rusak/20 bg-rusak-latar px-4 py-3 text-sm text-rusak" x-text="hasil[p.id].galat"></div>
                    </template>

                    {{-- ===== MikroTik online ===== --}}
                    <template x-if="p.kategori === 'mikrotik' && hasil[p.id]?.d">
                        <div class="flex flex-col gap-5">
                            {{-- A & B: interface + performa --}}
                            <div class="grid gap-5 lg:grid-cols-2">
                                {{-- A. Interface --}}
                                <div class="rounded-xl border border-garis">
                                    {{-- Judul --}}
                                    <div class="flex items-center justify-between gap-3 border-b border-garis bg-latar px-4 py-2.5 text-[13px]">
                                        {{-- Nama bagian --}}
                                        <span class="font-bold">A. Interface</span>
                                        {{-- Uptime --}}
                                        <span class="text-teks-sekunder">Uptime <strong class="text-teks" x-text="hasil[p.id].d.uptime"></strong></span>
                                    </div>
                                    {{-- Isi --}}
                                    <div class="p-4 text-[13px]">
                                        {{-- Kalimat --}}
                                        <p class="mb-3 rounded-lg bg-aksen-tint px-3 py-2 text-aksen-hover" x-text="hasil[p.id].r.interface"></p>
                                        {{-- Tabel interface (tinggi maks, bisa digulir) --}}
                                        <div class="max-h-56 overflow-y-auto">
                                            <table class="w-full [&_th]:px-3 [&_td]:px-3 [&_th:first-child]:pl-0 [&_td:first-child]:pl-0 [&_th:last-child]:pr-0 [&_td:last-child]:pr-0">
                                                {{-- Judul kolom --}}
                                                <thead class="text-left text-xs uppercase text-teks-sekunder"><tr><th class="py-1.5">Interface</th><th>Tipe</th><th class="text-right">Status</th></tr></thead>
                                                {{-- Baris --}}
                                                <tbody>
                                                    <template x-for="i in hasil[p.id].d.interface" :key="i.nama">
                                                        <tr class="border-t border-garis-tipis">
                                                            {{-- Nama --}}
                                                            <td class="py-1.5 font-mono font-semibold" x-text="i.nama"></td>
                                                            {{-- Tipe --}}
                                                            <td class="text-teks-sekunder" x-text="i.tipe"></td>
                                                            {{-- Status --}}
                                                            <td class="text-right"><span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="i.jalan ? 'bg-selesai-latar text-selesai' : (i.mati ? 'bg-garis-tipis text-teks-sekunder' : 'bg-rusak-latar text-rusak')" x-text="i.jalan ? 'Terhubung' : (i.mati ? 'Dimatikan' : 'Tanpa kabel')"></span></td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                {{-- B. Performa --}}
                                <div class="rounded-xl border border-garis">
                                    {{-- Judul --}}
                                    <div class="flex items-center justify-between gap-3 border-b border-garis bg-latar px-4 py-2.5 text-[13px]">
                                        {{-- Nama bagian --}}
                                        <span class="font-bold">B. Performa</span>
                                        {{-- Model + versi --}}
                                        <span class="font-mono text-teks-sekunder" x-text="hasil[p.id].d.papan + ' (' + hasil[p.id].d.versi + ')'"></span>
                                    </div>
                                    {{-- Isi --}}
                                    <div class="space-y-4 p-4 text-[13px]">
                                        {{-- CPU --}}
                                        <div>
                                            {{-- Label + angka --}}
                                            <div class="mb-1.5 flex justify-between"><span class="font-semibold" x-text="'CPU (' + hasil[p.id].d.jumlah_cpu + ' core)'"></span><span><strong x-text="hasil[p.id].d.cpu + '%'"></strong> <span class="text-teks-sekunder">normal &lt; 60%</span></span></div>
                                            {{-- Batang --}}
                                            <div class="rel-3d h-2.5 overflow-hidden rounded-full bg-garis-tipis"><div class="isi-3d h-full rounded-full" :class="warnaBatang(hasil[p.id].d.cpu)" :style="'width:' + hasil[p.id].d.cpu + '%'"></div></div>
                                        </div>
                                        {{-- RAM + storage --}}
                                        <div class="grid grid-cols-2 gap-3">
                                            {{-- RAM --}}
                                            <div class="rounded-lg border border-garis bg-latar px-3 py-2"><p class="text-xs text-teks-sekunder">RAM bebas / total</p><p class="font-mono font-bold" x-text="hasil[p.id].d.ram_bebas + ' / ' + hasil[p.id].d.ram_total"></p></div>
                                            {{-- Storage --}}
                                            <div class="rounded-lg border border-garis bg-latar px-3 py-2"><p class="text-xs text-teks-sekunder">Storage bebas / total</p><p class="font-mono font-bold" x-text="hasil[p.id].d.disk_bebas + ' / ' + hasil[p.id].d.disk_total"></p></div>
                                        </div>
                                        {{-- Kalimat --}}
                                        <p class="text-teks-sekunder" x-text="hasil[p.id].r.router"></p>
                                    </div>
                                </div>
                            </div>

                            {{-- C. Pengguna terhubung per segmen --}}
                            <div class="rounded-xl border border-garis">
                                {{-- Judul --}}
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis bg-latar px-4 py-2.5 text-[13px]">
                                    {{-- Nama bagian --}}
                                    <span class="font-bold">C. Pengguna & perangkat terhubung</span>
                                    {{-- Kalimat --}}
                                    <span class="text-teks-sekunder" x-text="hasil[p.id].r.hotspot"></span>
                                </div>
                                {{-- Isi --}}
                                <div class="p-4">
                                    {{-- Tab segmen --}}
                                    <div class="mb-3 flex flex-wrap gap-2">
                                        <template x-for="t in tabPengguna(p.id)" :key="t.kunci">
                                            <button type="button" @click="gantiTab(p.id, t.kunci)" class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-[13px] font-semibold" :class="tabel[p.id].tab === t.kunci ? 'border-aksen bg-aksen text-white' : 'border-garis-input bg-white text-teks hover:bg-latar'">
                                                {{-- Ikon wifi / laptop --}}
                                                <span x-show="t.ikon === 'wifi'"><x-ikon nama="wifi" class="size-4" /></span>
                                                <span x-show="t.ikon === 'laptop'"><x-ikon nama="laptop" class="size-4" /></span>
                                                {{-- Label --}}
                                                <span x-text="t.label"></span>
                                            </button>
                                        </template>
                                    </div>
                                    {{-- Kontrol: jumlah baris, filter interface (tab LAN ARP), + cari --}}
                                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-[13px]">
                                        {{-- Kiri: jumlah baris + filter interface ARP --}}
                                        <div class="flex flex-wrap items-center gap-2">
                                            {{-- Jumlah baris --}}
                                            <label class="flex items-center gap-2 text-teks-sekunder">Tampil
                                                <select class="h-9 rounded-lg border-garis-input py-0 text-[13px]" x-model="stTabel(p.id).per" @change="stTabel(p.id).hal = 1"><option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="semua">Semua</option></select>
                                            </label>
                                            {{-- Filter interface khusus Tab LAN (ARP) --}}
                                            <label x-show="tabel[p.id].tab !== 'hotspot' && interfaceArp(p.id).length > 0" class="flex items-center gap-2 text-teks-sekunder">Interface
                                                <select class="h-9 rounded-lg border-garis-input py-0 text-[13px]" x-model="tabel[p.id].arp.iface" @change="tabel[p.id].arp.hal = 1" aria-label="Filter interface ARP">
                                                    {{-- Semua interface --}}
                                                    <option value="">Semua interface</option>
                                                    {{-- Setiap interface di tabel ARP --}}
                                                    <template x-for="iface in interfaceArp(p.id)" :key="iface"><option :value="iface" x-text="iface" :selected="iface === tabel[p.id].arp.iface"></option></template>
                                                </select>
                                            </label>
                                            {{-- Pilihan urutan A–Z / Z–A khusus Tab LAN (ARP) --}}
                                            <label x-show="tabel[p.id].tab !== 'hotspot'" class="flex items-center gap-2 text-teks-sekunder">Urutkan
                                                <select class="h-9 rounded-lg border-garis-input py-0 text-[13px]" x-model="tabel[p.id].arp.urut" @change="tabel[p.id].arp.hal = 1" aria-label="Urutkan tabel ARP">
                                                    {{-- Urut IP Address --}}
                                                    <option value="ip:asc">IP Address (A–Z)</option>
                                                    <option value="ip:desc">IP Address (Z–A)</option>
                                                    {{-- Urut Comment --}}
                                                    <option value="komentar:asc">Comment (A–Z)</option>
                                                    <option value="komentar:desc">Comment (Z–A)</option>
                                                    {{-- Urut Interface --}}
                                                    <option value="interface:asc">Interface (A–Z)</option>
                                                    <option value="interface:desc">Interface (Z–A)</option>
                                                    {{-- Urut MAC Address --}}
                                                    <option value="mac:asc">MAC Address (A–Z)</option>
                                                    <option value="mac:desc">MAC Address (Z–A)</option>
                                                    {{-- Urutan asli MikroTik --}}
                                                    <option value="asli:asc">Asli MikroTik</option>
                                                </select>
                                            </label>
                                        </div>
                                        {{-- Cari --}}
                                        <input type="search" class="h-9 w-full rounded-lg border-garis-input text-[13px] sm:w-56" :placeholder="tabel[p.id].tab === 'hotspot' ? 'Cari user / IP / MAC…' : 'Cari IP / MAC / interface / comment…'" x-model="stTabel(p.id).cari" @input="stTabel(p.id).hal = 1" aria-label="Cari pengguna">
                                    </div>
                                    {{-- Tabel pengguna (dipisah antara Hotspot dan LAN ARP supaya kolom rapi sesuai data MikroTik) --}}
                                    <div class="geser-samping">
                                        {{-- Tabel Hotspot aktif --}}
                                        <template x-if="tabel[p.id].tab === 'hotspot'">
                                            <table class="w-full min-w-[720px] text-[13px] [&_th]:px-3 [&_td]:px-3 [&_th:first-child]:pl-0 [&_td:first-child]:pl-0 [&_th:last-child]:pr-0 [&_td:last-child]:pr-0 [&_td]:whitespace-nowrap">
                                                {{-- Judul kolom Hotspot (kolom Status peringatan sebelum kolom Aksi) --}}
                                                <thead class="text-left text-xs uppercase text-teks-sekunder">
                                                    <tr><th class="py-2">User</th><th>IP</th><th>MAC</th><th>Uptime</th><th>Upload</th><th>Download</th><th>Total</th><th>Status peringatan</th><th class="text-right">Aksi</th></tr>
                                                </thead>
                                                {{-- Baris Hotspot --}}
                                                <tbody>
                                                    <template x-for="(b, n) in barisPengguna(p.id).baris" :key="n">
                                                        <tr class="border-t border-garis-tipis">
                                                            {{-- User + penanda terkunci/diblokir --}}
                                                            <td class="max-w-[240px] truncate py-2 font-semibold" :title="b.user"><span x-text="b.user"></span><template x-if="statusIp(b.ip)"><span class="ml-1.5 inline-flex gap-1 align-middle"><span x-show="statusIp(b.ip).kunci" class="rounded-full bg-rusak-latar px-1.5 py-0.5 text-[10px] font-bold uppercase text-rusak">terkunci</span><span x-show="statusIp(b.ip).blokir" class="rounded-full bg-rusak-latar px-1.5 py-0.5 text-[10px] font-bold uppercase text-rusak">diblokir</span></span></template></td>
                                                            {{-- IP --}}
                                                            <td class="font-mono text-teks-sekunder" x-text="b.ip"></td>
                                                            {{-- MAC --}}
                                                            <td class="font-mono text-xs text-teks-sekunder" x-text="b.mac"></td>
                                                            {{-- Uptime --}}
                                                            <td class="text-teks-sekunder" x-text="b.uptime"></td>
                                                            {{-- Upload --}}
                                                            <td class="font-mono text-dikerjakan" x-text="b.upload"></td>
                                                            {{-- Download --}}
                                                            <td class="font-mono text-selesai" x-text="b.download"></td>
                                                            {{-- Total --}}
                                                            <td class="font-mono font-bold" x-text="b.total"></td>
                                                            {{-- Status Peringatan Pertama bulan berjalan (sebelum kolom Aksi; kosong jika belum pernah) --}}
                                                            <td class="whitespace-nowrap">
                                                                <span x-show="teksPeringatanBulanIni(b.ip)" class="inline-block rounded-full bg-antri-latar px-2.5 py-0.5 text-xs font-semibold text-antri" x-text="teksPeringatanBulanIni(b.ip)"></span>
                                                            </td>
                                                            {{-- Aksi --}}
                                                            <td class="whitespace-nowrap text-right">
                                                                <div class="inline-flex gap-1.5">
                                                                    {{-- Cek website --}}
                                                                    <button type="button" @click="cekAktivitas(p, b.ip)" class="{{ $tombolIkon }}" title="Cek website yang dibuka"><x-ikon nama="globe" class="size-4" /><span class="sr-only">Cek website</span></button>
                                                                    {{-- Peringatan layar --}}
                                                                    <button type="button" x-show="izin.tindak" @click="formPeringatan(p, b.ip)" class="{{ $tombolIkon }} text-dikerjakan" title="Kunci layar PC"><x-ikon nama="lonceng" class="size-4" /><span class="sr-only">Kunci layar</span></button>
                                                                    {{-- Peringatkan (Peringatan Pertama — menggantikan Putus sesi) --}}
                                                                    <button type="button" x-show="izin.peringatkan" @click="formPeringatanPertama(p, b.ip)" class="{{ $tombolIkon }} text-antri" title="Peringatkan (Peringatan Pertama)"><x-ikon nama="peringatan" class="size-4" /><span class="sr-only">Peringatkan</span></button>
                                                                    {{-- Blokir --}}
                                                                    <button type="button" x-show="izin.tindak" @click="konfirmasiBlokir(p, b.ip)" class="{{ $tombolIkon }} text-rusak" title="Blokir IP / MAC"><x-ikon nama="blokir" class="size-4" /><span class="sr-only">Blokir</span></button>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                    {{-- Kosong --}}
                                                    <tr x-show="! barisPengguna(p.id).total"><td colspan="9" class="py-6 text-center text-teks-sekunder">Tidak ada data yang cocok.</td></tr>
                                                </tbody>
                                            </table>
                                        </template>
                                        {{-- Tabel LAN dari ARP MikroTik (IP Address, MAC Address, Interface, Comment) --}}
                                        <template x-if="tabel[p.id].tab !== 'hotspot'">
                                            <table class="w-full min-w-[640px] text-[13px] [&_th]:px-3 [&_td]:px-3 [&_th:first-child]:pl-0 [&_td:first-child]:pl-0 [&_th:last-child]:pr-0 [&_td:last-child]:pr-0 [&_td]:whitespace-nowrap">
                                                {{-- Judul kolom ARP sesuai MikroTik (bisa diklik untuk urut A–Z / Z–A) --}}
                                                <thead class="text-left text-xs uppercase text-teks-sekunder">
                                                    <tr>
                                                        {{-- Urut IP Address --}}
                                                        <th class="py-2"><button type="button" @click="ubahUrutArp(p.id, 'ip')" class="inline-flex items-center gap-1 uppercase hover:text-teks" title="Urutkan IP Address A–Z / Z–A"><span>IP Address</span><span class="font-mono" x-text="ikonUrutArp(p.id, 'ip')"></span></button></th>
                                                        {{-- Urut MAC Address --}}
                                                        <th><button type="button" @click="ubahUrutArp(p.id, 'mac')" class="inline-flex items-center gap-1 uppercase hover:text-teks" title="Urutkan MAC Address A–Z / Z–A"><span>MAC Address</span><span class="font-mono" x-text="ikonUrutArp(p.id, 'mac')"></span></button></th>
                                                        {{-- Urut Interface --}}
                                                        <th><button type="button" @click="ubahUrutArp(p.id, 'interface')" class="inline-flex items-center gap-1 uppercase hover:text-teks" title="Urutkan Interface A–Z / Z–A"><span>Interface</span><span class="font-mono" x-text="ikonUrutArp(p.id, 'interface')"></span></button></th>
                                                        {{-- Urut Comment --}}
                                                        <th><button type="button" @click="ubahUrutArp(p.id, 'komentar')" class="inline-flex items-center gap-1 uppercase hover:text-teks" title="Urutkan Comment A–Z / Z–A"><span>Comment</span><span class="font-mono" x-text="ikonUrutArp(p.id, 'komentar')"></span></button></th>
                                                        {{-- Kolom Status peringatan: penanda Peringatan Pertama bulan berjalan (sebelum kolom Aksi) --}}
                                                        <th>Status peringatan</th>
                                                        {{-- Kolom aksi --}}
                                                        <th class="text-right">Aksi</th>
                                                    </tr>
                                                </thead>
                                                {{-- Baris ARP --}}
                                                <tbody>
                                                    <template x-for="(b, n) in barisPengguna(p.id).baris" :key="n">
                                                        <tr class="border-t border-garis-tipis">
                                                            {{-- IP Address + penanda terkunci/diblokir --}}
                                                            <td class="py-2 font-mono font-semibold"><span x-text="b.ip"></span><template x-if="statusIp(b.ip)"><span class="ml-1.5 inline-flex gap-1 align-middle"><span x-show="statusIp(b.ip).kunci" class="rounded-full bg-rusak-latar px-1.5 py-0.5 text-[10px] font-bold uppercase text-rusak">terkunci</span><span x-show="statusIp(b.ip).blokir" class="rounded-full bg-rusak-latar px-1.5 py-0.5 text-[10px] font-bold uppercase text-rusak">diblokir</span></span></template></td>
                                                            {{-- MAC Address --}}
                                                            <td class="font-mono text-xs text-teks-sekunder" x-text="b.mac"></td>
                                                            {{-- Interface --}}
                                                            <td class="font-mono text-teks-sekunder" x-text="b.interface"></td>
                                                            {{-- Comment --}}
                                                            <td class="max-w-[240px] truncate" :class="b.komentar !== '-' ? 'font-semibold text-teks' : 'text-teks-sekunder'" :title="b.komentar" x-text="b.komentar"></td>
                                                            {{-- Status Peringatan Pertama bulan berjalan (sebelum kolom Aksi; kosong jika belum pernah) --}}
                                                            <td class="whitespace-nowrap">
                                                                <span x-show="teksPeringatanBulanIni(b.ip)" class="inline-block rounded-full bg-antri-latar px-2.5 py-0.5 text-xs font-semibold text-antri" x-text="teksPeringatanBulanIni(b.ip)"></span>
                                                            </td>
                                                            {{-- Aksi --}}
                                                            <td class="whitespace-nowrap text-right">
                                                                <div class="inline-flex gap-1.5">
                                                                    {{-- Cek website --}}
                                                                    <button type="button" @click="cekAktivitas(p, b.ip)" class="{{ $tombolIkon }}" title="Cek website yang dibuka"><x-ikon nama="globe" class="size-4" /><span class="sr-only">Cek website</span></button>
                                                                    {{-- Peringatan layar --}}
                                                                    <button type="button" x-show="izin.tindak" @click="formPeringatan(p, b.ip)" class="{{ $tombolIkon }} text-dikerjakan" title="Kunci layar PC"><x-ikon nama="lonceng" class="size-4" /><span class="sr-only">Kunci layar</span></button>
                                                                    {{-- Peringatkan (Peringatan Pertama — menggantikan Putus sesi) --}}
                                                                    <button type="button" x-show="izin.peringatkan" @click="formPeringatanPertama(p, b.ip)" class="{{ $tombolIkon }} text-antri" title="Peringatkan (Peringatan Pertama)"><x-ikon nama="peringatan" class="size-4" /><span class="sr-only">Peringatkan</span></button>
                                                                    {{-- Blokir --}}
                                                                    <button type="button" x-show="izin.tindak" @click="konfirmasiBlokir(p, b.ip)" class="{{ $tombolIkon }} text-rusak" title="Blokir IP / MAC"><x-ikon nama="blokir" class="size-4" /><span class="sr-only">Blokir</span></button>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                    {{-- Kosong --}}
                                                    <tr x-show="! barisPengguna(p.id).total"><td colspan="6" class="py-6 text-center text-teks-sekunder">Tidak ada data yang cocok.</td></tr>
                                                </tbody>
                                            </table>
                                        </template>
                                    </div>
                                    {{-- Info + nomor halaman --}}
                                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[13px] text-teks-sekunder">
                                        {{-- Info --}}
                                        <span x-text="'Menampilkan ' + barisPengguna(p.id).dari + '–' + barisPengguna(p.id).sampai + ' dari ' + barisPengguna(p.id).total"></span>
                                        {{-- Tombol halaman --}}
                                        <div class="inline-flex items-center gap-1">
                                            <button type="button" class="{{ $tombolKecil }} h-8" :disabled="barisPengguna(p.id).hal <= 1" @click="stTabel(p.id).hal--">‹ Sebelumnya</button>
                                            <span class="px-2" x-text="barisPengguna(p.id).hal + ' / ' + barisPengguna(p.id).jumlahHal"></span>
                                            <button type="button" class="{{ $tombolKecil }} h-8" :disabled="barisPengguna(p.id).hal >= barisPengguna(p.id).jumlahHal" @click="stTabel(p.id).hal++">Berikutnya ›</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- D. Live torch --}}
                            <div class="rounded-xl border border-garis">
                                {{-- Judul + kontrol --}}
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis bg-latar px-4 py-2.5 text-[13px]">
                                    {{-- Nama bagian --}}
                                    <span class="inline-flex items-center gap-1.5 font-bold"><x-ikon nama="petir" class="size-4 text-antri" /> D. Live torch — trafik real-time per IP</span>
                                    {{-- Interface + tombol --}}
                                    <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                                        {{-- Pilih interface (di HP selebar kartu, tidak menembus ke samping) --}}
                                        <select class="h-9 w-full min-w-0 rounded-lg sm:w-auto sm:min-w-[200px] border-garis-input py-0 text-[13px]" x-model="torch[p.id].iface" aria-label="Interface torch">
                                            <template x-for="i in interfaceTorch(p.id)" :key="i.nama"><option :value="i.nama" x-text="i.nama + ' (' + i.tipe + ' · ' + (i.jalan ? 'UP' : 'DOWN') + ')'" :selected="i.nama === torch[p.id].iface"></option></template>
                                        </select>
                                        {{-- Jalankan --}}
                                        <button type="button" @click="jalankanTorch(p)" :disabled="torch[p.id].memuat" class="{{ $tombolKecil }} border-antri/40 bg-antri-latar text-antri"><x-ikon nama="petir" class="size-4" /><span x-text="torch[p.id].memuat ? 'Memindai 2 detik…' : 'Scan live (2 dtk)'"></span></button>
                                    </div>
                                </div>
                                {{-- Isi --}}
                                <div class="p-4 text-[13px]">
                                    {{-- Error --}}
                                    <p x-show="torch[p.id].galat" class="text-rusak" x-text="torch[p.id].galat"></p>
                                    {{-- Belum dijalankan --}}
                                    <p x-show="! torch[p.id].dimuat && ! torch[p.id].galat" class="py-2 text-center text-teks-sekunder">Pilih interface lalu klik <strong>Scan live</strong> untuk melihat trafik per IP.</p>
                                    {{-- Hasil --}}
                                    <template x-if="torch[p.id].dimuat">
                                        <div>
                                            {{-- Ringkasan --}}
                                            <p class="mb-2" x-text="torch[p.id].ringkasan"></p>
                                            {{-- Cari --}}
                                            <input type="search" class="mb-2 h-9 w-full rounded-lg sm:w-56 border-garis-input text-[13px]" placeholder="Cari IP / nama / MAC…" x-model="torch[p.id].cari" @input="torch[p.id].hal = 1" aria-label="Cari hasil torch">
                                            {{-- Tabel torch --}}
                                            <div class="geser-samping">
                                                <table class="w-full min-w-[640px] [&_th]:px-3 [&_td]:px-3 [&_th:first-child]:pl-0 [&_td:first-child]:pl-0 [&_th:last-child]:pr-0 [&_td:last-child]:pr-0 [&_td]:whitespace-nowrap">
                                                    {{-- Judul kolom (kolom Status peringatan sebelum kolom Aksi) --}}
                                                    <thead class="text-left text-xs uppercase text-teks-sekunder"><tr><th class="py-2">Nama / user</th><th>IP</th><th>MAC</th><th>Upload (TX)</th><th>Download (RX)</th><th>Status peringatan</th><th class="text-right">Aksi</th></tr></thead>
                                                    {{-- Baris --}}
                                                    <tbody>
                                                        <template x-for="(b, n) in barisTorch(p.id).baris" :key="n">
                                                            <tr class="border-t border-garis-tipis">
                                                                {{-- Nama --}}
                                                                <td class="max-w-[220px] truncate py-2 font-semibold"><span x-text="b.nama"></span><template x-if="statusIp(b.ip)"><span class="ml-1.5 inline-flex gap-1 align-middle"><span x-show="statusIp(b.ip).kunci" class="rounded-full bg-rusak-latar px-1.5 py-0.5 text-[10px] font-bold uppercase text-rusak">terkunci</span><span x-show="statusIp(b.ip).blokir" class="rounded-full bg-rusak-latar px-1.5 py-0.5 text-[10px] font-bold uppercase text-rusak">diblokir</span></span></template></td>
                                                                {{-- IP --}}
                                                                <td class="font-mono" x-text="b.ip"></td>
                                                                {{-- MAC --}}
                                                                <td class="font-mono text-xs text-teks-sekunder" x-text="b.mac"></td>
                                                                {{-- TX --}}
                                                                <td class="font-mono text-dikerjakan" x-text="b.tx"></td>
                                                                {{-- RX --}}
                                                                <td class="font-mono text-selesai" x-text="b.rx"></td>
                                                                {{-- Status Peringatan Pertama bulan berjalan (sebelum kolom Aksi; kosong jika belum pernah) --}}
                                                                <td class="whitespace-nowrap">
                                                                    <span x-show="teksPeringatanBulanIni(b.ip)" class="inline-block rounded-full bg-antri-latar px-2.5 py-0.5 text-xs font-semibold text-antri" x-text="teksPeringatanBulanIni(b.ip)"></span>
                                                                </td>
                                                                {{-- Aksi --}}
                                                                <td class="whitespace-nowrap text-right">
                                                                    <div class="inline-flex gap-1.5">
                                                                        {{-- Cek website --}}
                                                                        <button type="button" @click="cekAktivitas(p, b.ip)" class="{{ $tombolIkon }}" title="Cek website"><x-ikon nama="globe" class="size-4" /><span class="sr-only">Cek website</span></button>
                                                                        {{-- Peringatan --}}
                                                                        <button type="button" x-show="izin.tindak" @click="formPeringatan(p, b.ip)" class="{{ $tombolIkon }} text-dikerjakan" title="Kunci layar PC"><x-ikon nama="lonceng" class="size-4" /><span class="sr-only">Kunci layar</span></button>
                                                                        {{-- Peringatkan (Peringatan Pertama — menggantikan Putus sesi) --}}
                                                                        <button type="button" x-show="izin.peringatkan" @click="formPeringatanPertama(p, b.ip)" class="{{ $tombolIkon }} text-antri" title="Peringatkan (Peringatan Pertama)"><x-ikon nama="peringatan" class="size-4" /><span class="sr-only">Peringatkan</span></button>
                                                                        {{-- Blokir --}}
                                                                        <button type="button" x-show="izin.tindak" @click="konfirmasiBlokir(p, b.ip)" class="{{ $tombolIkon }} text-rusak" title="Blokir"><x-ikon nama="blokir" class="size-4" /><span class="sr-only">Blokir</span></button>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        </template>
                                                        {{-- Kosong --}}
                                                        <tr x-show="! barisTorch(p.id).total"><td colspan="7" class="py-6 text-center text-teks-sekunder">Tidak ada trafik yang cocok.</td></tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            {{-- Nomor halaman --}}
                                            <div class="mt-2 flex items-center justify-end gap-1 text-teks-sekunder">
                                                <button type="button" class="{{ $tombolKecil }} h-8" :disabled="barisTorch(p.id).hal <= 1" @click="torch[p.id].hal--">‹</button>
                                                <span class="px-2" x-text="barisTorch(p.id).hal + ' / ' + barisTorch(p.id).jumlahHal"></span>
                                                <button type="button" class="{{ $tombolKecil }} h-8" :disabled="barisTorch(p.id).hal >= barisTorch(p.id).jumlahHal" @click="torch[p.id].hal++">›</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- ===== Server Linux online ===== --}}
                    <template x-if="p.kategori === 'server_linux' && hasil[p.id]?.d">
                        <div class="grid gap-5 lg:grid-cols-[7fr_5fr]">
                            {{-- Hardware --}}
                            <div class="rounded-xl border border-garis">
                                {{-- Judul --}}
                                <div class="border-b border-garis bg-latar px-4 py-2.5 text-[13px] font-bold">Ketersediaan & performa · <span class="font-normal text-teks-sekunder" x-text="hasil[p.id].d.os"></span> (<span class="font-mono font-normal" x-text="hasil[p.id].d.hostname"></span>)</div>
                                {{-- Isi --}}
                                <div class="space-y-4 p-4 text-[13px]">
                                    {{-- Kalimat --}}
                                    <ul class="list-disc space-y-1 rounded-lg bg-aksen-tint py-2 pl-7 pr-3 text-aksen-hover">
                                        <li x-text="hasil[p.id].r.resource"></li>
                                        <li x-text="hasil[p.id].r.uptime"></li>
                                        <li x-text="hasil[p.id].r.login_ssh"></li>
                                    </ul>
                                    {{-- CPU, RAM, disk --}}
                                    <div class="grid grid-cols-3 gap-3">
                                        <template x-for="m in [['CPU', hasil[p.id].d.cpu], ['RAM', hasil[p.id].d.ram_persen], ['Disk (/)', hasil[p.id].d.disk_persen]]" :key="m[0]">
                                            <div class="rounded-lg border border-garis bg-latar px-3 py-2">
                                                {{-- Label + angka --}}
                                                <div class="mb-1.5 flex justify-between"><span class="text-teks-sekunder" x-text="m[0]"></span><strong x-text="m[1] + '%'"></strong></div>
                                                {{-- Batang --}}
                                                <div class="rel-3d h-2 overflow-hidden rounded-full bg-garis-tipis"><div class="isi-3d h-full rounded-full" :class="warnaBatang(m[1])" :style="'width:' + m[1] + '%'"></div></div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            {{-- Layanan & proses --}}
                            <div class="rounded-xl border border-garis">
                                {{-- Judul --}}
                                <div class="border-b border-garis bg-latar px-4 py-2.5 text-[13px] font-bold">Layanan & proses teratas</div>
                                {{-- Isi --}}
                                <div class="space-y-3 p-4 text-[13px]">
                                    {{-- Kalimat layanan --}}
                                    <p class="text-teks-sekunder" x-text="hasil[p.id].r.layanan"></p>
                                    {{-- Badge layanan --}}
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="l in hasil[p.id].d.layanan" :key="l.nama"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="l.aktif ? 'bg-selesai-latar text-selesai' : 'bg-rusak-latar text-rusak'" x-text="l.label"></span></template>
                                    </div>
                                    {{-- Proses --}}
                                    <table class="w-full [&_th]:px-3 [&_td]:px-3 [&_th:first-child]:pl-0 [&_td:first-child]:pl-0 [&_th:last-child]:pr-0 [&_td:last-child]:pr-0">
                                        <thead class="text-left text-xs uppercase text-teks-sekunder"><tr><th class="py-1.5">Proses</th><th>CPU</th><th>RAM</th></tr></thead>
                                        <tbody>
                                            <template x-for="(pr, n) in hasil[p.id].d.proses" :key="n"><tr class="border-t border-garis-tipis"><td class="py-1.5 font-mono" x-text="pr.nama"></td><td x-text="pr.cpu + '%'"></td><td x-text="pr.ram + '%'"></td></tr></template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Keluaran CLI mentah --}}
                    <pre x-show="(mentahSemua || mentahBuka[p.id]) && hasil[p.id]?.mentah" x-cloak class="mt-5 max-h-72 overflow-auto rounded-xl bg-teks p-4 text-xs text-[#9BE3A9]" x-text="hasil[p.id]?.mentah"></pre>
                </div>
            </section>
        </template>

        {{-- ===== Pop-up aksi ===== --}}
        <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-teks/40 p-0 sm:items-center sm:p-4" @click.self="tutupModal()" role="dialog" aria-modal="true">
            {{-- Kotak pop-up --}}
            <div x-show="modal" x-transition class="ruang-aman max-h-[90vh] w-full overflow-y-auto rounded-t-2xl bg-white shadow-panel sm:max-w-2xl sm:rounded-2xl">
                {{-- Kepala --}}
                <div class="flex items-center justify-between gap-3 border-b border-garis px-5 py-4">
                    {{-- Judul --}}
                    <h2 class="text-base font-bold" x-text="modal?.judul"></h2>
                    {{-- Tutup --}}
                    <button type="button" @click="tutupModal()" class="inline-flex size-9 items-center justify-center rounded-lg hover:bg-latar"><x-ikon nama="tutup" class="size-5" /><span class="sr-only">Tutup</span></button>
                </div>

                {{-- Isi --}}
                <div class="space-y-3 p-5 text-sm">
                    {{-- Ping & port --}}
                    <template x-if="modal?.jenis === 'jaringan' && modal.hasil?.ping">
                        <div class="space-y-2">
                            {{-- Ping --}}
                            <p class="font-semibold" :class="modal.hasil.ping.online ? 'text-selesai' : 'text-rusak'" x-text="modal.hasil.ping.ringkasan"></p>
                            {{-- Port --}}
                            <ul class="list-disc space-y-1 pl-5"><template x-for="pt in modal.hasil.port" :key="pt.port"><li :class="pt.terbuka ? 'text-selesai' : 'text-teks-sekunder'" x-text="pt.ringkasan"></li></template></ul>
                        </div>
                    </template>

                    {{-- Log Linux --}}
                    <template x-if="modal?.jenis === 'log'">
                        <div class="space-y-3">
                            {{-- Pilih jenis log --}}
                            <div class="flex gap-2"><template x-for="j in [['syslog', 'Sistem'], ['auth', 'Login & sudo'], ['nginx', 'Web server']]" :key="j[0]"><button type="button" @click="bacaLog(modal.p, j[0])" class="{{ $tombolKecil }}" :class="modal.log === j[0] && 'border-aksen bg-aksen text-white hover:bg-aksen'" x-text="j[1]"></button></template></div>
                            {{-- Ringkasan --}}
                            <template x-if="modal.hasil">
                                <div class="space-y-3">
                                    {{-- Kalimat + sorotan --}}
                                    <div class="rounded-lg bg-aksen-tint px-3 py-2 text-aksen-hover"><p class="font-semibold" x-text="modal.hasil.ringkasan"></p><ul class="mt-1 list-disc pl-5"><template x-for="(s, n) in modal.hasil.sorotan" :key="n"><li x-text="s"></li></template></ul></div>
                                    {{-- Log mentah --}}
                                    <pre class="max-h-60 overflow-auto rounded-lg bg-teks p-3 text-xs text-[#E3E8EC]" x-text="(modal.hasil.baris || []).join('\n') || 'Log kosong.'"></pre>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Update Ubuntu --}}
                    <template x-if="modal?.jenis === 'update' && modal.hasil">
                        <div class="space-y-3">
                            {{-- Kalimat --}}
                            <p x-text="modal.hasil.ringkasan"></p>
                            {{-- Cek ulang tanpa cache --}}
                            <button type="button" @click="cekUpdate(modal.p, true)" class="{{ $tombolKecil }}">Cek ulang sekarang</button>
                        </div>
                    </template>

                    {{-- Aktivitas web --}}
                    <template x-if="modal?.jenis === 'aktivitas'">
                        <div class="space-y-3">
                            {{-- Nama & MAC --}}
                            <p class="text-teks-sekunder">Perangkat: <strong class="text-teks" x-text="modal.info.nama"></strong> · MAC <span class="font-mono" x-text="modal.info.mac"></span></p>
                            {{-- Hasil --}}
                            <template x-if="modal.hasil?.berhasil">
                                <div class="space-y-2">
                                    {{-- Kalimat --}}
                                    <p class="font-semibold" x-text="modal.hasil.ringkasan"></p>

                                    {{-- ===== Riwayat DNS PC ini (dari log router, bukti per PC) ===== --}}
                                    <div class="rounded-lg border border-garis p-3">
                                        {{-- Judul + rentang waktu --}}
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-teks-sekunder">Riwayat DNS PC ini <span class="font-normal normal-case" x-show="modal.hasil.riwayat?.aktif && modal.hasil.riwayat?.sejak" x-text="'(sejak ' + modal.hasil.riwayat?.sejak + ' · pasti dari PC ini · ' + (modal.hasil.riwayat?.sumber === 'berkas' ? 'file log server' : 'buffer router') + ')'"></span></p>
                                        {{-- Logging DNS di router belum dinyalakan --}}
                                        <p x-show="!modal.hasil.riwayat?.aktif" class="text-xs text-teks-sekunder">Belum aktif di router ini. Nyalakan logging DNS (buffer <span class="font-mono">simrsdns</span>) supaya situs yang diminta PC ini tercatat lengkap dengan jamnya.</p>
                                        {{-- Aktif tapi tidak ada permintaan --}}
                                        <p x-show="modal.hasil.riwayat?.aktif && !modal.hasil.riwayat.platform.length && !modal.hasil.riwayat.domain_lain.length" class="text-xs text-teks-sekunder">Tidak ada permintaan situs dari PC ini dalam rentang riwayat (atau DNS PC ini tidak lewat router).</p>
                                        {{-- Platform dikenal dengan jam --}}
                                        <div x-show="modal.hasil.riwayat?.platform?.length" class="mb-2 flex flex-wrap gap-1.5">
                                            <template x-for="pl in (modal.hasil.riwayat?.platform || [])" :key="'r' + pl.nama"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="{ selesai: 'bg-selesai-latar text-selesai', dikerjakan: 'bg-dikerjakan-latar text-dikerjakan', antri: 'bg-antri-latar text-antri', rusak: 'bg-rusak-latar text-rusak' }[pl.warna] || 'bg-garis-tipis text-teks-menu'" :title="pl.domain.join(', ') + ' — ' + pl.jumlah + ' kali diminta'" x-text="pl.nama + ' · ' + (pl.pertama === pl.terakhir ? pl.terakhir : pl.pertama + '–' + pl.terakhir)"></span></template>
                                        </div>
                                        {{-- Situs lain dengan jam terakhir (terbaru di atas) --}}
                                        <ul x-show="modal.hasil.riwayat?.domain_lain?.length" class="max-h-32 space-y-0.5 overflow-y-auto text-xs text-teks-sekunder">
                                            <template x-for="dm in (modal.hasil.riwayat?.domain_lain || [])" :key="'r' + dm.domain"><li class="flex justify-between gap-3"><span class="font-mono text-teks" x-text="dm.domain"></span><span class="tabular-nums" x-text="(dm.pertama === dm.terakhir ? dm.terakhir : dm.pertama + '–' + dm.terakhir) + ' · ' + dm.jumlah + '×'"></span></li></template>
                                        </ul>
                                        {{-- Jumlah latar belakang yang disembunyikan --}}
                                        <p x-show="modal.hasil.riwayat?.jumlah_latar" class="mt-1 text-xs text-teks-sekunder" x-text="'Disembunyikan: ' + modal.hasil.riwayat?.jumlah_latar + ' domain latar belakang sistem.'"></p>
                                    </div>

                                    {{-- ===== Koneksi saat ini (cara lama: koneksi aktif × DNS cache router, bersifat perkiraan) ===== --}}
                                    <p class="text-xs font-semibold uppercase tracking-wide text-teks-sekunder">Koneksi saat ini <span class="font-normal normal-case">(perkiraan dari DNS cache router)</span></p>
                                    {{-- Platform + domain --}}
                                    <div class="flex flex-wrap gap-1.5">
                                        {{-- Platform dikenal --}}
                                        {{-- Platform dari IP bersama (CDN) diberi garis putus-putus + tanda "?" = perlu dicek --}}
                                        <template x-for="pl in modal.hasil.platform" :key="pl.nama"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="[{ selesai: 'bg-selesai-latar text-selesai', dikerjakan: 'bg-dikerjakan-latar text-dikerjakan', antri: 'bg-antri-latar text-antri', rusak: 'bg-rusak-latar text-rusak' }[pl.warna] || 'bg-garis-tipis text-teks-menu', pl.ip_bersama ? 'border border-dashed border-current' : '']" :title="pl.domain + (pl.ip_bersama ? ' — IP bersama (CDN), perlu dicek' : '')" x-text="pl.nama + ' (' + pl.kategori + ')' + (pl.ip_bersama ? ' ?' : '')"></span></template>
                                        {{-- Domain lain (yang dari IP bersama diberi tanda "?") --}}
                                        <template x-for="dm in modal.hasil.domain_lain" :key="dm"><span class="rounded-full border border-garis px-2.5 py-0.5 text-xs text-teks-sekunder" :class="(modal.hasil.domain_bersama || []).includes(dm) ? 'border-dashed' : ''" :title="(modal.hasil.domain_bersama || []).includes(dm) ? 'IP bersama (CDN), perlu dicek' : ''" x-text="dm + ((modal.hasil.domain_bersama || []).includes(dm) ? ' ?' : '')"></span></template>
                                    </div>
                                    {{-- Penjelasan tanda "?" --}}
                                    <p x-show="modal.hasil.platform.some(pl => pl.ip_bersama) || (modal.hasil.domain_bersama || []).length" class="text-xs text-antri">Tanda <strong>?</strong> = alamat server dipakai bersama banyak situs (CDN), jadi belum pasti situs itu yang dibuka. Pastikan dengan <strong>Cek ulang</strong> atau torch sebelum mengunci layar.</p>
                                    {{-- Peringatan DNS terenkripsi --}}
                                    <p x-show="modal.hasil.pakai_doh" class="text-xs text-antri">PC ini memakai <strong>DNS terenkripsi (DoH)</strong>, misalnya "Secure DNS" di Firefox/Chrome. Sebagian situs yang dibuka tidak tercatat di router, sehingga tidak bisa dinamai.</p>
                                    {{-- Catatan yang disembunyikan --}}
                                    {{-- Web tanpa nama = situs yang namanya tidak terbaca; non-web = telepon/video WA, game, P2P (memang tidak punya nama) --}}
                                    <p x-show="modal.hasil.jumlah_latar || modal.hasil.jumlah_tanpa_nama || modal.hasil.jumlah_non_web" class="text-xs text-teks-sekunder" x-text="'Disembunyikan: ' + modal.hasil.jumlah_latar + ' domain latar belakang sistem · ' + modal.hasil.jumlah_tanpa_nama + ' koneksi web tanpa nama · ' + (modal.hasil.jumlah_non_web || 0) + ' koneksi non-web (telepon/video WA, game, P2P).'"></p>
                                </div>
                            </template>
                            {{-- Tombol lanjutan --}}
                            <div class="flex flex-wrap gap-2 border-t border-garis pt-3">
                                {{-- Cek ulang --}}
                                <button type="button" @click="cekAktivitas(modal.p, modal.ip)" class="{{ $tombolKecil }}"><x-ikon nama="muat-ulang" class="size-4" /> Cek ulang</button>
                                {{-- Peringatan --}}
                                <button type="button" x-show="izin.tindak" @click="formPeringatan(modal.p, modal.ip)" class="{{ $tombolKecil }}"><x-ikon nama="lonceng" class="size-4" /> Kunci layar</button>
                                {{-- Peringatkan (Peringatan Pertama — menggantikan Putus sesi) --}}
                                <button type="button" x-show="izin.peringatkan" @click="formPeringatanPertama(modal.p, modal.ip)" class="{{ $tombolKecil }} text-antri"><x-ikon nama="peringatan" class="size-4" /> Peringatkan</button>
                                {{-- Blokir --}}
                                <button type="button" x-show="izin.tindak" @click="konfirmasiBlokir(modal.p, modal.ip)" class="{{ $tombolKecil }} text-rusak"><x-ikon nama="blokir" class="size-4" /> Blokir</button>
                            </div>
                        </div>
                    </template>

                    {{-- Form Peringatan Pertama (tombol Peringatkan — terpisah total dari Kunci Layar & Penyalahgunaan) --}}
                    <template x-if="modal?.jenis === 'peringatan_pertama'">
                        <div class="space-y-4">
                            {{-- Tujuan --}}
                            <p class="text-teks-sekunder">Tujuan: <strong class="text-teks" x-text="modal.info.nama"></strong> (<span class="font-mono" x-text="modal.ip"></span>) · MAC <span class="font-mono" x-text="modal.info.mac"></span></p>
                            {{-- Info jika IP sudah pernah diperingatkan pada bulan berjalan --}}
                            <p x-show="teksPeringatanBulanIni(modal.ip)" class="rounded-lg bg-antri-latar px-3 py-2 text-[13px] text-antri">
                                <strong x-text="teksPeringatanBulanIni(modal.ip)"></strong> pada bulan berjalan ini.
                            </p>
                            {{-- Pilihan templat dari Pengaturan › Master Data › Master Pengingat (bawaan otomatis terisi Default) --}}
                            <label class="block"><span class="text-[13px] text-teks-sekunder">Templat Master Pengingat</span>
                                <select class="mt-1 h-11 w-full rounded-[10px] border-garis-input text-sm" x-model="modal.form.master_pengingat_id" @change="pilihTemplatPengingat($event.target.value)">
                                    {{-- Pilihan tiap templat aktif (:selected memastikan opsi Default langsung terpilih di Alpine x-for) --}}
                                    <template x-for="tpl in masterPengingat" :key="tpl.id">
                                        <option :value="String(tpl.id)" :selected="String(tpl.id) === String(modal.form.master_pengingat_id)" x-text="tpl.judul + ' — ' + tpl.durasi_detik + ' dtk' + (tpl.is_default ? ' (Default)' : '')"></option>
                                    </template>
                                </select>
                            </label>
                            {{-- Judul & durasi tampil (detik) --}}
                            <div class="grid gap-3 sm:grid-cols-2">
                                {{-- Judul header --}}
                                <label class="block"><span class="text-[13px] text-teks-sekunder">Judul peringatan</span><input type="text" x-model="modal.form.judul" maxlength="150" class="mt-1 h-11 w-full rounded-[10px] border-garis-input"></label>
                                {{-- Durasi dalam detik --}}
                                <label class="block"><span class="text-[13px] text-teks-sekunder">Durasi tampil (detik)</span><input type="number" x-model.number="modal.form.durasi_detik" min="5" max="3600" step="1" class="mt-1 h-11 w-full rounded-[10px] border-garis-input tabular-nums"></label>
                            </div>
                            {{-- Narasi peringatan --}}
                            <label class="block"><span class="text-[13px] text-teks-sekunder">Narasi peringatan</span><textarea x-model="modal.form.pesan" rows="3" maxlength="2000" class="mt-1 w-full rounded-[10px] border-garis-input text-sm"></textarea></label>
                            {{-- Temuan URL (otomatis diambil dari Log DNS minimal 1 jam terakhir, khusus platform berisiko) --}}
                            <label class="block">
                                <span class="text-[13px] text-teks-sekunder">Temuan (URL / situs yang diakses)</span>
                                <input type="text" x-model="modal.form.temuan" @input="modal.temuanDiubah = true" maxlength="1000" placeholder="mis. youtube.com, tiktok.com" class="mt-1 h-11 w-full rounded-[10px] border-garis-input">
                                {{-- Keterangan pengambilan otomatis dari Log DNS --}}
                                <span x-show="modal.memuatTemuan" class="mt-1 block text-xs text-teks-sekunder">Mengambil temuan dari Log DNS (1 jam terakhir, hanya platform berisiko)…</span>
                                <span x-show="! modal.memuatTemuan && modal.infoTemuan" class="mt-1 block text-xs text-teks-sekunder" x-text="modal.infoTemuan"></span>
                            </label>
                            {{-- Catatan perilaku Peringatan Pertama --}}
                            <p class="rounded-lg bg-aksen-tint px-3 py-2 text-[13px] text-aksen-hover">Layar PC menampilkan <strong>PERINGATAN PERTAMA</strong> (tema CLI hitam-hijau) dengan hitung mundur. Tidak bisa ditutup sebelum waktu habis dan otomatis tertutup saat selesai. Tercatat di <strong>Laporan Peringatan Pertama</strong> (terpisah dari Modul Penyalahgunaan).</p>
                            {{-- Tombol kirim & batal --}}
                            <div class="flex justify-end gap-2" x-show="! modal.pesan">
                                {{-- Batal --}}
                                <x-secondary-button @click="tutupModal()">Batal</x-secondary-button>
                                {{-- Kirim peringatan pertama --}}
                                <x-primary-button type="button" @click="kirimPeringatanPertama()" x-bind:disabled="modal.memuat === true || modal.memuatTemuan === true" class="bg-antri hover:bg-antri/90"><x-ikon nama="peringatan" class="size-4" /><span x-text="modal.memuat ? 'Mengirim…' : 'Kirim peringatan pertama'">Kirim peringatan pertama</span></x-primary-button>
                            </div>
                        </div>
                    </template>

                    {{-- Form blokir --}}
                    <template x-if="modal?.jenis === 'blokir'">
                        <div class="space-y-4">
                            {{-- Info --}}
                            <p>Blokir perangkat <strong x-text="modal.info.nama"></strong> (<span class="font-mono" x-text="modal.ip"></span>) di MikroTik.</p>
                            {{-- Pilih IP / MAC --}}
                            <div class="flex gap-4">
                                <label class="flex items-center gap-2"><input type="radio" value="ip" x-model="modal.form.jenis" class="text-aksen focus:ring-aksen"> Blokir IP (address-list)</label>
                                <label class="flex items-center gap-2"><input type="radio" value="mac" x-model="modal.form.jenis" class="text-aksen focus:ring-aksen"> Blokir MAC (walau ganti IP)</label>
                            </div>
                            {{-- Isian blokir IP --}}
                            <div x-show="modal.form.jenis === 'ip'" class="grid gap-3 sm:grid-cols-2">
                                <label class="block"><span class="text-[13px] text-teks-sekunder">Address-list</span><input type="text" x-model="modal.form.daftar" maxlength="40" class="mt-1 h-11 w-full rounded-[10px] border-garis-input"></label>
                                <label class="block"><span class="text-[13px] text-teks-sekunder">Batas waktu (mis. 30m, 1d; kosong = permanen)</span><input type="text" x-model="modal.form.batas_waktu" maxlength="20" class="mt-1 h-11 w-full rounded-[10px] border-garis-input"></label>
                            </div>
                            {{-- Isian blokir MAC --}}
                            <div x-show="modal.form.jenis === 'mac'" class="grid gap-3 sm:grid-cols-2">
                                <label class="block"><span class="text-[13px] text-teks-sekunder">MAC address</span><input type="text" x-model="modal.form.mac" maxlength="17" placeholder="AA:BB:CC:DD:EE:FF" class="mt-1 h-11 w-full rounded-[10px] border-garis-input font-mono"></label>
                                <label class="block"><span class="text-[13px] text-teks-sekunder">Label (comment)</span><input type="text" x-model="modal.form.label" maxlength="60" class="mt-1 h-11 w-full rounded-[10px] border-garis-input"></label>
                            </div>
                            {{-- Temuan (terisi otomatis dari "Cek website") --}}
                            <label class="block"><span class="text-[13px] text-teks-sekunder">Temuan (situs / aplikasi yang dibuka)</span><input type="text" x-model="modal.form.temuan" maxlength="1000" placeholder="mis. YouTube, game online" class="mt-1 h-11 w-full rounded-[10px] border-garis-input"></label>
                            {{-- Catatan alur --}}
                            <p class="rounded-lg bg-aksen-tint px-3 py-2 text-[13px] text-aksen-hover">Blokir tercatat di menu <strong>Penyalahgunaan Internet</strong> dan hanya bisa dibuka di sana setelah Form Penyalahgunaan Internet diisi.</p>
                            {{-- Tombol --}}
                            <div class="flex justify-end gap-2" x-show="! modal.pesan">
                                <x-secondary-button @click="tutupModal()">Batal</x-secondary-button>
                                <x-danger-button type="button" @click="blokir()" x-bind:disabled="modal.memuat"><span x-text="modal.memuat ? 'Memblokir…' : 'Blokir sekarang'">Blokir sekarang</span></x-danger-button>
                            </div>
                            {{-- Tautan kasus setelah berhasil --}}
                            <a x-show="modal.urlKasus" :href="modal.urlKasus" class="inline-block text-sm font-semibold text-aksen hover:underline">Lihat kasus ›</a>
                        </div>
                    </template>

                    {{-- Form peringatan layar --}}
                    <template x-if="modal?.jenis === 'peringatan'">
                        <div class="space-y-4">
                            {{-- Tujuan --}}
                            <p class="text-teks-sekunder">Tujuan: <strong class="text-teks" x-text="modal.info.nama"></strong> (<span class="font-mono" x-text="modal.ip"></span>) · MAC <span class="font-mono" x-text="modal.info.mac"></span></p>
                            {{-- Sudah terkunci --}}
                            <p x-show="statusIp(modal.ip)?.kunci" class="rounded-lg bg-antri-latar px-3 py-2 text-antri">Layar IP ini sedang terkunci. Buka lewat menu Penyalahgunaan Internet.</p>
                            {{-- Templat cepat (diambil dinamis dari Pengaturan › Master Data › Templat kunci layar) --}}
                            <label class="block"><span class="text-[13px] text-teks-sekunder">Templat cepat</span>
                                <select class="mt-1 h-11 w-full rounded-[10px] border-garis-input text-sm" @change="if ($event.target.value) modal.form.pesan = $event.target.value">
                                    {{-- Pilihan kosong --}}
                                    <option value="">— Pilih templat atau ketik manual —</option>
                                    {{-- Satu pilihan per templat aktif dari Master Data › Templat kunci layar --}}
                                    @foreach ($templatKunciLayar as $tpl)
                                        <option value="{{ $tpl['nm_templat'] }}">{{ $tpl['nm_templat'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            {{-- Judul --}}
                            <label class="block"><span class="text-[13px] text-teks-sekunder">Judul</span><input type="text" x-model="modal.form.judul" maxlength="255" class="mt-1 h-11 w-full rounded-[10px] border-garis-input"></label>
                            {{-- Pesan --}}
                            <label class="block"><span class="text-[13px] text-teks-sekunder">Isi pesan</span><textarea x-model="modal.form.pesan" rows="3" maxlength="2000" class="mt-1 w-full rounded-[10px] border-garis-input text-sm"></textarea></label>
                            {{-- Temuan (terisi otomatis dari "Cek website") --}}
                            <label class="block"><span class="text-[13px] text-teks-sekunder">Temuan (situs / aplikasi yang dibuka)</span><input type="text" x-model="modal.form.temuan" maxlength="1000" placeholder="mis. YouTube, game online" class="mt-1 h-11 w-full rounded-[10px] border-garis-input"></label>
                            {{-- Catatan alur --}}
                            <p class="rounded-lg bg-aksen-tint px-3 py-2 text-[13px] text-aksen-hover">Layar PC tertutup pop-up <strong>tanpa tombol tutup</strong>. Hanya bisa dibuka di menu <strong>Penyalahgunaan Internet</strong> setelah Form Penyalahgunaan Internet diisi.</p>
                            {{-- Tombol --}}
                            <div class="flex justify-end gap-2" x-show="! modal.pesan">
                                {{-- Batal --}}
                                <x-secondary-button @click="tutupModal()">Batal</x-secondary-button>
                                {{-- Kunci: nonaktif hanya saat memuat atau IP sudah terkunci. Hasil dipaksa true/false: Alpine 3.17 memasang disabled kalau nilainya undefined (null?.kunci) sehingga tombol mati untuk IP yang belum terkunci --}}
                                <x-danger-button type="button" @click="kirimPeringatan()" x-bind:disabled="modal.memuat === true || statusIp(modal.ip)?.kunci === true"><x-ikon nama="lonceng" class="size-4" /><span x-text="modal.memuat ? 'Mengunci…' : 'Kunci layar sekarang'">Kunci layar sekarang</span></x-danger-button>
                            </div>
                            {{-- Tautan kasus setelah berhasil --}}
                            <a x-show="modal.urlKasus" :href="modal.urlKasus" class="inline-block text-sm font-semibold text-aksen hover:underline">Lihat kasus ›</a>
                        </div>
                    </template>

                    {{-- Status proses: di BAWAH (dekat tombol) supaya tetap terlihat walau isi pop-up panjang / tergulir --}}
                    {{-- Memuat: berputar + penjelasan --}}
                    <p x-show="modal?.memuat" role="status" class="flex items-center gap-2 rounded-lg bg-latar px-3 py-2 text-teks-sekunder">
                        {{-- Lingkaran berputar --}}
                        <span class="size-4 shrink-0 animate-spin rounded-full border-2 border-garis-input border-t-aksen" aria-hidden="true"></span>
                        {{-- Teks --}}
                        Sedang memproses, menunggu jawaban server…
                    </p>
                    {{-- Error --}}
                    <p x-show="modal?.galat" role="alert" class="rounded-lg bg-rusak-latar px-3 py-2 text-rusak" x-text="modal?.galat"></p>
                    {{-- Berhasil --}}
                    <p x-show="modal?.pesan" role="status" class="rounded-lg bg-selesai-latar px-3 py-2 text-selesai" x-text="modal?.pesan"></p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
