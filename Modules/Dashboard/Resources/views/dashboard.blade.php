{{-- Halaman Dashboard (sesuai mockup): 4 kartu ringkasan, tiket terbaru, checklist jadwal berjalan, kontrak, agenda, program kerja --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul besar di header. Breadcrumb tidak dikirim, jadi header menampilkan tanggal + jadwal morning check --}}
    <x-slot name="judul">Dashboard</x-slot>

    {{-- Aksi di kanan header: cari tiket + tiket baru --}}
    <x-slot name="aksi">
        {{-- Cari tiket di semua bulan --}}
        <form method="GET" action="{{ route('tiket.index') }}" role="search">
            {{-- Semua bulan --}}
            <input type="hidden" name="bulan" value="">
            {{-- Kotak cari bergaya mockup --}}
            <label class="flex h-11 min-w-[260px] items-center gap-2 rounded-[10px] border border-garis-input bg-[#F9FBFB] px-3.5">
                {{-- Ikon kaca pembesar --}}
                <svg class="size-4 shrink-0 text-teks-sekunder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-3.5-3.5"></path></svg>
                {{-- Label pembaca layar --}}
                <span class="sr-only">Cari tiket</span>
                {{-- Input cari --}}
                <input type="search" name="cari" placeholder="Cari tiket (no. reg / masalah)…" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm focus:ring-0">
            </label>
        </form>
        {{-- Tiket baru --}}
        @akses('tiket', 'tambah')
            <x-primary-button :href="route('tiket.create')">+ Tiket baru</x-primary-button>
        @endakses
    </x-slot>

    {{-- Isi dashboard ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Empat kartu ringkasan --}}
        <section aria-label="Ringkasan" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Tiket bulan ini --}}
            <x-kpi ikon="tiket" :label="'Tiket '.$namaBulan" :keterangan="$namaBulanLalu.': '.$ringkasan['totalBulanLalu'].' tiket'">{{ $ringkasan['total'] }}</x-kpi>
            {{-- Belum selesai (semua bulan) --}}
            <x-kpi ikon="menunggu" warna="oranye" label="Belum selesai" :keterangan="$belumSelesai['dikerjakan'].' dikerjakan · '.$belumSelesai['antri'].' antri'"><span class="{{ array_sum($belumSelesai) ? 'text-[#B4530A]' : '' }}">{{ array_sum($belumSelesai) }}</span></x-kpi>
            {{-- Rata-rata respon bulan ini --}}
            <x-kpi ikon="jam" warna="biru" label="Rata-rata waktu respon" keterangan="panggil → mulai dikerjakan">{{ Format::durasi($ringkasan['rataRespon']) }}</x-kpi>
            {{-- Checklist jadwal berjalan (tanpa jadwal aktif: tanda —) --}}
            <x-kpi ikon="rutin" warna="hijau" :label="'Checklist '.($jadwal ? strtolower($jadwal->label()) : '—')" :keterangan="$jadwal ? 'jadwal '.strtolower($jadwal->label()).' '.$jadwal->labelJam() : 'belum ada jadwal aktif'">{{ $catatan->where('status', 'selesai')->count() }}<span class="text-lg text-teks-sekunder">/{{ $items->count() }}</span></x-kpi>
        </section>

        {{-- Ringkasan jaringan (Tahap 9.5): hanya tampil kalau boleh melihat Monitoring / Penyalahgunaan Internet --}}
        @if ($jaringan['perangkat'] || $jaringan['penyalahgunaan'])
            <section aria-label="Jaringan" class="grid gap-4 sm:grid-cols-2">
                {{-- Status perangkat jaringan (hasil pemantauan terakhir, tanpa SSH saat dashboard dibuka) --}}
                @if ($jaringan['perangkat'])
                    <a href="{{ route('monitoring.index') }}" class="kartu-3d kartu-3d-klik flex items-center gap-4 rounded-xl border border-garis bg-white p-5">
                        {{-- Ubin ikon --}}
                        <span @class(['ubin-3d inline-flex size-11 shrink-0 items-center justify-center rounded-[10px]', 'ubin-3d-oranye' => $jaringan['perangkat']['offline'] > 0])><x-ikon nama="monitoring" class="size-5" /></span>
                        {{-- Teks --}}
                        <span class="min-w-0">
                            {{-- Label --}}
                            <span class="block text-[13px] text-teks-sekunder">Perangkat jaringan</span>
                            {{-- Angka --}}
                            <span class="block text-2xl font-bold tabular-nums">{{ $jaringan['perangkat']['online'] }} online <span @class(['text-base font-semibold', 'text-rusak' => $jaringan['perangkat']['offline'], 'text-teks-sekunder' => ! $jaringan['perangkat']['offline']])>· {{ $jaringan['perangkat']['offline'] }} offline</span></span>
                            {{-- Keterangan --}}
                            <span class="block text-[13px] text-teks-sekunder">{{ $jaringan['perangkat']['belum'] ? $jaringan['perangkat']['belum'].' belum dicek · ' : '' }}buka Monitoring ›</span>
                        </span>
                    </a>
                @endif
                {{-- Kasus penyalahgunaan internet yang belum dibuka --}}
                @if ($jaringan['penyalahgunaan'])
                    <a href="{{ route('penyalahgunaan.index') }}" class="kartu-3d kartu-3d-klik flex items-center gap-4 rounded-xl border border-garis bg-white p-5">
                        {{-- Ubin ikon --}}
                        <span @class(['ubin-3d inline-flex size-11 shrink-0 items-center justify-center rounded-[10px]', 'ubin-3d-oranye' => $jaringan['penyalahgunaan']['aktif'] > 0])><x-ikon nama="blokir" class="size-5" /></span>
                        {{-- Teks --}}
                        <span class="min-w-0">
                            {{-- Label --}}
                            <span class="block text-[13px] text-teks-sekunder">Penyalahgunaan internet</span>
                            {{-- Angka --}}
                            <span class="block text-2xl font-bold tabular-nums"><span @class(['text-rusak' => $jaringan['penyalahgunaan']['aktif']])>{{ $jaringan['penyalahgunaan']['aktif'] }}</span> terkunci <span class="text-base font-semibold text-teks-sekunder">· {{ $jaringan['penyalahgunaan']['terverifikasi'] }} siap dibuka</span></span>
                            {{-- Keterangan --}}
                            <span class="block text-[13px] text-teks-sekunder">PC yang layarnya dikunci / diblokir ›</span>
                        </span>
                    </a>
                @endif
            </section>
        @endif

        {{-- Inventory Assets Overview (8 Des 2026): perangkat kondisi BAIK per jenis dari Asset per Unit (1 komputer = 1 set) + total per item per kondisi dari Asset IT --}}
        <section class="kartu-3d rounded-xl border border-garis bg-white px-5 py-[18px]">
            {{-- Judul + tautan --}}
            <div class="mb-3 flex items-center justify-between">
                {{-- Judul: perangkat kondisi baik di unit kerja --}}
                <h2 class="text-base font-bold">Inventory Assets Overview <span class="ml-1 text-sm font-normal text-teks-sekunder">perangkat kondisi baik di unit kerja</span></h2>
                {{-- Ke halaman asset per unit --}}
                <a href="{{ route('asset-unit.index') }}" class="text-sm font-semibold text-aksen hover:underline">Asset per unit</a>
            </div>
            {{-- Grid kotak per kategori --}}
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-7">
                {{-- Satu kotak per jenis perangkat kondisi baik (Komputer = jumlah set) --}}
                @foreach ($inventaris as $kategori => $jumlah)
                    {{-- Klik membuka daftar Asset IT berkondisi baik dengan jenis ini (Komputer = CPU). Kartu 3D yang terangkat saat disentuh kursor --}}
                    <a href="{{ route('asset.index', ['status' => 'aktif', 'cari' => $kategori === 'Komputer' ? 'CPU' : $kategori]) }}" class="kartu-3d kartu-3d-klik flex items-center gap-3 rounded-[10px] border border-garis bg-white p-3.5 hover:border-aksen">
                        {{-- Ubin ikon 3D sesuai kategori (Komputer memakai ikon monitor) --}}
                        <span class="ubin-3d inline-flex size-9 shrink-0 items-center justify-center rounded-lg">
                            {{-- Nama ikon dari nama kategori, mis. "Mini PC" → minipc --}}
                            <x-ikon :nama="$kategori === 'Komputer' ? 'asset' : str_replace(' ', '', strtolower($kategori))" class="size-[18px]" />
                        </span>
                        {{-- Nama + jumlah --}}
                        <span class="min-w-0">
                            {{-- Nama kategori --}}
                            <span class="block truncate text-[13px] text-teks-sekunder">{{ $kategori }}</span>
                            {{-- Jumlah aset --}}
                            <span class="block text-2xl font-bold leading-tight tabular-nums">{{ $jumlah }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
            {{-- Total per item (semua barang, sumber Asset IT) --}}
            <p class="mt-3 border-t border-garis pt-3 text-[13px] text-teks-sekunder">
                <a href="{{ route('asset.index') }}" class="font-semibold text-aksen hover:underline">Asset IT per item</a>:
                Baik <strong class="tabular-nums text-teks">{{ $totalItem->baik }}</strong> ·
                Rusak <strong class="tabular-nums text-rusak">{{ $totalItem->rusak }}</strong> ·
                Cadangan <strong class="tabular-nums text-teks">{{ $totalItem->cadangan }}</strong> =
                <strong class="tabular-nums text-teks">{{ $totalItem->total }}</strong> item
            </p>
        </section>

        {{-- Baris Tiket terbaru (kiri) dan Checklist jadwal berjalan (kanan) dengan tinggi sejajar --}}
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
            {{-- Kartu tiket terbaru --}}
            <section class="kartu-3d flex flex-col rounded-xl border border-garis bg-white">
                {{-- Kepala kartu --}}
                <div class="flex items-center justify-between border-b border-garis px-5 py-[18px]">
                    {{-- Judul --}}
                    <h2 class="text-base font-bold">Tiket terbaru</h2>
                    {{-- Ke daftar tiket --}}
                    <a href="{{ route('tiket.index') }}" class="text-sm font-semibold text-aksen hover:underline">Lihat semua</a>
                </div>
                {{-- Tabel 5 tiket terbaru --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Waktu --}}
                        <th>Waktu</th>
                        {{-- Unit --}}
                        <th>Unit</th>
                        {{-- Masalah --}}
                        <th>Masalah</th>
                        {{-- Petugas --}}
                        <th>Petugas</th>
                        {{-- Status --}}
                        <th>Status</th>
                    </x-slot>
                    {{-- Satu baris per tiket --}}
                    @forelse ($tiketTerbaru as $t)
                        <tr>
                            {{-- Waktu panggil --}}
                            <td class="whitespace-nowrap tabular-nums text-teks-sekunder">{{ $t->panggil_at->translatedFormat('j M H.i') }}</td>
                            {{-- Unit --}}
                            <td class="whitespace-nowrap font-semibold">{{ $t->unit->nama }}</td>
                            {{-- Masalah + perangkat (tautan ke detail) --}}
                            <td>
                                {{-- Masalah --}}
                                <a href="{{ route('tiket.show', $t) }}" class="hover:text-aksen hover:underline">{{ $t->problem }}</a>
                                {{-- Perangkat --}}
                                <p class="mt-0.5 text-xs text-teks-sekunder">{{ $t->perangkat->nama }}</p>
                            </td>
                            {{-- Petugas --}}
                            <td class="whitespace-nowrap">{{ $t->petugas->nama }}</td>
                            {{-- Status --}}
                            <td><x-badge :warna="$t->status->warna()">{{ $t->status->label() }}</x-badge></td>
                        </tr>
                    @empty
                        {{-- Belum ada tiket --}}
                        <tr><td colspan="5" class="py-8 text-center text-teks-sekunder">Belum ada tiket.</td></tr>
                    @endforelse
                </x-tabel>
            </section>

            {{-- Checklist jadwal berjalan (sejajar dengan Tiket terbaru, tanpa kartu lain menggantung di bawahnya) --}}
            <section class="kartu-3d flex flex-col rounded-xl border border-garis bg-white">
                {{-- Kepala kartu (sejajar dengan Tiket terbaru) --}}
                <div class="flex items-center justify-between border-b border-garis px-5 py-[18px]">
                    {{-- Judul --}}
                    <h2 class="text-base font-bold">Checklist {{ $jadwal ? strtolower($jadwal->label()) : '' }}</h2>
                    {{-- Ke halaman checklist --}}
                    <a href="{{ route('rutin.index') }}" class="text-sm font-semibold text-aksen hover:underline">Buka</a>
                </div>
                {{-- Daftar item checklist --}}
                <div class="px-5 py-2">
                    {{-- Satu baris per item --}}
                    @forelse ($items as $item)
                        @php
                            // Catatan item ini (null kalau belum)
                            $c = $catatan[$item->id] ?? null;
                            // Sudah dicentang?
                            $selesai = $c && $c->status === 'selesai';
                        @endphp
                        <div @class(['flex items-start gap-3 py-2.5', 'border-t border-garis-tipis' => ! $loop->first])>
                            {{-- Ikon centang / lingkaran --}}
                            @if ($selesai)
                                <svg class="size-[22px] shrink-0" viewBox="0 0 24 24" role="img" aria-label="Selesai"><circle cx="12" cy="12" r="11" fill="#1F7A3D"></circle><path d="M7 12.5l3.2 3L17 9" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                            @else
                                <svg class="size-[22px] shrink-0" viewBox="0 0 24 24" role="img" aria-label="Belum"><circle cx="12" cy="12" r="10" fill="none" stroke="#9AA8B1" stroke-width="2"></circle></svg>
                            @endif
                            {{-- Nama item + keterangan --}}
                            <div class="min-w-0">
                                {{-- Nama item --}}
                                <p class="text-sm">{{ $item->nama }}</p>
                                {{-- Jam + petugas, atau belum dicek --}}
                                <p class="mt-0.5 text-xs text-teks-sekunder">{{ $selesai ? substr($c->jam, 0, 5).' · '.$c->petugas->nama : 'Belum dicek' }}</p>
                            </div>
                        </div>
                    @empty
                        {{-- Belum ada item --}}
                        <p class="py-6 text-center text-sm text-teks-sekunder">Belum ada item checklist.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Baris Kontrak segera berakhir (kiri) dan Agenda terdekat (kanan): sejajar 2 kolom, bentuk tabel rapi --}}
        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Tabel kontrak segera berakhir --}}
            <section class="kartu-3d flex flex-col rounded-xl border border-garis bg-white">
                {{-- Kepala kartu --}}
                <div class="flex items-center justify-between gap-3 border-b border-garis px-5 py-[18px]">
                    {{-- Judul --}}
                    <h2 class="text-base font-bold">Kontrak segera berakhir</h2>
                    {{-- Ke daftar service agreement --}}
                    <a href="{{ route('kontrak.index') }}" class="text-sm font-semibold text-aksen hover:underline">Lihat semua</a>
                </div>
                {{-- Wadah tabel (gulir samping otomatis di layar sempit, tanpa min-w besar agar pas di kartu 2 kolom) --}}
                <div class="overflow-x-auto">
                    {{-- Tabel ringkasan kontrak --}}
                    <table class="w-full border-collapse text-sm [&_th]:px-4 [&_th]:py-3 [&_th]:font-semibold [&_th:first-child]:pl-5 [&_th:last-child]:pr-5 [&_td]:px-4 [&_td]:py-3.5 [&_td:first-child]:pl-5 [&_td:last-child]:pr-5 [&_tbody_tr]:border-t [&_tbody_tr]:border-garis-tipis">
                        {{-- Judul kolom --}}
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-[0.04em] text-teks-sekunder">
                                {{-- Nama kontrak & vendor --}}
                                <th>Kontrak</th>
                                {{-- Tanggal berakhir --}}
                                <th>Berakhir</th>
                                {{-- Sisa hari --}}
                                <th class="text-right">Sisa</th>
                            </tr>
                        </thead>
                        {{-- Satu baris per kontrak --}}
                        <tbody>
                            @forelse ($kontrak as $k)
                                <tr class="transition-colors hover:bg-latar">
                                    {{-- Nama kontrak (tautan ke detail) + vendor / layanan --}}
                                    <td>
                                        {{-- Nama kontrak --}}
                                        <a href="{{ route('kontrak.show', $k) }}" class="font-semibold hover:text-aksen hover:underline">{{ $k->nama }}</a>
                                        {{-- Vendor atau layanan jika terisi --}}
                                        @if ($k->vendor || $k->layanan)
                                            <p class="mt-0.5 text-xs text-teks-sekunder">{{ collect([$k->vendor, $k->layanan])->filter()->implode(' · ') }}</p>
                                        @endif
                                    </td>
                                    {{-- Tanggal berakhir --}}
                                    <td class="whitespace-nowrap tabular-nums text-teks-sekunder">{{ Format::tanggal($k->tgl_berakhir) }}</td>
                                    {{-- Sisa hari: oranye kalau dalam masa pengingat, abu kalau masih jauh --}}
                                    <td class="whitespace-nowrap text-right">
                                        <x-badge :warna="$k->status === 'segera_habis' ? 'antri' : 'netral'">{{ $k->sisa_hari === 0 ? 'Hari ini' : $k->sisa_hari.' hari lagi' }}</x-badge>
                                    </td>
                                </tr>
                            @empty
                                {{-- Tidak ada kontrak --}}
                                <tr><td colspan="3" class="py-8 text-center text-teks-sekunder">Tidak ada kontrak aktif.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Tabel agenda terdekat --}}
            <section class="kartu-3d flex flex-col rounded-xl border border-garis bg-white">
                {{-- Kepala kartu --}}
                <div class="flex items-center justify-between gap-3 border-b border-garis px-5 py-[18px]">
                    {{-- Judul --}}
                    <h2 class="text-base font-bold">Agenda terdekat</h2>
                    {{-- Ke daftar agenda rapat --}}
                    <a href="{{ route('agenda.index') }}" class="text-sm font-semibold text-aksen hover:underline">Lihat semua</a>
                </div>
                {{-- Wadah tabel (gulir samping otomatis di layar sempit, tanpa min-w besar agar pas di kartu 2 kolom) --}}
                <div class="overflow-x-auto">
                    {{-- Tabel ringkasan agenda --}}
                    <table class="w-full border-collapse text-sm [&_th]:px-4 [&_th]:py-3 [&_th]:font-semibold [&_th:first-child]:pl-5 [&_th:last-child]:pr-5 [&_td]:px-4 [&_td]:py-3.5 [&_td:first-child]:pl-5 [&_td:last-child]:pr-5 [&_tbody_tr]:border-t [&_tbody_tr]:border-garis-tipis">
                        {{-- Judul kolom --}}
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-[0.04em] text-teks-sekunder">
                                {{-- Tanggal --}}
                                <th class="w-16">Tanggal</th>
                                {{-- Judul & tempat --}}
                                <th>Agenda</th>
                                {{-- Hari & jam --}}
                                <th class="text-right">Waktu</th>
                            </tr>
                        </thead>
                        {{-- Satu baris per agenda --}}
                        <tbody>
                            @forelse ($agenda as $a)
                                <tr class="transition-colors hover:bg-latar">
                                    {{-- Kotak tanggal tosca 3D --}}
                                    <td class="w-16 whitespace-nowrap">
                                        <div class="ubin-3d w-12 rounded-lg py-1.5 text-center">
                                            {{-- Bulan --}}
                                            <p class="text-[11px] font-semibold uppercase leading-tight">{{ $a->tanggal->translatedFormat('M') }}</p>
                                            {{-- Tanggal --}}
                                            <p class="text-lg font-bold leading-tight tabular-nums">{{ $a->tanggal->format('j') }}</p>
                                        </div>
                                    </td>
                                    {{-- Judul agenda (tautan ke detail) + tempat --}}
                                    <td>
                                        {{-- Judul --}}
                                        <a href="{{ route('agenda.show', $a) }}" class="font-semibold hover:text-aksen hover:underline">{{ $a->judul }}</a>
                                        {{-- Tempat pelaksanaan --}}
                                        <p class="mt-0.5 text-xs text-teks-sekunder">{{ $a->tempat ?: '—' }}</p>
                                    </td>
                                    {{-- Hari + jam pelaksanaan --}}
                                    <td class="whitespace-nowrap text-right">
                                        {{-- Nama hari --}}
                                        <p class="font-medium">{{ $a->tanggal->translatedFormat('l') }}</p>
                                        {{-- Jam --}}
                                        <p class="mt-0.5 text-xs tabular-nums text-teks-sekunder">{{ $a->jam_pendek }} WIB</p>
                                    </td>
                                </tr>
                            @empty
                                {{-- Tidak ada agenda --}}
                                <tr><td colspan="3" class="py-8 text-center text-teks-sekunder">Tidak ada agenda terjadwal.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Tabel Rekapitulasi Jadwal Kerja per SDM akumulasi tahun berjalan (di bawah Kontrak segera berakhir & Agenda terdekat; otomatis reset tiap ganti tahun) --}}
        <section class="kartu-3d flex flex-col rounded-xl border border-garis bg-white">
            {{-- Kepala kartu --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis px-5 py-[18px]">
                <h2 class="text-base font-bold">
                    Rekapitulasi per SDM
                    <span class="ml-1 text-sm font-normal text-teks-sekunder">Tahun {{ now()->year }}</span>
                </h2>
                <div class="inline-flex items-center gap-4">
                    @akses('jadwal_kerja', 'lihat')
                        <a href="{{ route('jadwal-kerja.index') }}" class="text-sm font-semibold text-aksen hover:underline">Kelola data</a>
                    @endakses
                    @akses('laporan_jadwal_kerja', 'lihat')
                        <a href="{{ route('laporan.jadwal-kerja', ['awal' => now()->startOfYear()->toDateString(), 'akhir' => now()->endOfYear()->toDateString()]) }}" class="text-sm font-semibold text-aksen hover:underline">Lihat laporan</a>
                    @endakses
                </div>
            </div>
            {{-- Tabel rekapitulasi per SDM (semua 4 jenis: Sakit, Cuti, Izin, Alpa langsung tampil) --}}
            <x-tabel>
                <x-slot name="kepala">
                    <th class="w-12">No.</th>
                    <th>Nama SDM</th>
                    <th class="text-right">Sakit</th>
                    <th class="text-right">Cuti</th>
                    <th class="text-right">Izin</th>
                    <th class="text-right">Alpa</th>
                    <th class="text-right">Total</th>
                </x-slot>
                @forelse ($rekapJadwalSdm as $s)
                    <tr>
                        <td class="tabular-nums text-teks-sekunder">{{ $loop->iteration }}</td>
                        <td class="font-semibold text-teks">{{ $s->nama }}</td>
                        <td class="text-right tabular-nums {{ $s->sakit ? 'font-semibold text-antri' : 'text-teks-sekunder' }}">{{ $s->sakit }}</td>
                        <td class="text-right tabular-nums {{ $s->cuti ? 'font-semibold text-dikerjakan' : 'text-teks-sekunder' }}">{{ $s->cuti }}</td>
                        <td class="text-right tabular-nums {{ $s->izin ? 'font-semibold text-aksen' : 'text-teks-sekunder' }}">{{ $s->izin }}</td>
                        <td class="text-right tabular-nums {{ $s->alpa ? 'font-semibold text-rusak' : 'text-teks-sekunder' }}">{{ $s->alpa }}</td>
                        <td class="text-right font-bold tabular-nums text-teks">{{ $s->total }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-teks-sekunder">Belum ada data SDM di Master Petugas.</td></tr>
                @endforelse
                @if ($rekapJadwalSdm->isNotEmpty())
                    <tr class="bg-latar font-bold">
                        <td colspan="2">Total</td>
                        <td class="text-right tabular-nums">{{ $ringkasanJadwal['sakit'] }}</td>
                        <td class="text-right tabular-nums">{{ $ringkasanJadwal['cuti'] }}</td>
                        <td class="text-right tabular-nums">{{ $ringkasanJadwal['izin'] }}</td>
                        <td class="text-right tabular-nums">{{ $ringkasanJadwal['alpa'] }}</td>
                        <td class="text-right tabular-nums">{{ $ringkasanJadwal['total'] }}</td>
                    </tr>
                @endif
            </x-tabel>
        </section>

        {{-- Progres program kerja tahun ini --}}
        <section class="kartu-3d rounded-xl border border-garis bg-white px-5 py-[18px]">
            {{-- Judul + tautan --}}
            <div class="mb-2 flex items-center justify-between">
                {{-- Judul --}}
                <h2 class="text-base font-bold">Program kerja {{ now()->year }}</h2>
                {{-- Ke halaman program kerja --}}
                <a href="{{ route('program-kerja.index') }}" class="text-sm font-semibold text-aksen hover:underline">Detail</a>
            </div>
            {{-- Grid program --}}
            <div class="grid gap-x-8 gap-y-2 sm:grid-cols-2 xl:grid-cols-4">
                {{-- Satu blok per program --}}
                @forelse ($program as $p)
                    <div class="py-2.5">
                        {{-- Nama + persen --}}
                        <div class="flex justify-between gap-3 text-sm">
                            {{-- Nama --}}
                            <span class="font-semibold">{{ $p->nama }}</span>
                            {{-- Persen --}}
                            <span class="tabular-nums text-teks-menu">{{ $p->progres }}%</span>
                        </div>
                        {{-- Batang progres 3D: rel cekung (rel-3d), isi seperti tabung (isi-3d) --}}
                        <div class="rel-3d mt-2 h-2.5 overflow-hidden rounded-full bg-garis-tipis"><div class="isi-3d h-full rounded-full bg-aksen" style="width: {{ $p->progres }}%"></div></div>
                        {{-- PIC --}}
                        <p class="mt-1.5 text-xs text-teks-sekunder">PIC: {{ $p->pic->nama }}</p>
                    </div>
                @empty
                    {{-- Belum ada program --}}
                    <p class="text-sm text-teks-sekunder">Belum ada program kerja tahun ini.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
