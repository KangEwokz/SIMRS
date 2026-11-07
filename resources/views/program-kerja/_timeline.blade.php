{{--
    Timeline Gantt 12 bulan (sesuai mockup Program Kerja): program bisa dibuka / ditutup, batang progres per program dan kegiatan,
    garis oranye = hari ini. Variabel: $program, $terpilih, $tahun
--}}
@php
    // Tanggal 1 Januari tahun terpilih
    $awalTahun = \Illuminate\Support\Carbon::create($tahun, 1, 1);
    // 31 Desember tahun terpilih
    $akhirTahun = $awalTahun->copy()->endOfYear()->startOfDay();
    // Jumlah hari dalam setahun (365 / 366)
    $hariSetahun = $awalTahun->daysInYear;

    // Hitung posisi batang dalam persen: ['kiri' => %, 'lebar' => %], dipotong ke rentang tahun terpilih
    $posisi = function ($mulai, $selesai) use ($awalTahun, $akhirTahun, $hariSetahun) {
        // Mulai tidak sebelum 1 Januari
        $m = $mulai->greaterThan($awalTahun) ? $mulai : $awalTahun;
        // Selesai tidak setelah 31 Desember
        $s = $selesai->lessThan($akhirTahun) ? $selesai : $akhirTahun;
        // Jarak dari 1 Januari dalam persen
        $kiri = ($m->dayOfYear - 1) / $hariSetahun * 100;
        // Panjang batang dalam persen (minimal terlihat 0,5%)
        $lebar = max(0.5, ($s->dayOfYear - $m->dayOfYear + 1) / $hariSetahun * 100);

        // Kembalikan posisi
        return ['kiri' => round($kiri, 2), 'lebar' => round($lebar, 2)];
    };

    // Posisi garis hari ini (null kalau tahun terpilih bukan tahun ini)
    $hariIni = now()->year === $tahun ? round((now()->dayOfYear - 0.5) / $hariSetahun * 100, 2) : null;
    // Nama bulan pendek
    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    // Latar garis vertikal per bulan
    $garisBulan = 'background-image: linear-gradient(to right, #E9EEF1 1px, transparent 1px); background-size: calc(100% / 12) 100%;';
@endphp

{{-- Kepala kartu: judul + keterangan warna --}}
<div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis px-5 py-4">
    {{-- Judul --}}
    <h2 class="text-base font-bold">Timeline</h2>
    {{-- Keterangan --}}
    <div class="flex flex-wrap gap-3.5 text-xs text-teks-menu">
        {{-- Progres --}}
        <span class="flex items-center gap-1.5"><span class="h-2 w-3.5 rounded bg-aksen"></span>Progres</span>
        {{-- Sisa rencana --}}
        <span class="flex items-center gap-1.5"><span class="h-2 w-3.5 rounded bg-[#CFE3E0]"></span>Sisa rencana</span>
        {{-- Hari ini --}}
        @if ($hariIni !== null)
            <span class="flex items-center gap-1.5"><span class="h-3 w-0.5 bg-[#C25E0F]"></span>Hari ini ({{ now()->translatedFormat('j M') }})</span>
        @endif
    </div>
</div>

{{-- Area timeline bisa digeser ke samping di layar sempit --}}
<div class="overflow-x-auto">
    {{-- Lebar minimal 900px --}}
    <div class="min-w-[900px]">
        {{-- Baris judul: kolom nama + 12 bulan --}}
        <div class="grid grid-cols-[300px_minmax(0,1fr)] border-b border-garis">
            {{-- Judul kolom kiri --}}
            <div class="px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.04em] text-teks-sekunder">Program / kegiatan</div>
            {{-- 12 nama bulan --}}
            <div class="grid grid-cols-12 pr-5">
                {{-- Satu nama per bulan --}}
                @foreach ($namaBulan as $nb)
                    <span class="py-2.5 text-center text-xs font-semibold text-teks-sekunder">{{ $nb }}</span>
                @endforeach
            </div>
        </div>

        {{-- Satu blok per program; x-data menyimpan buka / tutup --}}
        @forelse ($program as $p)
            @php
                // Posisi batang program
                $pos = $posisi($p->tgl_mulai, $p->tgl_selesai);
            @endphp
            <div x-data="{ buka: true }">
                {{-- Baris program --}}
                <div class="grid grid-cols-[300px_minmax(0,1fr)] border-b border-garis bg-[#F9FBFB]">
                    {{-- Nama program + PIC + progres --}}
                    <div class="px-5 py-3">
                        {{-- Tombol buka / tutup --}}
                        <button type="button" x-on:click="buka = ! buka" :aria-expanded="buka.toString()" class="flex items-center gap-2 text-left text-sm font-bold">
                            {{-- Segitiga --}}
                            <span aria-hidden="true" class="inline-block w-3.5 text-teks-sekunder" x-text="buka ? '▾' : '▸'"></span>
                            {{-- Nama program --}}
                            {{ $p->nama }}
                        </button>
                        {{-- PIC + progres --}}
                        <p class="ml-[22px] mt-1 text-xs text-teks-sekunder">PIC {{ $p->pic->nama }} · {{ $p->progres }}%</p>
                    </div>
                    {{-- Area batang program --}}
                    <div class="relative mr-5" style="{{ $garisBulan }}">
                        {{-- Batang rencana (tosca muda) berisi progres (tosca tua) --}}
                        <div class="absolute top-5 h-4 overflow-hidden rounded-lg bg-[#CFE3E0]" style="left: {{ $pos['kiri'] }}%; width: {{ $pos['lebar'] }}%" title="{{ $p->nama }}: {{ $p->progres }}%">
                            {{-- Isi progres --}}
                            <div class="h-full bg-aksen" style="width: {{ $p->progres }}%"></div>
                        </div>
                        {{-- Garis hari ini --}}
                        @if ($hariIni !== null)<div class="absolute inset-y-0 w-0.5 bg-[#C25E0F]" style="left: {{ $hariIni }}%"></div>@endif
                    </div>
                </div>

                {{-- Baris kegiatan (tampil kalau program dibuka) --}}
                <div x-show="buka">
                    {{-- Satu baris per kegiatan --}}
                    @foreach ($p->kegiatan as $k)
                        @php
                            // Posisi batang kegiatan
                            $posK = $posisi($k->tgl_mulai, $k->tgl_selesai);
                            // Kegiatan ini sedang dipilih?
                            $dipilih = $terpilih?->id === $k->id;
                            // Warna teks status
                            $warnaStatus = ['selesai' => 'text-selesai', 'berjalan' => 'text-dikerjakan', 'berisiko' => 'text-antri', 'belum_mulai' => 'text-teks-sekunder'][$k->status];
                        @endphp
                        <div class="grid grid-cols-[300px_minmax(0,1fr)] border-b border-garis-tipis {{ $dipilih ? 'bg-[#F2F8F7]' : 'bg-white' }}">
                            {{-- Nama kegiatan (tautan memilih) + status --}}
                            <div class="py-2.5 pl-[42px] pr-5">
                                {{-- Tautan pilih kegiatan --}}
                                <a href="{{ route('program-kerja.index', ['tahun' => $tahun, 'kegiatan' => $k->id]) }}" class="text-[13px] font-medium underline decoration-[#B9C6CD] underline-offset-[3px]">{{ $k->nama }}</a>
                                {{-- Status · progres --}}
                                <p class="mt-0.5 text-xs font-semibold {{ $warnaStatus }}">{{ $k->label_status }} · {{ $k->progres }}%</p>
                            </div>
                            {{-- Area batang kegiatan --}}
                            <div class="relative mr-5" style="{{ $garisBulan }}">
                                {{-- Batang kegiatan; garis tosca kalau dipilih --}}
                                <div class="absolute top-[18px] h-3 overflow-hidden rounded-md bg-[#CFE3E0] {{ $dipilih ? 'outline-2 outline-aksen' : '' }}" style="left: {{ $posK['kiri'] }}%; width: {{ $posK['lebar'] }}%" title="{{ $k->nama }}: {{ $k->tgl_mulai->translatedFormat('j M') }} – {{ $k->tgl_selesai->translatedFormat('j M') }}">
                                    {{-- Isi progres --}}
                                    <div class="h-full bg-aksen" style="width: {{ $k->progres }}%"></div>
                                </div>
                                {{-- Garis hari ini --}}
                                @if ($hariIni !== null)<div class="absolute inset-y-0 w-0.5 bg-[#C25E0F]" style="left: {{ $hariIni }}%"></div>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            {{-- Belum ada program --}}
            <p class="px-5 py-8 text-center text-sm text-teks-sekunder">Belum ada program kerja di tahun {{ $tahun }}.</p>
        @endforelse
    </div>
</div>
