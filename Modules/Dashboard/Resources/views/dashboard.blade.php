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

        {{-- Tiket terbaru (kiri) dan kolom samping (kanan) --}}
        <div class="flex flex-wrap items-start gap-6">
            {{-- Kartu tiket terbaru --}}
            <section class="kartu-3d min-w-0 flex-[999_1_560px] rounded-xl border border-garis bg-white">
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

            {{-- Kolom samping --}}
            <div class="flex min-w-0 flex-[1_1_320px] flex-col gap-6">
                {{-- Checklist jadwal berjalan --}}
                <section class="kartu-3d rounded-xl border border-garis bg-white px-5 py-[18px]">
                    {{-- Judul + tautan --}}
                    <div class="mb-3 flex items-center justify-between">
                        {{-- Judul --}}
                        <h2 class="text-base font-bold">Checklist {{ $jadwal ? strtolower($jadwal->label()) : '' }}</h2>
                        {{-- Ke halaman checklist --}}
                        <a href="{{ route('rutin.index') }}" class="text-sm font-semibold text-aksen hover:underline">Buka</a>
                    </div>
                    {{-- Satu baris per item --}}
                    @forelse ($items as $item)
                        @php
                            // Catatan item ini (null kalau belum)
                            $c = $catatan[$item->id] ?? null;
                            // Sudah dicentang?
                            $selesai = $c && $c->status === 'selesai';
                        @endphp
                        <div class="flex items-start gap-3 border-t border-garis-tipis py-2.5">
                            {{-- Ikon centang / lingkaran --}}
                            @if ($selesai)
                                <svg class="size-[22px] shrink-0" viewBox="0 0 24 24" role="img" aria-label="Selesai"><circle cx="12" cy="12" r="11" fill="#1F7A3D"></circle><path d="M7 12.5l3.2 3L17 9" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                            @else
                                <svg class="size-[22px] shrink-0" viewBox="0 0 24 24" role="img" aria-label="Belum"><circle cx="12" cy="12" r="10" fill="none" stroke="#9AA8B1" stroke-width="2"></circle></svg>
                            @endif
                            {{-- Nama item + keterangan --}}
                            <div>
                                {{-- Nama item --}}
                                <p class="text-sm">{{ $item->nama }}</p>
                                {{-- Jam + petugas, atau belum dicek --}}
                                <p class="mt-0.5 text-xs text-teks-sekunder">{{ $selesai ? substr($c->jam, 0, 5).' · '.$c->petugas->nama : 'Belum dicek' }}</p>
                            </div>
                        </div>
                    @empty
                        {{-- Belum ada item --}}
                        <p class="text-sm text-teks-sekunder">Belum ada item checklist.</p>
                    @endforelse
                </section>

                {{-- Kontrak segera berakhir --}}
                <section class="kartu-3d rounded-xl border border-garis bg-white px-5 py-[18px]">
                    {{-- Judul --}}
                    <h2 class="mb-3 text-base font-bold">Kontrak segera berakhir</h2>
                    {{-- Satu baris per kontrak --}}
                    @forelse ($kontrak as $k)
                        <a href="{{ route('kontrak.show', $k) }}" class="flex justify-between gap-3 border-t border-garis-tipis py-2.5">
                            {{-- Nama + tanggal berakhir --}}
                            <div>
                                {{-- Nama --}}
                                <p class="text-sm font-semibold">{{ $k->nama }}</p>
                                {{-- Tanggal --}}
                                <p class="mt-0.5 text-xs text-teks-sekunder">Berakhir {{ Format::tanggal($k->tgl_berakhir) }}</p>
                            </div>
                            {{-- Sisa hari: oranye kalau dalam masa pengingat, abu kalau masih jauh --}}
                            <x-badge :warna="$k->status === 'segera_habis' ? 'antri' : 'netral'" class="self-center">{{ $k->sisa_hari }} hari lagi</x-badge>
                        </a>
                    @empty
                        {{-- Tidak ada kontrak --}}
                        <p class="text-sm text-teks-sekunder">Tidak ada kontrak aktif.</p>
                    @endforelse
                </section>

                {{-- Agenda terdekat --}}
                <section class="kartu-3d rounded-xl border border-garis bg-white px-5 py-[18px]">
                    {{-- Judul --}}
                    <h2 class="mb-3 text-base font-bold">Agenda terdekat</h2>
                    {{-- Satu baris per agenda --}}
                    @forelse ($agenda as $a)
                        <a href="{{ route('agenda.show', $a) }}" class="flex gap-3.5 border-t border-garis-tipis py-2.5">
                            {{-- Kotak tanggal tosca 3D (ubin-3d: gradien + pantulan + bayangan) --}}
                            <div class="ubin-3d w-12 shrink-0 rounded-lg py-1.5 text-center">
                                {{-- Bulan --}}
                                <p class="text-[11px] font-semibold uppercase">{{ $a->tanggal->translatedFormat('M') }}</p>
                                {{-- Tanggal --}}
                                <p class="text-lg font-bold">{{ $a->tanggal->format('j') }}</p>
                            </div>
                            {{-- Judul + waktu + tempat --}}
                            <div>
                                {{-- Judul --}}
                                <p class="text-sm font-semibold">{{ $a->judul }}</p>
                                {{-- Hari, jam, tempat --}}
                                <p class="mt-0.5 text-xs text-teks-sekunder">{{ $a->tanggal->translatedFormat('l') }}, {{ $a->jam_pendek }} · {{ $a->tempat }}</p>
                            </div>
                        </a>
                    @empty
                        {{-- Tidak ada agenda --}}
                        <p class="text-sm text-teks-sekunder">Tidak ada agenda terjadwal.</p>
                    @endforelse
                </section>
            </div>
        </div>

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
