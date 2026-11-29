{{-- Halaman detail agenda: data, peserta, notulen, tindak lanjut --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul agenda --}}
    <x-slot name="judul">{{ $agenda->judul }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Agenda Rapat</x-slot>
    {{-- Aksi --}}
    <x-slot name="aksi">
        {{-- Cetak notulen PDF --}}
        @akses('agenda', 'cetak')
            <x-secondary-button :href="route('agenda.cetak', $agenda)" target="_blank">Cetak notulen</x-secondary-button>
        @endakses
        {{-- Ubah agenda --}}
        @akses('agenda', 'ubah')
            <x-primary-button :href="route('agenda.edit', $agenda)">Ubah</x-primary-button>
        @endakses
    </x-slot>

    {{-- Dua kolom: notulen + tindak lanjut (kiri), info + peserta (kanan) --}}
    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Kolom kiri --}}
        <div class="flex flex-col gap-6 lg:col-span-2">
            {{-- Kartu notulen --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Notulen</h2>
                {{-- Form notulen --}}
                <form method="POST" action="{{ route('agenda.notulen', $agenda) }}" class="mt-3 space-y-3">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Method PATCH --}}
                    @method('PATCH')
                    {{-- Kotak teks notulen --}}
                    <x-textarea name="notulen" rows="10" aria-label="Notulen" placeholder="Tulis hasil rapat, keputusan, dan catatan penting…">{{ old('notulen', $agenda->notulen) }}</x-textarea>
                    {{-- Tombol simpan --}}
                    <x-primary-button>Simpan notulen</x-primary-button>
                </form>
            </x-kartu>

            {{-- Kartu tindak lanjut --}}
            <x-kartu>
                {{-- Judul --}}
                <h2 class="text-base font-bold">Tindak lanjut</h2>
                {{-- Daftar tindak lanjut --}}
                @forelse ($agenda->tindakLanjut as $tl)
                    {{-- Satu tindak lanjut; ubah status langsung dengan dropdown --}}
                    <div class="mt-3 border-t border-garis-tipis pt-3">
                        {{-- Uraian + badge --}}
                        <div class="flex items-start justify-between gap-3">
                            {{-- Uraian --}}
                            <p class="text-sm font-semibold">{{ $tl->uraian }}</p>
                            {{-- Status --}}
                            <x-badge :warna="$tl->warna_status">{{ ucfirst($tl->status) }}</x-badge>
                        </div>
                        {{-- PIC, tenggat, kegiatan terkait --}}
                        <p class="mt-1 text-xs text-teks-sekunder">PIC: {{ $tl->pic?->nama ?? '—' }} · Tenggat: {{ Format::tanggal($tl->tenggat) }}@if ($tl->programKegiatan) · Kegiatan: {{ $tl->programKegiatan->nama }}@endif</p>
                        {{-- Ubah status cepat + hapus --}}
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            {{-- Form ubah status --}}
                            {{-- Hanya untuk grup yang punya izin ubah agenda --}}
                            @akses('agenda', 'ubah')
                            <form method="POST" action="{{ route('agenda.tindak-lanjut.update', $tl) }}" class="flex items-center gap-2">
                                {{-- Token keamanan --}}
                                @csrf
                                {{-- Method PUT --}}
                                @method('PUT')
                                {{-- Kirim ulang data lain supaya tidak berubah --}}
                                <input type="hidden" name="uraian" value="{{ $tl->uraian }}">
                                {{-- PIC --}}
                                <input type="hidden" name="pic_id" value="{{ $tl->pic_id }}">
                                {{-- Tenggat --}}
                                <input type="hidden" name="tenggat" value="{{ $tl->tenggat?->format('Y-m-d') }}">
                                {{-- Kegiatan --}}
                                <input type="hidden" name="program_kegiatan_id" value="{{ $tl->program_kegiatan_id }}">
                                {{-- Dropdown status, langsung dikirim --}}
                                <x-select name="status" class="h-9!" onchange="this.form.submit()" aria-label="Status tindak lanjut">
                                    {{-- Pilihan status --}}
                                    @foreach (['belum' => 'Belum', 'proses' => 'Proses', 'selesai' => 'Selesai'] as $nilai => $label)
                                        <option value="{{ $nilai }}" @selected($tl->status === $nilai)>{{ $label }}</option>
                                    @endforeach
                                </x-select>
                            </form>
                            @endakses
                            {{-- Form hapus --}}
                            {{-- Hanya untuk grup yang punya izin ubah agenda --}}
                            @akses('agenda', 'ubah')
                            <form method="POST" action="{{ route('agenda.tindak-lanjut.destroy', $tl) }}" onsubmit="return confirm('Hapus tindak lanjut ini?')">
                                {{-- Token keamanan --}}
                                @csrf
                                {{-- Method DELETE --}}
                                @method('DELETE')
                                {{-- Tombol teks merah --}}
                                <button type="submit" class="text-xs font-semibold text-rusak hover:underline">Hapus</button>
                            </form>
                            @endakses
                        </div>
                    </div>
                @empty
                    {{-- Belum ada tindak lanjut --}}
                    <p class="mt-2 text-sm text-teks-sekunder">Belum ada tindak lanjut.</p>
                @endforelse

                {{-- Form tambah tindak lanjut --}}
                {{-- Hanya untuk grup yang punya izin ubah agenda --}}
                @akses('agenda', 'ubah')
                <form method="POST" action="{{ route('agenda.tindak-lanjut.store', $agenda) }}" class="mt-5 space-y-3 rounded-[10px] bg-latar p-4">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Uraian --}}
                    <x-isian label="Tindak lanjut baru" name="uraian" :value="old('uraian')" required maxlength="2000" placeholder="mis. Siapkan spesifikasi server baru" />
                    {{-- PIC, tenggat, status --}}
                    <div class="grid gap-3 sm:grid-cols-3">
                        {{-- PIC --}}
                        <x-isian-pilihan label="PIC" name="pic_id">
                            {{-- Tanpa PIC --}}
                            <option value="">— Tanpa PIC —</option>
                            {{-- Petugas aktif --}}
                            @foreach ($daftarPetugas as $p)
                                <option value="{{ $p->id }}" @selected(old('pic_id') == $p->id)>{{ $p->nama }}</option>
                            @endforeach
                        </x-isian-pilihan>
                        {{-- Tenggat --}}
                        <x-isian label="Tenggat" name="tenggat" type="date" :value="old('tenggat')" />
                        {{-- Status --}}
                        <x-isian-pilihan label="Status" name="status" required>
                            {{-- Pilihan status --}}
                            @foreach (['belum' => 'Belum', 'proses' => 'Proses', 'selesai' => 'Selesai'] as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('status', 'belum') === $nilai)>{{ $label }}</option>
                            @endforeach
                        </x-isian-pilihan>
                    </div>
                    {{-- Tautan ke kegiatan program kerja --}}
                    <x-isian-pilihan label="Kegiatan program kerja terkait (opsional)" name="program_kegiatan_id">
                        {{-- Tanpa tautan --}}
                        <option value="">— Tidak terkait —</option>
                        {{-- Kegiatan yang belum selesai --}}
                        @foreach ($daftarKegiatan as $k)
                            <option value="{{ $k->id }}" @selected(old('program_kegiatan_id') == $k->id)>{{ $k->programKerja->nama }} › {{ $k->nama }}</option>
                        @endforeach
                    </x-isian-pilihan>
                    {{-- Tombol tambah --}}
                    <x-secondary-button type="submit">Tambah tindak lanjut</x-secondary-button>
                </form>
                @endakses
            </x-kartu>
        </div>

        {{-- Kolom kanan: info + peserta --}}
        <x-kartu>
            {{-- Badge status + jenis --}}
            <div class="flex flex-wrap gap-2">
                {{-- Status --}}
                <x-badge :warna="$agenda->warna_status">{{ $agenda->label_status }}</x-badge>
                {{-- Jenis --}}
                <x-badge warna="netral">{{ ucfirst($agenda->jenis) }}</x-badge>
            </div>
            {{-- Waktu dan tempat --}}
            <dl class="mt-4 space-y-3 text-sm">
                {{-- Waktu --}}
                <div><dt class="text-xs text-teks-sekunder">Waktu</dt><dd class="mt-0.5 font-semibold">{{ $agenda->tanggal->translatedFormat('l, j M Y') }}, {{ $agenda->jam_pendek }}</dd></div>
                {{-- Tempat --}}
                <div><dt class="text-xs text-teks-sekunder">Tempat</dt><dd class="mt-0.5 font-semibold">{{ $agenda->tempat }}</dd></div>
                {{-- Tautan online --}}
                @if ($agenda->link)
                    <div><dt class="text-xs text-teks-sekunder">Tautan</dt><dd class="mt-0.5"><a href="{{ $agenda->link }}" target="_blank" rel="noopener" class="break-all font-semibold text-aksen hover:underline">{{ $agenda->link }}</a></dd></div>
                @endif
            </dl>

            {{-- Peserta --}}
            <h3 class="mt-6 text-sm font-bold">Peserta ({{ $agenda->peserta->where('hadir', true)->count() }}/{{ $agenda->peserta->count() }} hadir)</h3>
            {{-- Daftar peserta --}}
            @forelse ($agenda->peserta as $p)
                <div class="mt-2 flex items-center justify-between gap-2 border-t border-garis-tipis pt-2 text-sm">
                    {{-- Nama + jabatan --}}
                    <span>{{ $p->nama }} @if ($p->jabatan)<span class="text-teks-sekunder">· {{ $p->jabatan }}</span>@endif</span>
                    {{-- Hadir / tidak --}}
                    <x-badge :warna="$p->hadir ? 'selesai' : 'netral'">{{ $p->hadir ? 'Hadir' : 'Tidak hadir' }}</x-badge>
                </div>
            @empty
                {{-- Belum ada peserta --}}
                <p class="mt-2 text-sm text-teks-sekunder">Belum ada peserta.</p>
            @endforelse

            {{-- Hapus agenda: grup dengan izin hapus agenda --}}
            @akses('agenda', 'hapus')
                <form method="POST" action="{{ route('agenda.destroy', $agenda) }}" class="mt-6 text-center" onsubmit="return confirm('Hapus agenda ini?')">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Method DELETE --}}
                    @method('DELETE')
                    {{-- Tombol teks merah --}}
                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus agenda</button>
                </form>
            @endakses
        </x-kartu>
    </div>
</x-app-layout>
