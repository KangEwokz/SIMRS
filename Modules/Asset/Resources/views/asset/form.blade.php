{{-- Form tambah / ubah aset IT. $asset->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul sesuai mode --}}
    <x-slot name="judul">{{ $asset->exists ? 'Ubah aset' : 'Tambah aset' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Aset › Asset IT{{ $asset->exists ? ' › '.$asset->kode_asset : '' }}</x-slot>

    {{-- Kartu form, lebar maksimal 768px --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Form; x-data menyimpan unit + titik terpilih untuk menyaring pilihan titik --}}
        <form method="POST"
              action="{{ $asset->exists ? route('asset.update', $asset) : route('asset.store') }}"
              class="space-y-5"
              x-data="{
                  unit: @js((string) old('unit_id', $asset->unit_id)),
                  titik: @js((string) old('titik_lokasi_id', $asset->titik_lokasi_id)),
                  status: @js(old('status', $asset->status?->value)),
                  semuaTitik: @js($daftarTitik),
                  get pilihanTitik() { return this.semuaTitik.filter(t => String(t.unit_id) === this.unit) },
              }">
            {{-- Token keamanan --}}
            @csrf
            {{-- Mode ubah memakai PUT --}}
            @if ($asset->exists) @method('PUT') @endif

            {{-- Kode dan status --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Kode aset --}}
                <x-isian label="Kode aset" name="kode_asset" :value="old('kode_asset', $asset->kode_asset)" required maxlength="30" autofocus placeholder="mis. AST20260061" />
                {{-- Status --}}
                <x-isian-pilihan label="Kondisi" name="status" required x-model="status">
                    {{-- Satu pilihan per status --}}
                    @foreach ($daftarStatus as $s)
                        <option value="{{ $s->value }}">{{ $s->label() }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Kategori, jenis, merk (dengan saran dari data yang ada) --}}
            <div class="grid gap-5 sm:grid-cols-3">
                {{-- Kategori --}}
                <x-isian label="Kategori" name="kategori" :value="old('kategori', $asset->kategori)" required maxlength="50" list="saran-kategori" placeholder="mis. Komputer" />
                {{-- Jenis --}}
                <x-isian label="Jenis" name="jenis" :value="old('jenis', $asset->jenis)" required maxlength="50" list="saran-jenis" placeholder="mis. CPU" />
                {{-- Merk --}}
                <x-isian label="Merk" name="merk" :value="old('merk', $asset->merk)" required maxlength="100" placeholder="mis. HP" />
            </div>
            {{-- Daftar saran kategori --}}
            <datalist id="saran-kategori">@foreach ($saranKategori as $k)<option value="{{ $k }}">@endforeach</datalist>
            {{-- Daftar saran jenis --}}
            <datalist id="saran-jenis">@foreach ($saranJenis as $j)<option value="{{ $j }}">@endforeach</datalist>

            {{-- Spesifikasi --}}
            <div>
                {{-- Label --}}
                <x-input-label for="spesifikasi" value="Spesifikasi" />
                {{-- Kotak teks --}}
                <x-textarea id="spesifikasi" name="spesifikasi" class="mt-1" rows="2" maxlength="2000" placeholder="mis. ProDesk 400 G7, Core i5, RAM 8 GB, SSD 256 GB">{{ old('spesifikasi', $asset->spesifikasi) }}</x-textarea>
                {{-- Error --}}
                <x-input-error :messages="$errors->get('spesifikasi')" class="mt-2" />
            </div>

            {{-- Unit, titik lokasi (peran otomatis di Asset per Unit) --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Unit; ganti unit = kosongkan titik --}}
                <x-isian-pilihan label="Unit" name="unit_id" required x-model="unit" x-on:change="titik = ''">
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih unit —</option>
                    {{-- Unit aktif --}}
                    @foreach ($daftarUnit as $u)
                        <option value="{{ $u->id }}">{{ $u->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Titik lokasi (disaring sesuai unit) --}}
                <div>
                    {{-- Label --}}
                    <x-input-label for="titik_lokasi_id" value="Titik lokasi" />
                    {{-- Dropdown titik --}}
                    <x-select id="titik_lokasi_id" name="titik_lokasi_id" class="mt-1 block w-full" x-model="titik" x-bind:disabled="! unit">
                        {{-- Belum ditempatkan --}}
                        <option value="">— Belum ditempatkan —</option>
                        {{-- Titik milik unit terpilih --}}
                        <template x-for="t in pilihanTitik" :key="t.id">
                            <option :value="String(t.id)" x-text="t.label" :selected="String(t.id) === titik"></option>
                        </template>
                    </x-select>
                    {{-- Error --}}
                    <x-input-error :messages="$errors->get('titik_lokasi_id')" class="mt-2" />
                </div>
                {{-- Peran tidak diketik lagi: ditentukan otomatis di Asset per Unit (CPU = Main Unit, Monitor/Keyboard/Mouse = Komponen, lainnya = jenis) --}}
            </div>

            {{-- Tanggal beli, distribusi, rusak --}}
            <div class="grid gap-5 sm:grid-cols-3">
                {{-- Tanggal beli --}}
                <x-isian label="Tanggal beli" name="tgl_beli" type="date" :value="old('tgl_beli', $asset->tgl_beli?->format('Y-m-d'))" />
                {{-- Tanggal distribusi --}}
                <x-isian label="Tanggal distribusi" name="tgl_distribusi" type="date" :value="old('tgl_distribusi', $asset->tgl_distribusi?->format('Y-m-d'))" />
                {{-- Tanggal rusak, hanya tampil kalau status rusak --}}
                <div x-show="status === 'rusak'">
                    <x-isian label="Tanggal rusak" name="tgl_rusak" type="date" :value="old('tgl_rusak', $asset->tgl_rusak?->format('Y-m-d'))" />
                </div>
            </div>

            {{-- Keterangan --}}
            <div>
                {{-- Label --}}
                <x-input-label for="keterangan" value="Keterangan" />
                {{-- Kotak teks --}}
                <x-textarea id="keterangan" name="keterangan" class="mt-1" rows="2" maxlength="2000">{{ old('keterangan', $asset->keterangan) }}</x-textarea>
            </div>

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="$asset->exists ? route('asset.show', $asset) : route('asset.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
