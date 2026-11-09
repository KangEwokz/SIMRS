{{-- Form tiket maintenance: baru ($tiket->exists = false) atau ubah (langkah 2.3) --}}
<x-app-layout>
    {{-- Judul sesuai mode --}}
    <x-slot name="judul">{{ $tiket->exists ? 'Ubah tiket' : 'Tiket baru' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Maintenance{{ $tiket->exists ? ' › '.$tiket->no_reg : '' }}</x-slot>

    {{-- Kartu form, lebar maksimal 768px --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Info no. reg --}}
        <p class="mb-6 text-[13px] text-teks-sekunder">
            {{-- Mode ubah: tampilkan no. reg; mode baru: jelaskan dibuat otomatis --}}
            @if ($tiket->exists)
                No. Reg: <strong class="text-teks">{{ $tiket->no_reg }}</strong>
            @else
                No. Reg dibuat otomatis saat disimpan (MAINT + tanggal &amp; jam panggil). Status awal: <strong class="text-teks">Antri</strong>.
            @endif
        </p>

        {{-- Form: ke route update (ubah) atau store (baru).
             x-data: unit terpilih + aset terpilih, untuk menyaring pilihan aset sesuai unit --}}
        <form method="POST"
              action="{{ $tiket->exists ? route('tiket.update', $tiket) : route('tiket.store') }}"
              class="space-y-5"
              x-data="{
                  unit: @js((string) old('unit_id', $tiket->unit_id)),
                  aset: @js((string) old('asset_id', $tiket->asset_id)),
                  semuaAset: @js($daftarAset),
                  get pilihanAset() { return this.semuaAset.filter(a => String(a.unit_id) === this.unit) },
              }">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($tiket->exists) @method('PUT') @endif

            {{-- Tanggal dan jam panggil --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Tanggal panggil --}}
                <x-isian label="Tanggal panggil" name="tanggal_panggil" type="date" :value="old('tanggal_panggil', $tiket->panggil_at?->format('Y-m-d'))" required :max="now()->format('Y-m-d')" />
                {{-- Jam panggil --}}
                <x-isian label="Jam panggil" name="jam_panggil" type="time" :value="old('jam_panggil', $tiket->panggil_at?->format('H:i'))" required />
            </div>
            {{-- Error gabungan tanggal + jam (mis. di masa depan) --}}
            <x-input-error :messages="$errors->get('panggil_at')" class="-mt-3" />

            {{-- Unit pemanggil dan nama pemanggil --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Unit; ganti unit = kosongkan pilihan aset --}}
                <x-isian-pilihan label="Unit pemanggil" name="unit_id" required x-model="unit" x-on:change="aset = ''">
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih unit —</option>
                    {{-- Unit aktif --}}
                    @foreach ($daftarUnit as $unit)
                        {{-- Satu unit --}}
                        <option value="{{ $unit->id }}">{{ $unit->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Nama pemanggil --}}
                <x-isian label="Nama pemanggil" name="nama_pemanggil" :value="old('nama_pemanggil', $tiket->nama_pemanggil)" required maxlength="100" placeholder="mis. Bu Yati" />
            </div>

            {{-- Perangkat dan kategori --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Perangkat --}}
                <x-isian-pilihan label="Perangkat" name="perangkat_id" required>
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih perangkat —</option>
                    {{-- Perangkat aktif --}}
                    @foreach ($daftarPerangkat as $p)
                        {{-- Satu perangkat --}}
                        <option value="{{ $p->id }}" @selected(old('perangkat_id', $tiket->perangkat_id) == $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Kategori perbaikan --}}
                <x-isian-pilihan label="Kategori perbaikan" name="kategori_perbaikan_id" required>
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih kategori —</option>
                    {{-- Kategori aktif --}}
                    @foreach ($daftarKategori as $k)
                        {{-- Satu kategori --}}
                        <option value="{{ $k->id }}" @selected(old('kategori_perbaikan_id', $tiket->kategori_perbaikan_id) == $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Aset terkait (opsional), disaring sesuai unit terpilih --}}
            <div>
                {{-- Label --}}
                <x-input-label for="asset_id" value="Aset terkait (opsional)" />
                {{-- Dropdown aset; nonaktif sampai unit dipilih --}}
                <x-select id="asset_id" name="asset_id" class="mt-1 block w-full" x-model="aset" x-bind:disabled="! unit">
                    {{-- Tanpa aset --}}
                    <option value="">— Tanpa aset —</option>
                    {{-- Aset milik unit terpilih (dibuat oleh Alpine) --}}
                    <template x-for="a in pilihanAset" :key="a.id">
                        {{-- Satu aset --}}
                        <option :value="String(a.id)" x-text="a.label" :selected="String(a.id) === aset"></option>
                    </template>
                </x-select>
                {{-- Petunjuk --}}
                <p class="mt-1 text-xs text-teks-sekunder" x-text="unit ? (pilihanAset.length + ' aset tercatat di unit ini') : 'Pilih unit dulu'"></p>
                {{-- Pesan error aset --}}
                <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />
            </div>

            {{-- Masalah --}}
            <div>
                {{-- Label + tanda wajib --}}
                <x-input-label for="problem">Masalah <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Kotak teks masalah --}}
                <x-textarea id="problem" name="problem" class="mt-1" rows="3" required maxlength="2000" placeholder="Jelaskan keluhan dari unit">{{ old('problem', $tiket->problem) }}</x-textarea>
                {{-- Pesan error masalah --}}
                <x-input-error :messages="$errors->get('problem')" class="mt-2" />
            </div>

            {{-- Detail perbaikan: hanya saat ubah tiket yang sudah dikerjakan / selesai --}}
            @if ($tiket->exists && $tiket->status->value !== 'antri')
                <div>
                    {{-- Label --}}
                    <x-input-label for="detail_perbaikan" value="Detail perbaikan" />
                    {{-- Kotak teks detail perbaikan --}}
                    <x-textarea id="detail_perbaikan" name="detail_perbaikan" class="mt-1" rows="3" maxlength="2000">{{ old('detail_perbaikan', $tiket->detail_perbaikan) }}</x-textarea>
                    {{-- Pesan error --}}
                    <x-input-error :messages="$errors->get('detail_perbaikan')" class="mt-2" />
                </div>
            @endif

            {{-- Petugas dan jenis proses --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Petugas --}}
                <x-isian-pilihan label="Petugas" name="petugas_id" required>
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih petugas —</option>
                    {{-- Petugas aktif --}}
                    @foreach ($daftarPetugas as $p)
                        {{-- Satu petugas --}}
                        <option value="{{ $p->id }}" @selected(old('petugas_id', $tiket->petugas_id) == $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Jenis proses --}}
                <x-isian-pilihan label="Jenis proses" name="jenis_proses" required>
                    {{-- Tiket data lama yang jenis prosesnya belum diisi: harus dipilih sendiri, tidak otomatis ke pilihan pertama --}}
                    @if ($tiket->jenis_proses === \App\Enums\JenisProses::BelumDiisi)
                        {{-- Pilihan kosong --}}
                        <option value="">— Pilih jenis proses —</option>
                    @endif
                    {{-- Pilihan tanpa "Belum diisi" --}}
                    @foreach ($daftarJenis as $j)
                        {{-- Satu jenis --}}
                        <option value="{{ $j->value }}" @selected(old('jenis_proses', $tiket->jenis_proses?->value) === $j->value)>{{ $j->label() }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Tombol simpan dan batal --}}
            <div class="flex flex-wrap items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>{{ $tiket->exists ? 'Simpan perubahan' : 'Simpan tiket' }}</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="$tiket->exists ? route('tiket.show', $tiket) : route('tiket.index')">Batal</x-secondary-button>
                {{-- Keterangan --}}
                <p class="text-xs text-teks-sekunder">* wajib diisi</p>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
