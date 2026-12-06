{{--
    Kolom tanda tangan bersama semua laporan IT (R10 / langkah 10.15, permintaan Mas Rahman 6 Des 2026):
    kiri "Mengetahui," Direktur (preference direktur_rsbh2pwk), kanan "Dibuat oleh," Kepala Unit IT (preference kanit_it).
    Nama kosong = garis titik-titik untuk diisi tangan. Dipakai PDF laporan modul, Laporan Maintenance, Rekap IT (PDF & Print out), rekap Penyalahgunaan.
--}}
@use('App\Support\Preferensi')
@php
    // Penanda tangan: [judul, jabatan, nama] kiri lalu kanan
    $penandaTangan = [
        // Kiri: direktur
        ['Mengetahui,', Preferensi::ambil('jabatan_direktur'), Preferensi::ambil('direktur_rsbh2pwk')],
        // Kanan: kepala unit IT
        ['Dibuat oleh,', Preferensi::ambil('jabatan_kanit_it'), Preferensi::ambil('kanit_it')],
    ];
@endphp
<table class="ttd" style="margin-top: 22px; page-break-inside: avoid;">
    {{-- Baris judul + jabatan --}}
    <tr>
        @foreach ($penandaTangan as [$judul, $jabatan])
            {{-- Satu kolom per penanda tangan --}}
            <td style="width: 50%;">{{ $judul }}<br>{{ $jabatan }}</td>
        @endforeach
    </tr>
    {{-- Ruang tanda tangan --}}
    <tr><td class="ruang"></td><td class="ruang"></td></tr>
    {{-- Baris nama --}}
    <tr>
        @foreach ($penandaTangan as [, , $nama])
            {{-- Nama bergaris bawah, atau garis titik-titik kalau belum diisi --}}
            <td><strong>{!! $nama !== '' ? '<u>'.e($nama).'</u>' : '(.................................)' !!}</strong></td>
        @endforeach
    </tr>
</table>
