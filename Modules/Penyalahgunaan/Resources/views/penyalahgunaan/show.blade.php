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

            {{-- ===== Bukti log DNS asli MikroTik (diambil otomatis saat Kunci layar / Blokir, 3 Des 2026) ===== --}}
            <div id="bukti-log" class="mt-5 border-t border-garis pt-4">
                {{-- Judul + jumlah baris --}}
                <h3 class="text-sm font-bold">Bukti log DNS <span class="font-normal text-teks-sekunder">(asli dari MikroTik, ikut dicetak sebagai lampiran Surat Pernyataan sesuai filter)</span></h3>
                @if (filled($kasus->log_dns))
                    {{-- Filter (sama persis dengan halaman Jaringan › Log DNS, tanpa IP karena bukti satu kasus sudah satu IP) --}}
                    <div class="mt-3 rounded-lg border border-garis p-3">
                        @include('penyalahgunaan::log-dns._filter', [
                            // Pilihan tanggal = tanggal yang ada di bukti
                            'pilihanTanggal' => $bukti['pilihanTanggal'],
                            // Nilai terpakai
                            'filter' => $bukti['filter'],
                            // Tanpa kolom IP
                            'tampilIp' => false,
                            // Kembali ke bagian bukti di halaman ini
                            'aksi' => route('penyalahgunaan.show', $kasus).'#bukti-log',
                        ])
                    </div>
                    {{-- Pesan galat filter --}}
                    @if ($errors->any())
                        <p class="mt-2 text-sm text-rusak">{{ $errors->first() }}</p>
                    @endif
                    {{-- Jumlah baris tampil --}}
                    <p class="mt-2 text-xs text-teks-sekunder">
                        Menampilkan <span class="font-semibold text-teks tabular-nums">{{ $bukti['jumlah'] }}</span> dari {{ $bukti['total'] }} baris
                        @if ($bukti['tersaring'])
                            · <span class="text-antri">tersaring: {{ $bukti['keterangan'] }}</span> · <a href="{{ route('penyalahgunaan.show', $kasus) }}#bukti-log" class="font-semibold text-aksen hover:underline">Tampilkan semua</a>
                        @endif
                    </p>
                    {{-- Isi log hasil saringan apa adanya, bisa digulir --}}
                    @if ($bukti['jumlah'] > 0)
                        <pre class="mt-2 max-h-72 overflow-auto whitespace-pre-wrap break-all rounded-lg bg-latar p-3 font-mono text-[11px] leading-relaxed text-teks">{{ $bukti['teks'] }}</pre>
                    @else
                        {{-- Tidak ada yang lolos --}}
                        <p class="mt-2 rounded-lg bg-latar p-3 text-sm text-teks-sekunder">Tidak ada baris yang cocok dengan filter ini.</p>
                    @endif
                @else
                    {{-- Belum ada log --}}
                    <p class="mt-1 text-sm text-teks-sekunder">Tidak ada. Log diambil otomatis saat Kunci layar / Blokir; kosong kalau logging DNS router (buffer <span class="font-mono">simrsdns</span>) mati atau DNS PC tidak lewat router.</p>
                @endif
            </div>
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

    {{-- ===== Surat Pernyataan (cetak + unggah TTD basah) ===== --}}
    {{-- Tampil hanya setelah Form diisi (butuh Nama/NIK/Unit). Terlihat untuk yang punya izin cetak atau ubah --}}
    @if ($kasus->diverifikasi_at && (auth()->user()->boleh('penyalahgunaan', 'cetak') || auth()->user()->boleh('penyalahgunaan', 'ubah')))
        <x-kartu class="kartu-3d mt-6">
            {{-- Judul --}}
            <h2 class="mb-1 text-base font-bold">Surat Pernyataan</h2>
            {{-- Penjelasan --}}
            <p class="mb-4 text-sm text-teks-sekunder">Cetak surat untuk ditandatangani pelaku (TTD basah), lalu unggah kembali hasil scan-nya sebagai bukti fisik kasus ini.</p>

            {{-- Nomor surat (kalau sudah pernah dicetak) --}}
            @if ($kasus->nomor_surat)
                <p class="mb-4 text-sm">Nomor surat: <span class="font-mono font-semibold">{{ $kasus->nomor_surat }}</span></p>
            @endif

            <div class="flex flex-wrap items-start gap-3">
                {{-- Tombol cetak (izin cetak) --}}
                @akses('penyalahgunaan', 'cetak')
                    {{-- Alamat cetak membawa filter Bukti log DNS yang sedang dipakai, supaya lampiran = yang tersaring --}}
                    <x-primary-button :href="route('penyalahgunaan.surat', [$kasus, ...request()->only(['tanggal_awal', 'jam_awal', 'tanggal_akhir', 'jam_akhir', 'cari', 'berisiko'])])" target="_blank" rel="noopener">
                        {{-- Ikon --}}
                        <x-ikon nama="printer" class="size-4" />
                        {{-- Teks --}}
                        Cetak Surat Pernyataan
                    </x-primary-button>
                    {{-- Keterangan lampiran mengikuti filter --}}
                    @if (filled($kasus->log_dns))
                        <p class="basis-full text-xs text-teks-sekunder">Lampiran log DNS mengikuti filter Bukti log DNS di atas{{ $bukti['tersaring'] ? ' ('.$bukti['jumlah'].' dari '.$bukti['total'].' baris)' : ' (semua baris)' }}.</p>
                    @endif
                @endakses

                {{-- Berkas TTD yang sudah diunggah --}}
                @if ($kasus->url_surat)
                    <a href="{{ $kasus->url_surat }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-selesai/30 bg-selesai-latar px-3 py-2 text-sm font-semibold text-selesai">
                        {{-- Ikon --}}
                        <x-ikon nama="laporan" class="size-4" />
                        {{-- Keterangan --}}
                        Lihat surat TTD @if ($kasus->surat_at)<span class="font-normal">· diunggah {{ Format::tanggal($kasus->surat_at) }} oleh {{ $kasus->pengunggahSurat?->name ?? '—' }}</span>@endif
                    </a>
                @endif
            </div>

            {{-- Form unggah surat TTD basah (izin ubah) --}}
            @akses('penyalahgunaan', 'ubah')
                <form method="POST" action="{{ route('penyalahgunaan.surat.unggah', $kasus) }}" enctype="multipart/form-data" class="mt-4 border-t border-garis pt-4"
                      x-data="{ kirim: false }" @submit="kirim = true">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Label --}}
                    <label for="file_surat" class="block text-sm font-semibold">{{ $kasus->url_surat ? 'Ganti berkas surat TTD basah' : 'Unggah surat TTD basah' }}</label>
                    {{-- Input berkas + tombol --}}
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        {{-- Berkas (PDF hasil scan atau foto) --}}
                        <input type="file" name="file_surat" id="file_surat" accept="application/pdf,image/jpeg,image/png" required
                               class="block text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-aksen-tint file:px-3 file:py-2 file:text-sm file:font-semibold file:text-aksen-hover">
                        {{-- Simpan --}}
                        <x-primary-button x-bind:disabled="kirim"><span x-text="kirim ? 'Mengunggah…' : 'Simpan surat'">Simpan surat</span></x-primary-button>
                    </div>
                    {{-- Petunjuk + galat --}}
                    <p class="mt-1 text-xs text-teks-sekunder">Format PDF / JPG / PNG, maksimal {{ \App\Support\Unggahan::mb('scan') }} MB.</p>
                    @error('file_surat')<p class="mt-1 text-xs text-rusak">{{ $message }}</p>@enderror
                </form>
            @endakses
        </x-kartu>
    @endif

    {{-- Kembali --}}
    <div class="mt-6"><a href="{{ route('penyalahgunaan.index') }}" class="text-sm font-semibold text-aksen hover:underline">‹ Kembali ke daftar</a></div>
</x-app-layout>
