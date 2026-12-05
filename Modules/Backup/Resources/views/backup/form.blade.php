{{-- Form tambah / ubah catatan backup (langkah 10.1). $catatan->exists = true berarti mode ubah --}}
@use('App\Enums\HasilRestore')
<x-app-layout>
    {{-- Judul sesuai mode --}}
    <x-slot name="judul">{{ $catatan->exists ? 'Ubah catatan backup' : 'Catat backup' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Catatan Backup</x-slot>
    {{-- Hapus: hanya mode ubah + izin hapus --}}
    @if ($catatan->exists)
        @akses('backup', 'hapus')
            <x-slot name="aksi">
                {{-- Form hapus dengan konfirmasi --}}
                <form method="POST" action="{{ route('catatan-backup.destroy', $catatan) }}" onsubmit="return confirm('Hapus catatan backup ini?')">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Method DELETE --}}
                    @method('DELETE')
                    {{-- Tombol merah --}}
                    <x-danger-button>Hapus</x-danger-button>
                </form>
            </x-slot>
        @endakses
    @endif

    {{-- Kartu form --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Form --}}
        <form method="POST" action="{{ $catatan->exists ? route('catatan-backup.update', $catatan) : route('catatan-backup.store') }}" class="space-y-5">
            {{-- Token keamanan --}}
            @csrf
            {{-- Mode ubah memakai PUT --}}
            @if ($catatan->exists) @method('PUT') @endif

            {{-- Nama file --}}
            <x-isian label="Nama file" name="nama_file" :value="old('nama_file', $catatan->nama_file)" required maxlength="200" autofocus placeholder="mis. worklog_2026-12-05.dump" />

            {{-- Jenis backup (Master Data › Jenis backup); catatan lama "Belum diisi" wajib memilih saat diubah --}}
            <x-isian-pilihan label="Jenis backup" name="jenis_backup_id" required>
                {{-- Pilihan kosong --}}
                <option value="">— Pilih jenis backup —</option>
                {{-- Jenis aktif --}}
                @foreach ($daftarJenis as $j)
                    <option value="{{ $j->id }}" @selected(old('jenis_backup_id', $catatan->jenis_backup_id) == $j->id)>{{ $j->nama }}</option>
                @endforeach
            </x-isian-pilihan>

            {{-- Tanggal, waktu, kapasitas --}}
            <div class="grid gap-5 sm:grid-cols-3">
                {{-- Tanggal backup (tidak boleh di masa depan) --}}
                <x-isian label="Tanggal backup" name="tanggal" type="date" :value="old('tanggal', $catatan->tanggal?->format('Y-m-d'))" required :max="today()->format('Y-m-d')" />
                {{-- Waktu backup --}}
                <x-isian label="Waktu backup" name="jam" type="time" :value="old('jam', $catatan->jam ? substr((string) $catatan->jam, 0, 5) : '')" required />
                {{-- Kapasitas MB (koma atau titik desimal) --}}
                <x-isian label="Kapasitas (MB)" name="ukuran_mb" :value="old('ukuran_mb', $catatan->ukuran_mb !== null ? str_replace('.', ',', (string) (float) $catatan->ukuran_mb) : '')" required inputmode="decimal" placeholder="mis. 850,5" petunjuk="1 GB = 1024 MB" />
            </div>

            {{-- Hasil test restore dan petugas --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Hasil test restore --}}
                <x-isian-pilihan label="Hasil test restore" name="hasil_restore" required>
                    {{-- Satu pilihan per nilai enum --}}
                    @foreach (HasilRestore::cases() as $h)
                        <option value="{{ $h->value }}" @selected(old('hasil_restore', $catatan->hasil_restore?->value) === $h->value)>{{ $h->label() }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Petugas yang melakukan backup --}}
                <x-isian-pilihan label="Petugas" name="petugas_id" required>
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih petugas —</option>
                    {{-- Petugas aktif --}}
                    @foreach ($daftarPetugas as $p)
                        <option value="{{ $p->id }}" @selected(old('petugas_id', $catatan->petugas_id) == $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Tombol --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="route('catatan-backup.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
