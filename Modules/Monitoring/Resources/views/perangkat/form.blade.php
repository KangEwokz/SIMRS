{{-- Form tambah / ubah perangkat jaringan. $perangkat->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul sesuai mode --}}
    <x-slot name="judul">{{ $perangkat->exists ? 'Ubah perangkat' : 'Tambah perangkat' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Perangkat Jaringan</x-slot>

    {{-- x-data: kategori dipakai untuk menampilkan kolom server hotspot (khusus MikroTik).
         Sengaja di <div> biasa: direktif Blade seperti @js TIDAK diolah di dalam atribut tag komponen <x-...> --}}
    <div x-data="{ kategori: @js(old('kategori', $perangkat->kategori)) }">
    {{-- Kartu form --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Form --}}
        <form method="POST" action="{{ $perangkat->exists ? route('perangkat-jaringan.update', $perangkat) : route('perangkat-jaringan.store') }}" class="space-y-5">
            {{-- Token keamanan --}}
            @csrf
            {{-- Mode ubah memakai PUT --}}
            @if ($perangkat->exists) @method('PUT') @endif

            {{-- Nama + kategori --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Nama --}}
                <x-isian label="Nama perangkat" name="nama" :value="old('nama', $perangkat->nama)" required maxlength="100" autofocus placeholder="mis. MikroTik Utama" />
                {{-- Kategori --}}
                <x-isian-pilihan label="Kategori" name="kategori" required x-model="kategori">
                    {{-- MikroTik --}}
                    <option value="mikrotik" @selected(old('kategori', $perangkat->kategori) === 'mikrotik')>MikroTik</option>
                    {{-- Server Linux --}}
                    <option value="server_linux" @selected(old('kategori', $perangkat->kategori) === 'server_linux')>Server Linux</option>
                </x-isian-pilihan>
            </div>

            {{-- IP + port --}}
            <div class="grid gap-5 sm:grid-cols-[1fr_160px]">
                {{-- IP --}}
                <x-isian label="Alamat IP" name="alamat_ip" :value="old('alamat_ip', $perangkat->alamat_ip)" required maxlength="45" inputmode="decimal" placeholder="mis. 10.10.10.1" />
                {{-- Port --}}
                <x-isian label="Port SSH" name="ssh_port" type="number" :value="old('ssh_port', $perangkat->ssh_port)" required min="1" max="65535" />
            </div>

            {{-- User + password SSH --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- User --}}
                <x-isian label="User SSH" name="ssh_username" :value="old('ssh_username', $perangkat->ssh_username)" required maxlength="100" autocomplete="off" />
                {{-- Password: tidak pernah diisi ulang ke form --}}
                @if ($perangkat->exists)
                    {{-- Mode ubah: boleh dikosongkan (password lama tetap) --}}
                    <x-isian label="Password SSH" name="ssh_password" type="password" maxlength="255" autocomplete="new-password" :petunjuk="$perangkat->punyaPassword() ? 'Kosongkan kalau tidak diganti.' : 'Belum ada password tersimpan, wajib diisi supaya bisa dipantau.'" />
                @else
                    {{-- Mode tambah: wajib --}}
                    <x-isian label="Password SSH" name="ssh_password" type="password" required maxlength="255" autocomplete="new-password" petunjuk="Disimpan terenkripsi di database." />
                @endif
            </div>

            {{-- Server hotspot: hanya untuk MikroTik --}}
            <div x-show="kategori === 'mikrotik'" x-cloak>
                {{-- Nama server hotspot --}}
                <x-isian label="Server hotspot" name="hotspot_server" :value="old('hotspot_server', $perangkat->hotspot_server)" maxlength="120" :placeholder="\Modules\Monitoring\Models\PerangkatJaringan::HOTSPOT_SERVER_BAWAAN" petunjuk="Dipakai saat membuat voucher. Kosongkan untuk memakai nama bawaan RS." />
            </div>

            {{-- Unit + aset --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Lokasi --}}
                <x-isian-pilihan label="Lokasi (unit)" name="unit_id">
                    {{-- Kosong --}}
                    <option value="">— Tanpa lokasi —</option>
                    {{-- Daftar unit --}}
                    @foreach ($daftarUnit as $u)
                        <option value="{{ $u->id }}" @selected((string) old('unit_id', $perangkat->unit_id) === (string) $u->id)>{{ $u->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Aset --}}
                <x-isian-pilihan label="Data aset (Asset IT)" name="asset_id">
                    {{-- Kosong --}}
                    <option value="">— Tidak dihubungkan —</option>
                    {{-- Daftar aset --}}
                    @foreach ($daftarAset as $a)
                        <option value="{{ $a->id }}" @selected((string) old('asset_id', $perangkat->asset_id) === (string) $a->id)>{{ $a->kode_asset }} · {{ $a->jenis }} {{ $a->merk }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Tombol --}}
            <div class="flex flex-wrap items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="route('perangkat-jaringan.index')">Batal</x-secondary-button>
            </div>
        </form>

        {{-- Hapus perangkat (mode ubah, izin hapus) --}}
        @if ($perangkat->exists)
            @akses('perangkat_jaringan', 'hapus')
                <form method="POST" action="{{ route('perangkat-jaringan.destroy', $perangkat) }}" class="mt-8 border-t border-garis pt-5" onsubmit="return confirm(@js('Hapus perangkat '.$perangkat->nama.'? Riwayat voucher tetap tersimpan.'))">
                    {{-- Token keamanan --}}
                    @csrf
                    {{-- Method DELETE --}}
                    @method('DELETE')
                    {{-- Tombol hapus --}}
                    <x-danger-button>Hapus perangkat</x-danger-button>
                </form>
            @endakses
        @endif
    </x-kartu>
    </div>
</x-app-layout>
