{{-- Pengaturan Agent: alamat server yang dicek agent di PC user (dinamis dari layar), jeda cek, unduh agent --}}
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Pengaturan Agent</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Pengaturan Agent</x-slot>

    {{-- Dua kolom: form (kiri) + cara pasang (kanan) --}}
    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        {{-- Form pengaturan --}}
        <x-kartu class="kartu-3d">
            {{-- Judul --}}
            <h2 class="text-base font-bold">Alamat server untuk agent</h2>
            {{-- Penjelasan --}}
            <p class="mt-1 text-sm text-teks-sekunder">Agent di PC user mengecek alamat ini setiap beberapa detik untuk tahu apakah layar harus dikunci. Kalau alamat diubah, semua agent otomatis pindah pada cek berikutnya. Kalau alamat baru tidak bisa dihubungi selama 1 menit, agent kembali ke alamat lama yang terakhir berhasil.</p>

            {{-- Belum diatur --}}
            @unless ($serverUrl)
                <p class="mt-4 rounded-lg bg-antri-latar px-3 py-2 text-sm text-antri">Belum diatur. Agent masih memakai alamat dari server.txt / bawaannya (http://10.10.10.220:8000).</p>
            @endunless

            {{-- Form simpan --}}
            <form method="POST" action="{{ route('pengaturan-agent.update') }}" class="mt-5 space-y-5" id="form-agent">
                {{-- Token keamanan --}}
                @csrf
                {{-- Method PUT --}}
                @method('PUT')
                {{-- Alamat server --}}
                <x-isian label="Alamat server" name="server_url" :value="old('server_url', $serverUrl ?: $saranUrl)" required maxlength="200" inputmode="url" placeholder="http://10.0.2.5:8000"
                         :petunjuk="'Alamat yang BISA DIBUKA dari PC user (bukan localhost). Saat ini Anda membuka: '.$saranUrl" :disabled="! auth()->user()->boleh('pengaturan_agent', 'ubah')" />
                {{-- Jeda cek --}}
                <x-isian label="Jeda cek (detik)" name="interval_detik" type="number" :value="old('interval_detik', $intervalDetik)" required min="3" max="60" class="max-w-40"
                         petunjuk="3 detik = layar terkunci paling lambat ±3 detik setelah tombol ditekan. Lebih besar = lebih ringan untuk server." :disabled="! auth()->user()->boleh('pengaturan_agent', 'ubah')" />
                {{-- Tombol (izin ubah) --}}
                @akses('pengaturan_agent', 'ubah')
                    <div class="flex flex-wrap items-center gap-3">
                        {{-- Simpan --}}
                        <x-primary-button>Simpan</x-primary-button>
                        {{-- Uji alamat (kirim isian ke route uji) --}}
                        <x-secondary-button type="submit" formaction="{{ route('pengaturan-agent.uji') }}">Uji alamat</x-secondary-button>
                    </div>
                @endakses
            </form>
        </x-kartu>

        {{-- Cara pasang agent --}}
        <x-kartu class="kartu-3d">
            {{-- Judul --}}
            <h2 class="text-base font-bold">Pasang agent di PC user</h2>
            {{-- Langkah --}}
            <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm">
                <li>Unduh <strong>ACJNexusAgent.exe</strong> dan <strong>server.txt</strong> di bawah, simpan di <strong>folder yang sama</strong>, lalu jalankan di PC user.</li>
            </ol>
            {{-- Tombol unduh --}}
            <div class="mt-4 flex flex-wrap gap-3">
                @if ($adaAgent)
                    {{-- Unduh exe dengan parameter ?v=<waktuBuild> supaya browser tidak pernah memakai salinan cache lama --}}
                    <x-primary-button :href="route('pengaturan-agent.unduh-agent', ['v' => $waktuBuildAgent])"><x-ikon nama="terminal" class="size-4" /> ACJNexusAgent.exe</x-primary-button>
                @else
                    {{-- Belum di-build --}}
                    <p class="text-sm text-rusak">File agent belum di-build. Jalankan <code>agent\build.bat</code> di PC pengembang.</p>
                @endif
                {{-- Unduh server.txt --}}
                <x-secondary-button :href="route('pengaturan-agent.unduh-server')">server.txt</x-secondary-button>
            </div>
            {{-- Info waktu build & ukuran file .exe saat ini supaya mudah dipastikan versi terbarunya --}}
            @if ($adaAgent && $waktuBuildAgent)
                <p class="mt-2 text-xs text-teks-sekunder">Build terakhir: <strong class="text-teks">{{ \App\Support\Format::tanggalJam(\Illuminate\Support\Carbon::createFromTimestamp($waktuBuildAgent, 'Asia/Jakarta')) }} WIB</strong> · {{ $ukuranAgentKb }} KB</p>
            @endif
            {{-- Peringatan otomatis jika Program.cs lebih baru dari file .exe --}}
            @if (! empty($perluBuildUlang))
                <p class="mt-2 rounded-lg bg-antri-latar px-3 py-2 text-xs text-antri">Kode <code>agent/Program.cs</code> lebih baru dari file <code>.exe</code> saat ini. Jalankan <code>agent\build.bat</code> agar tombol unduh memakai versi terbaru.</p>
            @endif
            {{-- Catatan jaringan --}}
            <p class="mt-4 rounded-lg bg-aksen-tint px-3 py-2 text-[13px] text-aksen-hover">Tips: kalau aplikasi dijalankan dari PC yang tersambung VPN kantor, pakai alamat IP <strong>VPN</strong> PC itu (bukan IP Wi-Fi rumah), dan buka port aplikasi di Windows Firewall.</p>

            {{-- Cara menghapus agent (hanya IT) --}}
            <div class="mt-5 border-t border-garis pt-4">
                {{-- Judul --}}
                <h3 class="text-sm font-bold">Menghapus agent dari satu PC</h3>
                {{-- Keterangan singkat --}}
                <p class="mt-1 text-[13px] text-teks-sekunder">Agent tidak punya tombol uninstall di PC (supaya tidak dimatikan user). Lakukan langkah ini langsung di PC yang bersangkutan. Tidak perlu hak admin.</p>
                {{-- Langkah detail --}}
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm">
                    <li>Di PC itu, tekan tombol <strong>Windows + R</strong> (kotak "Run" muncul di pojok kiri bawah).</li>
                    <li>Salin–tempel baris ini <strong>persis</strong> ke kotak Run, lalu tekan <strong>Enter</strong>:
                        <code class="mt-1 block rounded bg-latar-tab px-2 py-1 text-[12px] break-all">%LocalAppData%\ACJNexusAgent\ACJNexusAgent.exe --uninstall</code>
                    </li>
                    <li>Layar hanya berkedip sebentar. Agent langsung berhenti dan foldernya terhapus — <strong>tanpa pesan apa pun</strong>.</li>
                    <li><strong>Cek berhasil:</strong> tekan Windows + R lagi, ketik <code>%LocalAppData%\ACJNexusAgent</code>, Enter. Kalau muncul pesan "cannot find" / folder tidak ada, berarti sudah terhapus. Di Task Manager juga tidak ada lagi proses <code>ACJNexusAgent.exe</code>.</li>
                </ol>
                {{-- Alternatif cmd --}}
                <p class="mt-3 text-[13px] text-teks-sekunder">Alternatif: buka <strong>Command Prompt</strong>, tempel <code>"%LocalAppData%\ACJNexusAgent\ACJNexusAgent.exe" --uninstall</code> (pakai tanda kutip), Enter. Cocok untuk dijalankan lewat remote (mis. menu Shadow / remote desktop).</p>
            </div>
        </x-kartu>
    </div>
</x-app-layout>
