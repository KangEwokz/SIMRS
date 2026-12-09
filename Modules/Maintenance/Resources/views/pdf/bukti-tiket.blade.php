{{-- PDF bukti pekerjaan maintenance untuk satu tiket (A4). Variabel: $tiket (relasi sudah di-load) --}}
@use('App\Support\Format')
<!DOCTYPE html>
<html lang="id">
<head>
    {{-- Karakter UTF-8 --}}
    <meta charset="utf-8">
    {{-- Judul dokumen --}}
    <title>Bukti Pekerjaan {{ $tiket->no_reg }}</title>
    {{-- Gaya bersama PDF --}}
    @include('pdf._gaya')
</head>
<body>
    {{-- Kop surat --}}
    @include('pdf._kop')

    {{-- Judul dokumen --}}
    <h1>BUKTI PEKERJAAN MAINTENANCE IT</h1>
    {{-- Nomor registrasi --}}
    <div class="subjudul">No. Reg {{ $tiket->no_reg }} · Status {{ $tiket->status->label() }}</div>

    {{-- Tabel keterangan tiket --}}
    <table class="data">
        {{-- Waktu panggil --}}
        <tr><td class="label">Waktu panggil</td><td>{{ Format::tanggalJam($tiket->panggil_at) }}</td></tr>
        {{-- Unit --}}
        <tr><td class="label">Unit pemanggil</td><td>{{ $tiket->unit->nama }}</td></tr>
        {{-- Pemanggil --}}
        <tr><td class="label">Nama pemanggil</td><td>{{ $tiket->nama_pemanggil }}</td></tr>
        {{-- Perangkat dan kategori --}}
        <tr><td class="label">Perangkat / kategori</td><td>{{ $tiket->perangkat->nama }} / {{ $tiket->kategoriPerbaikan->nama }}</td></tr>
        {{-- Aset --}}
        <tr><td class="label">Aset</td><td>{{ $tiket->asset ? $tiket->asset->label.($tiket->asset->titikLokasi ? ' ('.$tiket->asset->titikLokasi->kode.')' : '') : '—' }}</td></tr>
        {{-- Masalah --}}
        <tr><td class="label">Masalah</td><td>{{ $tiket->problem }}</td></tr>
        {{-- Petugas --}}
        <tr><td class="label">Petugas</td><td>{{ $tiket->petugas->nama }}</td></tr>
        {{-- Jenis proses --}}
        <tr><td class="label">Jenis proses</td><td>{{ $tiket->jenis_proses->label() }}</td></tr>
        {{-- Mulai --}}
        <tr><td class="label">Mulai dikerjakan</td><td>{{ Format::tanggalJam($tiket->mulai_at) }} <span class="kecil">(respon {{ Format::durasi($tiket->menit_respon) }})</span></td></tr>
        {{-- Selesai --}}
        <tr><td class="label">Selesai</td><td>{{ Format::tanggalJam($tiket->selesai_at) }} <span class="kecil">(penyelesaian {{ Format::durasi($tiket->menit_selesai) }})</span></td></tr>
        {{-- Detail perbaikan --}}
        <tr><td class="label">Detail perbaikan</td><td>{{ $tiket->detail_perbaikan ?: '—' }}</td></tr>
    </table>

    {{-- Persetujuan (kalau ada) --}}
    @if ($tiket->persetujuan->isNotEmpty())
        {{-- Judul bagian --}}
        <h2>Persetujuan</h2>
        <table class="data">
            {{-- Ulangi setiap persetujuan --}}
            @foreach ($tiket->persetujuan as $p)
                {{-- Satu baris persetujuan --}}
                <tr><td class="label">{{ Format::tanggal($p->tanggal) }}</td><td>{{ $p->nama_penyetuju }} ({{ $p->jabatan }}){{ $p->catatan ? ' — '.$p->catatan : '' }}</td></tr>
            @endforeach
        </table>
    @endif

    {{-- Foto progres (maksimal 4, hanya file yang ada di disk) --}}
    @php
        // Ambil path lengkap foto yang filenya ada
        $foto = $tiket->foto->map(fn ($f) => storage_path('app/public/'.$f->path))->filter(fn ($p) => is_file($p))->take(4);
    @endphp
    @if ($foto->isNotEmpty())
        {{-- Judul bagian --}}
        <h2>Foto progres</h2>
        <table>
            <tr>
                {{-- Ulangi setiap foto, 4 kolom --}}
                @foreach ($foto as $path)
                    {{-- Satu foto --}}
                    <td style="width: 25%; padding: 3px;"><img src="{{ $path }}" style="width: 100%;"></td>
                @endforeach
            </tr>
        </table>
    @endif

    {{-- Kolom tanda tangan: petugas IT dan pemanggil --}}
    <table class="ttd" style="margin-top: 26px;">
        <tr>
            {{-- Petugas --}}
            <td style="width: 50%;">Petugas IT</td>
            {{-- Pemanggil --}}
            <td style="width: 50%;">Pemanggil / Unit {{ $tiket->unit->nama }}</td>
        </tr>
        {{-- Ruang tanda tangan --}}
        <tr><td class="ruang"></td><td class="ruang"></td></tr>
        <tr>
            {{-- Nama petugas --}}
            <td><strong>{{ $tiket->petugas->nama }}</strong></td>
            {{-- Nama pemanggil --}}
            <td><strong>{{ $tiket->nama_pemanggil }}</strong></td>
        </tr>
    </table>

    {{-- Waktu cetak di bawah --}}
    <p class="kecil" style="margin-top: 24px;">Dicetak {{ Format::tanggalJam(now()) }} dari aplikasi {{ \App\Support\Identitas::nama() }}.</p>
</body>
</html>
