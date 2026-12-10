{{-- Detail SPO (langkah 12.1): data register, isi 5 bagian (SPO sistem), PDF / Word, berkas SPO lama, scan TTD, buat revisi, riwayat.
     Variabel: $spo (relasi kelompok, formulir, pembuat, pengunggahScan, riwayat.pembuat sudah di-load) --}}
@use('App\Support\Format')
@use('Modules\Spo\Models\Spo')
<x-app-layout>
    {{-- Judul = nama SPO --}}
    <x-slot name="judul">{{ $spo->judul }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › SPO › Detail</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        @if ($spo->buatanSistem())
            {{-- Review: PDF dibuka di tab baru --}}
            @akses('spo', 'cetak')
                <x-secondary-button :href="route('spo.pdf', $spo)" target="_blank" rel="noopener">Review PDF</x-secondary-button>
            @endakses
            {{-- Unduh Word --}}
            @akses('spo', 'ekspor')
                <x-secondary-button :href="route('spo.word', $spo)">Unduh Word</x-secondary-button>
            @endakses
        @elseif ($spo->file_dokumen)
            {{-- SPO lama: buka berkasnya --}}
            <x-secondary-button :href="route('spo.berkas', [$spo, 'dokumen'])" target="_blank" rel="noopener">Buka berkas SPO</x-secondary-button>
        @endif
        {{-- Ubah --}}
        @akses('spo', 'ubah')
            <x-primary-button :href="route('spo.edit', $spo)">Ubah</x-primary-button>
        @endakses
    </x-slot>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- ===== Kiri (2/3): data & isi SPO ===== --}}
        <div class="flex flex-col gap-6 lg:col-span-2">
            <x-kartu>
                {{-- Kepala kartu: kelompok + badge --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis pb-4">
                    <div>
                        {{-- Kelompok --}}
                        <p class="text-xs font-semibold uppercase tracking-wide text-teks-sekunder">{{ $spo->kelompok?->nama }}</p>
                        {{-- Nomor --}}
                        <h2 class="mt-1 font-mono text-lg font-bold">{{ $spo->nomor }}</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        {{-- Sumber --}}
                        <x-badge warna="netral">{{ $spo->labelSumber() }}</x-badge>
                        {{-- Konsep / terbit --}}
                        <x-badge :warna="$spo->tanggal_terbit ? 'selesai' : 'antri'">{{ $spo->tanggal_terbit ? 'Terbit' : 'Konsep' }}</x-badge>
                        {{-- Scan --}}
                        <x-badge :warna="$spo->file_scan ? 'selesai' : 'rusak'">{{ $spo->file_scan ? 'Scan TTD ada' : 'Belum discan' }}</x-badge>
                    </div>
                </div>

                {{-- Rincian dua kolom --}}
                <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                    {{-- No. Revisi --}}
                    <div><dt class="text-xs text-teks-sekunder">No. Revisi</dt><dd class="mt-0.5 font-semibold tabular-nums">{{ $spo->labelRevisi() }}</dd></div>
                    {{-- Tanggal terbit --}}
                    <div><dt class="text-xs text-teks-sekunder">Tanggal terbit</dt><dd class="mt-0.5 tabular-nums">{{ $spo->tanggal_terbit ? Format::tanggal($spo->tanggal_terbit) : 'Belum terbit (konsep)' }}</dd></div>
                    {{-- Halaman --}}
                    <div><dt class="text-xs text-teks-sekunder">Jumlah halaman</dt><dd class="mt-0.5 tabular-nums">{{ $spo->jumlah_halaman ?? '—' }}</dd></div>
                    {{-- Ditetapkan --}}
                    <div><dt class="text-xs text-teks-sekunder">Ditetapkan</dt><dd class="mt-0.5">{{ $spo->ditetapkan_nama ?: '—' }}<div class="text-xs text-teks-sekunder">{{ $spo->ditetapkan_jabatan }}</div></dd></div>
                    {{-- Form terkait --}}
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-teks-sekunder">Form terkait</dt>
                        <dd class="mt-0.5">
                            @forelse ($spo->formulir as $f)
                                <div>
                                    {{-- Unduh formulir kosong (Master Formulir) kalau ada berkas, boleh, dan bukan salinan riwayat --}}
                                    @if ($f->exists && $f->file && auth()->user()->boleh('master_formulir', 'lihat'))
                                        <a href="{{ route('master-formulir.unduh', $f) }}" class="font-semibold text-aksen hover:underline">{{ $f->nama }}</a>
                                    @else
                                        {{ $f->nama }}
                                    @endif
                                    <span class="text-xs text-teks-sekunder">({{ $f->nomor }}{{ $f->trashed() ? ', sudah dihapus' : '' }})</span>
                                </div>
                            @empty
                                <span class="text-teks-sekunder">—</span>
                            @endforelse
                        </dd>
                    </div>
                    {{-- Dicatat --}}
                    <div class="sm:col-span-2"><dt class="text-xs text-teks-sekunder">Dicatat</dt><dd class="mt-0.5">{{ $spo->pembuat?->name }} · {{ Format::tanggalJam($spo->created_at) }}</dd></div>
                </dl>

                {{-- Catatan --}}
                @if ($spo->buatanSistem())
                    <p class="mt-5 border-t border-garis pt-4 text-xs text-teks-sekunder">Nama Direktur pada "Ditetapkan" diambil dari Setting Parameter <code>direktur_rsbh2pwk</code> saat SPO disimpan; kalau Direktur berganti, buka Ubah lalu Simpan untuk memperbarui.</p>
                @endif
            </x-kartu>

            {{-- Isi 5 bagian (SPO sistem) --}}
            @if ($spo->buatanSistem())
                <x-kartu :padding="false">
                    <dl class="divide-y divide-garis text-sm">
                        @foreach (Spo::BAGIAN as $kolom => $judul)
                            <div class="grid gap-2 p-4 sm:grid-cols-[160px_1fr] sm:p-5">
                                {{-- Judul bagian --}}
                                <dt class="font-semibold">{{ $judul }}</dt>
                                {{-- Isi (sudah disaring HtmlAman saat disimpan) --}}
                                <dd class="isi-editor">{!! $spo->{$kolom} !!}</dd>
                            </div>
                        @endforeach
                    </dl>
                </x-kartu>
            @endif

            {{-- Riwayat revisi --}}
            <x-kartu :padding="false">
                <div class="border-b border-garis p-4 sm:px-5">
                    {{-- Judul --}}
                    <h2 class="text-base font-bold">Riwayat revisi</h2>
                    <p class="text-xs text-teks-sekunder">Versi lama tersimpan lengkap (isi, berkas, scan TTD). Nomor SPO tetap, No. Revisi naik.</p>
                </div>
                <x-tabel>
                    <x-slot name="kepala">
                        {{-- No. Revisi --}}
                        <th>Revisi</th>
                        {{-- Tanggal terbit versi itu --}}
                        <th>Tanggal terbit</th>
                        {{-- Alasan revisi --}}
                        <th>Alasan revisi</th>
                        {{-- Dicatat --}}
                        <th>Direvisi</th>
                        {{-- Aksi --}}
                        <th class="text-right">Aksi</th>
                    </x-slot>
                    @forelse ($spo->riwayat as $r)
                        <tr>
                            {{-- No. Revisi versi lama --}}
                            <td class="tabular-nums font-semibold">{{ $r->labelRevisi() }}</td>
                            {{-- Tanggal terbit versi lama --}}
                            <td class="whitespace-nowrap tabular-nums">{{ ! empty($r->data['tanggal_terbit']) ? Format::tanggal(\Illuminate\Support\Carbon::parse($r->data['tanggal_terbit'])) : '—' }}</td>
                            {{-- Alasan --}}
                            <td class="max-w-sm">{{ $r->catatan }}</td>
                            {{-- Pembuat revisi + waktu --}}
                            <td class="whitespace-nowrap text-xs">{{ $r->pembuat?->name }}<div class="text-teks-sekunder">{{ Format::tanggalJam($r->created_at) }}</div></td>
                            {{-- Lihat versi lama --}}
                            <td class="text-right"><a href="{{ route('spo.revisi.lihat', [$spo, $r]) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-aksen hover:underline">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-teks-sekunder">Belum pernah direvisi.</td></tr>
                    @endforelse
                </x-tabel>
            </x-kartu>
        </div>

        {{-- ===== Kanan (1/3): scan, revisi, hapus ===== --}}
        <div class="flex flex-col gap-6">
            {{-- Scan SPO ber-TTD --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Scan SPO ber-TTD</h2>
                @if ($spo->file_scan)
                    {{-- Tautan scan --}}
                    <p class="mt-2 text-sm"><a href="{{ route('spo.berkas', [$spo, 'scan']) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">Lihat scan</a>
                        <span class="text-teks-sekunder">· {{ $spo->pengunggahScan?->name }} · {{ Format::tanggalJam($spo->scan_at) }}</span></p>
                @else
                    {{-- Belum ada --}}
                    <p class="mt-2 text-sm text-teks-sekunder">Belum diunggah. Cetak, minta tanda tangan Direktur, scan, lalu unggah di sini.</p>
                @endif
                {{-- Form unggah --}}
                @akses('spo', 'ubah')
                    <form method="POST" action="{{ route('spo.scan', $spo) }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                        {{-- Token keamanan --}}
                        @csrf
                        {{-- Label untuk pembaca layar --}}
                        <label for="file_scan" class="sr-only">Berkas scan</label>
                        {{-- Input file --}}
                        <input type="file" name="file_scan" id="file_scan" accept="application/pdf,image/jpeg,image/png" required class="block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                        {{-- Pesan error --}}
                        <x-input-error :messages="$errors->get('file_scan')" />
                        {{-- Tombol --}}
                        <x-secondary-button type="submit">{{ $spo->file_scan ? 'Ganti scan' : 'Unggah scan' }}</x-secondary-button>
                        {{-- Petunjuk --}}
                        <p class="text-xs text-teks-sekunder">PDF / JPG / PNG, maks. {{ \App\Support\Unggahan::mb('scan') }} MB.</p>
                    </form>
                @endakses
            </x-kartu>

            {{-- Buat revisi --}}
            @akses('spo', 'ubah')
                <x-kartu>
                    {{-- Judul --}}
                    <h2 class="text-base font-bold">Buat revisi</h2>
                    {{-- Penjelasan --}}
                    <p class="mt-1 text-sm text-teks-sekunder">Versi {{ $spo->labelRevisi() }} disimpan ke riwayat, lalu No. Revisi menjadi {{ sprintf('%02d', $spo->revisi + 1) }} dengan nomor SPO yang sama. Tanggal terbit & scan TTD dikosongkan untuk versi baru{{ $spo->buatanSistem() ? '' : ', dan berkas SPO baru wajib diunggah' }}.</p>
                    <form method="POST" action="{{ route('spo.revisi', $spo) }}" class="mt-3 space-y-2" onsubmit="return confirm('Buat revisi baru dari SPO ini?')">
                        {{-- Token keamanan --}}
                        @csrf
                        {{-- Alasan revisi --}}
                        <label for="catatan" class="text-xs font-semibold">Alasan revisi <span class="text-rusak">*</span></label>
                        <x-textarea id="catatan" name="catatan" rows="2" maxlength="1000" required placeholder="mis. Pergantian Direktur / perubahan prosedur">{{ old('catatan') }}</x-textarea>
                        {{-- Pesan error --}}
                        <x-input-error :messages="$errors->get('catatan')" />
                        {{-- Tombol --}}
                        <x-secondary-button type="submit">Buat revisi {{ sprintf('%02d', $spo->revisi + 1) }}</x-secondary-button>
                    </form>
                </x-kartu>
            @endakses

            {{-- Hapus SPO --}}
            @akses('spo', 'hapus')
                <form method="POST" action="{{ route('spo.destroy', $spo) }}" onsubmit="return confirm(@js('Hapus SPO '.$spo->nomor.'? Nomornya tidak dipakai ulang.'))">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Method DELETE --}}
                    @method('DELETE')
                    {{-- Tombol --}}
                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus SPO ini</button>
                </form>
            @endakses
        </div>
    </div>
</x-app-layout>
