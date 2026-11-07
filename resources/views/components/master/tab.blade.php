{{-- Deretan tab untuk berpindah antar jenis master data (gaya tab status di mockup Maintenance) --}}
@php
    // Daftar tab: teks dan awalan nama route
    $daftarTab = [
        // Tab unit
        ['label' => 'Unit', 'route' => 'master.unit'],
        // Tab titik lokasi
        ['label' => 'Titik lokasi', 'route' => 'master.titik-lokasi'],
        // Tab petugas
        ['label' => 'Petugas', 'route' => 'master.petugas'],
        // Tab perangkat
        ['label' => 'Perangkat', 'route' => 'master.perangkat'],
        // Tab kategori perbaikan
        ['label' => 'Kategori perbaikan', 'route' => 'master.kategori-perbaikan'],
        // Tab item checklist
        ['label' => 'Item checklist', 'route' => 'master.checklist-item'],
    ];
@endphp

{{-- Wadah tab abu muda, isi bisa turun ke baris berikutnya di layar sempit --}}
<nav aria-label="Jenis master data" class="mb-6 flex w-fit max-w-full flex-wrap gap-1.5 rounded-[10px] bg-latar-tab p-1">
    {{-- Ulangi setiap tab --}}
    @foreach ($daftarTab as $tab)
        @php
            // Tab disorot kalau halaman yang dibuka termasuk route tab ini
            $aktif = request()->routeIs($tab['route'].'.*');
        @endphp
        {{-- Tautan tab: putih + bayangan kalau aktif --}}
        <a href="{{ route($tab['route'].'.index') }}"
           @if ($aktif) aria-current="page" @endif
           class="inline-flex h-9 items-center rounded-lg px-3.5 text-[13px] {{ $aktif ? 'bg-white font-semibold text-teks shadow-[0_1px_2px_rgba(22,34,43,0.12)]' : 'font-medium text-teks-menu hover:text-teks' }}">
            {{-- Teks tab --}}
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
