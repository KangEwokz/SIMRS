{{--
    Tombol aksi di ujung baris tabel master: "Ubah" + "Nonaktifkan" / "Aktifkan".
    terkunci=true untuk baris khusus sistem ("Belum diisi"): tombol diganti keterangan.
    Contoh: <x-master.aksi :ubah="route('master.unit.edit', $unit)" :status="route('master.unit.status', $unit)" :aktif="$unit->is_active" :nama="'unit '.$unit->nama" />
--}}
@props(['ubah', 'status', 'aktif', 'nama', 'terkunci' => false])

{{-- Baris terkunci: tampilkan keterangan saja --}}
@if ($terkunci)
    {{-- Keterangan abu --}}
    <span class="text-xs text-teks-sekunder">Data sistem, tidak bisa diubah</span>
{{-- Baris biasa: tampilkan tombol --}}
@else
    {{-- Tombol berjajar ke samping --}}
    <div class="inline-flex items-center gap-4">
        {{-- Tautan ke form ubah --}}
        <a href="{{ $ubah }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>

        {{-- Form kecil untuk ganti status; minta konfirmasi dulu sebelum dikirim --}}
        <form method="POST" action="{{ $status }}" onsubmit="return confirm(@js(($aktif ? 'Nonaktifkan ' : 'Aktifkan kembali ').$nama.'?'))">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Method PATCH dikirim lewat field tersembunyi --}}
            @method('PATCH')
            {{-- Tombol: merah untuk nonaktifkan, tosca untuk aktifkan --}}
            <button type="submit" class="text-sm font-semibold hover:underline {{ $aktif ? 'text-rusak' : 'text-aksen' }}">{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
        </form>
    </div>
@endif
