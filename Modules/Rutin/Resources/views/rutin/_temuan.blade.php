{{--
    Panel kanan halaman Pekerjaan Rutin (sesuai mockup):
    - form "Catat temuan" kalau ada ?temuan=id item (variabel $itemTemuan)
    - selain itu daftar "Temuan terbaru"
--}}
@use('App\Support\Format')
<aside id="form-temuan" class="min-w-0 flex-[1_1_340px] rounded-xl border border-garis bg-white p-5">
    {{-- Mode form temuan --}}
    @if ($itemTemuan && $jadwal)
        {{-- Judul + tombol batal --}}
        <div class="mb-3.5 flex items-center justify-between">
            {{-- Judul --}}
            <h2 class="text-base font-bold">Catat temuan</h2>
            {{-- Batal: kembali ke checklist tanpa form --}}
            <a href="{{ route('rutin.index', ['tanggal' => $tanggal->format('Y-m-d'), 'jadwal' => $jadwal->kode]) }}" class="inline-flex h-9 items-center rounded-lg border border-garis-input bg-white px-3 text-[13px] hover:bg-latar">Batal</a>
        </div>

        {{-- Form temuan; x-data menyaring aset sesuai unit dan menampilkan kolom tiket kalau dicentang --}}
        <form method="POST" action="{{ route('rutin.temuan.store') }}" enctype="multipart/form-data" class="flex flex-col gap-3.5"
              x-data="{ unit: @js((string) old('unit_id')), aset: @js((string) old('asset_id')), tiket: @js((bool) old('buat_tiket')), semuaAset: @js($pilihan['aset']), get pilihanAset() { return this.semuaAset.filter(a => String(a.unit_id) === this.unit) } }">
            {{-- Token keamanan --}}
            @csrf
            {{-- Kunci checklist --}}
            <input type="hidden" name="tanggal" value="{{ $tanggal->format('Y-m-d') }}">
            {{-- Jadwal (kode) --}}
            <input type="hidden" name="jadwal" value="{{ $jadwal->kode }}">
            {{-- Item --}}
            <input type="hidden" name="checklist_item_id" value="{{ $itemTemuan->id }}">

            {{-- Nama item --}}
            <p class="rounded-lg bg-latar-tab px-3 py-2.5 text-[13px] text-teks-menu">Item: <strong class="text-teks">{{ $itemTemuan->nama }}</strong></p>

            {{-- Unit --}}
            <x-isian-pilihan label="Unit" name="unit_id" required x-model="unit" x-on:change="aset = ''">
                {{-- Pilihan kosong --}}
                <option value="">— Pilih unit —</option>
                {{-- Unit aktif --}}
                @foreach ($pilihan['unit'] as $u)
                    <option value="{{ $u->id }}">{{ $u->nama }}</option>
                @endforeach
            </x-isian-pilihan>

            {{-- Aset terkait (disaring per unit) --}}
            <div>
                {{-- Label --}}
                <x-input-label for="asset_id" value="Aset terkait (opsional)" />
                {{-- Dropdown aset --}}
                <x-select id="asset_id" name="asset_id" class="mt-1 block w-full" x-model="aset" x-bind:disabled="! unit">
                    {{-- Tanpa aset --}}
                    <option value="">— Tanpa aset —</option>
                    {{-- Aset milik unit terpilih --}}
                    <template x-for="a in pilihanAset" :key="a.id"><option :value="String(a.id)" x-text="a.label" :selected="String(a.id) === aset"></option></template>
                </x-select>
                {{-- Error aset --}}
                <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />
            </div>

            {{-- Keterangan --}}
            <div>
                {{-- Label + wajib --}}
                <x-input-label for="keterangan_temuan">Keterangan <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Kotak teks --}}
                <x-textarea id="keterangan_temuan" name="keterangan" class="mt-1" rows="3" required maxlength="2000" placeholder="mis. Display antrean loket 3 mati">{{ old('keterangan') }}</x-textarea>
                {{-- Error --}}
                <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
            </div>

            {{-- Foto (bisa langsung dari kamera HP) --}}
            <div>
                {{-- Label --}}
                <x-input-label for="foto_temuan" value="Foto (opsional)" />
                {{-- Input file, kamera belakang di HP --}}
                <input id="foto_temuan" name="foto" type="file" accept="image/*" capture="environment" class="mt-1 block w-full text-sm file:mr-3 file:h-9 file:rounded-lg file:border-0 file:bg-aksen-tint file:px-3 file:font-semibold file:text-aksen">
                {{-- Error --}}
                <x-input-error :messages="$errors->get('foto')" class="mt-2" />
            </div>

            {{-- Centang langsung buat tiket --}}
            <label class="flex items-center gap-2.5 text-[13px]">
                {{-- Kotak centang --}}
                <input type="checkbox" name="buat_tiket" value="1" x-model="tiket" class="size-[18px] rounded border-garis-input text-aksen focus:ring-aksen">
                {{-- Teks --}}
                Langsung buat tiket maintenance
            </label>

            {{-- Kolom tambahan untuk tiket (perangkat + kategori), tampil kalau dicentang --}}
            <div x-show="tiket" x-cloak class="grid gap-3.5 sm:grid-cols-2">
                {{-- Perangkat --}}
                <x-isian-pilihan label="Perangkat" name="perangkat_id">
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih —</option>
                    {{-- Perangkat aktif --}}
                    @foreach ($pilihan['perangkat'] as $p)
                        <option value="{{ $p->id }}" @selected(old('perangkat_id') == $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Kategori --}}
                <x-isian-pilihan label="Kategori" name="kategori_perbaikan_id">
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih —</option>
                    {{-- Kategori aktif --}}
                    @foreach ($pilihan['kategori'] as $k)
                        <option value="{{ $k->id }}" @selected(old('kategori_perbaikan_id') == $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Tombol simpan --}}
            <x-primary-button class="w-full">Simpan temuan</x-primary-button>
        </form>

    {{-- Mode daftar temuan terbaru --}}
    @else
        {{-- Judul --}}
        <h2 class="mb-1.5 text-base font-bold">Temuan terbaru</h2>
        {{-- Ulangi temuan --}}
        @forelse ($temuanTerbaru as $t)
            {{-- Satu temuan --}}
            <div class="border-t border-garis-tipis py-3">
                {{-- Unit + waktu --}}
                <div class="flex items-baseline justify-between gap-2">
                    {{-- Unit --}}
                    <p class="text-sm font-semibold">{{ $t->unit->nama }}</p>
                    {{-- Waktu dicatat --}}
                    <span class="whitespace-nowrap text-xs text-teks-sekunder">{{ $t->created_at->translatedFormat('j M, H.i') }}</span>
                </div>
                {{-- Keterangan --}}
                <p class="mt-1 text-[13px] text-teks-menu">{{ $t->keterangan }}</p>
                {{-- Petugas, jadwal, tautan tiket, foto --}}
                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-teks-sekunder">
                    {{-- Petugas + jadwal --}}
                    <span>{{ $t->morningCheck->petugas->nama }} · jadwal {{ strtolower($t->morningCheck->jadwal->label()) }}</span>
                    {{-- Tautan ke tiket hasil terusan --}}
                    @if ($t->tiket)
                        <a href="{{ route('tiket.show', $t->tiket_id) }}" class="font-semibold text-aksen">→ {{ $t->tiket->no_reg }}</a>
                    @endif
                    {{-- Tautan foto --}}
                    @if ($t->url_foto)
                        <a href="{{ $t->url_foto }}" target="_blank" rel="noopener" class="font-semibold text-aksen">Foto</a>
                    @endif
                </div>
            </div>
        @empty
            {{-- Belum ada temuan --}}
            <p class="text-sm text-teks-sekunder">Belum ada temuan.</p>
        @endforelse
    @endif
</aside>
