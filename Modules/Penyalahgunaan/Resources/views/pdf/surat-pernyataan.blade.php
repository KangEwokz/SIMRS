{{-- Surat Pernyataan Penyalahgunaan Internet (A4 tegak), mirip format RS Bhakti Husada II Purwakarta.
     Variabel: $kasus (relasi unit sudah di-load, form sudah diisi, nomor surat sudah ada).
     Bagian "Statis Saja" ditulis tetap; Nomor / Nama / NIK / Unit / hari / tanggal / temuan diisi otomatis dari kasus. --}}
@php
    // Logo RSBH disisipkan base64 supaya dompdf tidak perlu membaca file saat render
    $logo = base64_encode(file_get_contents(public_path('Theme/assets/img/rsbh_logo.png')));
    // Hari & tanggal pelanggaran diambil dari waktu ditindak (keputusan 1 Des 2026)
    $hari = $kasus->ditindak_at->translatedFormat('l');
    $tanggalPelanggaran = $kasus->ditindak_at->translatedFormat('j F Y');
    // Tanggal surat dibuat = saat Form diisi (stabil, tidak ikut berubah saat dicetak ulang)
    $tanggalSurat = $kasus->diverifikasi_at->translatedFormat('j F Y');
    // Pas foto pelaku (hasil live foto di form): dibaca langsung dari disk & disisipkan base64 supaya pasti muncul di PDF
    $fotoPath = $kasus->foto ? storage_path('app/public/'.$kasus->foto) : null;
    $fotoBase64 = ($fotoPath && is_file($fotoPath)) ? base64_encode(file_get_contents($fotoPath)) : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Surat Pernyataan {{ $kasus->nomor_surat }}</title>
    <style>
        /* Kertas A4, margin wajar untuk surat resmi */
        @page { margin: 14mm 18mm; }
        /* Font serif supaya mirip surat resmi, ukuran 11 pt */
        body { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 11pt; color: #000; line-height: 1.5; }
        /* Tabel kop: logo + identitas RS */
        .kop { width: 100%; border-collapse: collapse; }
        /* Logo kiri */
        .kop .logo { width: 90px; vertical-align: middle; text-align: center; }
        .kop .logo img { width: 78px; }
        /* Blok identitas RS, rata tengah */
        .kop .id { text-align: center; vertical-align: middle; }
        /* Nama RS besar hijau */
        .rs-nama { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 20pt; font-weight: bold; color: #2e8b57; letter-spacing: 0.5px; }
        /* Kota di bawah nama */
        .rs-kota { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 13pt; font-weight: bold; color: #2e8b57; margin-top: -2px; }
        /* Baris alamat kecil */
        .rs-alamat { font-size: 9pt; color: #2e8b57; margin-top: 3px; }
        /* Garis ganda hijau pemisah kop */
        .garis { border-top: 2px solid #2e8b57; border-bottom: 1px solid #2e8b57; height: 3px; margin: 4px 0 14px; }
        /* Tabel data (Nomor/Sifat, identitas) tanpa garis */
        .rincian td { vertical-align: top; padding: 1px 0; }
        /* Kolom label rincian */
        .rincian .label { width: 95px; }
        /* Kolom titik dua */
        .rincian .pisah { width: 12px; }
        /* Paragraf isi: rata kiri-kanan, baris pertama menjorok */
        p.isi { text-align: justify; text-indent: 40px; margin: 0 0 8px; }
        /* Paragraf tanpa jorok */
        p.rata { text-align: justify; margin: 10px 0 6px; }
        /* Penekanan judul perihal (miring + garis bawah seperti contoh) */
        .perihal { font-style: italic; text-decoration: underline; }
        /* Blok tanda tangan */
        .ttd { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .ttd td { vertical-align: top; width: 50%; }
        /* Rata tengah untuk kolom tanda tangan kanan/kiri */
        .tengah { text-align: center; }
        /* Ruang untuk tanda tangan basah */
        .ruang { height: 70px; }
        /* Tembusan di kaki surat */
        .tembusan { margin-top: 24px; font-size: 10.5pt; }
        /* Daftar tembusan */
        .tembusan ol { margin: 2px 0 0; padding-left: 26px; }
    </style>
</head>
<body>
    {{-- ===== Kop surat (statis) ===== --}}
    <table class="kop">
        <tr>
            {{-- Logo --}}
            <td class="logo"><img src="data:image/png;base64,{{ $logo }}" alt="Logo RSBH"></td>
            {{-- Identitas RS --}}
            <td class="id">
                {{-- Nama rumah sakit --}}
                <div class="rs-nama">{{ mb_strtoupper(\App\Support\Parameter::ambil('kop_nama_rs')) }}</div>
                {{-- Kota --}}
                <div class="rs-kota">{{ mb_strtoupper(\App\Support\Parameter::ambil('kop_kota')) }}</div>
                {{-- Alamat + telepon & fax (Setting Parameter) satu paragraf, terlipat otomatis jadi 2 baris --}}
                <div class="rs-alamat">{{ \App\Support\Parameter::ambil('kop_alamat') }} {{ str_replace(' · ', ' ', \App\Support\Parameter::kontak()) }}</div>
            </td>
        </tr>
    </table>
    {{-- Garis pemisah hijau --}}
    <div class="garis"></div>

    {{-- ===== Nomor surat & perihal ===== --}}
    <table class="rincian">
        {{-- Nomor (otomatis per periode bulan, kembali ke 001 tiap bulan) --}}
        <tr><td class="label">Nomor</td><td class="pisah">:</td><td>{{ $kasus->nomor_surat }}</td></tr>
        {{-- Sifat (statis) --}}
        <tr><td class="label">Sifat</td><td class="pisah">:</td><td>Penting</td></tr>
        {{-- Perihal (statis) --}}
        <tr><td class="label">Perihal</td><td class="pisah">:</td><td class="perihal">Penyalahgunaan Internet {{ \App\Support\Parameter::namaRs() }}</td></tr>
        {{-- Lampiran (statis) --}}
        <tr><td class="label">Lamp</td><td class="pisah">:</td><td>1 Berkas</td></tr>
    </table>

    {{-- ===== Tujuan (Setting Parameter pernyataan_tujuan, bawaan "Kepala Bidang HRD") ===== --}}
    <p style="margin: 14px 0 0;">Yang terhormat.</p>
    <p style="margin: 0; font-weight: bold;">{{ \App\Support\Parameter::ambil('pernyataan_tujuan', 'Kepala Bidang HRD') }}</p>
    <p style="margin: 0;">Di</p>
    <p style="margin: 0 0 0 40px; font-weight: bold;">Tempat</p>

    {{-- Pembuka --}}
    <p style="margin: 10px 0 8px;">Dengan hormat,</p>

    {{-- ===== Identitas pelaku (kiri) + pas foto 3x4 (kanan) ===== --}}
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            {{-- Kolom kiri: identitas otomatis --}}
            <td style="vertical-align: top;">
                <table class="rincian">
                    {{-- Nama --}}
                    <tr><td class="label">Nama</td><td class="pisah">:</td><td>{{ $kasus->nama }}</td></tr>
                    {{-- NIK / NIP --}}
                    <tr><td class="label">NIK / NIP</td><td class="pisah">:</td><td>{{ $kasus->nik }}</td></tr>
                    {{-- Divisi / Unit --}}
                    <tr><td class="label">Divisi / Unit</td><td class="pisah">:</td><td>{{ $kasus->unit?->nama ?? '—' }}</td></tr>
                </table>
            </td>
            {{-- Kolom kanan: pas foto 3x4 cm dari hasil live foto --}}
            <td style="width: 3cm; vertical-align: top; text-align: right;">
                {{-- Kotak pas foto ukuran 3x4 cm --}}
                <div style="width: 3cm; height: 4cm; border: 1px solid #555; overflow: hidden;">
                    @if ($fotoBase64)
                        {{-- Foto pelaku memenuhi kotak --}}
                        <img src="data:image/jpeg;base64,{{ $fotoBase64 }}" style="width: 3cm; height: 4cm;" alt="Pas foto">
                    @else
                        {{-- Belum ada foto --}}
                        <div style="padding-top: 1.5cm; text-align: center; font-size: 8pt; color: #999;">Pas foto 3×4</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- Kalimat pembuka pernyataan (statis) --}}
    <p class="rata">Dengan ini menyatakan dengan sesungguhnya dan tanpa paksaan dari pihak mana pun bahwa:</p>

    {{-- Pernyataan 1 (sebagian otomatis: hari, tanggal, temuan) --}}
    <p class="isi">Saya mengakui telah melakukan pelanggaran penyalahgunaan fasilitas jaringan internet milik {{ \App\Support\Parameter::namaRs() }} pada hari {{ $hari }}, tanggal {{ $tanggalPelanggaran }}, berupa akses ke {{ $kasus->temuan ?: '—' }}.</p>

    {{-- Pernyataan 2 (statis) --}}
    <p class="isi">Saya menyadari tindakan tersebut melanggar tata tertib serta kebijakan IT (IT Policy) {{ \App\Support\Parameter::namaRs() }} sebagaimana diatur dalam SPO Pengawasan dan Pengendalian Akses Jaringan Internet.</p>

    {{-- Pernyataan 3 (statis) --}}
    <p class="isi">Saya berjanji tidak akan mengulangi pelanggaran serupa maupun pelanggaran tata tertib lainnya, serta akan menggunakan fasilitas internet secara bijak sesuai ketentuan yang berlaku.</p>

    {{-- Pernyataan 4 (statis) --}}
    <p class="isi">Apabila di kemudian hari terbukti melanggar kembali, saya bersedia menerima sanksi tegas sesuai peraturan yang berlaku di {{ \App\Support\Parameter::namaRs() }}, termasuk sanksi administratif hingga pemutusan hubungan kerja tanpa menuntut ganti rugi dalam bentuk apa pun.</p>

    {{-- Pernyataan penutup (statis) --}}
    <p class="isi">Demikian surat pernyataan ini saya buat dengan sebenar-benarnya dalam keadaan sadar dan sehat jasmani maupun rohani untuk dapat dipergunakan sebagaimana mestinya.</p>

    {{-- ===== Tanda tangan ===== --}}
    <table class="ttd">
        {{-- Baris judul kolom --}}
        <tr>
            {{-- Kiri: Mengetahui (HRD) --}}
            <td class="tengah">Mengetahui</td>
            {{-- Kanan: Yang Mengajukan (pelaku) + tanggal surat --}}
            <td class="tengah">
                Yang Mengajukan<br>
                {{ \App\Support\Parameter::ambil('kop_kota') }}, {{ $tanggalSurat }}<br>
                {{ \App\Support\Parameter::namaRs() }}
            </td>
        </tr>
        {{-- Ruang tanda tangan basah --}}
        <tr><td class="ruang"></td><td class="ruang"></td></tr>
        {{-- Baris nama --}}
        <tr>
            {{-- Kiri: kolom nama HRD (diisi tangan) --}}
            <td class="tengah">(………………………………….)</td>
            {{-- Kanan: nama pelaku otomatis --}}
            <td class="tengah"><strong>{{ $kasus->nama }}</strong></td>
        </tr>
    </table>

    {{-- ===== Tembusan (Setting Parameter pernyataan_tembusan, satu butir per baris; kosong = bagian tembusan tidak dicetak) ===== --}}
    @php
        // Butir tembusan dari Setting Parameter (sengaja ditulis sebagai blok PHP, bukan versi satu baris, agar tidak bentrok dengan blok PHP berikutnya)
        $tembusan = \App\Support\Parameter::daftar('pernyataan_tembusan');
    @endphp
    @if ($tembusan)
        <div class="tembusan">
            {{-- Judul --}}
            <div style="text-decoration: underline;">Tembusan :</div>
            {{-- Daftar bernomor --}}
            <ol>
                {{-- Satu butir per baris parameter --}}
                @foreach ($tembusan as $butir)
                    <li>{{ $butir }}</li>
                @endforeach
            </ol>
        </div>
    @endif

    {{-- ===== Lampiran: Log DNS asli MikroTik (halaman terpisah, hanya kalau kasus punya log) — 3 Des 2026 =====
         Dipisah ke halaman sendiri supaya halaman Surat Pernyataan tetap rapi. Isi log ditulis APA ADANYA dari router. --}}
    @php
        // Bukti log hasil saringan (dikirim controller sesuai filter di Detail kasus, 4 Des 2026); tanpa $bukti = seluruh isi
        $buktiLog = $bukti ?? ['teks' => (string) $kasus->log_dns, 'tersaring' => false, 'keterangan' => null, 'jumlah' => null, 'total' => null];
    @endphp
    @if (filled($buktiLog['teks']))
        {{-- Mulai di halaman baru --}}
        <div style="page-break-before: always;">
            {{-- Judul lampiran --}}
            <p style="margin: 0; font-weight: bold; text-align: center; font-size: 12pt;">LAMPIRAN SURAT PERNYATAAN</p>
            {{-- Subjudul --}}
            <p style="margin: 0 0 10px; text-align: center; font-size: 10.5pt;">Bukti Log DNS Perangkat dari Router MikroTik</p>
            {{-- Rincian kasus --}}
            <table class="rincian" style="font-size: 10pt;">
                {{-- Nomor surat yang dilampiri --}}
                <tr><td class="label">Nomor Surat</td><td class="pisah">:</td><td>{{ $kasus->nomor_surat }}</td></tr>
                {{-- Nama pelaku --}}
                <tr><td class="label">Nama</td><td class="pisah">:</td><td>{{ $kasus->nama }}</td></tr>
                {{-- IP + nama perangkat --}}
                <tr><td class="label">Perangkat</td><td class="pisah">:</td><td>{{ $kasus->alamat_ip }}{{ $kasus->nama_perangkat ? ' · '.$kasus->nama_perangkat : '' }}{{ $kasus->mac ? ' · MAC '.$kasus->mac : '' }}</td></tr>
                {{-- Waktu ditindak --}}
                <tr><td class="label">Ditindak</td><td class="pisah">:</td><td>{{ $kasus->ditindak_at->translatedFormat('l, j F Y H.i') }}</td></tr>
                {{-- Filter yang dipakai (kalau bukti disaring) --}}
                @if ($buktiLog['tersaring'])
                    <tr><td class="label">Filter</td><td class="pisah">:</td><td>{{ $buktiLog['keterangan'] }} ({{ $buktiLog['jumlah'] }} dari {{ $buktiLog['total'] }} baris)</td></tr>
                @endif
            </table>
            {{-- Penjelasan cara membaca --}}
            <p style="margin: 8px 0 6px; font-size: 9.5pt; text-align: justify;">Setiap baris adalah satu permintaan alamat situs dari perangkat di atas ke server DNS router, dicatat otomatis oleh MikroTik (tanggal/jam · IP perangkat · nama situs). Baris diawali tanda <strong>#</strong> menunjukkan waktu pengambilan bukti oleh sistem beserta sumbernya.</p>
            {{-- Isi log apa adanya (huruf mono, baris panjang dipatahkan) --}}
            <pre style="font-family: 'DejaVu Sans Mono', monospace; font-size: 7.5pt; line-height: 1.35; white-space: pre-wrap; word-wrap: break-word; border: 1px solid #999; padding: 6px; margin: 0;">{{ $buktiLog['teks'] }}</pre>
        </div>
    @endif
</body>
</html>
