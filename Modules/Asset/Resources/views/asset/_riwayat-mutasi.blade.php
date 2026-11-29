{{-- Kartu riwayat perpindahan aset (dipakai di halaman detail aset). Variabel: $riwayatMutasi --}}
@use('App\Support\Format')
<x-kartu>
    {{-- Judul --}}
    <h2 class="text-base font-bold">Riwayat perpindahan</h2>
    {{-- Daftar mutasi seperti timeline --}}
    @forelse ($riwayatMutasi as $m)
        {{-- Satu perpindahan --}}
        <div class="mt-3 border-t border-garis-tipis pt-3 text-sm">
            {{-- Dari → ke --}}
            <p class="font-semibold">
                {{-- Titik asal --}}
                {{ $m->dariTitik ? $m->dariTitik->kode : 'Tanpa titik' }}
                {{-- Panah --}}
                <span class="text-teks-sekunder">→</span>
                {{-- Titik tujuan --}}
                {{ $m->keTitik ? $m->keTitik->kode.' · '.$m->keTitik->nama_lokasi : 'Dilepas dari titik' }}
            </p>
            {{-- Tanggal dan petugas --}}
            <p class="mt-0.5 text-xs text-teks-sekunder">{{ Format::tanggal($m->tanggal) }} · {{ $m->petugas->nama }}</p>
            {{-- Alasan --}}
            @if ($m->alasan)<p class="mt-1 text-teks-menu">{{ $m->alasan }}</p>@endif
        </div>
    @empty
        {{-- Belum pernah dipindah --}}
        <p class="mt-2 text-sm text-teks-sekunder">Aset ini belum pernah dipindahkan.</p>
    @endforelse
</x-kartu>
