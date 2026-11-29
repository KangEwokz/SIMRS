{{-- Detail kasus Penyalahgunaan Internet: tindakan, Form Penyalahgunaan Internet, dan tombol buka.
     Tombol "Buka kunci & blokir" hanya aktif kalau form sudah diisi (status terverifikasi) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Kasus {{ $kasus->alamat_ip }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Penyalahgunaan Internet › Detail</x-slot>

    {{-- Status besar + langkah berikutnya --}}
    <div @class([
        'mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border px-5 py-4',
        'border-rusak/20 bg-rusak-latar' => $kasus->status === 'aktif',
        'border-antri/20 bg-antri-latar' => $kasus->status === 'terverifikasi',
        'border-selesai/20 bg-selesai-latar' => $kasus->status === 'dibuka',
    ])>
        {{-- Penjelasan status --}}
        <div>
            {{-- Status --}}
            <p class="font-bold">{{ $kasus->label_status }} · {{ $kasus->label_tindakan }}</p>
            {{-- Langkah berikutnya --}}
            <p class="mt-0.5 text-sm">
                @if ($kasus->status === 'aktif')
                    Isi Form Penyalahgunaan Internet dulu. Setelah tersimpan, tombol buka akan aktif.
                @elseif ($kasus->status === 'terverifikasi')
                    Form sudah diisi. Tekan tombol buka untuk membuka layar PC dan menghapus blokir di MikroTik.
                @else
                    Dibuka oleh {{ $kasus->pembuka?->name ?? '—' }} pada {{ Format::tanggal($kasus->dibuka_at) }} {{ $kasus->dibuka_at?->format('H.i') }}.
                @endif
            </p>
        </div>
        {{-- Tombol langkah --}}
        @akses('penyalahgunaan', 'ubah')
            <div class="flex flex-wrap gap-2">
                {{-- Isi / ubah form (belum dibuka) --}}
                @if ($kasus->status !== 'dibuka')
                    <x-secondary-button :href="route('penyalahgunaan.edit', $kasus)">{{ $kasus->status === 'aktif' ? 'Isi form' : 'Ubah form' }}</x-secondary-button>
                @endif
                {{-- Buka: tampil sejak awal, tetapi NONAKTIF sampai form diisi --}}
                @if ($kasus->status !== 'dibuka')
                    <form method="POST" action="{{ route('penyalahgunaan.buka', $kasus) }}" x-data="{ kirim: false }" @submit="kirim = true">
                        {{-- Token keamanan --}}
                        @csrf
                        {{-- Tombol --}}
                        <x-primary-button :disabled="$kasus->status !== 'terverifikasi'" x-bind:disabled="kirim || {{ $kasus->status !== 'terverifikasi' ? 'true' : 'false' }}" :title="$kasus->status !== 'terverifikasi' ? 'Isi Form Penyalahgunaan Internet dulu' : ''">
                            {{-- Ikon --}}
                            <x-ikon nama="buka-kunci" class="size-4" />
                            {{-- Teks --}}
                            <span x-text="kirim ? 'Membuka…' : 'Buka kunci & blokir'">Buka kunci & blokir</span>
                        </x-primary-button>
                    </form>
                @endif
            </div>
        @endakses
    </div>

    {{-- Dua kolom: tindakan (kiri) + form (kanan) --}}
    <div class="grid items-start gap-6 lg:grid-cols-2">
        {{-- Tindakan --}}
        <x-kartu class="kartu-3d">
            {{-- Judul --}}
            <h2 class="mb-4 text-base font-bold">Tindakan</h2>
            {{-- Daftar data --}}
            <dl class="grid grid-cols-[140px_1fr] gap-x-4 gap-y-3 text-sm">
                {{-- IP --}}
                <dt class="text-teks-sekunder">IP</dt><dd class="font-mono font-semibold">{{ $kasus->alamat_ip }}</dd>
                {{-- MAC --}}
                <dt class="text-teks-sekunder">MAC</dt><dd class="font-mono">{{ $kasus->mac ?: '—' }}</dd>
                {{-- Nama perangkat --}}
                <dt class="text-teks-sekunder">Perangkat / user</dt><dd>{{ $kasus->nama_perangkat ?: '—' }}</dd>
                {{-- Temuan --}}
                <dt class="text-teks-sekunder">Temuan</dt><dd>{{ $kasus->temuan ?: '—' }}</dd>
                {{-- Kunci layar --}}
                <dt class="text-teks-sekunder">Kunci layar</dt>
                <dd>{{ $kasus->peringatan ? 'Ya — "'.$kasus->peringatan->judul.'"' : 'Tidak' }}</dd>
                {{-- Blokir --}}
                <dt class="text-teks-sekunder">Blokir MikroTik</dt>
                <dd>
                    @if ($kasus->blokir_jenis)
                        {{-- Jenis + MikroTik --}}
                        {{ strtoupper($kasus->blokir_jenis) }} di {{ $kasus->perangkat?->nama ?? '—' }}@if ($kasus->blokir_daftar) (list {{ $kasus->blokir_daftar }})@endif
                        {{-- Batas waktu --}}
                        @if ($kasus->blokir_batas_waktu)<span class="text-teks-sekunder"> · otomatis berakhir {{ $kasus->blokir_batas_waktu }}</span>@endif
                    @else
                        Tidak
                    @endif
                </dd>
                {{-- Waktu + petugas --}}
                <dt class="text-teks-sekunder">Ditindak</dt><dd>{{ Format::tanggal($kasus->ditindak_at) }} {{ $kasus->ditindak_at->format('H.i') }} oleh {{ $kasus->penindak?->name ?? '—' }}</dd>
            </dl>
        </x-kartu>

        {{-- Form Penyalahgunaan Internet --}}
        <x-kartu class="kartu-3d">
            {{-- Judul --}}
            <h2 class="mb-4 text-base font-bold">Form Penyalahgunaan Internet</h2>
            @if ($kasus->diverifikasi_at)
                {{-- Isi form --}}
                <dl class="grid grid-cols-[140px_1fr] gap-x-4 gap-y-3 text-sm">
                    {{-- NIK --}}
                    <dt class="text-teks-sekunder">NIK / NIP</dt><dd class="font-mono">{{ $kasus->nik }}</dd>
                    {{-- Nama --}}
                    <dt class="text-teks-sekunder">Nama</dt><dd class="font-semibold">{{ $kasus->nama }}</dd>
                    {{-- Unit --}}
                    <dt class="text-teks-sekunder">Unit</dt><dd>{{ $kasus->unit?->nama ?? '—' }}</dd>
                    {{-- Keterangan --}}
                    <dt class="text-teks-sekunder">Keterangan</dt><dd class="whitespace-pre-line">{{ $kasus->keterangan }}</dd>
                    {{-- Pengisi --}}
                    <dt class="text-teks-sekunder">Diisi</dt><dd>{{ Format::tanggal($kasus->diverifikasi_at) }} {{ $kasus->diverifikasi_at->format('H.i') }} oleh {{ $kasus->pemverifikasi?->name ?? '—' }}</dd>
                </dl>
                {{-- Foto bukti --}}
                @if ($kasus->url_foto)
                    <a href="{{ $kasus->url_foto }}" target="_blank" rel="noopener" class="mt-4 block">
                        {{-- Gambar (lazy: dimuat saat terlihat) --}}
                        <img src="{{ $kasus->url_foto }}" alt="Foto bukti kasus {{ $kasus->alamat_ip }}" loading="lazy" class="max-h-72 rounded-lg border border-garis object-contain">
                    </a>
                @endif
            @else
                {{-- Belum diisi --}}
                <p class="text-sm text-teks-sekunder">Form belum diisi. Kunci layar dan blokir tidak bisa dibuka sebelum form diisi.</p>
            @endif
        </x-kartu>
    </div>

    {{-- Kembali --}}
    <div class="mt-6"><a href="{{ route('penyalahgunaan.index') }}" class="text-sm font-semibold text-aksen hover:underline">‹ Kembali ke daftar</a></div>
</x-app-layout>
