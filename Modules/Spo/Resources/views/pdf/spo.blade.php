{{-- SPO / Standar Prosedur Operasional (A4 tegak), format sama dengan SPO Unit SIMRS 2026 (langkah 12.1).
     Variabel: $spo. Isi hanya 5 bagian tetap (Form Terkait cukup di register, tidak dicetak). Kepala tabel (logo, judul, No. Dokumen / No. Revisi / Halaman)
     diulang di setiap halaman. Isi tiap bagian dipecah per paragraf / butir (IsiSpo::blok) supaya bisa berlanjut ke halaman berikutnya. --}}
@use('App\Support\Parameter')
@use('Modules\Spo\Models\Spo')
@use('Modules\Spo\Services\IsiSpo')
@php
    // Logo RSBH disisipkan base64 supaya dompdf tidak perlu membaca file saat render
    $logo = base64_encode(file_get_contents(public_path('Theme/assets/img/rsbh_logo.png')));
    // Nama RS ditulis "RS. ..." seperti contoh SPO
    $namaRs = preg_replace('/^Rumah Sakit\s+/i', 'RS. ', Parameter::namaRs());
    // Bagian isi: judul => daftar blok HTML
    $bagian = collect(Spo::BAGIAN)->mapWithKeys(fn ($judul, $kolom) => [$judul => IsiSpo::blok($spo->{$kolom})]);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>SPO {{ $spo->nomor }}</title>
    <style>
        /* Kertas A4, margin seperti contoh */
        @page { margin: 16mm 18mm 16mm 20mm; }
        /* Font Times 11 pt seperti dokumen SPO */
        body { font-family: 'Times', 'Times New Roman', serif; font-size: 11pt; color: #000; line-height: 1.25; }
        /* Tabel utama selebar kertas */
        .spo { width: 100%; border-collapse: collapse; }
        .spo td { border: 0.8px solid #000; padding: 5px 7px; vertical-align: middle; }
        /* Kolom logo + alamat */
        .logo { width: 28%; text-align: center; font-size: 7.5pt; line-height: 1.2; }
        .logo img { width: 62px; margin-bottom: 4px; }
        /* Judul SPO */
        .judul { text-align: center; font-weight: bold; font-size: 11.5pt; padding: 12px 8px; }
        /* Sel No. Dokumen / Revisi / Halaman / Tanggal / Ditetapkan rata tengah */
        .tengah { text-align: center; }
        .kecil { font-size: 8.5pt; }
        /* Label "Standar Prosedur Operasional" */
        .label-spo { text-align: center; font-weight: bold; font-size: 12pt; }
        /* Nama penanda tangan */
        .ttd-nama { font-weight: bold; text-decoration: underline; }
        /* Tinggi baris kepala dibuat tetap supaya posisi sel Halaman sama di setiap halaman */
        .baris-judul td { height: 58pt; }
        .baris-nomor td { height: 50pt; vertical-align: top; padding-top: 8pt; }
        /* Nomor halaman n/N ditulis CetakSpo (page_text dompdf) di tengah sel Halaman, ±104 pt dari tepi atas area cetak.
           Kalau margin / tinggi baris / lebar kolom diubah, sesuaikan konstanta di Modules/Spo/Services/CetakSpo.php */
        /* Kolom judul bagian (Pengertian, Tujuan, ...) */
        .label { width: 28%; }
        /* Isi bagian rata kiri-kanan */
        .isi { text-align: justify; }
        .isi p { margin: 0 0 4px; }
        .isi ol, .isi ul { margin: 0 0 4px; padding-left: 18px; }
        .isi table { border-collapse: collapse; }
        .isi table td, .isi table th { border: 0.6px solid #000; padding: 2px 4px; }
        .isi img { max-width: 100%; }
        /* Butir daftar: nomor | teks (tanpa garis) */
        .isi table.butir { width: 100%; border-collapse: collapse; margin: 0 0 2px; }
        .isi table.butir td { border: none; padding: 0; vertical-align: top; }
        .isi table.butir td.no { width: 22px; text-align: left; }
        .isi table.butir td.teks { text-align: justify; }
        .isi table.butir td.teks p { margin: 0; }
        /* Baris lanjutan satu bagian: garis atas/bawah dihilangkan supaya tampak satu sel */
        .spo td.sambung-atas { border-top: none; padding-top: 0; }
        .spo td.sambung-bawah { border-bottom: none; padding-bottom: 1px; }
    </style>
</head>
<body>
<table class="spo">
    {{-- Kepala tabel: diulang otomatis di setiap halaman --}}
    <thead>
        <tr class="baris-judul">
            {{-- Logo + nama & alamat RS --}}
            <td class="logo" rowspan="2">
                <img src="data:image/png;base64,{{ $logo }}" alt="Logo"><br>
                {{ $namaRs }}<br>
                {{ Parameter::ambil('kop_alamat') }}
            </td>
            {{-- Judul SPO huruf besar --}}
            <td class="judul" colspan="3">{{ mb_strtoupper($spo->judul) }}</td>
        </tr>
        <tr class="baris-nomor">
            {{-- No. Dokumen --}}
            <td class="tengah kecil" style="width: 27%; padding-left: 2px; padding-right: 2px;">No. Dokumen<br><br>{{ $spo->nomor }}</td>
            {{-- No. Revisi --}}
            <td class="tengah" style="width: 22%;">No. Revisi<br><br>{{ $spo->labelRevisi() }}</td>
            {{-- Halaman n/N --}}
            <td class="tengah" style="width: 23%;">Halaman<br><br></td>
        </tr>
    </thead>
    <tbody>
        {{-- Label SPO + Tanggal terbit + Ditetapkan --}}
        <tr>
            <td class="label-spo">Standar Prosedur<br>Operasional</td>
            {{-- Tanggal terbit --}}
            <td class="tengah">Tanggal Terbit<br><br>{{ $spo->tanggalTerbitPanjang() }}</td>
            {{-- Ditetapkan: Direktur --}}
            <td class="tengah" colspan="2" style="padding-top: 4px;">
                Ditetapkan<br>
                {{ $spo->ditetapkan_jabatan }}
                {{-- Ruang tanda tangan --}}
                <div style="height: 52px;"></div>
                @if (trim((string) $spo->ditetapkan_nama) !== '')
                    <span class="ttd-nama">{{ $spo->ditetapkan_nama }}</span>
                @else
                    (.................................................)
                @endif
            </td>
        </tr>

        {{-- Lima bagian isi; setiap blok satu baris tabel, judul bagian di baris tengah --}}
        @foreach ($bagian as $judul => $blok)
            @php
                // Jumlah baris bagian ini
                $n = count($blok);
                // Judul bagian ditulis di baris tengah supaya tampak di tengah sel
                $barisJudul = intdiv($n - 1, 2);
            @endphp
            @foreach ($blok as $i => $html)
                @php
                    // Kelas garis: baris pertama tanpa garis bawah, tengah tanpa atas-bawah, terakhir tanpa garis atas
                    $kelas = trim(($i > 0 ? 'sambung-atas ' : '').($i < $n - 1 ? 'sambung-bawah' : ''));
                @endphp
                <tr>
                    {{-- Judul bagian --}}
                    <td class="label {{ $kelas }}">{{ $i === $barisJudul ? $judul : '' }}</td>
                    {{-- Isi --}}
                    <td class="isi {{ $kelas }}" colspan="3">{!! $html !!}</td>
                </tr>
            @endforeach
        @endforeach

    </tbody>
</table>
</body>
</html>
