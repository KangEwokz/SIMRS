{{--
    Tombol aksi di ujung baris tabel: "Ubah" + (aksi tambahan dari slot) + "Nonaktifkan" / "Aktifkan".
    terkunci=true untuk baris khusus sistem ("Belum diisi"): tombol diganti keterangan.
    status=null: tombol nonaktifkan disembunyikan (mis. akun sendiri di halaman Pengguna).
    modul (opsional): nama modul hak akses. "Ubah" hanya tampil kalau boleh ubah, Nonaktifkan/Aktifkan kalau boleh hapus.
    Contoh: <x-master.aksi modul="master_unit" :ubah="route('master.unit.edit', $unit)" :status="route('master.unit.status', $unit)" :aktif="$unit->is_active" :nama="'unit '.$unit->nama" />
--}}
@props(['ubah', 'status' => null, 'aktif', 'nama', 'terkunci' => false, 'modul' => null])

@php
    // Boleh mengubah? (tanpa modul: selalu tampil, seperti sebelumnya)
    $bolehUbah = ! $modul || auth()->user()->boleh($modul, 'ubah');
    // Boleh nonaktifkan / aktifkan? (= fungsi hapus)
    $bolehStatus = $status && (! $modul || auth()->user()->boleh($modul, 'hapus'));
@endphp

{{-- Baris terkunci: tampilkan keterangan saja --}}
@if ($terkunci)
    {{-- Keterangan abu --}}
    <span class="text-xs text-teks-sekunder">Data sistem, tidak bisa diubah</span>
{{-- Baris biasa: tampilkan tombol yang diizinkan --}}
@else
    {{-- Tombol berjajar ke samping --}}
    <div class="inline-flex items-center gap-4">
        {{-- Tautan ke form ubah --}}
        @if ($bolehUbah)
            <a href="{{ $ubah }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
        @endif

        {{-- Aksi tambahan dari pemanggil (mis. "Reset password"), kalau ada --}}
        {{ $slot }}

        {{-- Tombol status hanya kalau alamat status dikirim dan diizinkan --}}
        @if ($bolehStatus)
            {{-- Form kecil untuk ganti status; minta konfirmasi dulu sebelum dikirim --}}
            <form method="POST" action="{{ $status }}" onsubmit="return confirm(@js(($aktif ? 'Nonaktifkan ' : 'Aktifkan kembali ').$nama.'?'))">
                {{-- Token keamanan form --}}
                @csrf
                {{-- Method PATCH dikirim lewat field tersembunyi --}}
                @method('PATCH')
                {{-- Tombol: merah untuk nonaktifkan, tosca untuk aktifkan --}}
                <button type="submit" class="text-sm font-semibold hover:underline {{ $aktif ? 'text-rusak' : 'text-aksen' }}">{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
        @endif

        {{-- Tidak ada aksi yang diizinkan sama sekali --}}
        @if (! $bolehUbah && ! $bolehStatus && $slot->isEmpty())
            <span class="text-xs text-teks-sekunder">—</span>
        @endif
    </div>
@endif
