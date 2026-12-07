{{-- Form tambah / ubah Jenis Surat (R10 6 Des 2026). $jenis->exists = true berarti mode ubah --}}

{{-- Editor Jodit untuk template isi --}}
@push('skrip-awal')
    @vite('resources/js/editor-surat.js')
@endpush

<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $jenis->exists ? 'Ubah jenis surat' : 'Tambah jenis surat' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Jenis surat</x-slot>

    {{-- Kartu form --}}
    <x-kartu class="max-w-5xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $jenis->exists ? route('master.jenis-surat.update', $jenis) : route('master.jenis-surat.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($jenis->exists) @method('PUT') @endif

            <div class="grid gap-5 md:grid-cols-2">
                {{-- Nama jenis --}}
                <x-isian label="Nama" name="nama" :value="old('nama', $jenis->nama)" required maxlength="100" autofocus placeholder="mis. Pengajuan Anggaran" />
                {{-- Kode nomor surat --}}
                <x-isian label="Kode" name="kode" :value="old('kode', $jenis->kode)" required maxlength="20" class="font-mono uppercase" placeholder="mis. SPA" petunjuk="Dipakai di nomor surat. Mengganti kode tidak mengubah nomor surat yang sudah terbit." />
            </div>

            {{-- Pakai Tindak Lanjut SPA --}}
            {{-- Format cetak (11.2): surat biasa atau berita acara --}}
            <x-isian-pilihan label="Format cetak" name="format" required petunjuk="Berita Acara: tanpa Yang terhormat / Sifat / Lamp; ada isian hari-tanggal-tempat dan daftar penanda tangan (Pihak Pertama, Pihak Kedua, dst.).">
                @foreach (\App\Models\JenisSurat::FORMAT as $nilai => $label)
                    {{-- Satu pilihan --}}
                    <option value="{{ $nilai }}" @selected(old('format', $jenis->format ?? 'surat') === $nilai)>{{ $label }}</option>
                @endforeach
            </x-isian-pilihan>

            <label class="flex items-start gap-3 text-sm">
                {{-- Nilai 0 dikirim kalau tidak dicentang --}}
                <input type="hidden" name="pakai_tindak_lanjut" value="0">
                {{-- Centang --}}
                <input type="checkbox" name="pakai_tindak_lanjut" value="1" class="mt-0.5 rounded text-aksen focus:ring-aksen" @checked(old('pakai_tindak_lanjut', $jenis->pakai_tindak_lanjut))>
                <span><strong>Pakai Tindak Lanjut anggaran</strong><br><span class="text-xs text-teks-sekunder">Surat jenis ini dimonitor dengan timeline: kirim ke Logistik Umum → Keuangan → PT, estimasi realisasi, pencairan, belanja, kembalian, serah terima. Hanya untuk pengajuan anggaran (SPA).</span></span>
            </label>

            {{-- Template isi --}}
            <div>
                {{-- Label --}}
                <x-input-label for="template">Template isi</x-input-label>
                {{-- Petunjuk --}}
                <p class="mb-2 mt-1 text-xs text-teks-sekunder">Isi bawaan yang muncul saat membuat surat jenis ini (bisa diubah di setiap surat). Boleh kosong.</p>
                {{-- Editor Jodit --}}
                <textarea id="template" name="template" data-editor-surat>{{ old('template', $jenis->template) }}</textarea>
                {{-- Pesan error --}}
                <x-input-error :messages="$errors->get('template')" class="mt-2" />
            </div>

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.jenis-surat.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
