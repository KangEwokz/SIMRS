{{-- Halaman Laporan Catatan Backup (langkah 10.8). Variabel dari LaporanBackupController::dataLaporan() + $daftar (paginate 25), rentang tanggal 10.11 --}}
@use('App\Support\Format')
@use('Modules\Laporan\Services\LaporanBackup')
@php
    // Warna kotak per status hari
    $warnaHari = ['ada' => 'bg-selesai-latar text-selesai', 'tanpa' => 'bg-rusak-latar text-rusak', 'belum_waktunya' => 'bg-latar-tab text-teks-sekunder'];
    // Nilai tertinggi per kelompok tren untuk panjang batang
    $maksTren = max(1, $tren->max('jumlah'));
@endphp
<x-app-layout>
    {{-- Judul: "Laporan Catatan Backup November 2026" --}}
    <x-slot name="judul">Laporan Catatan Backup {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb: kembali ke halaman induk Laporan --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Catatan Backup</x-slot>
    {{-- Aksi: periode + ekspor + cetak --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_backup', 'route' => 'laporan.backup'])
    </x-slot>

    {{-- Isi halaman disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Kotak ringkasan --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Jumlah backup --}}
            <x-kpi label="Jumlah backup" :keterangan="$ringkasan['hariAda'].' dari '.$ringkasan['hariLewat'].' hari ada backup'">{{ $ringkasan['jumlah'] }}</x-kpi>
            {{-- Total kapasitas --}}
            <x-kpi label="Total kapasitas" :keterangan="'rata-rata '.LaporanBackup::ukuran($ringkasan['rata_mb']).' · terbesar '.LaporanBackup::ukuran($ringkasan['terbesar_mb'])">{{ LaporanBackup::ukuran($ringkasan['total_mb']) }}</x-kpi>
            {{-- Test restore --}}
            <x-kpi label="Test restore berhasil" :keterangan="$ringkasan['tidak'].' tidak berhasil · '.$ringkasan['belum'].' belum diuji'"><span class="{{ $ringkasan['tidak'] ? 'text-rusak' : '' }}">{{ $ringkasan['berhasil'] }}</span></x-kpi>
            {{-- Hari tanpa backup --}}
            <x-kpi label="Hari tanpa backup" keterangan="sampai hari ini"><span class="{{ $ringkasan['hariTanpa'] ? 'text-rusak' : '' }}">{{ $ringkasan['hariTanpa'] }}</span></x-kpi>
        </section>

        {{-- Kalender per hari (rentang ≤31 hari) --}}
        @if ($laporan->periode->satuanTren() === 'hari')
        <x-kartu>
            {{-- Judul + keterangan warna --}}
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                {{-- Judul --}}
                <h2 class="text-base font-bold">Backup per hari</h2>
                {{-- Keterangan warna --}}
                <div class="flex gap-3 text-xs text-teks-sekunder"><span><span class="inline-block h-2.5 w-2.5 rounded-sm bg-selesai-latar"></span> ada backup</span><span><span class="inline-block h-2.5 w-2.5 rounded-sm bg-rusak-latar"></span> tanpa backup</span><span><span class="inline-block h-2.5 w-2.5 rounded-sm bg-latar-tab"></span> belum waktunya</span></div>
            </div>
            {{-- Kotak per tanggal --}}
            <div class="grid grid-cols-7 gap-2 sm:grid-cols-10 xl:grid-cols-[repeat(16,minmax(0,1fr))]">
                @foreach ($perHari as $h)
                    {{-- Satu tanggal: nomor + jumlah backup, tooltip kapasitas & hasil restore --}}
                    <div class="rounded-lg px-1 py-2 text-center {{ $warnaHari[$h['status']] }}" title="{{ Format::tanggal($h['tanggal']) }}: {{ $h['jumlah'] }} backup, {{ LaporanBackup::ukuran($h['total_mb']) }}, {{ $h['berhasil'] }} berhasil / {{ $h['tidak'] }} tidak / {{ $h['belum'] }} belum diuji">
                        {{-- Nomor tanggal --}}
                        <div class="text-sm font-bold tabular-nums">{{ $h['tanggal']->day }}</div>
                        {{-- Jumlah backup (tanda ! kalau ada restore gagal) --}}
                        <div class="text-[11px] tabular-nums">{{ $h['status'] === 'belum_waktunya' ? '–' : $h['jumlah'].'×' }}{{ $h['tidak'] ? ' !' : '' }}</div>
                    </div>
                @endforeach
            </div>
        </x-kartu>
        @endif

        {{-- Per jenis backup (Master Data › Jenis backup) --}}
        <x-kartu :padding="false">
            {{-- Judul --}}
            <h2 class="px-5 pt-5 text-base font-bold">Per jenis backup</h2>
            {{-- Tabel --}}
            <x-tabel>
                {{-- Judul kolom --}}
                <x-slot name="kepala">
                    {{-- Jenis --}}
                    <th>Jenis</th>
                    {{-- Jumlah --}}
                    <th class="text-right">Backup</th>
                    {{-- Kapasitas --}}
                    <th class="text-right">Kapasitas</th>
                    {{-- Berhasil --}}
                    <th class="text-right">Restore berhasil</th>
                    {{-- Tidak --}}
                    <th class="text-right">Tidak</th>
                    {{-- Belum --}}
                    <th class="text-right">Belum diuji</th>
                </x-slot>
                {{-- Satu baris per jenis --}}
                @forelse ($perJenis as $j)
                    <tr>
                        {{-- Nama jenis --}}
                        <td>{{ $j->nama }}</td>
                        {{-- Jumlah --}}
                        <td class="text-right tabular-nums font-semibold">{{ $j->jumlah }}</td>
                        {{-- Kapasitas --}}
                        <td class="whitespace-nowrap text-right tabular-nums">{{ LaporanBackup::ukuran((float) $j->total_mb) }}</td>
                        {{-- Berhasil --}}
                        <td class="text-right tabular-nums">{{ $j->berhasil }}</td>
                        {{-- Tidak (merah kalau ada) --}}
                        <td class="text-right tabular-nums {{ $j->tidak ? 'font-semibold text-rusak' : '' }}">{{ $j->tidak }}</td>
                        {{-- Belum --}}
                        <td class="text-right tabular-nums">{{ $j->belum }}</td>
                    </tr>
                @empty
                    {{-- Tidak ada --}}
                    <tr><td colspan="6" class="py-8 text-center text-teks-sekunder">Belum ada catatan backup periode ini.</td></tr>
                @endforelse
            </x-tabel>
        </x-kartu>

        {{-- Per petugas dan tren --}}
        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Per petugas --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h2 class="px-5 pt-5 text-base font-bold">Per petugas</h2>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Nama --}}
                        <th>Petugas</th>
                        {{-- Jumlah --}}
                        <th class="text-right">Backup</th>
                        {{-- Kapasitas --}}
                        <th class="text-right">Kapasitas</th>
                        {{-- Berhasil --}}
                        <th class="text-right">Berhasil</th>
                        {{-- Tidak --}}
                        <th class="text-right">Tidak</th>
                        {{-- Belum --}}
                        <th class="text-right">Belum diuji</th>
                    </x-slot>
                    {{-- Satu baris per petugas --}}
                    @forelse ($perPetugas as $p)
                        <tr>
                            {{-- Nama --}}
                            <td>{{ $p->nama }}</td>
                            {{-- Jumlah --}}
                            <td class="text-right tabular-nums font-semibold">{{ $p->jumlah }}</td>
                            {{-- Kapasitas --}}
                            <td class="whitespace-nowrap text-right tabular-nums">{{ LaporanBackup::ukuran((float) $p->total_mb) }}</td>
                            {{-- Berhasil --}}
                            <td class="text-right tabular-nums">{{ $p->berhasil }}</td>
                            {{-- Tidak (merah kalau ada) --}}
                            <td class="text-right tabular-nums {{ $p->tidak ? 'font-semibold text-rusak' : '' }}">{{ $p->tidak }}</td>
                            {{-- Belum --}}
                            <td class="text-right tabular-nums">{{ $p->belum }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="6" class="py-8 text-center text-teks-sekunder">Belum ada catatan backup periode ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>

            {{-- Tren per minggu / bulan (rentang > 31 hari; ≤31 hari sudah ada kalender di atas) --}}
            @if ($laporan->periode->satuanTren() !== 'hari')
            <x-kartu>
                {{-- Judul --}}
                <h2 class="mb-4 text-base font-bold">Backup {{ $laporan->periode->judulTren() }}</h2>
                {{-- Satu baris per kelompok --}}
                <div class="space-y-1.5">
                    @foreach ($tren as $k)
                        <div class="flex items-center gap-2 text-sm" title="{{ $k['hariTanpa'] }} hari tanpa backup">
                            {{-- Nama kelompok --}}
                            <span class="w-28 whitespace-nowrap text-teks-sekunder">{{ $k['nama'] }}</span>
                            {{-- Batang jumlah --}}
                            <div class="h-2 flex-1 rounded-full bg-latar-tab"><div class="h-2 rounded-full bg-aksen" style="width: {{ round($k['jumlah'] / $maksTren * 100) }}%"></div></div>
                            {{-- Jumlah + kapasitas + hari tanpa backup --}}
                            <span class="w-44 text-right tabular-nums">{{ $k['jumlah'] }} · {{ LaporanBackup::ukuran($k['total_mb']) }}@if ($k['hariTanpa']) · <span class="text-rusak">{{ $k['hariTanpa'] }} hr</span>@endif</span>
                        </div>
                    @endforeach
                </div>
            </x-kartu>
            @endif
        </div>

        {{-- Daftar backup --}}
        <x-kartu :padding="false">
            {{-- Judul --}}
            <h2 class="px-5 pt-5 text-base font-bold">Daftar backup <span class="text-sm font-normal text-teks-sekunder">({{ $daftar->total() }})</span></h2>
            {{-- Tabel --}}
            <x-tabel>
                {{-- Judul kolom --}}
                <x-slot name="kepala">
                    {{-- No urut --}}
                    <th class="w-12">No</th>
                    {{-- Nama file --}}
                    <th>Nama file</th>
                    {{-- Jenis --}}
                    <th>Jenis</th>
                    {{-- Tanggal --}}
                    <th>Tanggal</th>
                    {{-- Waktu --}}
                    <th>Waktu</th>
                    {{-- Kapasitas --}}
                    <th class="text-right">Kapasitas</th>
                    {{-- Hasil restore --}}
                    <th>Hasil test restore</th>
                    {{-- Petugas --}}
                    <th>Petugas</th>
                </x-slot>
                {{-- Satu baris per backup --}}
                @forelse ($daftar as $b)
                    <tr>
                        {{-- Nomor urut lintas halaman --}}
                        <td class="tabular-nums text-teks-sekunder">{{ $daftar->firstItem() + $loop->index }}</td>
                        {{-- Nama file --}}
                        <td class="font-mono text-[13px]">{{ $b->nama_file }}</td>
                        {{-- Jenis --}}
                        <td>{{ $b->jenis->nama }}</td>
                        {{-- Tanggal --}}
                        <td class="whitespace-nowrap">{{ Format::tanggal($b->tanggal) }}</td>
                        {{-- Waktu --}}
                        <td class="tabular-nums">{{ $b->jam_tampil }}</td>
                        {{-- Kapasitas --}}
                        <td class="whitespace-nowrap text-right tabular-nums">{{ $b->ukuran_tampil }}</td>
                        {{-- Badge hasil restore --}}
                        <td><x-badge :warna="$b->hasil_restore->warna()">{{ $b->hasil_restore->label() }}</x-badge></td>
                        {{-- Petugas --}}
                        <td>{{ $b->petugas->nama }}</td>
                    </tr>
                @empty
                    {{-- Tidak ada --}}
                    <tr><td colspan="8" class="py-8 text-center text-teks-sekunder">Belum ada catatan backup periode ini.</td></tr>
                @endforelse
            </x-tabel>
            {{-- Navigasi halaman --}}
            @if ($daftar->hasPages())
                <div class="border-t border-garis px-5 py-3">{{ $daftar->links() }}</div>
            @endif
        </x-kartu>
    </div>
</x-app-layout>
