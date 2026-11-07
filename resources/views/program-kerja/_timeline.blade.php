{{-- Daftar program + kegiatan (dibuka / ditutup dengan Alpine). Timeline Gantt ditambahkan di langkah 7.2. Variabel: $program, $terpilih, $tahun --}}
{{-- Kepala kartu --}}
<div class="border-b border-garis px-5 py-4">
    {{-- Judul --}}
    <h2 class="text-base font-bold">Program &amp; kegiatan</h2>
</div>

{{-- Satu blok per program --}}
@forelse ($program as $p)
    {{-- x-data: status buka/tutup; bawaan terbuka --}}
    <div x-data="{ buka: true }" class="border-b border-garis">
        {{-- Baris program --}}
        <div class="bg-[#F9FBFB] px-5 py-3">
            {{-- Tombol buka/tutup dengan nama program --}}
            <button type="button" x-on:click="buka = ! buka" :aria-expanded="buka.toString()" class="flex items-center gap-2 text-left text-sm font-bold">
                {{-- Segitiga penanda --}}
                <span aria-hidden="true" class="inline-block w-3.5 text-teks-sekunder" x-text="buka ? '▾' : '▸'"></span>
                {{-- Nama program --}}
                {{ $p->nama }}
            </button>
            {{-- PIC + progres --}}
            <p class="ml-[22px] mt-1 text-xs text-teks-sekunder">PIC {{ $p->pic->nama }} · {{ $p->progres }}%</p>
        </div>
        {{-- Baris kegiatan --}}
        <div x-show="buka">
            {{-- Ulangi kegiatan --}}
            @foreach ($p->kegiatan as $k)
                {{-- Tautan memilih kegiatan; baris terpilih disorot --}}
                <a href="{{ route('program-kerja.index', ['tahun' => $tahun, 'kegiatan' => $k->id]) }}" class="flex items-center justify-between gap-3 border-t border-garis-tipis py-2.5 pl-[42px] pr-5 {{ $terpilih?->id === $k->id ? 'bg-[#F2F8F7]' : 'hover:bg-latar' }}">
                    {{-- Nama + status --}}
                    <div>
                        {{-- Nama kegiatan --}}
                        <p class="text-[13px] font-medium">{{ $k->nama }}</p>
                        {{-- Status · progres --}}
                        <p class="mt-0.5 text-xs font-semibold text-teks-sekunder">{{ $k->label_status }} · {{ $k->progres }}%</p>
                    </div>
                    {{-- Batang progres kecil --}}
                    <div class="h-2 w-32 shrink-0 overflow-hidden rounded-full bg-[#CFE3E0]"><div class="h-full bg-aksen" style="width: {{ $k->progres }}%"></div></div>
                </a>
            @endforeach
        </div>
    </div>
@empty
    {{-- Belum ada program --}}
    <p class="px-5 py-8 text-center text-sm text-teks-sekunder">Belum ada program kerja di tahun {{ $tahun }}.</p>
@endforelse
