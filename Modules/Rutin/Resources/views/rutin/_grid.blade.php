{{--
    Grid kepatuhan shift × hari (sesuai mockup). Variabel: $rekap (hasil KepatuhanRutin::rentang)
--}}
@use('App\Enums\Shift')
@php
    // Warna dan teks setiap status sel
    $gaya = [
        // Semua item dicentang: hijau muda
        'lengkap' => 'bg-[#D4EDDC] text-selesai',
        // Sebagian: oranye muda
        'sebagian' => 'bg-[#FBE3CC] text-antri',
        // Terlewat: merah muda
        'terlewat' => 'bg-[#F8D4D0] text-rusak',
        // Sedang berjalan: tosca muda dengan garis tosca
        'berjalan' => 'bg-aksen-tint text-aksen border border-aksen',
        // Belum waktunya: abu dengan garis putus-putus
        'belum' => 'bg-latar-tab text-teks-sekunder border border-dashed border-[#B9C6CD]',
        // Libur (Minggu / tanggal merah) tanpa centang: abu bergaris, tidak dihitung
        'libur' => 'bg-[repeating-linear-gradient(135deg,#EEF1F3_0_6px,#F7F9FA_6px_12px)] text-teks-sekunder',
    ];
    // Label status untuk keterangan saat kursor di atas sel
    $label = ['lengkap' => 'lengkap', 'sebagian' => 'sebagian', 'terlewat' => 'terlewat', 'berjalan' => 'sedang berjalan', 'belum' => 'belum waktunya', 'libur' => 'libur'];
    // Jumlah kolom hari
    $jumlahHari = count($rekap['hari']);
@endphp

{{-- Keterangan warna --}}
<div class="mb-4 flex flex-wrap gap-3.5 text-xs text-teks-menu">
    {{-- Lengkap --}}
    <span class="flex items-center gap-1.5"><span class="size-3.5 rounded bg-[#D4EDDC]"></span>Lengkap {{ $rekap['totalItem'] }}/{{ $rekap['totalItem'] }}</span>
    {{-- Sebagian --}}
    <span class="flex items-center gap-1.5"><span class="size-3.5 rounded bg-[#FBE3CC]"></span>Sebagian</span>
    {{-- Terlewat --}}
    <span class="flex items-center gap-1.5"><span class="size-3.5 rounded bg-[#F8D4D0]"></span>Terlewat</span>
    {{-- Sedang berjalan --}}
    <span class="flex items-center gap-1.5"><span class="size-3.5 rounded border border-aksen bg-aksen-tint"></span>Sedang berjalan</span>
    {{-- Belum waktunya --}}
    <span class="flex items-center gap-1.5"><span class="size-3.5 rounded border border-dashed border-[#B9C6CD] bg-latar-tab"></span>Belum waktunya</span>
    {{-- Libur: Minggu / tanggal merah, tidak dihitung kecuali diisi --}}
    <span class="flex items-center gap-1.5"><span class="size-3.5 rounded bg-[repeating-linear-gradient(135deg,#E3E8EC_0_3px,#F7F9FA_3px_6px)]"></span>Libur (Minggu / tanggal merah, tidak dihitung)</span>
</div>

{{-- Grid bisa digeser ke samping di layar sempit --}}
<div class="overflow-x-auto">
    {{-- Lebar minimal: 7 hari muat di 640px, sebulan lebih lebar --}}
    <div style="min-width: {{ max(640, 120 + $jumlahHari * 48) }}px">
        {{-- Baris judul hari --}}
        <div class="mb-1.5 grid gap-1.5" style="grid-template-columns: 120px repeat({{ $jumlahHari }}, minmax(0, 1fr))">
            {{-- Sel kosong pojok kiri --}}
            <span></span>
            {{-- Satu judul per hari; hari ini tosca --}}
            @foreach ($rekap['hari'] as $tgl)
                <span title="{{ $rekap['libur'][$tgl->toDateString()] ?? '' }}" class="text-center text-xs font-semibold {{ $tgl->isSameDay(Shift::tanggalUntuk()) ? 'text-aksen' : (isset($rekap['libur'][$tgl->toDateString()]) ? 'text-rusak' : 'text-teks-sekunder') }}">{{ $jumlahHari > 10 ? $tgl->format('j') : $tgl->translatedFormat('D j') }}</span>
            @endforeach
        </div>

        {{-- Satu baris per shift --}}
        @foreach (Shift::cases() as $shift)
            <div class="mb-1.5 grid gap-1.5" style="grid-template-columns: 120px repeat({{ $jumlahHari }}, minmax(0, 1fr))">
                {{-- Nama shift + jam --}}
                <span class="self-center text-[13px] font-semibold">{{ $shift->label() }} <span class="font-normal text-teks-sekunder">{{ $shift->labelJam() }}</span></span>
                {{-- Satu sel per hari --}}
                @foreach ($rekap['baris'][$shift->value] as $sel)
                    {{-- Sel berwarna sesuai status; title untuk keterangan saat kursor di atasnya --}}
                    <div title="{{ $sel['tanggal']->translatedFormat('j M') }} · {{ $shift->label() }}: {{ $label[$sel['status']] }}{{ $sel['libur'] ? ' · libur: '.$sel['libur'] : '' }}"
                         class="flex h-11 items-center justify-center rounded-lg text-[13px] font-semibold tabular-nums {{ $gaya[$sel['status']] }}">
                        {{-- Belum waktunya: tanda strip; libur: "L"; lainnya jumlah/total --}}
                        {{ match ($sel['status']) { 'belum' => '–', 'libur' => 'L', default => $sel['jumlah'].'/'.$rekap['totalItem'] } }}
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
