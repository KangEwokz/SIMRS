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
        {{-- Cetak PDF --}}
        @akses('surat_keluar', 'cetak')
            <x-secondary-button :href="route('surat-keluar.pdf', $surat)" target="_blank">Cetak PDF</x-secondary-button>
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

    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        {{-- ===== Kiri: pratinjau surat ===== --}}
        <x-kartu :padding="false">
            @akses('surat_keluar', 'cetak')
                {{-- PDF tampil langsung di halaman --}}
                <iframe src="{{ route('surat-keluar.pdf', $surat) }}#view=FitH" title="Pratinjau surat {{ $surat->nomor }}" class="h-[80vh] w-full rounded-xl"></iframe>
            @else
                {{-- Tanpa izin cetak --}}
                <p class="p-6 text-sm text-teks-sekunder">Pratinjau surat butuh izin Cetak.</p>
            @endakses
        </x-kartu>

        {{-- ===== Kanan: data, scan, lampiran ===== --}}
        <div class="flex flex-col gap-6">
            {{-- Data surat --}}
            <x-kartu>
                <dl class="grid grid-cols-[96px_1fr] gap-x-3 gap-y-2 text-sm">
                    {{-- Jenis --}}
                    <dt class="text-teks-sekunder">Jenis</dt><dd>{{ $surat->jenis->nama }}</dd>
                    {{-- Tanggal --}}
                    <dt class="text-teks-sekunder">Tanggal</dt><dd class="tabular-nums">{{ Format::tanggal($surat->tanggal) }}</dd>
                    {{-- Sifat --}}
                    <dt class="text-teks-sekunder">Sifat</dt><dd>{{ $surat->labelSifat() }}</dd>
                    {{-- Perihal --}}
                    <dt class="text-teks-sekunder">Perihal</dt><dd class="font-semibold">{{ $surat->perihal }}</dd>
                    {{-- Lamp --}}
                    <dt class="text-teks-sekunder">Lamp</dt><dd>{{ $surat->lampiran ?: '-' }}</dd>
                    {{-- Tujuan --}}
                    <dt class="text-teks-sekunder">Kepada</dt><dd>{!! nl2br(e($surat->tujuan)) !!}</dd>
                    {{-- Mengetahui --}}
                    <dt class="text-teks-sekunder">Mengetahui</dt><dd>{{ $surat->mengetahui_jabatan }}<br><span class="text-teks-sekunder">{{ $surat->mengetahui_nama ?: '(nama belum diisi)' }}</span></dd>
                    {{-- Dibuat oleh --}}
                    <dt class="text-teks-sekunder">Dibuat oleh</dt><dd>{{ $surat->pembuat_jabatan }}<br><span class="text-teks-sekunder">{{ $surat->pembuat_nama ?: '(nama belum diisi)' }}</span></dd>
                    {{-- Akun pembuat --}}
                    <dt class="text-teks-sekunder">Dicatat</dt><dd>{{ $surat->pembuat?->name }} · {{ Format::tanggalJam($surat->created_at) }}</dd>
                </dl>
                {{-- Catatan nama TTD tersimpan --}}
                <p class="mt-3 text-xs text-teks-sekunder">Nama penanda tangan disimpan saat surat disimpan. Kalau pejabat di Setting Parameter berganti, buka Ubah lalu Simpan untuk memperbarui.</p>
            </x-kartu>

            {{-- Scan surat ber-TTD --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Scan surat ber-TTD</h2>
                @if ($surat->file_scan)
                    {{-- Tautan scan --}}
                    <p class="mt-2 text-sm"><a href="{{ asset('storage/'.$surat->file_scan) }}" target="_blank" class="font-semibold text-aksen hover:underline">Lihat scan</a>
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
                        <p class="text-xs text-teks-sekunder">PDF / JPG / PNG, maks. 8 MB.</p>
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
