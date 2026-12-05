{{-- Halaman Laporan Voucher Hotspot (langkah 10.7). Variabel dari LaporanVoucherController::dataLaporan() + $daftar (paginate 25) + $pilihanTahun --}}
@use('App\Support\Format')
@php
    // Nilai tertinggi per hari & per bulan, untuk tinggi batang grafik sederhana
    $maksHari = max(1, $perHari->max('total'));
    // Maksimum per bulan
    $maksBulan = max(1, $perBulan->max('total'));
@endphp
<x-app-layout>
    {{-- Judul: "Laporan Voucher Hotspot November 2026" --}}
    <x-slot name="judul">Laporan Voucher Hotspot {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb: kembali ke halaman induk Laporan --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Voucher Hotspot</x-slot>
    {{-- Aksi: periode + ekspor + cetak --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_voucher', 'route' => 'laporan.voucher'])
    </x-slot>

    {{-- Isi halaman disusun ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Kotak ringkasan --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Jumlah voucher --}}
            <x-kpi label="Voucher dibuat" :keterangan="$ringkasan['batch'].' permintaan (batch)'">{{ $ringkasan['total'] }}</x-kpi>
            {{-- Terpakai --}}
            <x-kpi label="Sudah dipakai" :keterangan="$ringkasan['persen'].'% dari voucher dibuat'">{{ $ringkasan['terpakai'] }}</x-kpi>
            {{-- Belum dipakai --}}
            <x-kpi label="Belum dipakai" keterangan="menurut cek pemakaian terakhir">{{ $ringkasan['belum'] }}</x-kpi>
            {{-- Pasien --}}
            <x-kpi label="Pasien" keterangan="no. MR berbeda">{{ $ringkasan['pasien'] }}</x-kpi>
        </section>

        {{-- Grafik batang per hari --}}
        <x-kartu>
            {{-- Judul --}}
            <h2 class="mb-4 text-base font-bold">Voucher per hari <span class="text-sm font-normal text-teks-sekunder">(gelap = sudah dipakai)</span></h2>
            {{-- Batang: satu kolom per tanggal --}}
            <div class="flex h-40 items-end gap-1 overflow-x-auto">
                @foreach ($perHari as $h)
                    {{-- Satu tanggal: batang total (muda) berisi batang terpakai (tua), tooltip angka --}}
                    <div class="flex min-w-[14px] flex-1 flex-col items-center justify-end gap-1" title="{{ Format::tanggal($h['tanggal']) }}: {{ $h['total'] }} voucher, {{ $h['terpakai'] }} dipakai">
                        {{-- Batang total --}}
                        <div class="flex w-full flex-col justify-end rounded-t bg-aksen-tint" style="height: {{ round($h['total'] / $maksHari * 120) }}px">
                            {{-- Batang terpakai --}}
                            <div class="w-full rounded-t bg-aksen" style="height: {{ $h['total'] ? round($h['terpakai'] / $h['total'] * 100) : 0 }}%"></div>
                        </div>
                        {{-- Nomor tanggal --}}
                        <span class="text-[10px] tabular-nums text-teks-sekunder">{{ $h['tanggal']->day }}</span>
                    </div>
                @endforeach
            </div>
        </x-kartu>

        {{-- Per profil, per pembuat, per bulan --}}
        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Per profil --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h2 class="px-5 pt-5 text-base font-bold">Per profil</h2>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Profil --}}
                        <th>Profil</th>
                        {{-- Voucher --}}
                        <th class="text-right">Voucher</th>
                        {{-- Terpakai --}}
                        <th class="text-right">Dipakai</th>
                    </x-slot>
                    {{-- Satu baris per profil --}}
                    @forelse ($perProfil as $p)
                        <tr>
                            {{-- Profil --}}
                            <td>{{ $p->profil }}</td>
                            {{-- Total --}}
                            <td class="text-right tabular-nums font-semibold">{{ $p->total }}</td>
                            {{-- Terpakai --}}
                            <td class="text-right tabular-nums">{{ $p->terpakai }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="3" class="py-8 text-center text-teks-sekunder">Belum ada voucher bulan ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>

            {{-- Per petugas pembuat --}}
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h2 class="px-5 pt-5 text-base font-bold">Per petugas pembuat</h2>
                {{-- Tabel --}}
                <x-tabel>
                    {{-- Judul kolom --}}
                    <x-slot name="kepala">
                        {{-- Nama --}}
                        <th>Petugas</th>
                        {{-- Batch --}}
                        <th class="text-right">Permintaan</th>
                        {{-- Voucher --}}
                        <th class="text-right">Voucher</th>
                    </x-slot>
                    {{-- Satu baris per akun --}}
                    @forelse ($perPembuat as $p)
                        <tr>
                            {{-- Nama --}}
                            <td>{{ $p->nama }}</td>
                            {{-- Batch --}}
                            <td class="text-right tabular-nums">{{ $p->batch }}</td>
                            {{-- Voucher --}}
                            <td class="text-right tabular-nums font-semibold">{{ $p->total }}</td>
                        </tr>
                    @empty
                        {{-- Tidak ada --}}
                        <tr><td colspan="3" class="py-8 text-center text-teks-sekunder">Belum ada voucher bulan ini.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>

            {{-- Per bulan tahun terpilih --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="mb-4 text-base font-bold">Per bulan {{ $laporan->tahun }}</h2>
                {{-- Satu baris per bulan: nama, batang, angka --}}
                <div class="space-y-1.5">
                    @foreach ($perBulan as $b)
                        <div class="flex items-center gap-2 text-sm {{ $b['bulan'] === $laporan->bulan ? 'font-semibold' : '' }}">
                            {{-- Nama bulan --}}
                            <span class="w-9 text-teks-sekunder">{{ $b['nama'] }}</span>
                            {{-- Batang --}}
                            <div class="h-2 flex-1 rounded-full bg-latar-tab"><div class="h-2 rounded-full bg-aksen" style="width: {{ round($b['total'] / $maksBulan * 100) }}%"></div></div>
                            {{-- Angka --}}
                            <span class="w-10 text-right tabular-nums">{{ $b['total'] }}</span>
                        </div>
                    @endforeach
                </div>
            </x-kartu>
        </div>

        {{-- Daftar voucher (25 per halaman, tanpa password) --}}
        <x-kartu :padding="false">
            {{-- Judul --}}
            <h2 class="px-5 pt-5 text-base font-bold">Daftar voucher <span class="text-sm font-normal text-teks-sekunder">({{ $daftar->total() }})</span></h2>
            {{-- Tabel --}}
            <x-tabel>
                {{-- Judul kolom --}}
                <x-slot name="kepala">
                    {{-- Dibuat --}}
                    <th>Dibuat</th>
                    {{-- Username --}}
                    <th>Username</th>
                    {{-- Profil --}}
                    <th>Profil</th>
                    {{-- Pasien --}}
                    <th>Pasien</th>
                    {{-- Pembuat --}}
                    <th>Pembuat</th>
                    {{-- Status pakai --}}
                    <th>Pemakaian</th>
                </x-slot>
                {{-- Satu baris per voucher --}}
                @forelse ($daftar as $v)
                    <tr>
                        {{-- Waktu dibuat --}}
                        <td class="whitespace-nowrap">{{ Format::tanggalJam($v->created_at) }}</td>
                        {{-- Username --}}
                        <td class="font-mono text-[13px]">{{ $v->username }}</td>
                        {{-- Profil + batas waktu --}}
                        <td>{{ $v->profil }}<div class="text-xs text-teks-sekunder">{{ $v->batas_waktu }}</div></td>
                        {{-- No. MR + nama --}}
                        <td>{{ $v->no_mr ?? '–' }}<div class="text-xs text-teks-sekunder">{{ $v->nama_pasien }}</div></td>
                        {{-- Pembuat --}}
                        <td>{{ $v->pembuat?->name ?? '–' }}</td>
                        {{-- Sudah / belum dipakai --}}
                        <td>@if ($v->pertama_dipakai_at)<x-badge warna="selesai">Dipakai</x-badge><div class="text-xs text-teks-sekunder">{{ Format::tanggalJam($v->pertama_dipakai_at) }}</div>@else<x-badge warna="netral">Belum</x-badge>@endif</td>
                    </tr>
                @empty
                    {{-- Tidak ada --}}
                    <tr><td colspan="6" class="py-8 text-center text-teks-sekunder">Belum ada voucher bulan ini.</td></tr>
                @endforelse
            </x-tabel>
            {{-- Navigasi halaman --}}
            @if ($daftar->hasPages())
                <div class="border-t border-garis px-5 py-3">{{ $daftar->links() }}</div>
            @endif
        </x-kartu>
    </div>
</x-app-layout>
