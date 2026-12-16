{{-- Form tambah / ubah Master Pengingat / Alert Peringatan Pertama (Tahap 14.2). $pengingat->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode tambah / ubah --}}
    <x-slot name="judul">{{ $pengingat->exists ? 'Ubah master pengingat' : 'Tambah master pengingat' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Master pengingat</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $pengingat->exists ? route('master.pengingat.update', $pengingat) : route('master.pengingat.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($pengingat->exists) @method('PUT') @endif

            {{-- Kolom Judul peringatan --}}
            <div>
                {{-- Label wajib --}}
                <x-input-label for="judul">Judul peringatan <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Input judul maksimal 150 karakter --}}
                <x-text-input id="judul" name="judul" type="text" maxlength="150" required autofocus class="mt-1 w-full" placeholder="mis. PERINGATAN PERTAMA" :value="old('judul', $pengingat->judul)" />
                {{-- Petunjuk singkat --}}
                <p class="mt-1 text-xs text-teks-sekunder">Tampil sebagai judul pada jendela Peringatan Pertama (tema CLI hitam-hijau) di layar PC user.</p>
                {{-- Pesan error validasi --}}
                <x-input-error :messages="$errors->get('judul')" class="mt-2" />
            </div>

            {{-- Kolom Durasi (detik) --}}
            <div>
                {{-- Label wajib --}}
                <x-input-label for="durasi_detik">Durasi tampil (detik) <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Input angka durasi dalam rentang aman (5–3600 detik) --}}
                <x-text-input id="durasi_detik" name="durasi_detik" type="number" min="{{ \App\Models\MasterPengingat::DURASI_MIN }}" max="{{ \App\Models\MasterPengingat::DURASI_MAKS }}" step="1" required class="mt-1 w-full tabular-nums" placeholder="60" :value="old('durasi_detik', $pengingat->durasi_detik ?? 60)" />
                {{-- Petunjuk singkat --}}
                <p class="mt-1 text-xs text-teks-sekunder">Lama hitung mundur di layar PC user ({{ \App\Models\MasterPengingat::DURASI_MIN }}–{{ \App\Models\MasterPengingat::DURASI_MAKS }} detik; mis. 60 detik = 1 menit). Durasi hanya berkurang saat peringatan benar-benar tampil di layar.</p>
                {{-- Pesan error validasi --}}
                <x-input-error :messages="$errors->get('durasi_detik')" class="mt-2" />
            </div>

            {{-- Kolom Narasi peringatan --}}
            <div>
                {{-- Label wajib --}}
                <x-input-label for="narasi">Narasi peringatan <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Textarea narasi peringatan --}}
                <x-textarea id="narasi" name="narasi" rows="5" maxlength="2000" required class="mt-1" placeholder="mis. Aktivitas akses internet di luar keperluan dinas terdeteksi pada komputer ini. Mohon segera hentikan akses tersebut.">{{ old('narasi', $pengingat->narasi) }}</x-textarea>
                {{-- Petunjuk singkat --}}
                <p class="mt-1 text-xs text-teks-sekunder">Isi pesan yang ditampilkan ke user saat petugas menekan tombol <strong>Peringatkan</strong> di Monitoring (maks. 2.000 karakter).</p>
                {{-- Pesan error validasi --}}
                <x-input-error :messages="$errors->get('narasi')" class="mt-2" />
            </div>

            {{-- Pilihan Jadikan templat Default --}}
            <div>
                {{-- Label checkbox --}}
                <label for="is_default" class="inline-flex items-start gap-2.5 cursor-pointer">
                    {{-- Input checkbox is_default --}}
                    <input id="is_default" name="is_default" type="checkbox" value="1" @checked(old('is_default', $pengingat->is_default)) class="mt-0.5 rounded border-garis-input text-aksen focus:ring-aksen" />
                    {{-- Teks penjelasan checkbox --}}
                    <span class="text-sm text-teks">
                        <span class="font-semibold">Jadikan templat Default</span>
                        <span class="block text-xs text-teks-sekunder">Templat Default langsung terisi otomatis saat tombol <strong>Peringatkan</strong> diklik di Monitoring (hanya 1 templat yang menjadi Default).</span>
                    </span>
                </label>
                {{-- Pesan error validasi --}}
                <x-input-error :messages="$errors->get('is_default')" class="mt-2" />
            </div>

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.pengingat.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
