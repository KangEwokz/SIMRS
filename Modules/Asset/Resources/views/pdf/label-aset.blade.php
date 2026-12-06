{{-- PDF label kode aset: kotak-kotak label 3 kolom di kertas A4, siap digunting / ditempel. Variabel: $daftar (koleksi Asset) --}}
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Label Aset</title>
    {{-- Gaya khusus label --}}
    <style>
        /* Margin kertas kecil supaya muat banyak label */
        @page { margin: 10mm; }
        /* Font bawaan dompdf yang lengkap */
        body { font-family: 'DejaVu Sans', sans-serif; color: #16222B; }
        /* Tabel label: 3 kolom sama lebar, jarak antar label */
        table { width: 100%; border-collapse: separate; border-spacing: 3mm; }
        /* Satu label: garis putus-putus sebagai panduan gunting */
        td.label { width: 33%; height: 30mm; border: 1px dashed #9AA8B1; padding: 2.5mm 3mm; vertical-align: top; }
        /* Baris atas label: nama RS tosca */
        .rs { font-size: 6.5pt; color: #0F6E66; font-weight: bold; }
        /* Kode aset besar */
        .kode { font-size: 15pt; font-weight: bold; letter-spacing: 0.5px; margin: 1.5mm 0 1mm; }
        /* Baris keterangan kecil */
        .ket { font-size: 7pt; color: #3D4C56; }
        /* Hindari label terpotong di pergantian halaman */
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    {{-- Tabel label, 3 per baris --}}
    <table>
        {{-- Pecah daftar aset menjadi baris berisi 3 --}}
        @foreach ($daftar->chunk(3) as $baris)
            <tr>
                {{-- Satu label per aset --}}
                @foreach ($baris as $a)
                    <td class="label">
                        {{-- Nama RS + unit IT --}}
                        <div class="rs">{{ \App\Support\Preferensi::ambil('kop_nama_rs') }} · ASET IT</div>
                        {{-- Kode aset --}}
                        <div class="kode">{{ $a->kode_asset }}</div>
                        {{-- Jenis + merk --}}
                        <div class="ket">{{ $a->jenis }} {{ $a->merk }}</div>
                        {{-- Unit + titik --}}
                        <div class="ket">{{ $a->unit->nama }}{{ $a->titikLokasi ? ' · '.$a->titikLokasi->kode : '' }}</div>
                    </td>
                @endforeach
                {{-- Isi sel kosong kalau baris terakhir kurang dari 3 --}}
                @for ($i = $baris->count(); $i < 3; $i++)
                    <td style="width: 33%;"></td>
                @endfor
            </tr>
        @endforeach
    </table>

    {{-- Pesan kalau tidak ada aset --}}
    @if ($daftar->isEmpty())
        <p>Tidak ada aset untuk dicetak.</p>
    @endif
</body>
</html>
