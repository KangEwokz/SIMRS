{{-- Halaman Laporan Jaringan & Server (langkah 10.9). Variabel dari LaporanJaringanController::dataLaporan()  (rentang tanggal 10.11) --}}
@use('App\Support\Format')
@php
    // Nilai tertinggi per bulan untuk panjang batang
    $maksBulan = max(1, $kasusTren->max('total'));
@endphp
<x-app-layout>
    {{-- Judul: "Laporan Jaringan & Server November 2026" --}}
    <x-slot name="judul">Laporan Jaringan & Server {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb: kembali ke halaman induk Laporan --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Jaringan & Server</x-slot>
    {{-- Aksi: periode + ekspor + cetak --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_jaringan', 'route' => 'laporan.jaringan'])
    </x-slot>

    {{-- Isi halaman disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- ===== Bagian 1: Penyalahgunaan Internet ===== --}}
        <h2 class="-mb-2 text-sm font-bold uppercase tracking-wide text-teks-sekunder">1. Penyalahgunaan Internet</h2>

        {{-- Kotak ringkasan kasus --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Jumlah kasus --}}
            <x-kpi label="Kasus" :keterangan="$kasus['ip'].' PC · '.$kasus['orang'].' orang berbeda'">{{ $kasus['total'] }}</x-kpi>
            {{-- Tindakan --}}
            <x-kpi label="Kunci layar" :keterangan="$kasus['blokir'].' blokir IP/MAC'">{{ $kasus['kunci_layar'] }}</x-kpi>
            {{-- Belum selesai --}}
            <x-kpi label="Belum dibuka" :keterangan="$kasus['terkunci'].' terkunci · '.$kasus['siap_dibuka'].' siap dibuka'"><span class="{{ $kasus['terkunci'] + $kasus['siap_dibuka'] ? 'text-rusak' : '' }}">{{ $kasus['terkunci'] + $kasus['siap_dibuka'] }}</span></x-kpi>
            {{-- Sudah dibuka --}}
            <x-kpi label="Sudah dibuka" :keterangan="$kasus['surat'].' surat pernyataan TTD diunggah'">{{ $kasus['dibuka'] }}</x-kpi>
        </section>

        {{-- Per platform, per unit, per bulan --}}
        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Per platform --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h3 class="px-5 pt-5 text-base font-bold">Kasus per platform</h3>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Platform --}}
                        <th>Platform</th>
                        {{-- Jumlah --}}
                        <th class="text-right">Kasus</th>
                    </x-slot>
                    {{-- Satu baris per platform --}}
                    @forelse ($kasusPerPlatform as $p)
                        <tr>
                            {{-- Nama + kategori --}}
                            <td>{{ $p->nama }}<div class="text-xs text-teks-sekunder">{{ $p->kategori }}</div></td>
                            {{-- Jumlah --}}
                            <td class="text-right tabular-nums font-semibold">{{ $p->total }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="2" class="py-8 text-center text-teks-sekunder">Tidak ada kasus periode ini.</td></tr>
                    @endforelse
                </x-tabel>
                {{-- Catatan cara hitung --}}
                <p class="px-5 pb-4 text-xs text-teks-sekunder">Satu kasus bisa memuat lebih dari satu platform.</p>
            </x-kartu>

            {{-- Per unit --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h3 class="px-5 pt-5 text-base font-bold">Kasus per unit</h3>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Unit --}}
                        <th>Unit</th>
                        {{-- Jumlah --}}
                        <th class="text-right">Kasus</th>
                        {{-- Dibuka --}}
                        <th class="text-right">Dibuka</th>
                    </x-slot>
                    {{-- Satu baris per unit --}}
                    @forelse ($kasusPerUnit as $u)
                        <tr>
                            {{-- Unit --}}
                            <td>{{ $u->nama }}</td>
                            {{-- Jumlah --}}
                            <td class="text-right tabular-nums font-semibold">{{ $u->total }}</td>
                            {{-- Dibuka --}}
                            <td class="text-right tabular-nums">{{ $u->dibuka }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="3" class="py-8 text-center text-teks-sekunder">Tidak ada kasus periode ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>

            {{-- Tren kasus per hari / minggu / bulan --}}
            <x-kartu>
                {{-- Judul --}}
                <h3 class="mb-4 text-base font-bold">Kasus {{ $laporan->periode->judulTren() }}</h3>
                {{-- Satu baris per kelompok (rentang panjang bisa di-scroll) --}}
                <div class="max-h-96 space-y-1.5 overflow-y-auto">
                    @foreach ($kasusTren as $b)
                        <div class="flex items-center gap-2 text-sm">
                            {{-- Nama kelompok --}}
                            <span class="w-24 whitespace-nowrap text-teks-sekunder">{{ $b['nama'] }}</span>
                            {{-- Batang --}}
                            <div class="h-2 flex-1 rounded-full bg-latar-tab"><div class="h-2 rounded-full bg-rusak" style="width: {{ round($b['total'] / $maksBulan * 100) }}%"></div></div>
                            {{-- Angka --}}
                            <span class="w-8 text-right tabular-nums">{{ $b['total'] }}</span>
                        </div>
                    @endforeach
                </div>
            </x-kartu>
        </div>

        {{-- Pelaku berulang dan PC berulang --}}
        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Pelaku berulang (NIK) --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h3 class="px-5 pt-5 text-base font-bold">Pelaku berulang <span class="text-sm font-normal text-teks-sekunder">(NIK sama ≥ 2 kasus, {{ $laporan->periode->sejakAwalTahun()->nama() }})</span></h3>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Nama --}}
                        <th>Nama / NIK</th>
                        {{-- Unit --}}
                        <th>Unit</th>
                        {{-- Jumlah --}}
                        <th class="text-right">Kasus</th>
                        {{-- Terakhir --}}
                        <th>Terakhir</th>
                    </x-slot>
                    {{-- Satu baris per orang --}}
                    @forelse ($pelakuBerulang as $p)
                        <tr>
                            {{-- Nama + NIK --}}
                            <td>{{ $p->nama ?? '–' }}<div class="text-xs text-teks-sekunder">{{ $p->kunci }}</div></td>
                            {{-- Unit --}}
                            <td>{{ $p->unit ?? '–' }}</td>
                            {{-- Jumlah --}}
                            <td class="text-right tabular-nums font-semibold text-rusak">{{ $p->total }}</td>
                            {{-- Terakhir --}}
                            <td class="whitespace-nowrap">{{ Format::tanggalJam(\Illuminate\Support\Carbon::parse($p->terakhir)) }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="4" class="py-8 text-center text-teks-sekunder">Tidak ada pelaku berulang.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>

            {{-- PC berulang (IP) --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h3 class="px-5 pt-5 text-base font-bold">PC berulang <span class="text-sm font-normal text-teks-sekunder">(IP sama ≥ 2 kasus, {{ $laporan->periode->sejakAwalTahun()->nama() }})</span></h3>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- IP --}}
                        <th>PC / IP</th>
                        {{-- Unit --}}
                        <th>Unit</th>
                        {{-- Orang --}}
                        <th class="text-right">Orang</th>
                        {{-- Jumlah --}}
                        <th class="text-right">Kasus</th>
                    </x-slot>
                    {{-- Satu baris per IP --}}
                    @forelse ($ipBerulang as $p)
                        <tr>
                            {{-- Nama perangkat + IP --}}
                            <td>{{ $p->nama ?? '–' }}<div class="font-mono text-xs text-teks-sekunder">{{ $p->kunci }}</div></td>
                            {{-- Unit --}}
                            <td>{{ $p->unit ?? '–' }}</td>
                            {{-- Orang berbeda --}}
                            <td class="text-right tabular-nums">{{ $p->orang }}</td>
                            {{-- Jumlah --}}
                            <td class="text-right tabular-nums font-semibold text-rusak">{{ $p->total }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="4" class="py-8 text-center text-teks-sekunder">Tidak ada PC berulang.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>
        </div>

        {{-- Daftar kasus periode ini --}}
        <x-kartu :padding="false">
            {{-- Judul --}}
            <h3 class="px-5 pt-5 text-base font-bold">Daftar kasus <span class="text-sm font-normal text-teks-sekunder">({{ $daftarKasus->count() }})</span></h3>
            {{-- Tabel dibatasi tinggi --}}
            <div class="max-h-[520px] overflow-y-auto">
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Waktu --}}
                        <th>Ditindak</th>
                        {{-- PC --}}
                        <th>PC</th>
                        {{-- Temuan --}}
                        <th>Temuan</th>
                        {{-- Pelaku --}}
                        <th>Pelaku</th>
                        {{-- Status --}}
                        <th>Status</th>
                    </x-slot>
                    {{-- Satu baris per kasus --}}
                    @forelse ($daftarKasus as $c)
                        <tr>
                            {{-- Waktu + tindakan --}}
                            <td class="whitespace-nowrap">{{ Format::tanggalJam($c->ditindak_at) }}<div class="text-xs text-teks-sekunder">{{ $c->label_tindakan }}</div></td>
                            {{-- Nama perangkat + IP --}}
                            <td>{{ $c->nama_perangkat ?? '–' }}<div class="font-mono text-xs text-teks-sekunder">{{ $c->alamat_ip }}</div></td>
                            {{-- Temuan (dipotong) --}}
                            <td class="max-w-[320px] text-[13px]">{{ \Illuminate\Support\Str::limit($c->temuan ?? '–', 140) }}</td>
                            {{-- Nama + unit --}}
                            <td>{{ $c->nama ?? '–' }}<div class="text-xs text-teks-sekunder">{{ $c->unit?->nama }}</div></td>
                            {{-- Status, menaut ke detail kasus kalau boleh lihat --}}
                            <td>
                                @akses('penyalahgunaan', 'lihat')
                                    <a href="{{ route('penyalahgunaan.show', $c->id) }}"><x-badge :warna="$c->warna_status">{{ $c->label_status }}</x-badge></a>
                                @else
                                    <x-badge :warna="$c->warna_status">{{ $c->label_status }}</x-badge>
                                @endakses
                            </td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="5" class="py-8 text-center text-teks-sekunder">Tidak ada kasus periode ini.</td></tr>
                    @endforelse
                </x-tabel>
            </div>
        </x-kartu>

        {{-- ===== Bagian 2: Perangkat jaringan ===== --}}
        <h2 class="-mb-2 mt-2 text-sm font-bold uppercase tracking-wide text-teks-sekunder">2. Inventaris perangkat jaringan <span class="normal-case">(keadaan saat ini)</span></h2>
        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Rekap per kategori --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h3 class="px-5 pt-5 text-base font-bold">Per kategori</h3>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Kategori --}}
                        <th>Kategori</th>
                        {{-- Aktif --}}
                        <th class="text-right">Aktif</th>
                        {{-- Online --}}
                        <th class="text-right">Online</th>
                        {{-- Offline --}}
                        <th class="text-right">Offline</th>
                    </x-slot>
                    {{-- Satu baris per kategori --}}
                    @forelse ($rekapPerangkat as $r)
                        <tr>
                            {{-- Label --}}
                            <td>{{ $r->label }}</td>
                            {{-- Aktif --}}
                            <td class="text-right tabular-nums font-semibold">{{ $r->aktif }}</td>
                            {{-- Online --}}
                            <td class="text-right tabular-nums text-selesai">{{ $r->online }}</td>
                            {{-- Offline --}}
                            <td class="text-right tabular-nums {{ $r->offline ? 'font-semibold text-rusak' : '' }}">{{ $r->offline }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="4" class="py-8 text-center text-teks-sekunder">Belum ada perangkat jaringan.</td></tr>
                    @endforelse
                </x-tabel>
                {{-- Catatan --}}
                <p class="px-5 pb-4 text-xs text-teks-sekunder">Status = hasil cek terakhir lewat tombol di menu Monitoring (tidak ada pengecekan otomatis).</p>
            </x-kartu>

            {{-- Daftar perangkat --}}
            <x-kartu :padding="false" class="xl:col-span-2">
                {{-- Judul --}}
                <h3 class="px-5 pt-5 text-base font-bold">Daftar perangkat <span class="text-sm font-normal text-teks-sekunder">({{ $daftarPerangkat->count() }})</span></h3>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Nama --}}
                        <th>Perangkat</th>
                        {{-- Kategori --}}
                        <th>Kategori</th>
                        {{-- Unit --}}
                        <th>Unit / aset</th>
                        {{-- Status --}}
                        <th>Status</th>
                    </x-slot>
                    {{-- Satu baris per perangkat --}}
                    @forelse ($daftarPerangkat as $d)
                        <tr class="{{ $d->is_active ? '' : 'opacity-60' }}">
                            {{-- Nama + IP --}}
                            <td>{{ $d->nama }}<div class="font-mono text-xs text-teks-sekunder">{{ $d->alamat_ip }}</div></td>
                            {{-- Kategori --}}
                            <td>{{ $d->label_kategori }}</td>
                            {{-- Unit + aset --}}
                            <td>{{ $d->unit?->nama ?? '–' }}<div class="text-xs text-teks-sekunder">{{ $d->asset?->kode_asset }}</div></td>
                            {{-- Status --}}
                            <td>@if ($d->is_active)<x-badge :warna="$d->warna_status">{{ $d->label_status }}</x-badge>@else<x-badge warna="netral">Nonaktif</x-badge>@endif</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="4" class="py-8 text-center text-teks-sekunder">Belum ada perangkat jaringan.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>
        </div>

        {{-- ===== Bagian 3: Voucher hotspot ===== --}}
        <h2 class="-mb-2 mt-2 text-sm font-bold uppercase tracking-wide text-teks-sekunder">3. Voucher hotspot</h2>
        <x-kartu>
            <div class="flex flex-wrap items-center gap-x-8 gap-y-3 text-sm">
                {{-- Total --}}
                <div><span class="text-2xl font-bold tabular-nums">{{ $voucher['total'] }}</span> <span class="text-teks-sekunder">voucher dibuat</span></div>
                {{-- Terpakai --}}
                <div><span class="text-2xl font-bold tabular-nums">{{ $voucher['terpakai'] }}</span> <span class="text-teks-sekunder">sudah dipakai</span></div>
                {{-- Per profil --}}
                @foreach ($voucherPerProfil as $p)
                    <div><span class="font-semibold tabular-nums">{{ $p->total }}</span> <span class="text-teks-sekunder">{{ $p->profil }}</span></div>
                @endforeach
                {{-- Tautan ke laporan lengkap --}}
                @akses('laporan_voucher', 'lihat')
                    <a href="{{ route('laporan.voucher', $laporan->periode->parameter()) }}" class="ml-auto font-semibold text-aksen hover:underline">Laporan voucher lengkap →</a>
                @endakses
            </div>
        </x-kartu>
    </div>
</x-app-layout>
