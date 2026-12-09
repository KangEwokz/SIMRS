{{-- Halaman Pengaturan › Log Audit (keamanan 9 Des 2026). Variabel dari LogAuditController::index --}}
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Log Audit</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pengaturan › Log Audit</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Ekspor Excel sesuai filter --}}
        @akses('log_audit', 'ekspor')
            <x-secondary-button :href="route('log-audit.excel', request()->query())">Export Excel</x-secondary-button>
        @endakses
    </x-slot>

    @php
        // Jumlah per aktivitas hari ini (kunci = nilai enum)
        $jml = fn (string $a) => (int) ($hariIni[$a] ?? 0);
        // Total aktivitas hari ini
        $totalHariIni = (int) $hariIni->sum();
    @endphp

    {{-- Alert percobaan serangan hari ini --}}
    @if ($seranganTerakhir)
        <div role="alert" class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rusak/30 bg-rusak-latar px-5 py-4">
            <div class="flex items-start gap-3">
                {{-- Ikon peringatan --}}
                <svg class="mt-0.5 size-5 shrink-0 text-rusak" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3l9 16H3z"></path><path d="M12 10v4M12 17v.5"></path></svg>
                <div>
                    {{-- Judul --}}
                    <p class="font-bold text-rusak">{{ $jml('serangan') }} percobaan serangan terdeteksi hari ini</p>
                    {{-- Kejadian terakhir --}}
                    <p class="text-sm text-rusak">Terakhir {{ $seranganTerakhir->created_at->format('H:i:s') }} dari IP {{ $seranganTerakhir->ip ?? '–' }}{{ $seranganTerakhir->nama_perangkat ? ' ('.$seranganTerakhir->nama_perangkat.($seranganTerakhir->unit ? ' · '.$seranganTerakhir->unit : '').')' : '' }}: {{ $seranganTerakhir->keterangan }}. Permintaan ditolak, data aman.</p>
                </div>
            </div>
            {{-- Saring hanya serangan --}}
            <a href="{{ route('log-audit.index', ['aktivitas' => 'serangan']) }}" class="text-sm font-semibold text-rusak hover:underline">Lihat semua percobaan serangan →</a>
        </div>
    @endif

    {{-- Empat kotak ringkasan hari ini --}}
    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Total aktivitas --}}
        <x-kpi label="Aktivitas hari ini" :keterangan="'Tambah '.$jml('tambah').' · Ubah '.$jml('ubah').' · Hapus '.$jml('hapus')" ikon="log-audit">{{ number_format($totalHariIni, 0, ',', '.') }}</x-kpi>
        {{-- Akun aktif --}}
        <x-kpi label="Akun aktif hari ini" :keterangan="'Login '.$jml('login').' kali · dari '.(int) $login?->ip.' IP'" ikon="grup" warna="biru">{{ (int) $login?->akun }}</x-kpi>
        {{-- Login gagal --}}
        <x-kpi label="Login gagal hari ini" keterangan="Password salah / akun nonaktif / terkunci" ikon="privilege" warna="oranye">{{ $jml('login_gagal') }}</x-kpi>
        {{-- Serangan --}}
        <x-kpi label="Percobaan serangan" :keterangan="$jenisSerangan->isEmpty() ? 'Tidak ada' : $jenisSerangan->map(fn ($n, $j) => $j.' '.$n)->implode(' · ')" ikon="privilege" warna="oranye">{{ $jml('serangan') }}</x-kpi>
    </div>

    {{-- Kartu filter + tabel --}}
    <x-kartu :padding="false">
        {{-- Filter (GET supaya bisa di-bookmark) --}}
        <form method="GET" class="grid gap-3 border-b border-garis p-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-7 xl:items-end">
            {{-- Tanggal awal --}}
            <label class="flex flex-col gap-1 text-xs text-teks-sekunder">Tanggal awal
                <x-text-input type="date" name="awal" :value="$awal" class="h-10 text-[13px]" />
            </label>
            {{-- Tanggal akhir --}}
            <label class="flex flex-col gap-1 text-xs text-teks-sekunder">Tanggal akhir
                <x-text-input type="date" name="akhir" :value="$akhir" class="h-10 text-[13px]" />
            </label>
            {{-- Akun --}}
            <div class="flex flex-col gap-1 text-xs text-teks-sekunder">
                <label for="akun">Akun</label>
                <x-select id="akun" name="akun" class="h-10! text-[13px]">
                    <option value="">Semua akun</option>
                    @foreach ($akun as $id => $nama)
                        <option value="{{ $id }}" @selected((string) request('akun') === (string) $id)>{{ $nama }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Aktivitas --}}
            <div class="flex flex-col gap-1 text-xs text-teks-sekunder">
                <label for="aktivitas">Aktivitas</label>
                <x-select id="aktivitas" name="aktivitas" class="h-10! text-[13px]">
                    <option value="">Semua aktivitas</option>
                    @foreach ($aktivitas as $a)
                        <option value="{{ $a->value }}" @selected(request('aktivitas') === $a->value)>{{ $a->label() }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Modul --}}
            <div class="flex flex-col gap-1 text-xs text-teks-sekunder">
                <label for="modul">Modul</label>
                <x-select id="modul" name="modul" class="h-10! text-[13px]">
                    <option value="">Semua modul</option>
                    @foreach ($modul as $kunci => $label)
                        <option value="{{ $kunci }}" @selected(request('modul') === $kunci)>{{ $label }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Cari --}}
            <label class="flex flex-col gap-1 text-xs text-teks-sekunder">IP / MAC / cari
                <x-text-input type="search" name="cari" :value="request('cari')" placeholder="10.11.12.57" class="h-10 text-[13px]" />
            </label>
            {{-- Tombol --}}
            <div class="flex items-center gap-3">
                {{-- Tampilkan --}}
                <x-secondary-button type="submit" class="h-10!">Tampilkan</x-secondary-button>
                {{-- Reset --}}
                @if (request()->hasAny(['awal', 'akhir', 'akun', 'aktivitas', 'modul', 'cari']))
                    <a href="{{ route('log-audit.index') }}" class="text-sm font-semibold text-aksen hover:underline">Reset</a>
                @endif
            </div>
        </form>

        {{-- Tabel aktivitas --}}
        <x-tabel class="min-w-[980px]">
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                <th>Waktu</th>
                <th>Akun</th>
                <th>Aktivitas</th>
                <th>Modul</th>
                <th>Keterangan</th>
                <th>IP · MAC · Perangkat</th>
                <th class="text-right">Aksi</th>
            </x-slot>

            {{-- Satu baris per aktivitas --}}
            @forelse ($daftar as $l)
                <tr @class(['bg-rusak-latar/40' => $l->aktivitas === \App\Enums\AktivitasAudit::Serangan])>
                    {{-- Waktu --}}
                    <td class="whitespace-nowrap align-top tabular-nums">{{ \App\Support\Format::tanggal($l->created_at) }}<br><span class="font-semibold">{{ $l->created_at->format('H:i:s') }}</span></td>
                    {{-- Akun (kosong = belum login) --}}
                    <td class="align-top">{{ $l->nama_akun ?? '–' }}@if (! $l->user_id && $l->nama_akun) <span class="block text-xs text-teks-sekunder">(nama diketik)</span>@endif</td>
                    {{-- Badge aktivitas --}}
                    <td class="align-top"><x-badge :warna="$l->aktivitas->warna()">{{ $l->aktivitas === \App\Enums\AktivitasAudit::Serangan ? ($l->perubahan['jenis'] ?? 'Serangan') : $l->aktivitas->label() }}</x-badge></td>
                    {{-- Modul --}}
                    <td class="align-top">{{ $l->modul_label }}</td>
                    {{-- Keterangan --}}
                    <td class="max-w-md align-top break-words">{{ $l->keterangan }}@if ($l->perubahan && $l->aktivitas === \App\Enums\AktivitasAudit::Ubah)<span class="block text-xs text-teks-sekunder">{{ collect($l->perubahan)->keys()->implode(', ') }}</span>@endif</td>
                    {{-- IP + perangkat --}}
                    <td class="align-top tabular-nums">{{ $l->ip ?? '–' }}<span class="block text-xs text-teks-sekunder">{{ $l->mac_address ? $l->mac_address.' · '.$l->nama_perangkat.($l->unit ? ' · '.$l->unit : '') : 'MAC tidak diketahui' }}</span></td>
                    {{-- Detail --}}
                    <td class="text-right align-top"><a href="{{ route('log-audit.show', $l) }}" class="text-sm font-semibold text-aksen hover:underline">Detail</a></td>
                </tr>
            @empty
                {{-- Kosong --}}
                <tr><td colspan="7" class="py-10 text-center text-teks-sekunder">Tidak ada aktivitas yang cocok.</td></tr>
            @endforelse
        </x-tabel>

        {{-- Pagination + catatan retensi --}}
        <div class="border-t border-garis p-4">
            {{ $daftar->links() }}
            {{-- Catatan --}}
            <p class="mt-2 text-xs text-teks-sekunder">Log disimpan {{ \App\Support\Parameter::angka('log_audit_simpan_bulan') }} bulan (Setting Parameter <span class="font-mono">log_audit_simpan_bulan</span>); yang lebih lama dihapus otomatis. MAC & perangkat diambil dari Master Data › IP per Unit (IP yang belum terdaftar: "MAC tidak diketahui"). Membuka halaman tanpa mengubah data tidak dicatat.</p>
        </div>
    </x-kartu>
</x-app-layout>
