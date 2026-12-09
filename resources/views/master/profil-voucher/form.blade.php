{{-- Form tambah / ubah Profil Voucher (langkah 13.7). $profil->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $profil->exists ? 'Ubah profil voucher' : 'Tambah profil voucher' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Profil voucher</x-slot>

    {{-- Kartu form, lebar maksimal 672px --}}
    <x-kartu class="max-w-2xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $profil->exists ? route('master.profil-voucher.update', $profil) : route('master.profil-voucher.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($profil->exists) @method('PUT') @endif

            {{-- Nama profil: diisi saat tambah, terkunci saat ubah --}}
            @if ($profil->exists)
                {{-- Tampilan saja (tidak dikirim) --}}
                <div>
                    {{-- Label --}}
                    <p class="text-sm font-medium text-teks">Nama profil</p>
                    {{-- Nilai --}}
                    <p class="mt-1 rounded-lg border border-garis bg-latar-tab px-3 py-2.5 font-semibold">{{ $profil->nama }}</p>
                    {{-- Alasan terkunci --}}
                    <p class="mt-1 text-xs text-teks-sekunder">Tidak bisa diubah karena harus sama dengan profil di MikroTik dan tersimpan di riwayat voucher. Kalau nama di MikroTik berganti, tambah profil baru lalu nonaktifkan yang lama.</p>
                </div>
            @else
                {{-- Isian nama --}}
                <x-isian label="Nama profil" name="nama" :value="old('nama')" required autofocus maxlength="50" placeholder="mis. PANDU" petunjuk="Harus sama persis dengan user profile hotspot di MikroTik (IP › Hotspot › User Profiles). Huruf, angka, spasi, _ dan - saja." />
            @endif

            {{-- Awalan & batas waktu berdampingan (turun ke bawah di HP) --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Awalan username --}}
                <x-isian label="Awalan username" name="awalan" :value="old('awalan', $profil->awalan)" required maxlength="5" placeholder="mis. pnd" petunjuk="2–5 huruf kecil. Username voucher jadi mis. pnd-7KQ2M." />
                {{-- Batas waktu --}}
                <x-isian label="Batas waktu" name="batas_waktu" :value="old('batas_waktu', $profil->batas_waktu)" required maxlength="20" placeholder="mis. 3d / 4h / 1d12h" petunjuk="Format MikroTik: w = minggu, d = hari, h = jam, m = menit." />
            </div>

            {{-- Keterangan --}}
            <x-isian label="Keterangan" name="keterangan" :value="old('keterangan', $profil->keterangan)" maxlength="100" placeholder="mis. Pendamping / VIP, aktif maksimal 3 hari" petunjuk="Tampil di pilihan profil saat membuat voucher." />

            {{-- Urutan tampil --}}
            <x-isian label="Urutan tampil" name="urutan" type="number" :value="old('urutan', $profil->urutan)" required min="0" max="999" class="sm:w-40" petunjuk="Angka kecil tampil lebih dulu di pilihan profil." />

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.profil-voucher.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
