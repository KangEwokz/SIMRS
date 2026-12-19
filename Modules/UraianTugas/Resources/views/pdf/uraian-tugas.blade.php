{{-- Uraian Tugas / JOBDESK (A4 tegak), format kotak header berlogo RS seperti PDF SPO + 4 kolom TTD (Kiri → Kanan).
     Variabel: $dokumen, $pemegang (opsional: SDM pemegang jabatan untuk kolom TTD ke-4).
     Kepala tabel (logo, judul + lokasi perusahaan, No. Dokumen / Tanggal / Halaman) diulang di setiap halaman.
     Isi tiap bagian dipecah per paragraf / butir (IsiSpo::blok) supaya dapat berlanjut rapi ke halaman berikutnya. --}}
@use('App\Support\Parameter')
@use('Modules\Spo\Services\IsiSpo')
@use('Modules\UraianTugas\Models\UraianTugas')
@php
    // Logo RSBH disisipkan base64 supaya dompdf tidak perlu membaca file saat render
    $logo = base64_encode(file_get_contents(public_path('Theme/assets/img/rsbh_logo.png')));
    // Nama RS ditulis "RS. ..." seperti format SPO
    $namaRs = preg_replace('/^Rumah Sakit\s+/i', 'RS. ', Parameter::namaRs());
    // Tiga bagian isi: judul => daftar blok HTML (dipecah per paragraf / butir)
    $bagian = collect(UraianTugas::BAGIAN)->mapWithKeys(fn ($judul, $kolom) => [$judul => IsiSpo::blok($dokumen->{$kolom})]);
    // Daftar 4 TTD urut KIRI → KANAN: Disetujui/Direktur | Mengetahui/HRD | Mengetahui/Kepala Unit | Yang Menerima/Pemegang Jabatan
    $daftarTtd = $dokumen->daftarTtd($pemegang ?? null);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>{{ $dokumen->judul }} — {{ $dokumen->nomor }}</title>
    <style>
        /* Kertas A4, margin sama persis dengan SPO */
        @page { margin: 16mm 18mm 16mm 20mm; }
        /* Font Times 11 pt seperti dokumen SPO */
        body { font-family: 'Times', 'Times New Roman', serif; font-size: 11pt; color: #000; line-height: 1.25; }
        /* Tabel utama selebar kertas */
        .dok { width: 100%; border-collapse: collapse; }
        .dok td { border: 0.8px solid #000; padding: 5px 7px; vertical-align: middle; }
        /* Kolom logo + alamat RS */
        .logo { width: 28%; text-align: center; font-size: 7.5pt; line-height: 1.2; }
        .logo img { width: 62px; margin-bottom: 4px; }
        /* Judul + lokasi perusahaan di kotak header */
        .judul { text-align: center; font-weight: bold; font-size: 12pt; padding: 8px; line-height: 1.3; }
        .lokasi { display: block; margin-top: 3px; font-size: 10pt; font-weight: bold; }
        /* Sel rata tengah & kecil */
        .tengah { text-align: center; }
        .kecil { font-size: 8.5pt; }
        /* Tinggi baris kepala tetap supaya posisi nomor halaman n/N sama di setiap halaman (lihat CetakUraianTugas.php) */
        .baris-judul td { height: 58pt; }
        .baris-nomor td { height: 50pt; vertical-align: top; padding-top: 8pt; }
        /* Kolom judul bagian */
        .label { width: 28%; font-weight: bold; }
        /* Isi bagian rata kiri-kanan (sama persis dengan SPO) */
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
        .dok td.sambung-atas { border-top: none; padding-top: 0; }
        .dok td.sambung-bawah { border-bottom: none; padding-bottom: 1px; }
        /* Blok 4 tanda tangan sejajar (tidak terpotong antarhalaman) */
        .ttd-wrap { margin-top: 10px; page-break-inside: avoid; }
        .ttd { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .ttd td { width: 25%; border: 0.8px solid #000; padding: 6px 4px; text-align: center; vertical-align: top; font-size: 9.5pt; line-height: 1.25; }
        .ttd-ruang { height: 54px; }
        .ttd-nama { font-weight: bold; text-decoration: underline; }
    </style>
</head>
<body>
<table class="dok">
    {{-- Kepala tabel: diulang otomatis di setiap halaman (sama seperti SPO) --}}
    <thead>
        <tr class="baris-judul">
            {{-- Logo + nama & alamat RS --}}
            <td class="logo" rowspan="2">
                <img src="data:image/png;base64,{{ $logo }}" alt="Logo"><br>
                {{ $namaRs }}<br>
                {{ Parameter::ambil('kop_alamat') }}
            </td>
            {{-- 1. Judul Uraian Tugas / JOBDESK + 2. Lokasi Perusahaan --}}
            <td class="judul" colspan="3">
                {{ mb_strtoupper($dokumen->judul) }}
                <span class="lokasi">{{ mb_strtoupper($dokumen->lokasi_perusahaan) }}</span>
            </td>
        </tr>
        <tr class="baris-nomor">
            {{-- No. Dokumen (32%) --}}
            <td class="tengah kecil" style="width: 32%; padding-left: 3px; padding-right: 3px;">No. Dokumen<br><br>{{ $dokumen->nomor }}</td>
            {{-- Tanggal (22%) --}}
            <td class="tengah" style="width: 22%; font-size: 9.5pt;">Tanggal<br><br>{{ $dokumen->tanggalDokumenPanjang() }}</td>
            {{-- Halaman n/N (18%, ditulis CetakUraianTugas pada kanvas dompdf) --}}
            <td class="tengah" style="width: 18%;">Halaman<br><br></td>
        </tr>
    </thead>
    <tbody>
        {{-- 3. Nama Uraian Tugas atau JOBDESK --}}
        <tr>
            <td class="label">Nama Uraian Tugas / Jobdesk</td>
            <td colspan="3" style="font-weight: bold; font-size: 11.5pt;">{{ $dokumen->nama_jabatan }}</td>
        </tr>

        {{-- 4–6. Tiga bagian isi (Uraian Tugas, Tanggung Jawab, Wewenang); dipecah per blok sama seperti SPO --}}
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

{{-- 7–10. Blok 4 Tanda Tangan (KIRI → KANAN: Disetujui/Direktur | Mengetahui/HRD | Mengetahui/Kepala Unit | Yang Menerima/Pemegang Jabatan) --}}
<div class="ttd-wrap">
    <table class="ttd">
        <tr>
            @foreach ($daftarTtd as $ttd)
                <td>
                    {{ $ttd['peran'] }},<br>
                    {{ $ttd['jabatan'] }}
                    <div class="ttd-ruang"></div>
                    @if ($ttd['nama'] !== '')
                        <span class="ttd-nama">{{ $ttd['nama'] }}</span>
                    @else
                        (...........................)
                    @endif
                </td>
            @endforeach
        </tr>
    </table>
</div>
</body>
</html>
