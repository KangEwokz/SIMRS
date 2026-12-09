{{-- Form tambah / ubah Kamus Platform Monitoring (langkah 13.8). $platform->exists = true berarti mode ubah --}}
@use('App\Models\PlatformMonitoring')
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $platform->exists ? 'Ubah platform' : 'Tambah platform' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Kamus platform</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $platform->exists ? route('master.platform-monitoring.update', $platform) : route('master.platform-monitoring.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($platform->exists) @method('PUT') @endif

            {{-- Nama platform --}}
            <x-isian label="Nama platform" name="nama" :value="old('nama', $platform->nama)" required autofocus maxlength="60" placeholder="mis. YouTube" petunjuk="Tampil di Aktivitas web, Log DNS, dan laporan." />

            {{-- Kategori & warna berdampingan (turun ke bawah di HP) --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Kategori dengan saran dari kategori yang sudah ada --}}
                <x-isian label="Kategori" name="kategori" :value="old('kategori', $platform->kategori)" required maxlength="40" list="daftar-kategori" placeholder="mis. Streaming video" />
                {{-- Saran kategori --}}
                <datalist id="daftar-kategori">
                    {{-- Satu saran per kategori --}}
                    @foreach ($daftarKategori as $k)<option value="{{ $k }}"></option>@endforeach
                </datalist>
                {{-- Warna badge --}}
                <x-isian-pilihan label="Warna" name="warna" required petunjuk="Oranye & merah = berisiko (disorot di Log DNS & laporan).">
                    {{-- Satu pilihan per warna --}}
                    @foreach (PlatformMonitoring::WARNA as $kode => $label)
                        <option value="{{ $kode }}" @selected(old('warna', $platform->warna) === $kode)>{{ $label }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Kata kunci domain --}}
            <div>
                {{-- Label --}}
                <x-input-label for="kata_kunci">Kata kunci domain <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Kotak teks, satu kata per baris --}}
                <x-textarea id="kata_kunci" name="kata_kunci" rows="6" maxlength="2000" required class="mt-1 font-mono text-[13px]" placeholder="youtube.com&#10;googlevideo.com&#10;ytimg.com">{{ old('kata_kunci', $platform->kata_kunci) }}</x-textarea>
                {{-- Petunjuk cara cocok --}}
                <p class="mt-1 text-xs text-teks-sekunder">Satu per baris. Kata bertitik (mis. <code>x.com</code>) harus utuh per bagian domain: cocok dengan x.com / api.x.com, tidak dengan firefox.com. Kata tanpa titik (mis. <code>lk21</code>, minimal 3 huruf) cocok kalau ada di awal salah satu bagian domain (lk21official.cc). Hindari kata pendek / umum.</p>
                {{-- Pesan error --}}
                <x-input-error :messages="$errors->get('kata_kunci')" class="mt-2" />
            </div>

            {{-- Urutan cocok --}}
            <x-isian label="Urutan cocok" name="urutan" type="number" :value="old('urutan', $platform->urutan)" required min="0" max="9999" class="sm:w-40" petunjuk="Dicek dari angka terkecil. Taruh platform yang lebih spesifik di atas (mis. Gemini sebelum Google)." />

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.platform-monitoring.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
