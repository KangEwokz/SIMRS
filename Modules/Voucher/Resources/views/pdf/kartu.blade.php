{{-- Print out kartu voucher hotspot satu batch langsung dari browser (window.print()) untuk kertas roll thermal 80×210 mm.
     Nama RS diambil dari Pengaturan › Identitas Aplikasi (nama RS singkat); nama & sandi WiFi bersifat statis (bisa ditimpa lewat Setting Parameter) --}}
@php
    // Nama RS singkat, dibaca sekali untuk semua kartu (dari cache parameter, tanpa query tambahan)
    $namaRs = \App\Support\Identitas::namaRs();
    // Nama WiFi statis untuk langkah 1 (bawaan "RS BHAKTI HUSADA", bisa ditimpa lewat parameter voucher_wifi_nama)
    $namaWifi = \App\Support\Parameter::ambil('voucher_wifi_nama', 'RS BHAKTI HUSADA');
    // Password/sandi WiFi statis untuk langkah 1 (bawaan "rsbh2pwk", bisa ditimpa lewat parameter voucher_wifi_sandi)
    $sandiWifi = \App\Support\Parameter::ambil('voucher_wifi_sandi', 'rsbh2pwk');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Skala tampilan sesuai lebar layar --}}
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Judul dokumen --}}
    <title>Voucher {{ $batch }}</title>
    {{-- Gaya khusus print out kertas roll thermal 80×210 mm --}}
    <style>
        /* Ukuran kertas roll thermal 80×210 mm tanpa margin bawaan browser (menyembunyikan header/footer URL otomatis) */
        @page {
            /* Lebar 80 mm × tinggi 210 mm */
            size: 80mm 210mm;
            /* Margin 0 agar lebar penuh 80 mm terkontrol dari padding .kertas */
            margin: 0;
        }
        /* Hitung lebar termasuk padding dan garis tepi */
        * {
            /* Mencegah elemen melebar melewati batas 80 mm */
            box-sizing: border-box;
        }
        /* Gaya huruf dasar hitam pekat agar hasil cetak printer thermal tajam */
        body {
            /* Huruf sans-serif bersih yang tajam di printer thermal */
            font-family: Arial, Helvetica, sans-serif;
            /* Ukuran huruf dasar */
            font-size: 7.5pt;
            /* Hitam pekat agar kontras maksimal di kertas thermal */
            color: #000;
            /* Jarak antar baris */
            line-height: 1.3;
            /* Hilangkan margin bawaan browser */
            margin: 0;
            /* Hilangkan padding bawaan browser */
            padding: 0;
        }
        /* Wadah kertas selebar total roll 80 mm (area cetak aman 72 mm dengan padding kiri-kanan 4 mm) */
        .kertas {
            /* Lebar persis mengikuti kertas roll 80 mm */
            width: 80mm;
            /* Padding atas-bawah 1.5 mm, kiri-kanan 4 mm agar tepi tidak terpotong printhead thermal (area efektif 72 mm) */
            padding: 1.5mm 4mm;
            /* Latar putih bersih */
            background: #fff;
        }
        /* Pembungkus tiap kartu agar tidak terpotong di tengah batas halaman 210 mm */
        .potongan {
            /* Jarak vertikal aman antar kartu (3 mm total antar kartu, 3 mm dari tepi atas kertas) */
            padding: 1.5mm 0;
            /* Jangan memotong satu kartu di batas halaman 210 mm */
            break-inside: avoid;
            /* Dukungan browser lama untuk mencegah pemotongan kartu */
            page-break-inside: avoid;
        }
        /* Satu kartu voucher: bingkai garis putus-putus untuk digunting */
        .kartu {
            /* Garis putus-putus hitam tegas */
            border: 1.2px dashed #000;
            /* Ruang dalam kartu */
            padding: 2.5mm 2.8mm;
            /* Penuh mengikuti area cetak 72 mm */
            width: 100%;
        }
        /* Baris atas kartu: nama RS di kiri + lencana profil & catatan di kanan */
        .atas {
            /* Susun sejajar kiri-kanan */
            display: flex;
            /* Nama RS kiri, grup lencana kanan */
            justify-content: space-between;
            /* Sejajar vertikal di tengah */
            align-items: center;
            /* Jarak aman antara nama RS dan lencana */
            gap: 1.5mm;
            /* Garis pemisah bawah yang tegas */
            border-bottom: 1.2px solid #000;
            /* Jarak isi ke garis bawah */
            padding-bottom: 1.6mm;
            /* Jarak ke baris pasien & masa berlaku */
            margin-bottom: 1.6mm;
        }
        /* Nama rumah sakit */
        .rs {
            /* Cetak tebal */
            font-weight: 700;
            /* Ukuran huruf judul RS menonjol */
            font-size: 9pt;
            /* Tinggi baris rapat */
            line-height: 1.15;
            /* Izinkan menyusut bila lencana cukup panjang */
            min-width: 0;
        }
        /* Wadah grup lencana (profil + catatan/kamar) di kanan atas */
        .lencana-grup {
            /* Susun berdampingan */
            display: flex;
            /* Turun baris rapi bila teks sangat panjang */
            flex-wrap: wrap;
            /* Rata kanan */
            justify-content: flex-end;
            /* Sejajar vertikal */
            align-items: center;
            /* Jarak antar lencana */
            gap: 1mm;
            /* Tidak mengecil melebihi teks */
            flex-shrink: 0;
            /* Batasi lebar maksimal agar nama RS tetap terbaca */
            max-width: 52%;
        }
        /* Lencana profil bergaris tepi hitam latar putih (mis. PANDU) */
        .badge-profil {
            /* Garis tepi hitam */
            border: 1px solid #000;
            /* Sudut membulat halus */
            border-radius: 3px;
            /* Ruang dalam lencana */
            padding: 0.45mm 1.5mm;
            /* Ukuran huruf lencana */
            font-size: 6.5pt;
            /* Cetak tebal */
            font-weight: 700;
            /* Tinggi baris rapat */
            line-height: 1.15;
            /* Tidak pecah baris */
            white-space: nowrap;
        }
        /* Lencana catatan/kamar berlatar hitam teks putih (mis. VIP 2) */
        .badge-catatan {
            /* Garis tepi hitam sepadan dengan badge profil */
            border: 1px solid #000;
            /* Latar hitam penuh */
            background: #000;
            /* Teks putih kontras */
            color: #fff;
            /* Sudut membulat halus */
            border-radius: 3px;
            /* Ruang dalam lencana */
            padding: 0.45mm 1.5mm;
            /* Ukuran huruf lencana */
            font-size: 6.5pt;
            /* Cetak tebal */
            font-weight: 700;
            /* Tinggi baris rapat */
            line-height: 1.15;
            /* Pecah baris bila catatan sangat panjang */
            word-break: break-word;
        }
        /* Baris kedua: nama pasien + MR di kiri, masa berlaku di kanan */
        .info-baris {
            /* Susun sejajar kiri-kanan */
            display: flex;
            /* Pasien kiri, berlaku kanan */
            justify-content: space-between;
            /* Sejajar di garis dasar huruf */
            align-items: baseline;
            /* Jarak aman kiri-kanan */
            gap: 1.5mm;
            /* Ukuran huruf informasi pasien & berlaku */
            font-size: 7.2pt;
            /* Tinggi baris rapat */
            line-height: 1.25;
        }
        /* Nama pasien + nomor MR dicetak tebal */
        .info-pasien {
            /* Cetak tebal */
            font-weight: 700;
            /* Izinkan membungkus baris untuk nama panjang */
            min-width: 0;
            /* Pecah kata panjang agar tidak melebar */
            word-break: break-word;
        }
        /* Keterangan masa berlaku di sisi kanan */
        .info-berlaku {
            /* Tetap satu baris */
            white-space: nowrap;
            /* Tidak mengecil */
            flex-shrink: 0;
        }
        /* Kotak langkah berbingkai hitam dengan sudut membulat (Langkah 1 & Langkah 2) */
        .kotak {
            /* Garis tepi hitam */
            border: 1px solid #000;
            /* Sudut membulat */
            border-radius: 4px;
            /* Potong sudut header agar mengikuti lengkungan kotak */
            overflow: hidden;
            /* Jarak atas antar kotak */
            margin-top: 2mm;
        }
        /* Judul kotak langkah 1 (latar abu muda, teks hitam) */
        .kotak-judul-terang {
            /* Latar abu lembut */
            background: #E2E5E9;
            /* Teks hitam */
            color: #000;
            /* Garis pemisah bawah ke isi kotak */
            border-bottom: 1px solid #000;
            /* Ruang dalam judul */
            padding: 0.9mm 1.8mm;
            /* Ukuran huruf judul langkah */
            font-size: 7pt;
            /* Tinggi baris rapat */
            line-height: 1.2;
        }
        /* Judul kotak langkah 2 (latar hitam penuh, teks putih) */
        .kotak-judul-gelap {
            /* Latar hitam penuh */
            background: #000;
            /* Teks putih kontras */
            color: #fff;
            /* Ruang dalam judul */
            padding: 0.9mm 1.8mm;
            /* Ukuran huruf judul langkah */
            font-size: 7pt;
            /* Tinggi baris rapat */
            line-height: 1.2;
        }
        /* Isi kotak langkah 1: nama WiFi dan sandi WiFi statis */
        .kotak-isi-wifi {
            /* Ruang dalam kotak WiFi */
            padding: 1.4mm 1.8mm;
            /* Ukuran huruf keterangan WiFi */
            font-size: 7.8pt;
            /* Jarak antar baris lega */
            line-height: 1.45;
        }
        /* Nilai nama WiFi dan sandi WiFi ditebalkan dengan huruf monospace agar mudah dibaca */
        .nilai-wifi {
            /* Huruf monospace agar huruf dan angka jelas dibedakan */
            font-family: 'Courier New', Consolas, monospace;
            /* Cetak tebal */
            font-weight: 700;
            /* Sedikit lebih besar dari label */
            font-size: 8.4pt;
        }
        /* Isi kotak langkah 2: dua kolom Username dan Password dipisah garis vertikal di tengah */
        .kotak-isi-login {
            /* Susun horizontal 2 kolom + garis pemisah */
            display: flex;
            /* Samakan tinggi kolom */
            align-items: stretch;
            /* Ruang dalam kotak login */
            padding: 1.6mm 1mm;
        }
        /* Masing-masing kolom Username dan Password */
        .kolom-kredensial {
            /* Bagi lebar sama rata 50%-50% */
            flex: 1;
            /* Izinkan teks panjang membungkus rapi */
            min-width: 0;
            /* Rata tengah */
            text-align: center;
            /* Ruang kiri-kanan kolom */
            padding: 0 1.2mm;
        }
        /* Garis vertikal tipis pemisah antara Username dan Password */
        .pemisah-vertikal {
            /* Lebar garis 1 px */
            width: 1px;
            /* Warna hitam pekat */
            background: #000;
            /* Jarak kecil atas-bawah agar tidak menempel ke garis tepi kotak */
            margin: 0.5mm 0;
            /* Jangan menyusut */
            flex-shrink: 0;
        }
        /* Label "Username" dan "Password" */
        .label {
            /* Tampil di baris sendiri */
            display: block;
            /* Ukuran huruf label */
            font-size: 7pt;
            /* Tinggi baris rapat */
            line-height: 1.2;
            /* Jarak ke kode */
            margin-bottom: 0.5mm;
            /* Hitam pekat */
            color: #000;
        }
        /* Kode username dan password ukuran besar & tebal */
        .kode {
            /* Tampil di baris sendiri */
            display: block;
            /* Huruf monospace agar huruf dan angka tidak tertukar */
            font-family: 'Courier New', Consolas, monospace;
            /* Ukuran besar dan menonjol */
            font-size: 11pt;
            /* Cetak tebal */
            font-weight: 700;
            /* Jarak antar huruf */
            letter-spacing: 0.3pt;
            /* Tinggi baris rapat */
            line-height: 1.15;
            /* Pecah bila kode sangat panjang agar tidak keluar kotak */
            word-break: break-all;
        }
        /* Pesan peringatan miring di bagian paling bawah kartu */
        .peringatan {
            /* Jarak dari kotak langkah 2 */
            margin-top: 1.8mm;
            /* Ukuran huruf kecil agar pas satu baris */
            font-size: 6.2pt;
            /* Huruf miring */
            font-style: italic;
            /* Rata tengah */
            text-align: center;
            /* Tinggi baris rapat */
            line-height: 1.25;
        }
        /* Tampilan pratinjau di layar browser (menampilkan ukuran kertas 80×210 mm + tombol Cetak) */
        @media screen {
            /* Latar abu lembut di luar kertas */
            html {
                /* Warna latar layar */
                background: #E9EEF1;
            }
            /* Ruang keliling pratinjau kertas */
            body {
                /* Jarak dari tepi jendela browser */
                padding: 14px 12px 24px;
            }
            /* Bilah tombol cetak di atas kertas (tidak ikut tercetak) */
            .alat {
                /* Lebar sejajar dengan kertas 80 mm */
                width: 80mm;
                /* Posisi di tengah layar */
                margin: 0 auto 10px;
                /* Susun keterangan kiri dan tombol kanan */
                display: flex;
                /* Sejajar vertikal */
                align-items: center;
                /* Renggangkan kiri-kanan */
                justify-content: space-between;
                /* Jarak antar elemen */
                gap: 8px;
                /* Tetap terlihat saat digulir */
                position: sticky;
                /* Menempel di bagian atas jendela */
                top: 8px;
                /* Latar putih kartu kecil */
                background: #fff;
                /* Ruang dalam bilah */
                padding: 8px 10px;
                /* Sudut membulat */
                border-radius: 8px;
                /* Bayangan halus */
                box-shadow: 0 1px 6px rgba(0, 0, 0, 0.12);
            }
            /* Teks info ukuran kertas pada bilah alat */
            .alat-info {
                /* Ukuran teks keterangan */
                font-size: 11px;
                /* Warna teks abu gelap */
                color: #334155;
                /* Tinggi baris rapat */
                line-height: 1.3;
            }
            /* Tombol cetak ulang */
            .alat button {
                /* Ikuti huruf dokumen */
                font: inherit;
                /* Ukuran teks tombol */
                font-size: 12px;
                /* Cetak tebal */
                font-weight: 700;
                /* Ruang dalam tombol */
                padding: 6px 14px;
                /* Sudut membulat */
                border-radius: 6px;
                /* Tanpa garis tepi */
                border: 0;
                /* Warna aksen aplikasi */
                background: #0F6E66;
                /* Teks putih */
                color: #fff;
                /* Kursor tangan */
                cursor: pointer;
                /* Tidak pecah baris */
                white-space: nowrap;
            }
            /* Pratinjau kertas roll 80×210 mm di tengah layar */
            .kertas {
                /* Tinggi minimal 210 mm di layar agar proporsi total kertas 80×210 mm terlihat jelas */
                min-height: 210mm;
                /* Posisi di tengah layar */
                margin: 0 auto;
                /* Bayangan kertas */
                box-shadow: 0 1px 6px rgba(0, 0, 0, 0.15);
            }
        }
        /* Aturan khusus saat dicetak ke printer thermal */
        @media print {
            /* Pastikan halaman dan warna latar (badge hitam, header abu & hitam) ikut tercetak persis */
            html, body {
                /* Lebar persis 80 mm */
                width: 80mm;
                /* Tanpa margin */
                margin: 0;
                /* Tanpa padding */
                padding: 0;
                /* Latar putih */
                background: #fff;
                /* Paksa browser mencetak warna latar (WebKit/Chromium) */
                -webkit-print-color-adjust: exact;
                /* Paksa browser mencetak warna latar (standar CSS) */
                print-color-adjust: exact;
            }
            /* Sembunyikan bilah tombol cetak saat diprint */
            .alat {
                /* Tidak ditampilkan di hasil cetak */
                display: none;
            }
            /* Kertas saat dicetak: tinggi otomatis mengikuti jumlah kartu agar roll thermal tidak boros kertas kosong */
            .kertas {
                /* Lebar persis 80 mm */
                width: 80mm;
                /* Tinggi mengikuti isi kartu, tanpa memaksa ruang kosong di bawah kartu terakhir */
                min-height: auto;
                /* Tanpa margin luar */
                margin: 0;
                /* Tanpa bayangan */
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    {{-- Bilah tombol cetak ulang + info ukuran kertas (hanya tampil di layar, tidak ikut tercetak) --}}
    <div class="alat">
        {{-- Keterangan ukuran kertas roll & jumlah voucher --}}
        <div class="alat-info">
            {{-- Ukuran kertas roll --}}
            <strong>Roll 80 × 210 mm</strong><br>
            {{-- Jumlah kartu dalam batch --}}
            {{ $daftar->count() }} voucher
        </div>
        {{-- Tombol cetak ulang langsung ke browser --}}
        <button type="button" onclick="window.print()">Cetak</button>
    </div>

    {{-- Area kertas roll thermal 80×210 mm (1 kolom vertikal) --}}
    <div class="kertas">
        {{-- Setiap voucher dalam batch dicetak satu per baris vertikal --}}
        @foreach ($daftar as $v)
            {{-- Pembungkus kartu agar tidak terpotong di batas halaman 210 mm --}}
            <div class="potongan">
                {{-- Satu kartu voucher --}}
                <div class="kartu">
                    {{-- Baris atas: nama RS di kiri + lencana profil & catatan/kamar di kanan --}}
                    <div class="atas">
                        {{-- Nama RS huruf kapital --}}
                        <span class="rs">{{ mb_strtoupper($namaRs) }}</span>
                        {{-- Grup lencana kanan atas --}}
                        <span class="lencana-grup">
                            {{-- Lencana profil voucher (bingkai hitam, latar putih) --}}
                            <span class="badge-profil">{{ $v->label_profil }}</span>
                            {{-- Lencana catatan/kamar (latar hitam, teks putih; hanya tampil jika catatan diisi) --}}
                            @if (filled($v->catatan))
                                <span class="badge-catatan">{{ mb_strtoupper($v->catatan) }}</span>
                            @endif
                        </span>
                    </div>

                    {{-- Baris pasien + MR di kiri, masa berlaku bahasa Indonesia di kanan --}}
                    <div class="info-baris">
                        {{-- Nama pasien huruf kapital + nomor MR --}}
                        <span class="info-pasien">{{ mb_strtoupper($v->nama_pasien ?: '-') }} &bull; MR {{ $v->no_mr ?: '-' }}</span>
                        {{-- Masa berlaku diformat mudah dibaca (mis. "3d" → "3 Hari") --}}
                        <span class="info-berlaku">Berlaku: <strong>{{ ucwords(\App\Models\ProfilVoucher::labelBatas($v->batas_waktu)) }}</strong></span>
                    </div>

                    {{-- Langkah 1: Informasi statis sambungkan ke WiFi --}}
                    <div class="kotak">
                        {{-- Judul langkah 1 --}}
                        <div class="kotak-judul-terang"><strong>1. SAMBUNGKAN KE WIFI</strong> (Pengaturan HP)</div>
                        {{-- Isi nama WiFi dan sandi WiFi --}}
                        <div class="kotak-isi-wifi">
                            {{-- Nama WiFi --}}
                            <div>Nama WiFi: <strong class="nilai-wifi">{{ $namaWifi }}</strong></div>
                            {{-- Sandi WiFi --}}
                            <div>Sandi: <strong class="nilai-wifi">{{ $sandiWifi }}</strong></div>
                        </div>
                    </div>

                    {{-- Langkah 2: Kredensial login akun voucher --}}
                    <div class="kotak">
                        {{-- Judul langkah 2 --}}
                        <div class="kotak-judul-gelap"><strong>2. LOGIN AKUN</strong> (Di Halaman Browser)</div>
                        {{-- Dua kolom Username dan Password dengan pemisah garis vertikal di tengah --}}
                        <div class="kotak-isi-login">
                            {{-- Kolom username --}}
                            <div class="kolom-kredensial">
                                {{-- Label username --}}
                                <span class="label">Username</span>
                                {{-- Nilai username --}}
                                <span class="kode">{{ $v->username }}</span>
                            </div>
                            {{-- Garis pemisah vertikal di tengah --}}
                            <div class="pemisah-vertikal"></div>
                            {{-- Kolom password --}}
                            <div class="kolom-kredensial">
                                {{-- Label password --}}
                                <span class="label">Password</span>
                                {{-- Nilai password --}}
                                <span class="kode">{{ $v->password }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Peringatan penggunaan di bagian bawah kartu --}}
                    <div class="peringatan">"Mohon pastikan voucher ini hanya diterima oleh pihak yang berhak."</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Buka dialog cetak browser otomatis setelah halaman selesai dimuat --}}
    <script>
        // Panggil window.print() begitu seluruh isi halaman siap dicetak
        window.addEventListener('load', () => window.print());
    </script>
</body>
</html>
