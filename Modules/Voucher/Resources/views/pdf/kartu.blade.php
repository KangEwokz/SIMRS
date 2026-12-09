{{-- PDF kartu voucher hotspot satu batch (A4, 2 kolom, hitam-putih, ±80×50 mm per kartu). Dibuat dompdf.
     Nama RS dari Pengaturan › Identitas Aplikasi (nama RS singkat), bukan tulisan tetap di kode --}}
@php
    // Nama RS singkat, dibaca sekali untuk semua kartu (dari cache parameter, tanpa query tambahan)
    $namaRs = \App\Support\Identitas::namaRs();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Voucher {{ $batch }}</title>
    {{-- Gaya khusus kartu --}}
    <style>
        /* Margin kertas */
        @page { margin: 12mm 10mm; }
        /* Huruf dasar DejaVu (bawaan dompdf, mendukung semua huruf) */
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8pt; color: #000; }
        /* Tabel penyusun kolom */
        table.susun { width: 100%; border-collapse: separate; border-spacing: 4mm 4mm; }
        /* Satu sel = satu kartu */
        td.sel { width: 50%; vertical-align: top; }
        /* Kartu: bingkai putus-putus untuk digunting */
        .kartu { border: 1px dashed #000; padding: 3mm; height: 44mm; }
        /* Baris atas: nama RS + profil */
        .atas { border-bottom: 1px solid #000; padding-bottom: 1.5mm; margin-bottom: 2mm; }
        /* Nama RS */
        .rs { font-weight: bold; font-size: 9pt; }
        /* Profil di kanan */
        .profil { float: right; border: 1px solid #000; padding: 0 1.5mm; font-size: 7pt; font-weight: bold; }
        /* Nama pasien */
        .pasien { font-weight: bold; font-size: 8.5pt; }
        /* Tabel username + password */
        table.kredensial { width: 100%; border-collapse: collapse; margin-top: 2mm; }
        /* Kotak kredensial */
        table.kredensial td { width: 50%; border: 1px solid #000; padding: 1.5mm; text-align: center; }
        /* Label kecil */
        .label { display: block; font-size: 6.5pt; color: #333; }
        /* Kode besar */
        .kode { display: block; font-family: 'DejaVu Sans Mono', monospace; font-size: 11pt; font-weight: bold; letter-spacing: 0.5pt; }
        /* Pita nama Wi-Fi */
        .wifi { margin-top: 2mm; background: #000; color: #fff; text-align: center; font-weight: bold; font-size: 7.5pt; padding: 0.8mm; letter-spacing: 1pt; }
        /* Peringatan */
        .peringatan { margin-top: 1.5mm; font-size: 6.5pt; font-style: italic; text-align: center; }
        /* Kaki */
        .kaki { margin-top: 1mm; font-size: 6.5pt; text-align: center; color: #333; }
    </style>
</head>
<body>
    {{-- Kartu disusun 2 per baris --}}
    <table class="susun">
        @foreach ($daftar->chunk(2) as $baris)
            <tr>
                @foreach ($baris as $v)
                    <td class="sel">
                        {{-- Satu kartu --}}
                        <div class="kartu">
                            {{-- Nama RS + profil --}}
                            <div class="atas"><span class="profil">{{ $v->label_profil }}</span><span class="rs">{{ mb_strtoupper($namaRs) }}</span></div>
                            {{-- Pasien + MR --}}
                            <div><span class="pasien">{{ $v->nama_pasien ?: '-' }}</span> · MR <strong>{{ $v->no_mr ?: '-' }}</strong></div>
                            {{-- Username + password --}}
                            <table class="kredensial">
                                <tr>
                                    {{-- Username --}}
                                    <td><span class="label">Username</span><span class="kode">{{ $v->username }}</span></td>
                                    {{-- Password --}}
                                    <td><span class="label">Password</span><span class="kode">{{ $v->password }}</span></td>
                                </tr>
                            </table>
                            {{-- Nama Wi-Fi --}}
                            <div class="wifi">WIFI RSBH2PWK · berlaku {{ $v->batas_waktu }}</div>
                            {{-- Peringatan --}}
                            <div class="peringatan">"Mohon pastikan voucher ini hanya diterima oleh pihak yang berhak."</div>
                            {{-- Catatan / kaki --}}
                            <div class="kaki">{{ $v->catatan ?: 'Wi-Fi Hotspot '.$namaRs }}</div>
                        </div>
                    </td>
                @endforeach
                {{-- Isi sel kosong kalau jumlah ganjil --}}
                @if ($baris->count() === 1)<td class="sel"></td>@endif
            </tr>
        @endforeach
    </table>
</body>
</html>
