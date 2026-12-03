{{-- Halaman Log DNS (4 Des 2026): isi file log DNS harian hasil syslog MikroTik (hari ini + kemarin),
     dibaca langsung dari file tanpa database, dengan filter tanggal, jam awal–akhir, IP, cari domain, hanya berisiko.
     Variabel: $daftar (paginator baris), $adaBerkas, $terpotong, $penerimaHidup, $pilihanTanggal, $filter --}}
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Log DNS</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Log DNS</x-slot>

    {{-- Keterangan status penerima syslog --}}
    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        @if ($penerimaHidup)
            {{-- Penerima hidup --}}
            <x-badge warna="selesai">Penerima log aktif</x-badge>
            {{-- Penjelasan --}}
            <span class="text-teks-sekunder">Log DNS dari MikroTik sedang tercatat. Disimpan hari ini + kemarin, lalu dihapus otomatis tiap 00.00.</span>
        @else
            {{-- Penerima mati --}}
            <x-badge warna="antri">Penerima log tidak aktif</x-badge>
            {{-- Penjelasan --}}
            <span class="text-teks-sekunder">Jalankan <span class="font-mono">SIMRS-LogDNS.exe</span> (atau <span class="font-mono">php artisan log-dns:terima</span>) di server supaya log tercatat.</span>
        @endif
    </div>

    {{-- Kartu filter + tabel --}}
    <x-kartu :padding="false" class="kartu-3d">
        {{-- Filter --}}
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-garis p-4">
            {{-- Tanggal (hari ini / kemarin) --}}
            <div class="min-w-[150px]">
                {{-- Label --}}
                <span class="text-[13px] text-teks-sekunder">Tanggal</span>
                {{-- Pilihan --}}
                <x-select name="tanggal" aria-label="Tanggal" class="mt-1">
                    @foreach ($pilihanTanggal as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($filter['tanggal'] === $nilai)>{{ $label }} ({{ \Illuminate\Support\Carbon::parse($nilai)->translatedFormat('j M') }})</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Jam awal --}}
            <div>
                {{-- Label --}}
                <label for="jam_awal" class="text-[13px] text-teks-sekunder">Jam awal</label>
                {{-- Input --}}
                <x-text-input id="jam_awal" name="jam_awal" type="time" :value="$filter['jam_awal']" class="mt-1 block" />
            </div>
            {{-- Jam akhir --}}
            <div>
                {{-- Label --}}
                <label for="jam_akhir" class="text-[13px] text-teks-sekunder">Jam akhir</label>
                {{-- Input --}}
                <x-text-input id="jam_akhir" name="jam_akhir" type="time" :value="$filter['jam_akhir']" class="mt-1 block" />
            </div>
            {{-- IP PC --}}
            <div class="min-w-[150px]">
                {{-- Label --}}
                <label for="ip" class="text-[13px] text-teks-sekunder">IP PC</label>
                {{-- Input --}}
                <x-text-input id="ip" name="ip" type="text" :value="$filter['ip']" placeholder="mis. 10.11.12.192" class="mt-1 w-full font-mono" />
            </div>
            {{-- Cari domain --}}
            <div class="min-w-[180px] flex-1">
                {{-- Label --}}
                <label for="cari" class="text-[13px] text-teks-sekunder">Cari domain</label>
                {{-- Input --}}
                <x-text-input id="cari" name="cari" type="search" :value="$filter['cari']" placeholder="mis. lk21, shopee" class="mt-1 w-full" />
            </div>
            {{-- Hanya berisiko --}}
            <label class="mb-2.5 inline-flex items-center gap-2 text-sm">
                {{-- Centang --}}
                <input type="checkbox" name="berisiko" value="1" @checked($filter['berisiko']) class="rounded border-garis-input text-aksen focus:ring-aksen">
                {{-- Label --}}
                Hanya platform berisiko
            </label>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
        </form>

        {{-- Pesan galat filter --}}
        @if ($errors->any())
            <div class="border-b border-garis bg-rusak-latar px-4 py-3 text-sm text-rusak">{{ $errors->first() }}</div>
        @endif

        {{-- Ringkasan hasil --}}
        <div class="border-b border-garis px-4 py-3 text-sm text-teks-sekunder">
            {{-- Jumlah + rentang --}}
            <span class="font-semibold text-teks tabular-nums">{{ number_format($daftar->total(), 0, ',', '.') }}</span> permintaan ·
            {{ \Illuminate\Support\Carbon::parse($filter['tanggal'])->translatedFormat('j F Y') }}, {{ $filter['jam_awal'] }}–{{ $filter['jam_akhir'] }}
            {{-- Dibatasi --}}
            @if ($terpotong)
                <span class="text-antri">· dibatasi 10.000 baris pertama, persempit jam atau isi IP / domain</span>
            @endif
        </div>

        {{-- Tabel baris log --}}
        <x-tabel>
            {{-- Judul kolom --}}
            <x-slot name="kepala">
                {{-- Tanggal --}}
                <th>Tanggal</th>
                {{-- Jam --}}
                <th>Jam</th>
                {{-- IP --}}
                <th>IP PC</th>
                {{-- Domain --}}
                <th>Domain diminta</th>
                {{-- Platform --}}
                <th>Platform</th>
            </x-slot>
            {{-- Satu baris per permintaan DNS --}}
            @forelse ($daftar as $b)
                <tr>
                    {{-- Tanggal --}}
                    <td class="whitespace-nowrap tabular-nums">{{ \Illuminate\Support\Carbon::parse($b['waktu'])->translatedFormat('j M Y') }}</td>
                    {{-- Jam --}}
                    <td class="whitespace-nowrap font-mono tabular-nums">{{ substr($b['waktu'], 11, 8) }}</td>
                    {{-- IP (klik = saring IP ini) --}}
                    <td class="whitespace-nowrap font-mono"><a href="{{ request()->fullUrlWithQuery(['ip' => $b['ip'], 'page' => null]) }}" class="text-aksen hover:underline" title="Saring IP ini">{{ $b['ip'] }}</a></td>
                    {{-- Domain --}}
                    <td class="font-mono text-[13px] break-all">{{ $b['domain'] }}</td>
                    {{-- Platform (badge kalau cocok kamus) --}}
                    <td>
                        @if ($b['platform'])
                            <x-badge :warna="$b['platform']['warna']">{{ $b['platform']['nama'] }}</x-badge>
                        @else
                            <span class="text-teks-sekunder">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                {{-- Kosong --}}
                <tr>
                    <td colspan="5" class="py-10 text-center text-teks-sekunder">
                        {{ $adaBerkas ? 'Tidak ada permintaan DNS yang cocok dengan filter ini.' : 'Belum ada file log untuk tanggal ini.' }}
                    </td>
                </tr>
            @endforelse
        </x-tabel>

        {{-- Nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
