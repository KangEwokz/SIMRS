{{-- Halaman laporan bulanan maintenance (sesuai mockup Laporan). Semua rekap memakai filter bulan yang sama --}}
@use('App\Support\Format')
@php
    // Total tiket bulan ini (dipakai di beberapa kartu)
    $total = $ringkasan['total'];
    // Selisih dengan bulan lalu
    $selisih = $total - $ringkasan['totalBulanLalu'];
    // Nama bulan lalu, mis. "September"
    $namaBulanLalu = $laporan->awal->copy()->subMonth()->translatedFormat('F');
    // Warna kategori (urut dari kategori terbanyak)
    $warnaKategori = ['#0F6E66', '#C25E0F', '#5B8FD9', '#8A9AA5', '#7A5BB5', '#2F8F4E', '#B8860B'];
    // Nama bulan pendek untuk grafik per bulan
    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
@endphp
<x-app-layout>
    {{-- Judul: "Laporan Oktober 2026" --}}
    <x-slot name="judul">Laporan {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Laporan › Rekap bulanan maintenance</x-slot>
    {{-- Aksi: pilih bulan + tahun, ekspor Excel, cetak PDF --}}
    <x-slot name="aksi">
        {{-- Form pilih periode, langsung dikirim saat pilihan berubah --}}
        <form method="GET" class="flex flex-wrap items-center gap-2.5">
            {{-- Pilihan bulan --}}
            <label class="flex items-center gap-2 text-[13px] text-teks-sekunder">
                {{-- Label --}}
                Bulan
                {{-- Dropdown bulan --}}
                <x-select name="bulan" onchange="this.form.submit()">
                    {{-- 12 bulan --}}
                    @foreach (range(1, 12) as $b)
                        {{-- Satu bulan, nama lengkap --}}
                        <option value="{{ $b }}" @selected($laporan->bulan === $b)>{{ \Illuminate\Support\Carbon::create(2000, $b, 1)->translatedFormat('F') }}</option>
                    @endforeach
                </x-select>
            </label>
            {{-- Pilihan tahun --}}
            <label class="flex items-center gap-2 text-[13px] text-teks-sekunder">
                {{-- Label --}}
                Tahun
                {{-- Dropdown tahun --}}
                <x-select name="tahun" onchange="this.form.submit()">
                    {{-- Tahun yang punya data --}}
                    @foreach ($pilihanTahun as $t)
                        {{-- Satu tahun --}}
                        <option value="{{ $t }}" @selected($laporan->tahun === $t)>{{ $t }}</option>
                    @endforeach
                </x-select>
            </label>
        </form>
        {{-- Ekspor Excel (langkah 3.3) --}}
        <x-secondary-button :href="Route::has('laporan.excel') ? route('laporan.excel', ['bulan' => $laporan->bulan, 'tahun' => $laporan->tahun]) : '#'">Ekspor Excel</x-secondary-button>
        {{-- Cetak PDF (langkah 3.4) --}}
        <x-primary-button :href="Route::has('laporan.pdf') ? route('laporan.pdf', ['bulan' => $laporan->bulan, 'tahun' => $laporan->tahun]) : '#'" target="_blank">Cetak PDF</x-primary-button>
    </x-slot>

    {{-- Isi halaman disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Empat kartu ringkasan --}}
        <section aria-label="Ringkasan bulan" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Total perbaikan + perbandingan bulan lalu --}}
            <x-kpi label="Total perbaikan" :keterangan="$namaBulanLalu.': '.$ringkasan['totalBulanLalu'].' ('.($selisih >= 0 ? '+' : '').$selisih.')'">{{ $total }}</x-kpi>
            {{-- Selesai + persen --}}
            <x-kpi label="Selesai" :keterangan="$ringkasan['dikerjakan'].' dikerjakan · '.$ringkasan['antri'].' antri'">{{ $ringkasan['selesai'] }} <span class="text-base font-semibold text-selesai">{{ $ringkasan['persenSelesai'] }}%</span></x-kpi>
            {{-- Rata-rata respon --}}
            <x-kpi label="Rata-rata respon" keterangan="panggil → mulai">{{ Format::durasi($ringkasan['rataRespon']) }}</x-kpi>
            {{-- Rata-rata penyelesaian --}}
            <x-kpi label="Rata-rata penyelesaian" keterangan="mulai → selesai">{{ Format::durasi($ringkasan['rataSelesai']) }}</x-kpi>
        </section>

        {{-- Total perbaikan per bulan dalam setahun --}}
        <x-kartu>
            {{-- Judul --}}
            <h2 class="mb-4 text-base font-bold">Total perbaikan per bulan, {{ $laporan->tahun }}</h2>
            {{-- Isi grafik (langkah 3.2 memakai Chart.js) --}}
            <div id="grafik-bulanan">
                {{-- Sementara: angka per bulan --}}
                <div class="grid grid-cols-6 gap-2 text-center text-sm sm:grid-cols-12">
                    {{-- Ulangi 12 bulan --}}
                    @foreach ($perBulan as $b => $jumlah)
                        {{-- Satu bulan; bulan terpilih ditebalkan --}}
                        <div class="rounded-lg py-2 {{ $b === $laporan->bulan ? 'bg-aksen-tint font-bold text-aksen' : 'bg-latar' }}">
                            {{-- Nama bulan --}}
                            <p class="text-xs text-teks-sekunder">{{ $namaBulan[$b - 1] }}</p>
                            {{-- Jumlah --}}
                            <p class="tabular-nums">{{ $jumlah }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-kartu>

        {{-- Empat kartu rekap dalam grid 2 kolom --}}
        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Rekap per unit --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Per unit pemanggil</h2>
                {{-- Keterangan jumlah unit dan total --}}
                <p class="mb-4 mt-1 text-[13px] text-teks-sekunder">{{ $perUnit->count() }} unit · total {{ $perUnit->sum('jumlah') }}</p>
                {{-- Daftar batang --}}
                <x-laporan.batang :data="$perUnit" />
            </x-kartu>

            {{-- Rekap per perangkat --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Per perangkat</h2>
                {{-- Keterangan --}}
                <p class="mb-4 mt-1 text-[13px] text-teks-sekunder">{{ $perPerangkat->count() }} jenis · total {{ $perPerangkat->sum('jumlah') }}</p>
                {{-- Daftar batang --}}
                <x-laporan.batang :data="$perPerangkat" />
            </x-kartu>

            {{-- Rekap per kategori --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Per kategori perbaikan</h2>
                {{-- Kategori terbanyak --}}
                <p class="mb-4 mt-1 text-[13px] text-teks-sekunder">
                    @if ($perKategori->isNotEmpty())
                        {{ $perKategori->first()->nama }} paling banyak: {{ $perKategori->first()->jumlah }} dari {{ $total }} ({{ round($perKategori->first()->jumlah / max(1, $total) * 100) }}%)
                    @else
                        Tidak ada data.
                    @endif
                </p>
                {{-- Batang bertumpuk per kategori (grafik Chart.js di langkah 3.2) --}}
                <div id="grafik-kategori" class="flex h-7 gap-0.5 overflow-hidden rounded-md" role="img" aria-label="{{ $perKategori->map(fn ($k) => $k->nama.' '.$k->jumlah)->implode(', ') }}">
                    {{-- Satu potongan per kategori --}}
                    @foreach ($perKategori as $i => $k)
                        {{-- Lebar sesuai persen --}}
                        <div style="width: {{ $k->jumlah / max(1, $total) * 100 }}%; background: {{ $warnaKategori[$i % 7] }}"></div>
                    @endforeach
                </div>
                {{-- Keterangan warna --}}
                <div class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                    {{-- Satu keterangan per kategori --}}
                    @foreach ($perKategori as $i => $k)
                        <div class="flex items-center gap-2.5 text-[13px]">
                            {{-- Kotak warna --}}
                            <span class="size-3 shrink-0 rounded-[3px]" style="background: {{ $warnaKategori[$i % 7] }}"></span>
                            {{-- Nama --}}
                            <span class="flex-1">{{ $k->nama }}</span>
                            {{-- Jumlah --}}
                            <span class="font-semibold tabular-nums">{{ $k->jumlah }}</span>
                            {{-- Persen --}}
                            <span class="w-10 text-right tabular-nums text-teks-sekunder">{{ round($k->jumlah / max(1, $total) * 100) }}%</span>
                        </div>
                    @endforeach
                </div>
            </x-kartu>

            {{-- Rekap per petugas, status, dan jenis proses --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Per petugas &amp; status</h2>
                {{-- Keterangan --}}
                <p class="mb-4 mt-1 text-[13px] text-teks-sekunder">Total sama dengan rekap lain: {{ $perPetugas->sum('jumlah') }}</p>
                {{-- Daftar batang petugas --}}
                <x-laporan.batang :data="$perPetugas" />
                {{-- Jumlah per status --}}
                <div class="mt-4 flex flex-wrap gap-2.5 border-t border-garis-tipis pt-4">
                    {{-- Ulangi status --}}
                    @foreach (\App\Enums\StatusTiket::cases() as $s)
                        {{-- Pil status: abu kalau nol --}}
                        <x-badge :warna="$perStatus[$s->value] ? $s->warna() : 'netral'" class="px-3! py-1.5! text-[13px]!">{{ $s->label() }} {{ $perStatus[$s->value] }}</x-badge>
                    @endforeach
                </div>
                {{-- Jumlah per jenis proses --}}
                <div class="mt-2.5 flex flex-wrap gap-2.5">
                    {{-- Ulangi jenis proses --}}
                    @foreach ($perJenisProses as $label => $jumlah)
                        {{-- Pil abu --}}
                        <span class="rounded-full bg-latar-tab px-3 py-1.5 text-[13px] text-teks-menu">{{ $label }} {{ $jumlah }}</span>
                    @endforeach
                </div>
            </x-kartu>
        </div>

        {{-- Top 10 aset paling sering diperbaiki --}}
        <x-kartu :padding="false">
            {{-- Judul --}}
            <div class="border-b border-garis px-5 py-4">
                {{-- Judul kartu --}}
                <h2 class="text-base font-bold">Top 10 aset paling sering diperbaiki</h2>
            </div>
            {{-- Tabel aset --}}
            <x-tabel class="min-w-[560px]">
                {{-- Judul kolom --}}
                <x-slot name="kepala">
                    {{-- Peringkat --}}
                    <th class="w-12">#</th>
                    {{-- Kode aset --}}
                    <th>Kode aset</th>
                    {{-- Jenis dan merk --}}
                    <th>Aset</th>
                    {{-- Unit --}}
                    <th>Unit</th>
                    {{-- Jumlah tiket --}}
                    <th class="text-right">Jumlah tiket</th>
                </x-slot>
                {{-- Satu baris per aset --}}
                @forelse ($topAset as $i => $aset)
                    <tr>
                        {{-- Peringkat --}}
                        <td class="tabular-nums text-teks-sekunder">{{ $i + 1 }}</td>
                        {{-- Kode --}}
                        <td class="font-semibold">{{ $aset->kode_asset }}</td>
                        {{-- Jenis + merk --}}
                        <td>{{ $aset->jenis }} {{ $aset->merk }}</td>
                        {{-- Unit --}}
                        <td>{{ $aset->unit }}</td>
                        {{-- Jumlah --}}
                        <td class="text-right font-semibold tabular-nums">{{ $aset->jumlah }}</td>
                    </tr>
                @empty
                    {{-- Tidak ada tiket beraset bulan ini --}}
                    <tr><td colspan="5" class="py-8 text-center text-teks-sekunder">Tidak ada tiket yang terhubung ke aset bulan ini.</td></tr>
                @endforelse
            </x-tabel>
        </x-kartu>

        {{-- Info isi ekspor + tautan ke daftar tiket --}}
        <section class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-aksen-tint px-5 py-4">
            {{-- Penjelasan --}}
            <p class="max-w-3xl text-sm text-aksen-hover">PDF berisi ringkasan dan grafik di halaman 1, lalu daftar {{ $total }} tiket sebagai lampiran, dengan kolom tanda tangan Dibuat oleh dan Diketahui oleh. Excel berisi satu sheet per rekap ditambah daftar tiket.</p>
            {{-- Ke daftar tiket bulan ini --}}
            <a href="{{ route('tiket.index', ['bulan' => $laporan->awal->format('Y-m')]) }}" class="inline-flex h-11 items-center rounded-[10px] border border-aksen bg-white px-4 text-sm font-semibold text-aksen hover:bg-aksen-tint">Lihat daftar {{ $total }} tiket</a>
        </section>
    </div>
</x-app-layout>
