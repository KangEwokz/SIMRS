{{--
    Tabel Pekerjaan rutin per SDM (R10 6 Des 2026). Variabel: $perSdm (LaporanRutin::perSdm()).
    Patokan teguran: berapa hari kerja SDM tidak submit checklist sama sekali.
--}}
@use('Modules\Laporan\Services\LaporanRutin')
<x-kartu :padding="false">
    {{-- Judul + penjelasan singkat --}}
    <div class="px-5 pt-5">
        {{-- Judul --}}
        <h2 class="text-base font-bold">Pekerjaan rutin per SDM</h2>
        {{-- Penjelasan --}}
        <p class="mt-1 text-xs text-teks-sekunder">Setiap hari kerja SDM wajib submit checklist minimal sekali (jadwal apa pun). Hari Minggu & tanggal merah tidak dihitung, kecuali tetap submit. Hari ini dihitung kalau sudah submit.</p>
    </div>
    {{-- Tabel --}}
    <x-tabel>
        {{-- Judul kolom --}}
        <x-slot name="kepala">
            {{-- Nama --}}
            <th>SDM</th>
            {{-- Hari wajib --}}
            <th class="text-right">Hari kerja</th>
            {{-- Hari submit --}}
            <th class="text-right">Submit</th>
            {{-- Tidak melakukan --}}
            <th class="text-right">Tidak melakukan</th>
            {{-- Tanggal dilewatkan --}}
            <th>Tanggal tidak submit</th>
        </x-slot>
        {{-- Satu baris per SDM --}}
        @forelse ($perSdm as $s)
            <tr>
                {{-- Nama --}}
                <td class="font-semibold">{{ $s->nama }}</td>
                {{-- Hari wajib --}}
                <td class="text-right tabular-nums">{{ $s->wajib }}</td>
                {{-- Hari submit --}}
                <td class="text-right tabular-nums">{{ $s->submit }}</td>
                {{-- Tidak melakukan: merah kalau ada --}}
                <td class="text-right tabular-nums text-base font-bold {{ $s->tidak ? 'text-rusak' : 'text-selesai' }}">{{ $s->tidak }} kali</td>
                {{-- Tanggal dilewatkan --}}
                <td class="text-[13px] text-teks-sekunder">{{ LaporanRutin::teksTanggal($s->tanggalLewat) }}</td>
            </tr>
        @empty
            {{-- Belum ada SDM bertanda wajib --}}
            <tr><td colspan="5" class="py-8 text-center text-teks-sekunder">Belum ada SDM yang ditandai "Wajib pekerjaan rutin" di Master Data › Petugas.</td></tr>
        @endforelse
    </x-tabel>
</x-kartu>
