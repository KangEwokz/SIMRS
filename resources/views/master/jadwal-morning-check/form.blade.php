{{-- Form tambah / ubah Jadwal Morning Check (langkah 13.6). $jadwal->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $jadwal->exists ? 'Ubah jadwal morning check' : 'Tambah jadwal morning check' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Jadwal morning check</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $jadwal->exists ? route('master.jadwal-morning-check.update', $jadwal) : route('master.jadwal-morning-check.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($jadwal->exists) @method('PUT') @endif

            {{-- Nama jadwal --}}
            <x-isian label="Nama" name="nama" :value="old('nama', $jadwal->nama)" required autofocus maxlength="50" placeholder="mis. Pagi / Siang / Malam" petunjuk="Tampil di tab checklist, rekap kepatuhan, dan header (mis. “Jadwal Pagi”)." />

            {{-- Jam mulai & selesai berdampingan (turun ke bawah di HP) --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Jam mulai --}}
                <x-isian label="Jam mulai" name="jam_mulai" type="time" :value="old('jam_mulai', $jadwal->exists ? $jadwal->mulai() : '')" required />
                {{-- Jam selesai --}}
                <x-isian label="Jam selesai" name="jam_selesai" type="time" :value="old('jam_selesai', $jadwal->exists ? $jadwal->selesai() : '')" required petunjuk="Lebih kecil dari jam mulai = selesai keesokan hari (mis. 21:00–07:00)." />
            </div>

            {{-- Urutan tampil --}}
            <x-isian label="Urutan tampil" name="urutan" type="number" :value="old('urutan', $jadwal->urutan)" required min="0" max="999" class="sm:w-40" petunjuk="Angka kecil tampil lebih dulu. Di luar semua jam jadwal, yang dipakai adalah jadwal dengan urutan terbesar." />

            {{-- Mode ubah: kode tetap (dipakai di alamat halaman checklist) --}}
            @if ($jadwal->exists)
                <p class="text-xs text-teks-sekunder">Kode: <code class="rounded bg-latar-tab px-1.5 py-0.5">{{ $jadwal->kode }}</code> (dibuat otomatis, tidak berubah walau nama diganti)</p>
            @endif

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.jadwal-morning-check.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
