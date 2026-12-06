{{-- Form tambah / ubah petugas. $petugas->exists = true berarti mode ubah --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $petugas->exists ? 'Ubah petugas' : 'Tambah petugas' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Master Data › Petugas</x-slot>

    {{-- Kartu form, lebar maksimal 768px --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Form: ke route update (ubah) atau store (tambah) --}}
        <form method="POST" action="{{ $petugas->exists ? route('master.petugas.update', $petugas) : route('master.petugas.store') }}" class="space-y-5">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($petugas->exists) @method('PUT') @endif

            {{-- Dua kolom di layar lebar, satu kolom di HP --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Kode petugas --}}
                <x-isian label="Kode" name="kode" :value="old('kode', $petugas->kode)" required maxlength="20" autofocus petunjuk="mis. PTG-04. Otomatis huruf kapital." />
                {{-- Nama lengkap --}}
                <x-isian label="Nama lengkap" name="nama" :value="old('nama', $petugas->nama)" required maxlength="100" />
                {{-- NIK --}}
                <x-isian label="NIK" name="nik" :value="old('nik', $petugas->nik)" maxlength="30" inputmode="numeric" />
                {{-- No HP --}}
                <x-isian label="No HP" name="no_hp" type="tel" :value="old('no_hp', $petugas->no_hp)" maxlength="20" placeholder="08…" />
                {{-- Email --}}
                <x-isian label="Email" name="email" type="email" :value="old('email', $petugas->email)" maxlength="255" />
                {{-- Tanggal masuk (format isian tanggal: YYYY-MM-DD) --}}
                <x-isian label="Tanggal masuk" name="tgl_masuk" type="date" :value="old('tgl_masuk', $petugas->tgl_masuk?->format('Y-m-d'))" />
            </div>

            {{-- Wajib pekerjaan rutin (R10 6 Des 2026) --}}
            <div>
                {{-- Kotak centang + teks --}}
                <label for="wajib_rutin" class="inline-flex items-center gap-2">
                    {{-- Tercentang sesuai isian lama / data petugas --}}
                    <input id="wajib_rutin" type="checkbox" name="wajib_rutin" value="1" @checked(old('wajib_rutin', $petugas->wajib_rutin)) class="rounded border-garis-input text-aksen focus:ring-aksen">
                    {{-- Teks di samping kotak --}}
                    <span class="text-sm font-semibold">Wajib pekerjaan rutin</span>
                </label>
                {{-- Petunjuk --}}
                <p class="mt-1 text-xs text-teks-sekunder">Centang untuk SDM IT yang wajib submit checklist Pekerjaan Rutin setiap hari kerja. Hari tanpa submit (selain Minggu & tanggal merah, mulai tanggal masuk) dihitung "tidak melakukan" di laporan.</p>
            </div>

            {{-- Pilihan akun login yang terhubung --}}
            <div>
                {{-- Label kolom --}}
                <x-input-label for="user_id" value="Akun login" />
                {{-- Dropdown akun yang belum dipakai petugas lain --}}
                <x-select id="user_id" name="user_id" class="mt-1 block w-full">
                    {{-- Pilihan tanpa akun --}}
                    <option value="">— Tanpa akun —</option>
                    {{-- Satu pilihan per akun --}}
                    @foreach ($daftarAkun as $akun)
                        {{-- Terpilih kalau sama dengan isian lama / data petugas --}}
                        <option value="{{ $akun->id }}" @selected(old('user_id', $petugas->user_id) == $akun->id)>{{ $akun->name }} ({{ $akun->email }})</option>
                    @endforeach
                </x-select>
                {{-- Petunjuk --}}
                <p class="mt-1 text-xs text-teks-sekunder">Hubungkan kalau petugas ini juga login ke aplikasi. Akun dibuat di menu Pengguna.</p>
                {{-- Pesan error akun --}}
                <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
            </div>

            {{-- Tombol simpan dan batal --}}
            <div class="flex items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>Simpan</x-primary-button>
                {{-- Batal: kembali ke daftar --}}
                <x-secondary-button :href="route('master.petugas.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
