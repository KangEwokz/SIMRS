{{-- Halaman Laporan Maintenance (dulu "laporan bulanan", sesuai mockup Laporan). Semua rekap memakai filter bulan yang sama --}}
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

    // Konfigurasi Chart.js: grafik batang total per bulan (bulan terpilih tosca tua, lainnya tosca muda)
    $grafikBulanan = [
        // Jenis grafik batang
        'type' => 'bar',
        // Data grafik
        'data' => [
            // Label sumbu X: nama bulan
            'labels' => $namaBulan,
            // Satu kumpulan data
            'datasets' => [[
                // Nama data (tampil di tooltip)
                'label' => 'Jumlah tiket',
                // Nilai Jan–Des
                'data' => $perBulan->values()->all(),
                // Warna per batang
                'backgroundColor' => $perBulan->keys()->map(fn ($b) => $b === $laporan->bulan ? '#0F6E66' : '#A9CFC9')->all(),
                // Sudut tegas supaya bentuk balok 3D rapi (sisi atas & samping digambar plugin batang3d)
                'borderRadius' => 0,
                // Lebar batang maksimal 48px
                'maxBarThickness' => 48,
            ]],
        ],
        // Pengaturan tampilan
        'options' => [
            // Tinggi mengikuti wadah
            'maintainAspectRatio' => false,
            // Ruang di atas untuk angka + sisi atas balok, ruang kanan untuk sisi samping balok terakhir
            'layout' => ['padding' => ['top' => 32, 'right' => 10]],
            // Plugin: tanpa legenda, angka di atas batang, batang 3D (resources/js/app.js)
            'plugins' => ['legend' => ['display' => false], 'labelNilai' => ['tampil' => true], 'batang3d' => ['tampil' => true]],
            // Sumbu
            'scales' => [
                // Sumbu Y mulai dari 0, angka bulat, garis tipis
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => '#EEF2F4']],
                // Sumbu X tanpa garis
                'x' => ['grid' => ['display' => false]],
            ],
        ],
    ];

    // Konfigurasi Chart.js: batang bertumpuk horizontal per kategori (seperti mockup)
    $grafikKategori = [
        // Jenis grafik batang
        'type' => 'bar',
        // Data: satu kumpulan data per kategori, semuanya di satu baris
        'data' => [
            // Satu baris tanpa label
            'labels' => [''],
            // Satu dataset per kategori
            'datasets' => $perKategori->values()->map(fn ($k, $i) => [
                // Nama kategori
                'label' => $k->nama,
                // Jumlah tiket
                'data' => [$k->jumlah],
                // Warna kategori
                'backgroundColor' => $warnaKategori[$i % 7],
            ])->all(),
        ],
        // Pengaturan tampilan
        'options' => [
            // Batang horizontal
            'indexAxis' => 'y',
            // Tinggi mengikuti wadah
            'maintainAspectRatio' => false,
            // Ruang di atas & kanan untuk sisi atas dan sisi ujung balok 3D
            'layout' => ['padding' => ['top' => 8, 'right' => 8]],
            // Legenda dibuat sendiri dengan HTML di bawah grafik; batang 3D (resources/js/app.js)
            'plugins' => ['legend' => ['display' => false], 'batang3d' => ['tampil' => true]],
            // Sumbu disembunyikan, ditumpuk
            'scales' => ['x' => ['stacked' => true, 'display' => false, 'max' => max(1, $total)], 'y' => ['stacked' => true, 'display' => false]],
        ],
    ];
@endphp
<x-app-layout>
    {{-- Judul: "Laporan Maintenance Oktober 2026" --}}
    <x-slot name="judul">Laporan Maintenance {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Maintenance</x-slot>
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
        @akses('laporan', 'ekspor')
            <x-secondary-button :href="Route::has('laporan.maintenance.excel') ? route('laporan.maintenance.excel', ['bulan' => $laporan->bulan, 'tahun' => $laporan->tahun]) : '#'">Ekspor Excel</x-secondary-button>
        @endakses
        {{-- Cetak PDF (langkah 3.4) --}}
        @akses('laporan', 'cetak')
            <x-primary-button :href="Route::has('laporan.maintenance.pdf') ? route('laporan.maintenance.pdf', ['bulan' => $laporan->bulan, 'tahun' => $laporan->tahun]) : '#'" target="_blank">Cetak PDF</x-primary-button>
        @endakses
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
        <x-kartu class="kartu-3d">
            {{-- Judul --}}
            <h2 class="mb-4 text-base font-bold">Total perbaikan per bulan, {{ $laporan->tahun }}</h2>
            {{-- Grafik batang Chart.js (dibuat oleh komponen Alpine "grafik" di resources/js/app.js) --}}
            <div x-data="grafik(@js($grafikBulanan))" class="relative h-64">
                {{-- Kanvas grafik; aria-label berisi angka untuk pembaca layar --}}
                <canvas x-ref="kanvas" role="img" aria-label="Total per bulan: {{ $perBulan->map(fn ($j, $b) => $namaBulan[$b - 1].' '.$j)->implode(', ') }}"></canvas>
            </div>
            {{-- Catatan grafik --}}
            <p class="mt-3 text-xs text-teks-sekunder">{{ $laporan->awal->translatedFormat('F') }} = bulan terpilih (warna tua).</p>
        </x-kartu>

        {{-- Empat kartu rekap dalam grid 2 kolom --}}
        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Rekap per unit --}}
            <x-kartu class="kartu-3d">
                {{-- Judul --}}
                <h2 class="text-base font-bold">Per unit pemanggil</h2>
                {{-- Keterangan jumlah unit dan total --}}
                <p class="mb-4 mt-1 text-[13px] text-teks-sekunder">{{ $perUnit->count() }} unit · total {{ $perUnit->sum('jumlah') }}</p>
                {{-- Daftar batang --}}
                <x-laporan.batang :data="$perUnit" />
            </x-kartu>

            {{-- Rekap per perangkat --}}
            <x-kartu class="kartu-3d">
                {{-- Judul --}}
                <h2 class="text-base font-bold">Per perangkat</h2>
                {{-- Keterangan --}}
                <p class="mb-4 mt-1 text-[13px] text-teks-sekunder">{{ $perPerangkat->count() }} jenis · total {{ $perPerangkat->sum('jumlah') }}</p>
                {{-- Daftar batang --}}
                <x-laporan.batang :data="$perPerangkat" />
            </x-kartu>

            {{-- Rekap per kategori --}}
            <x-kartu class="kartu-3d">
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
                {{-- Batang bertumpuk per kategori (Chart.js) --}}
                <div x-data="grafik(@js($grafikKategori))" class="relative h-12">
                    {{-- Kanvas grafik; aria-label berisi angka untuk pembaca layar --}}
                    <canvas x-ref="kanvas" role="img" aria-label="{{ $perKategori->map(fn ($k) => $k->nama.' '.$k->jumlah)->implode(', ') }}"></canvas>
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
            <x-kartu class="kartu-3d">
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
