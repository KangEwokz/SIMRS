{{-- Form tambah / ubah Setting Parameter (R10 6 Des 2026). $parameter->exists = true berarti mode ubah --}}
@use('App\Enums\TipeParameter')
{{-- Enum kelompok parameter (langkah 13.2) --}}
@use('App\Enums\KelompokParameter')
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $parameter->exists ? 'Ubah parameter' : 'Tambah parameter' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Setting Parameter</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $parameter->exists ? route('setting-parameter.update', $parameter) : route('setting-parameter.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($parameter->exists) @method('PUT') @endif

            {{-- Kode: parameter sistem terkunci (hanya dibaca) --}}
            @if ($parameter->is_sistem)
                <div>
                    {{-- Label --}}
                    <x-input-label for="kode">Kode</x-input-label>
                    {{-- Input hanya dibaca, tidak dikirim --}}
                    <x-text-input id="kode" :value="$parameter->kode" class="mt-1 block w-full font-mono" disabled />
                    {{-- Penjelasan --}}
                    <p class="mt-1 text-xs text-teks-sekunder">Parameter sistem: kode dipakai aplikasi, tidak bisa diganti.</p>
                </div>
            @else
                {{-- Kode bebas (huruf, angka, garis bawah) --}}
                <x-isian label="Kode" name="kode" :value="old('kode', $parameter->kode)" required maxlength="100" autofocus class="font-mono" placeholder="mis. kabid_hrd" petunjuk="Huruf, angka, dan garis bawah (_), diawali huruf. Kode ini yang dirujuk dokumen." />
            @endif

            {{-- Kelompok tampilan (langkah 13.2): parameter sistem terkunci --}}
            @if ($parameter->is_sistem)
                <div>
                    {{-- Label --}}
                    <x-input-label for="kelompok">Kelompok</x-input-label>
                    {{-- Hanya dibaca, tidak dikirim --}}
                    <x-text-input id="kelompok" :value="$parameter->kelompok?->label()" class="mt-1 block w-full" disabled />
                </div>
            @else
                {{-- Pilihan kelompok --}}
                <x-isian-pilihan label="Kelompok" name="kelompok" required>
                    {{-- Satu pilihan per kelompok --}}
                    @foreach (KelompokParameter::cases() as $k)
                        {{-- Tetap terpilih setelah error validasi --}}
                        <option value="{{ $k->value }}" @selected(old('kelompok', $parameter->kelompok?->value) === $k->value)>{{ $k->label() }}</option>
                    @endforeach
                </x-isian-pilihan>
            @endif

            {{-- Tipe nilai --}}
            <x-isian-pilihan label="Tipe" name="tipe" required>
                {{-- Satu pilihan per tipe --}}
                @foreach (TipeParameter::cases() as $tipe)
                    {{-- Tetap terpilih setelah error validasi --}}
                    <option value="{{ $tipe->value }}" @selected(old('tipe', $parameter->tipe?->value) === $tipe->value)>{{ $tipe->label() }}</option>
                @endforeach
            </x-isian-pilihan>

            {{-- Value --}}
            <div>
                {{-- Label --}}
                <x-input-label for="value">Value</x-input-label>
                {{-- Hitung tinggi kotak dari jumlah baris isi (3–14 baris, untuk parameter berisi daftar); dihitung di sini karena tanda kutip ganda tidak boleh ada di atribut komponen --}}
                @php $barisValue = min(14, max(3, substr_count((string) old('value', $parameter->value), "\n") + 2)); @endphp
                {{-- Kotak teks beberapa baris setinggi hitungan di atas --}}
                <x-textarea id="value" name="value" :rows="$barisValue" maxlength="5000" class="mt-1" :autofocus="$parameter->is_sistem">{{ old('value', $parameter->value) }}</x-textarea>
                {{-- Petunjuk per tipe --}}
                <p class="mt-1 text-xs text-teks-sekunder">Tipe Angka: hanya bilangan. Tipe Ya / Tidak: isi <strong>Y</strong> atau <strong>T</strong>. Kosong = dokumen memakai nilai bawaan (mis. garis titik-titik untuk nama penanda tangan).</p>
                {{-- Pesan error --}}
                <x-input-error :messages="$errors->get('value')" class="mt-2" />
            </div>

            {{-- Keterangan --}}
            <div>
                {{-- Label --}}
                <x-input-label for="keterangan">Keterangan</x-input-label>
                {{-- Kotak teks --}}
                <x-textarea id="keterangan" name="keterangan" rows="3" maxlength="500" class="mt-1" placeholder="Kegunaan parameter, mis. TTD Kepala Bidang HRD di surat pengajuan">{{ old('keterangan', $parameter->keterangan) }}</x-textarea>
                {{-- Pesan error --}}
                <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
            </div>

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('setting-parameter.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
