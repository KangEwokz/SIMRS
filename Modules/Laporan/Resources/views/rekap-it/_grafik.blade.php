{{--
    Satu grafik Rekap IT di halaman (Chart.js lewat komponen Alpine "grafik").
    Variabel: $g (grafik dari LaporanRekapIt), $kotak (true = kotak bergaris maks. 420 px yang bisa digulir; false = grafik utama tanpa kotak)
--}}
@use('Modules\Laporan\Services\LaporanRekapIt')
<div class="min-w-0">
    {{-- Judul grafik + petunjuk gulir kalau grafik mendatar lebih tinggi dari kotak --}}
    <h3 class="mb-2 flex items-baseline justify-between gap-2 text-sm font-semibold">
        <span>{{ $g['judul'] }}</span>
        @if ($kotak && $g['arah'] === 'mendatar' && LaporanRekapIt::tinggiGrafik($g) > 404)
            {{-- Petunjuk: grafik panjang bisa digulir di dalam kotak --}}
            <span class="text-xs font-normal text-teks-sekunder">{{ count($g['baris']) }} baris, gulir untuk melihat semua</span>
        @endif
    </h3>
    @if ($g['baris'] === [])
        {{-- Grafik tanpa data: keterangan saja (mis. tidak ada kasus) --}}
        <div class="flex h-24 items-center justify-center rounded-lg border border-dashed border-garis text-[13px] text-teks-sekunder">{{ $g['kosong'] ?? 'Tidak ada data' }}</div>
    @else
        {{-- Kotak maks. 420 px (grafik mendatar yang lebih panjang digulir di dalam kotak, bukan memanjangkan halaman) --}}
        <div class="{{ $kotak ? 'max-h-[420px] overflow-y-auto rounded-lg border border-garis p-2' : '' }}">
            {{-- Tinggi dari $tinggiGrafik (mendatar mengikuti banyak batang, tegak tetap) --}}
            <div x-data="grafik(@js(LaporanRekapIt::konfigurasiGrafik($g)))" class="relative" style="height: {{ LaporanRekapIt::tinggiGrafik($g) }}px">
                {{-- Kanvas; aria-label berisi angka untuk pembaca layar --}}
                <canvas x-ref="kanvas" role="img" aria-label="{{ $g['judul'] }}: {{ collect($g['baris'])->map(fn ($k) => $k['nama'].' '.$k['nilai'])->implode(', ') }}"></canvas>
            </div>
        </div>
    @endif
</div>
