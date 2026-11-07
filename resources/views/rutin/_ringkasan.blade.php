{{-- Empat kartu ringkasan di halaman Pekerjaan Rutin (sesuai mockup). Variabel: $rekap7, $shift, $jumlahSelesai, $items, $catatan, $temuanMinggu --}}
@php
    // Petugas shift terpilih: dari catatan yang sudah ada (kalau ada)
    $petugasShift = $catatan->where('status', 'selesai')->first()?->petugas?->nama ?? '—';
@endphp
<section aria-label="Ringkasan" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    {{-- Kepatuhan 7 hari --}}
    <x-kpi :label="'Kepatuhan '.$rekap7['hari'][0]->translatedFormat('j').'–'.end($rekap7['hari'])->translatedFormat('j M')" :keterangan="$rekap7['ringkasan']['itemSelesai'].' dari '.$rekap7['ringkasan']['itemSeharusnya'].' item tercentang'">{{ $rekap7['ringkasan']['persen'] }}%</x-kpi>
    {{-- Shift terpilih --}}
    <x-kpi :label="'Shift '.strtolower($shift->label()).' '.($tanggal->isSameDay(\App\Enums\Shift::tanggalUntuk()) ? 'hari ini' : $tanggal->translatedFormat('j M'))" :keterangan="'Petugas: '.$petugasShift">{{ $jumlahSelesai }}<span class="text-base text-teks-sekunder">/{{ $items->count() }}</span></x-kpi>
    {{-- Temuan 7 hari terakhir --}}
    <x-kpi label="Temuan minggu ini" :keterangan="$temuanMinggu['tiket'].' diteruskan jadi tiket'">{{ $temuanMinggu['jumlah'] }}</x-kpi>
    {{-- Shift terlewat --}}
    <x-kpi label="Shift terlewat" keterangan="tidak ada item dicentang"><span class="text-rusak">{{ $rekap7['ringkasan']['terlewat'] }}</span></x-kpi>
</section>
