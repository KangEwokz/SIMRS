{{--
    Kolom tanda tangan bersama semua laporan IT (R10 / langkah 10.15, permintaan Mas Rahman 6 Des 2026):
    kiri "Mengetahui," Direktur (Setting Parameter direktur_rsbh2pwk), kanan "Dibuat oleh," Kepala Unit IT (Setting Parameter kanit_it).
    Di atas "Dibuat oleh," tertulis kota (parameter kop_kota) + tanggal saat dicetak, mis. "Purwakarta, 6 Desember 2026".
    Nama kosong = garis titik-titik untuk diisi tangan. Dipakai PDF laporan modul, Laporan Maintenance, Rekap IT (PDF & Print out), rekap Penyalahgunaan.
--}}
@use('App\Support\Parameter')
@php
    // Penanda tangan: [judul, jabatan, nama] kiri lalu kanan
    $penandaTangan = [
        // Kiri: direktur
        ['Mengetahui,', Parameter::ambil('jabatan_direktur', 'Direktur'), Parameter::ambil('direktur_rsbh2pwk')],
        // Kanan: kepala unit IT
        ['Dibuat oleh,', Parameter::ambil('jabatan_kanit_it', 'Kepala Unit IT'), Parameter::ambil('kanit_it')],
    ];
    // Tempat & tanggal cetak (real time), mis. "Purwakarta, 6 Desember 2026"
    $tempatTanggal = trim(Parameter::ambil('kop_kota').', '.now()->locale('id')->translatedFormat('j F Y'), ', ');
@endphp
<table class="ttd" style="margin-top: 22px; page-break-inside: avoid;">
    {{-- Baris tempat & tanggal: hanya di kolom kanan (pembuat) --}}
    <tr><td style="width: 50%;"></td><td style="width: 50%;">{{ $tempatTanggal }}</td></tr>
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
