{{-- Form tambah / ubah master Templat Kunci Layar (16 Des 2026). $templat->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $templat->exists ? 'Ubah templat kunci layar' : 'Tambah templat kunci layar' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Templat kunci layar</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $templat->exists ? route('master.templat-kunci-layar.update', $templat) : route('master.templat-kunci-layar.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($templat->exists) @method('PUT') @endif

            {{-- Kolom nm_templat --}}
            <div>
                {{-- Label wajib --}}
                <x-input-label for="nm_templat">Nama templat <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Kotak teks beberapa baris supaya nyaman menulis pesan peringatan --}}
                <x-textarea id="nm_templat" name="nm_templat" rows="4" maxlength="2000" required autofocus class="mt-1" placeholder="mis. Aktivitas browsing tidak wajar terdeteksi di komputer Anda. Harap segera lapor Tim IT.">{{ old('nm_templat', $templat->nm_templat) }}</x-textarea>
                {{-- Petunjuk singkat --}}
                <p class="mt-1 text-xs text-teks-sekunder">Teks ini tampil di dropdown <strong>Templat cepat</strong> dan langsung mengisi kolom <strong>Isi pesan</strong> saat dipilih di pop-up Kunci Layar (maks. 2.000 karakter).</p>
                {{-- Pesan error validasi --}}
                <x-input-error :messages="$errors->get('nm_templat')" class="mt-2" />
            </div>

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.templat-kunci-layar.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
