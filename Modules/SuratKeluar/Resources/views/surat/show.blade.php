{{-- Detail Surat Keluar (R10 6 Des 2026): pratinjau PDF, cetak PDF / Word, unggah scan TTD, berkas lampiran.
     Variabel: $surat (relasi jenis, berkas, pembuat, pengunggahScan sudah di-load) --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul = nomor surat --}}
    <x-slot name="judul">{{ $surat->nomor }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Surat Keluar › Detail</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        @akses('surat_keluar', 'cetak')
            {{-- Review: PDF dibuka di tab baru --}}
            <x-secondary-button :href="route('surat-keluar.pdf', $surat)" target="_blank" rel="noopener">Review</x-secondary-button>
            {{-- Unduh PDF --}}
            <x-secondary-button :href="route('surat-keluar.pdf', [$surat, 'unduh' => 1])">Unduh PDF</x-secondary-button>
        @endakses
        {{-- Unduh Word --}}
        @akses('surat_keluar', 'ekspor')
            <x-secondary-button :href="route('surat-keluar.word', $surat)">Unduh Word</x-secondary-button>
        @endakses
        {{-- Ubah --}}
        @akses('surat_keluar', 'ubah')
            <x-primary-button :href="route('surat-keluar.edit', $surat)">Ubah</x-primary-button>
        @endakses
    </x-slot>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- ===== Kiri (2/3): data surat ===== --}}
        <div class="flex flex-col gap-6 lg:col-span-2">
        <x-kartu>
            {{-- Kepala kartu: jenis + badge sifat & scan --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis pb-4">
                <div>
                    {{-- Jenis --}}
                    <p class="text-xs font-semibold uppercase tracking-wide text-teks-sekunder">{{ $surat->jenis->nama }}</p>
                    {{-- Perihal --}}
                    <h2 class="mt-1 text-lg font-bold">{{ $surat->perihal }}</h2>
                </div>
                <div class="flex items-center gap-2">
                    {{-- Sifat (Berita Acara tidak memakai sifat) --}}
                    @unless ($surat->beritaAcara())
                        <x-badge :warna="$surat->sifat === 'penting' ? 'antri' : 'netral'">{{ $surat->labelSifat() }}</x-badge>
                    @endunless
                    {{-- Status scan --}}
                    <x-badge :warna="$surat->file_scan ? 'selesai' : 'rusak'">{{ $surat->file_scan ? 'Scan TTD ada' : 'Belum discan' }}</x-badge>
                </div>
            </div>

            {{-- Rincian dua kolom: label kecil di atas, nilai di bawah --}}
            <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                {{-- Nomor --}}
                <div><dt class="text-xs text-teks-sekunder">Nomor</dt><dd class="mt-0.5 font-mono font-semibold">{{ $surat->nomor }}</dd></div>
                {{-- Tanggal --}}
                <div><dt class="text-xs text-teks-sekunder">Tanggal surat</dt><dd class="mt-0.5 tabular-nums">{{ Format::tanggal($surat->tanggal) }}</dd></div>
                @if ($surat->beritaAcara())
                {{-- Berita Acara: kalimat hari-tanggal-tempat --}}
                <div class="sm:col-span-2"><dt class="text-xs text-teks-sekunder">Hari, tanggal &amp; tempat (penanda {{ \Modules\SuratKeluar\Models\SuratKeluar::PENANDA_HARI_TANGGAL }})</dt><dd class="mt-0.5 font-semibold italic">{{ $surat->kalimatHariTanggal() }}</dd></div>
                {{-- Berita Acara: daftar penanda tangan --}}
                <div class="sm:col-span-2">
                    <dt class="text-xs text-teks-sekunder">Penanda tangan</dt>
                    <dd class="mt-1 grid gap-2 sm:grid-cols-2">
                        @foreach ($surat->ttd as $t)
                            {{-- Satu penanda tangan --}}
                            <div class="rounded-lg bg-latar px-3 py-2">
                                <span class="text-xs font-semibold text-teks-sekunder">{{ $loop->iteration }}. {{ $t->peran }}</span>
                                <div>{{ $t->nama ?: '(nama dikosongkan)' }}</div>
                                <div class="text-xs text-teks-sekunder">{{ $t->jabatan ?: '—' }}{{ $t->kode_parameter ? ' · Setting Parameter' : ' · diketik manual' }}</div>
                            </div>
                        @endforeach
                    </dd>
                </div>
                @else
                {{-- Kepada --}}
                <div><dt class="text-xs text-teks-sekunder">Kepada</dt><dd class="mt-0.5">{!! nl2br(e($surat->tujuan)) !!}</dd></div>
                {{-- Lamp --}}
                <div><dt class="text-xs text-teks-sekunder">Lamp</dt><dd class="mt-0.5">{{ $surat->lampiran ?: '-' }}</dd></div>
                {{-- Mengetahui --}}
                <div><dt class="text-xs text-teks-sekunder">Mengetahui (TTD kiri)</dt><dd class="mt-0.5">{{ $surat->mengetahui_nama ?: '(nama belum diisi)' }}<div class="text-xs text-teks-sekunder">{{ $surat->mengetahui_jabatan }}</div></dd></div>
                {{-- Dibuat oleh --}}
                <div><dt class="text-xs text-teks-sekunder">Dibuat oleh (TTD kanan)</dt><dd class="mt-0.5">{{ $surat->pembuat_nama ?: '(nama belum diisi)' }}<div class="text-xs text-teks-sekunder">{{ $surat->pembuat_jabatan }}</div></dd></div>
                @endif
                {{-- Dicatat --}}
                <div class="sm:col-span-2"><dt class="text-xs text-teks-sekunder">Dicatat</dt><dd class="mt-0.5">{{ $surat->pembuat?->name }} · {{ Format::tanggalJam($surat->created_at) }}</dd></div>
            </dl>

            {{-- Catatan nama TTD tersimpan --}}
            <p class="mt-5 border-t border-garis pt-4 text-xs text-teks-sekunder">Isi surat lengkap: klik <strong>Review</strong> (PDF terbuka di tab baru). Nama penanda tangan disimpan saat surat disimpan; kalau pejabat di Setting Parameter berganti, buka Ubah lalu Simpan untuk memperbarui.</p>
        </x-kartu>

        {{-- Tindak Lanjut SPA: hanya jenis yang memakai alur ini (Pengajuan Anggaran) --}}
        @if ($surat->jenis->pakai_tindak_lanjut)
            @include('surat-keluar::surat._tindak-lanjut')
        @endif
        </div>

        {{-- ===== Kanan (1/3): scan, lampiran, hapus ===== --}}
        <div class="flex flex-col gap-6">
            {{-- Scan surat ber-TTD --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Scan surat ber-TTD</h2>
                @if ($surat->file_scan)
                    {{-- Tautan scan --}}
                    <p class="mt-2 text-sm"><a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($surat->file_scan) }}" target="_blank" class="font-semibold text-aksen hover:underline">Lihat scan</a>
                        <span class="text-teks-sekunder">· {{ $surat->pengunggahScan?->name }} · {{ Format::tanggalJam($surat->scan_at) }}</span></p>
                @else
                    {{-- Belum ada --}}
                    <p class="mt-2 text-sm text-teks-sekunder">Belum diunggah. Cetak, tandatangani basah, scan, lalu unggah di sini.</p>
                @endif
                {{-- Form unggah --}}
                @akses('surat_keluar', 'ubah')
                    <form method="POST" action="{{ route('surat-keluar.scan', $surat) }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                        {{-- Token keamanan --}}
                        @csrf
                        {{-- Label untuk pembaca layar --}}
                        <label for="file_scan" class="sr-only">Berkas scan</label>
                        {{-- Input file --}}
                        <input type="file" name="file_scan" id="file_scan" accept="application/pdf,image/jpeg,image/png" required class="block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                        {{-- Pesan error --}}
                        <x-input-error :messages="$errors->get('file_scan')" />
                        {{-- Tombol --}}
                        <x-secondary-button type="submit">{{ $surat->file_scan ? 'Ganti scan' : 'Unggah scan' }}</x-secondary-button>
                        {{-- Petunjuk --}}
                        <p class="text-xs text-teks-sekunder">PDF / JPG / PNG, maks. {{ \App\Support\Unggahan::mb('scan') }} MB.</p>
                    </form>
                @endakses
            </x-kartu>

            {{-- Berkas lampiran --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Berkas lampiran</h2>
                {{-- Daftar berkas --}}
                <ul class="mt-2 divide-y divide-garis text-sm">
                    @forelse ($surat->berkas as $b)
                        <li class="flex items-center justify-between gap-3 py-2">
                            {{-- Nama + ukuran --}}
                            <a href="{{ route('surat-keluar.berkas', [$surat, $b]) }}" class="min-w-0 truncate font-semibold text-aksen hover:underline" title="{{ $b->nama_asli }}">{{ $b->nama_asli }}</a>
                            <span class="flex shrink-0 items-center gap-3">
                                {{-- Ukuran --}}
                                <span class="text-xs text-teks-sekunder">{{ $b->ukuranTeks() }}</span>
                                {{-- Hapus --}}
                                @akses('surat_keluar', 'ubah')
                                    <form method="POST" action="{{ route('surat-keluar.berkas.hapus', [$surat, $b]) }}" onsubmit="return confirm(@js('Hapus lampiran '.$b->nama_asli.'?'))">
                                        {{-- Token keamanan --}}
                                        @csrf
                                        {{-- Method DELETE --}}
                                        @method('DELETE')
                                        {{-- Tombol --}}
                                        <button type="submit" class="text-xs font-semibold text-rusak hover:underline">Hapus</button>
                                    </form>
                                @endakses
                            </span>
                        </li>
                    @empty
                        {{-- Kosong --}}
                        <li class="py-2 text-teks-sekunder">Tidak ada berkas. Tambahkan lewat tombol Ubah.</li>
                    @endforelse
                </ul>
            </x-kartu>

            {{-- Hapus surat --}}
            @akses('surat_keluar', 'hapus')
                <form method="POST" action="{{ route('surat-keluar.destroy', $surat) }}" onsubmit="return confirm(@js('Hapus surat '.$surat->nomor.'? Nomornya tidak dipakai ulang.'))">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Method DELETE --}}
                    @method('DELETE')
                    {{-- Tombol --}}
                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus surat ini</button>
                </form>
            @endakses
        </div>
    </div>
</x-app-layout>
