{{--
    Halaman Laporan Surat Keluar (R10 7 Des 2026). Isinya PERSIS bagian "Surat Keluar" di Laporan Rekap IT (partial yang sama).
    Variabel: $laporan (LaporanRekapIt, periode), $b (bagian Surat Keluar dari LaporanRekapIt::suratKeluar())
--}}
<x-app-layout>
    {{-- Judul: "Laporan Surat Keluar Desember 2026" --}}
    <x-slot name="judul">Laporan Surat Keluar {{ $laporan->namaPeriode() }}</x-slot>
    {{-- Breadcrumb: kembali ke halaman induk Laporan --}}
    <x-slot name="breadcrumb"><a href="{{ route('laporan.index') }}" class="hover:text-aksen hover:underline">Laporan</a> › Surat Keluar</x-slot>
    {{-- Aksi: periode + Excel + PDF --}}
    <x-slot name="aksi">
        @include('laporan::_periode', ['modul' => 'laporan_surat_keluar', 'route' => 'laporan.surat-keluar'])
    </x-slot>

    {{-- Isi halaman --}}
    <div class="flex flex-col gap-6">
        {{-- Keterangan --}}
        <p class="text-[13px] text-teks-sekunder">Surat keluar dengan tanggal surat {{ $laporan->namaPeriode() }}. Isi laporan ini sama persis dengan bagian Surat Keluar di Laporan Rekap IT.</p>
        {{-- Bagian yang sama dengan Rekap IT (tanpa tautan "Lihat detail" ke halaman ini sendiri) --}}
        {{-- tampilAksi: kolom "Aksi" (Tracking ke Detail surat) di Daftar surat keluar, khusus halaman ini --}}
        @include('laporan::rekap-it._bagian', ['b' => $b, 'tanpaDetail' => true, 'tampilAksi' => true])
    </div>
</x-app-layout>
