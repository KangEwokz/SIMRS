{{-- Halaman Log DNS (4 Des 2026): isi file log DNS harian hasil syslog MikroTik (hari ini + kemarin),
     dibaca langsung dari file tanpa database, dengan filter tanggal, jam awal–akhir, segmen, nama perangkat, IP, cari domain, hanya berisiko.
     Variabel: $daftar (paginator baris), $petaPerangkat (IP => nama perangkat), $adaBerkas, $terpotong, $penerimaHidup, $pilihanTanggal, $pilihanSegmen, $pilihanPerangkat, $filter --}}
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Log DNS</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Log DNS</x-slot>
    {{-- Tombol kanan header: halaman SIMRS-LogDNS (unduh + cara pasang / uninstall) di tab baru, hanya izin ubah (Admin) --}}
    @akses('log_dns', 'ubah')
        <x-slot name="aksi">
            {{-- Tautan berpenampilan tombol, dibuka di tab baru --}}
            <x-secondary-button :href="route('log-dns.penerima')" target="_blank" rel="noopener"><x-ikon nama="terminal" class="size-4" /> SIMRS-LogDNS</x-secondary-button>
        </x-slot>
    @endakses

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
        {{-- Filter (bagian bersama, sama persis dengan Bukti log DNS di Detail kasus) --}}
        <div class="border-b border-garis p-4">
            @include('penyalahgunaan::log-dns._filter', [
                // Pilihan tanggal: kemarin & hari ini, dengan tanggalnya
                'pilihanTanggal' => collect($pilihanTanggal)->mapWithKeys(fn ($label, $nilai) => [$nilai => $label.' ('.\Illuminate\Support\Carbon::parse($nilai)->translatedFormat('j M').')'])->all(),
                // Nilai terpakai
                'filter' => $filter,
                // Ada kolom Segmen + Nama perangkat + IP
                'tampilIp' => true,
                // Pilihan segmen jaringan
                'pilihanSegmen' => $pilihanSegmen,
                // Pilihan nama perangkat dari Master IP per Unit
                'pilihanPerangkat' => $pilihanPerangkat,
                // Tujuan form = halaman ini
                'aksi' => route('log-dns.index'),
            ])
        </div>

        {{-- Pesan galat filter --}}
        @if ($errors->any())
            <div class="border-b border-garis bg-rusak-latar px-4 py-3 text-sm text-rusak">{{ $errors->first() }}</div>
        @endif

        {{-- Ringkasan hasil --}}
        <div class="border-b border-garis px-4 py-3 text-sm text-teks-sekunder">
            {{-- Jumlah + rentang --}}
            <span class="font-semibold text-teks tabular-nums">{{ number_format($daftar->total(), 0, ',', '.') }}</span> permintaan ·
            {{ \Illuminate\Support\Carbon::parse($filter['tanggal_awal'])->translatedFormat('j M Y') }} {{ $filter['jam_awal'] }} – {{ \Illuminate\Support\Carbon::parse($filter['tanggal_akhir'])->translatedFormat('j M Y') }} {{ $filter['jam_akhir'] }}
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
                {{-- Nama perangkat (dari Master IP per Unit) --}}
                <th>Nama perangkat</th>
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
                    {{-- Nama perangkat dari Master IP per Unit (kosong jika belum terdaftar) --}}
                    <td class="whitespace-nowrap">
                        @if (isset($petaPerangkat[$b['ip']]))
                            {{-- Nama perangkat terdaftar --}}
                            {{ $petaPerangkat[$b['ip']] }}
                        @else
                            {{-- Belum terdaftar di Master IP per Unit --}}
                            <span class="text-teks-sekunder">—</span>
                        @endif
                    </td>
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
                    <td colspan="6" class="py-10 text-center text-teks-sekunder">
                        {{ $adaBerkas ? 'Tidak ada permintaan DNS yang cocok dengan filter ini.' : 'Belum ada file log untuk tanggal ini.' }}
                    </td>
                </tr>
            @endforelse
        </x-tabel>

        {{-- Nomor halaman --}}
        <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
    </x-kartu>
</x-app-layout>
