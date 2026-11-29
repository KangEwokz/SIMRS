{{-- Halaman Program Kerja (sesuai mockup): ringkasan, daftar program + kegiatan (timeline di langkah 7.2), panel update progres --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul: "Program Kerja IT 2026" --}}
    <x-slot name="judul">Program Kerja IT {{ $tahun }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Program Kerja</x-slot>
    {{-- Aksi: pilih tahun + tambah program (admin) --}}
    <x-slot name="aksi">
        {{-- Pilih tahun --}}
        <form method="GET">
            {{-- Label + dropdown tahun --}}
            <label class="flex items-center gap-2 text-[13px] text-teks-sekunder">Tahun
                {{-- Dropdown, langsung dikirim --}}
                <x-select name="tahun" onchange="this.form.submit()">
                    {{-- Pilihan tahun --}}
                    @foreach ($pilihanTahun as $t)
                        <option value="{{ $t }}" @selected($tahun === $t)>{{ $t }}</option>
                    @endforeach
                </x-select>
            </label>
        </form>
        {{-- Tambah program: grup dengan izin tambah program kerja --}}
        @akses('program_kerja', 'tambah')
            <x-primary-button :href="route('program-kerja.create', ['tahun' => $tahun])">+ Program</x-primary-button>
        @endakses
    </x-slot>

    {{-- Isi halaman ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Empat kartu ringkasan --}}
        <section aria-label="Ringkasan" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Jumlah program --}}
            <x-kpi label="Program">{{ $ringkasan['program'] }}</x-kpi>
            {{-- Kegiatan selesai --}}
            <x-kpi label="Kegiatan selesai">{{ $ringkasan['selesai'] }}<span class="text-base text-teks-sekunder">/{{ $ringkasan['kegiatan'] }}</span></x-kpi>
            {{-- Rata-rata progres --}}
            <x-kpi label="Rata-rata progres">{{ $ringkasan['rataProgres'] }}%</x-kpi>
            {{-- Berisiko --}}
            <x-kpi label="Berisiko terlambat"><span class="text-antri">{{ $ringkasan['berisiko'] }}</span></x-kpi>
        </section>

        {{-- Daftar / timeline (kiri) dan panel kegiatan (kanan) --}}
        <div class="flex flex-wrap items-start gap-6">
            {{-- Kartu program --}}
            <section class="min-w-0 flex-[999_1_640px] rounded-xl border border-garis bg-white">
                @include('program-kerja::program-kerja._timeline')
            </section>

            {{-- Panel kegiatan terpilih --}}
            <aside class="min-w-0 flex-[1_1_340px] rounded-xl border border-garis bg-white p-5">
                {{-- Belum ada kegiatan --}}
                @if (! $terpilih)
                    <p class="text-sm text-teks-sekunder">Belum ada kegiatan di tahun ini.</p>
                @else
                    {{-- Nama program --}}
                    <p class="text-[13px] text-teks-sekunder">{{ $terpilih->programKerja->nama }}</p>
                    {{-- Nama kegiatan --}}
                    <h2 class="mt-1 text-[17px] font-bold">{{ $terpilih->nama }}</h2>
                    {{-- Keterangan kegiatan --}}
                    <dl class="my-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                        {{-- PIC --}}
                        <div><dt class="text-xs text-teks-sekunder">PIC</dt><dd class="mt-0.5 font-semibold">{{ $terpilih->pic->nama }}</dd></div>
                        {{-- Jadwal --}}
                        <div><dt class="text-xs text-teks-sekunder">Jadwal</dt><dd class="mt-0.5 font-semibold">{{ $terpilih->tgl_mulai->translatedFormat('j M') }} – {{ Format::tanggal($terpilih->tgl_selesai) }}</dd></div>
                        {{-- Status --}}
                        <div><dt class="text-xs text-teks-sekunder">Status</dt><dd class="mt-0.5"><x-badge :warna="$terpilih->warna_status">{{ $terpilih->label_status }}</x-badge></dd></div>
                        {{-- Progres --}}
                        <div><dt class="text-xs text-teks-sekunder">Progres</dt><dd class="mt-0.5 font-semibold tabular-nums">{{ $terpilih->progres }}%</dd></div>
                    </dl>
                    {{-- Batang progres --}}
                    <div class="mb-5 h-2.5 overflow-hidden rounded-full bg-garis-tipis"><div class="h-full rounded-full bg-aksen" style="width: {{ $terpilih->progres }}%"></div></div>

                    {{-- Hanya untuk grup yang punya izin ubah progres_kegiatan --}}
                    @akses('progres_kegiatan', 'ubah')
                    {{-- Form update progres (slider + catatan + bukti) --}}
                    <h3 class="mb-2.5 text-sm font-bold">Update progres</h3>
                    <form method="POST" action="{{ route('program-kegiatan.progres', $terpilih) }}" enctype="multipart/form-data" class="mb-5 flex flex-col gap-3 rounded-[10px] border border-garis bg-[#F9FBFB] p-3.5" x-data="{ progres: {{ old('progres', $terpilih->progres) }} }">
                        {{-- Token keamanan --}}
                        @csrf
                        {{-- Slider progres --}}
                        <label class="flex flex-col gap-1.5 text-[13px] font-semibold">
                            {{-- Teks dengan nilai slider --}}
                            <span>Progres baru: <span x-text="progres"></span>%</span>
                            {{-- Slider 0–100 kelipatan 5 --}}
                            <input type="range" name="progres" min="0" max="100" step="5" x-model="progres" class="accent-aksen">
                        </label>
                        {{-- Catatan --}}
                        <label class="flex flex-col gap-1.5 text-[13px] font-semibold">
                            {{-- Label --}}
                            Catatan
                            {{-- Kotak teks --}}
                            <x-textarea name="catatan" rows="2" maxlength="2000" placeholder="Apa yang dikerjakan minggu ini?" class="font-normal">{{ old('catatan') }}</x-textarea>
                        </label>
                        {{-- Bukti --}}
                        <label class="flex flex-col gap-1.5 text-[13px] font-semibold">
                            {{-- Label --}}
                            Lampirkan bukti (foto / PDF)
                            {{-- Input file --}}
                            <input type="file" name="bukti" accept="image/*,.pdf" class="text-sm font-normal file:mr-3 file:h-9 file:rounded-lg file:border-0 file:bg-aksen-tint file:px-3 file:font-semibold file:text-aksen">
                        </label>
                        {{-- Pesan error --}}
                        <x-input-error :messages="array_merge($errors->get('progres'), $errors->get('bukti'))" />
                        {{-- Tombol simpan --}}
                        <x-primary-button class="w-full">Simpan progres</x-primary-button>
                    </form>
                    @endakses

                    {{-- Riwayat progres --}}
                    <h3 class="mb-1.5 text-sm font-bold">Riwayat progres</h3>
                    @forelse ($terpilih->log as $l)
                        {{-- Satu riwayat --}}
                        <div class="flex gap-3 border-t border-garis-tipis py-2.5">
                            {{-- Progres --}}
                            <span class="w-11 shrink-0 text-[13px] font-bold tabular-nums text-aksen">{{ $l->progres }}%</span>
                            {{-- Catatan, tanggal, pembuat, bukti --}}
                            <div>
                                {{-- Catatan --}}
                                <p class="text-[13px]">{{ $l->catatan ?: 'Tanpa catatan.' }}</p>
                                {{-- Tanggal + pembuat + bukti --}}
                                <p class="mt-0.5 text-xs text-teks-sekunder">{{ Format::tanggal($l->tanggal) }} · {{ $l->pembuat->name }}@if ($l->url_bukti) · <a href="{{ $l->url_bukti }}" target="_blank" rel="noopener" class="font-semibold text-aksen">Bukti</a>@endif</p>
                            </div>
                        </div>
                    @empty
                        {{-- Belum ada riwayat --}}
                        <p class="border-t border-garis-tipis py-2.5 text-[13px] text-teks-sekunder">Belum ada update.</p>
                    @endforelse
                @endif
            </aside>
        </div>
    </div>
</x-app-layout>
