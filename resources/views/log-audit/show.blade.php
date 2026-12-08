{{-- Detail satu aktivitas Log Audit (keamanan 9 Des 2026). Variabel: $log --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Detail aktivitas</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Log Audit › Detail</x-slot>
    {{-- Tombol kembali --}}
    <x-slot name="aksi">
        <x-secondary-button :href="url()->previous() !== url()->current() ? url()->previous() : route('log-audit.index')">Kembali</x-secondary-button>
    </x-slot>

    @php
        // Serangan?
        $serangan = $log->aktivitas === \App\Enums\AktivitasAudit::Serangan;
        // Rincian JSON
        $rinci = $log->perubahan ?? [];
    @endphp

    <div class="grid items-start gap-5 xl:grid-cols-2">
        {{-- Data umum --}}
        <x-kartu>
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                {{-- Judul --}}
                <h2 class="text-base font-bold">{{ $log->keterangan }}</h2>
                {{-- Badge --}}
                <x-badge :warna="$log->aktivitas->warna()">{{ $serangan ? ($rinci['jenis'] ?? 'Serangan') : $log->aktivitas->label() }}</x-badge>
            </div>
            <dl class="grid grid-cols-[150px_1fr] gap-x-3 gap-y-2 text-sm">
                {{-- Waktu --}}
                <dt class="text-teks-sekunder">Waktu</dt><dd>{{ $log->created_at->translatedFormat('l, j M Y') }} · {{ $log->created_at->format('H:i:s') }}</dd>
                {{-- Akun --}}
                <dt class="text-teks-sekunder">Akun</dt><dd>{{ $log->nama_akun ?? '– (belum login)' }}@if ($log->nama_akun && ! $log->user_id) <span class="text-teks-sekunder">(nama yang diketik)</span>@endif</dd>
                {{-- Modul + data --}}
                <dt class="text-teks-sekunder">Modul · data</dt><dd>{{ $log->modul_label }}@if ($log->tabel) · {{ $log->tabel }} #{{ $log->data_id }}@endif</dd>
                {{-- IP --}}
                <dt class="text-teks-sekunder">IP</dt><dd class="tabular-nums">{{ $log->ip ?? '–' }}</dd>
                {{-- MAC + perangkat --}}
                <dt class="text-teks-sekunder">MAC · perangkat</dt><dd>{{ $log->mac_address ? $log->mac_address.' · '.$log->nama_perangkat.($log->unit ? ' · '.$log->unit : '') : 'Tidak diketahui (IP belum ada di Master IP per Unit)' }}</dd>
                {{-- Browser --}}
                <dt class="text-teks-sekunder">Browser</dt><dd class="break-words">{{ $log->user_agent ?? '–' }}</dd>
                {{-- Alamat --}}
                <dt class="text-teks-sekunder">Alamat</dt><dd class="break-all font-mono text-[13px]">{{ $log->metode }} {{ $log->alamat }}@if ($log->status_http) <span class="text-teks-sekunder">({{ $log->status_http }})</span>@endif</dd>
            </dl>
        </x-kartu>

        {{-- Rincian: perubahan data atau serangan --}}
        @if ($serangan)
            <x-kartu class="border-rusak/30">
                {{-- Judul --}}
                <h2 class="mb-4 text-base font-bold text-rusak">Rincian percobaan {{ $rinci['jenis'] ?? 'serangan' }}</h2>
                @if (! empty($rinci['kolom']))
                    {{-- Kolom isian --}}
                    <p class="text-sm">Isian mencurigakan di kolom <span class="font-semibold">{{ $rinci['kolom'] }}</span>:</p>
                    {{-- Nilai yang dikirim (ditampilkan sebagai teks, tidak dijalankan) --}}
                    <pre class="mt-2 overflow-x-auto whitespace-pre-wrap break-all rounded-lg bg-teks p-3 font-mono text-[13px] text-white">{{ $rinci['nilai'] ?? '' }}</pre>
                @endif
                @if (! empty($rinci['alamat']))
                    {{-- Alamat yang dicari pemindai --}}
                    <p class="text-sm">Alamat yang dicoba dibuka:</p>
                    <pre class="mt-2 overflow-x-auto whitespace-pre-wrap break-all rounded-lg bg-teks p-3 font-mono text-[13px] text-white">{{ $rinci['alamat'] }}</pre>
                @endif
                @if (! empty($rinci['pola']))
                    {{-- Pola yang cocok --}}
                    <p class="mt-4 mb-2 text-sm font-semibold">Pola yang terdeteksi</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($rinci['pola'] as $pola)
                            <x-badge warna="rusak">{{ $pola }}</x-badge>
                        @endforeach
                    </div>
                @endif
                {{-- Tindakan --}}
                <p class="mt-4 rounded-lg bg-selesai-latar p-3 text-sm text-selesai"><strong>Tindakan:</strong> {{ ! empty($rinci['kolom']) ? 'permintaan ditolak (403) dan dicatat. Database tidak tersentuh karena semua query aplikasi memakai parameter binding.' : 'dicatat. Alamat itu bukan bagian aplikasi ini.' }}</p>
            </x-kartu>
        @elseif ($rinci)
            <x-kartu :padding="false">
                {{-- Judul --}}
                <h2 class="px-5 pt-5 pb-3 text-base font-bold">Kolom yang berubah</h2>
                {{-- Tabel sebelum → sesudah --}}
                <x-tabel class="min-w-0">
                    <x-slot name="kepala">
                        <th>Kolom</th>
                        <th>Sebelum</th>
                        <th>Sesudah</th>
                    </x-slot>
                    @foreach ($rinci as $kolom => $nilai)
                        <tr>
                            {{-- Nama kolom --}}
                            <td class="align-top font-mono text-[13px]">{{ $kolom }}</td>
                            {{-- Nilai lama --}}
                            <td class="align-top break-words text-rusak">{{ $nilai[0] ?? '(kosong)' }}</td>
                            {{-- Nilai baru --}}
                            <td class="align-top break-words text-selesai">{{ $nilai[1] ?? '(kosong)' }}</td>
                        </tr>
                    @endforeach
                </x-tabel>
                {{-- Catatan --}}
                <p class="px-5 py-3 text-xs text-teks-sekunder">Hanya kolom yang berubah. Password & kunci rahasia tidak pernah dicatat; teks panjang dipotong 300 huruf.</p>
            </x-kartu>
        @endif
    </div>
</x-app-layout>
