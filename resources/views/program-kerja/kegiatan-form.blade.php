{{-- Form tambah / ubah kegiatan program kerja (admin). Variabel: $program, $kegiatan, $daftarPetugas --}}
<x-app-layout>
    {{-- Judul sesuai mode --}}
    <x-slot name="judul">{{ $kegiatan->exists ? 'Ubah kegiatan' : 'Tambah kegiatan' }}</x-slot>
    {{-- Breadcrumb: nama program --}}
    <x-slot name="breadcrumb">Program Kerja › {{ $program->nama }}</x-slot>

    {{-- Kartu form --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Form: store di program (baru) atau update langsung per kegiatan --}}
        <form method="POST" action="{{ $kegiatan->exists ? route('kegiatan.update', $kegiatan) : route('program-kerja.kegiatan.store', $program) }}" class="space-y-5">
            {{-- Token keamanan --}}
            @csrf
            {{-- Mode ubah memakai PUT --}}
            @if ($kegiatan->exists) @method('PUT') @endif
            {{-- Nama kegiatan --}}
            <x-isian label="Nama kegiatan" name="nama" :value="old('nama', $kegiatan->nama)" required maxlength="255" autofocus />
            {{-- PIC + status --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- PIC --}}
                <x-isian-pilihan label="PIC" name="pic_id" required>
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih PIC —</option>
                    {{-- Petugas aktif --}}
                    @foreach ($daftarPetugas as $pt)
                        <option value="{{ $pt->id }}" @selected(old('pic_id', $kegiatan->pic_id) == $pt->id)>{{ $pt->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Status --}}
                <x-isian-pilihan label="Status" name="status" required petunjuk="Status berubah otomatis saat progres diupdate, kecuali Berisiko.">
                    {{-- Pilihan status --}}
                    @foreach (['belum_mulai' => 'Belum mulai', 'berjalan' => 'Berjalan', 'berisiko' => 'Berisiko', 'selesai' => 'Selesai'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(old('status', $kegiatan->status) === $nilai)>{{ $label }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>
            {{-- Mulai, selesai, bobot --}}
            <div class="grid gap-5 sm:grid-cols-3">
                {{-- Mulai --}}
                <x-isian label="Mulai" name="tgl_mulai" type="date" :value="old('tgl_mulai', $kegiatan->tgl_mulai?->format('Y-m-d'))" required />
                {{-- Selesai --}}
                <x-isian label="Selesai" name="tgl_selesai" type="date" :value="old('tgl_selesai', $kegiatan->tgl_selesai?->format('Y-m-d'))" required />
                {{-- Bobot --}}
                <x-isian label="Bobot" name="bobot" type="number" :value="old('bobot', $kegiatan->bobot)" required min="1" max="10" petunjuk="Makin besar, makin berpengaruh ke progres program." />
            </div>
            {{-- Tombol --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="route('program-kerja.edit', $program)">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
