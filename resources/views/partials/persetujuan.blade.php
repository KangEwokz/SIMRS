{{--
    Kartu persetujuan bersama (tiket maintenance, asset care, program kerja).
    Variabel: $model (data yang disetujui, sudah load relasi persetujuan), $jenis (alias, mis. 'tiket_maintenance')
--}}
@use('App\Support\Format')
@php
    // Modul + fungsi yang dibutuhkan untuk mencatat / menghapus persetujuan jenis ini (aturan sama dengan controller)
    [$modulInduk, $aksiInduk] = \App\Http\Controllers\PersetujuanController::MODUL_INDUK[$jenis];
    // Boleh mencatat / menghapus?
    $bolehSetuju = auth()->user()->boleh($modulInduk, $aksiInduk);
@endphp
<x-kartu>
    {{-- Judul kartu --}}
    <h2 class="text-base font-bold">Persetujuan</h2>

    {{-- Daftar persetujuan yang sudah dicatat --}}
    @forelse ($model->persetujuan as $p)
        {{-- Satu persetujuan --}}
        <div class="mt-3 flex items-start justify-between gap-3 border-t border-garis-tipis pt-3">
            {{-- Isi persetujuan --}}
            <div>
                {{-- Nama dan jabatan penyetuju --}}
                <p class="text-sm font-semibold">{{ $p->nama_penyetuju }} <span class="font-normal text-teks-sekunder">· {{ $p->jabatan }}</span></p>
                {{-- Tanggal --}}
                <p class="mt-0.5 text-xs text-teks-sekunder">Disetujui {{ Format::tanggal($p->tanggal) }}</p>
                {{-- Catatan (kalau ada) --}}
                @if ($p->catatan)<p class="mt-1 text-sm text-teks-menu">{{ $p->catatan }}</p>@endif
            </div>
            {{-- Tombol hapus persetujuan (salah input), hanya kalau punya izin --}}
            @if ($bolehSetuju)
                <form method="POST" action="{{ route('persetujuan.destroy', $p) }}" onsubmit="return confirm('Hapus persetujuan ini?')">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Method DELETE --}}
                    @method('DELETE')
                    {{-- Tombol kecil --}}
                    <button type="submit" class="text-xs font-semibold text-rusak hover:underline">Hapus</button>
                </form>
            @endif
        </div>
    @empty
        {{-- Belum ada persetujuan --}}
        <p class="mt-2 text-sm text-teks-sekunder">Belum ada persetujuan.</p>
    @endforelse

    {{-- Form tambah persetujuan (hanya kalau punya izin), dibuka dengan tombol (Alpine). Terbuka otomatis kalau ada error --}}
    @if ($bolehSetuju)
    <div x-data="{ buka: @js($errors->hasAny(['tanggal', 'nama_penyetuju', 'jabatan', 'catatan'])) }" class="mt-4">
        {{-- Tombol pembuka --}}
        <x-secondary-button x-show="! buka" x-on:click="buka = true" class="w-full">+ Catat persetujuan</x-secondary-button>

        {{-- Form persetujuan --}}
        <form x-show="buka" x-cloak method="POST" action="{{ route('persetujuan.store', [$jenis, $model->id]) }}" class="space-y-4">
            {{-- Token keamanan --}}
            @csrf
            {{-- Tanggal persetujuan (bawaan hari ini) --}}
            <x-isian label="Tanggal" name="tanggal" type="date" :value="old('tanggal', now()->format('Y-m-d'))" required />
            {{-- Nama penyetuju --}}
            <x-isian label="Nama penyetuju" name="nama_penyetuju" :value="old('nama_penyetuju')" required maxlength="100" />
            {{-- Jabatan --}}
            <x-isian label="Jabatan" name="jabatan" :value="old('jabatan')" required maxlength="50" placeholder="mis. Kepala Unit" />
            {{-- Catatan --}}
            <div>
                {{-- Label --}}
                <x-input-label for="catatan" value="Catatan" />
                {{-- Kotak teks --}}
                <x-textarea id="catatan" name="catatan" class="mt-1" rows="2" maxlength="1000">{{ old('catatan') }}</x-textarea>
            </div>
            {{-- Tombol simpan dan batal --}}
            <div class="flex gap-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Tutup form --}}
                <x-secondary-button x-on:click="buka = false">Batal</x-secondary-button>
            </div>
        </form>
    </div>
    @endif
</x-kartu>
