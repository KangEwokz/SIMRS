{{-- Halaman SIMRS-LogDNS (10 Des 2026): unduh penerima log DNS + cara pasang, menyalakan lagi, dan uninstall.
     Dibuka di tab baru dari tombol "SIMRS-LogDNS" di halaman Log DNS. Hanya izin log_dns:ubah (Admin).
     Variabel: $adaFile, $ukuranKb, $tanggalBuild, $penerimaHidup --}}
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">SIMRS-LogDNS</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Log DNS › SIMRS-LogDNS</x-slot>

    {{-- Dua kolom di layar lebar, satu kolom di HP --}}
    <div class="grid items-start gap-6 xl:grid-cols-2">
        {{-- ===== Kolom kiri: unduh & pasang ===== --}}
        <x-kartu class="kartu-3d">
            {{-- Judul --}}
            <h2 class="text-base font-bold">Unduh &amp; pasang</h2>
            {{-- Penjelasan singkat --}}
            <p class="mt-1 text-sm text-teks-sekunder">SIMRS-LogDNS menjalankan penerima log DNS dari MikroTik di belakang layar (tanpa jendela hitam), dengan ikon kecil di pojok kanan bawah taskbar untuk Start / Stop dan melihat log.</p>

            {{-- Status penerima di server ini --}}
            <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                @if ($penerimaHidup)
                    {{-- Hidup --}}
                    <x-badge warna="selesai">Penerima log aktif</x-badge>
                @else
                    {{-- Mati --}}
                    <x-badge warna="antri">Penerima log tidak aktif</x-badge>
                @endif
                {{-- Keterangan --}}
                <span class="text-teks-sekunder">di server aplikasi ini</span>
            </div>

            {{-- Tombol unduh --}}
            <div class="mt-4">
                @if ($adaFile)
                    {{-- Unduh exe --}}
                    <x-primary-button :href="route('log-dns.penerima.unduh')"><x-ikon nama="panah-bawah" class="size-4" /> Unduh SIMRS-LogDNS.exe</x-primary-button>
                    {{-- Info ukuran & versi --}}
                    <p class="mt-2 text-xs text-teks-sekunder">{{ $ukuranKb }} KB · versi {{ $tanggalBuild->translatedFormat('j M Y, H.i') }}</p>
                @else
                    {{-- Belum di-build --}}
                    <p class="rounded-lg bg-rusak-latar px-3 py-2 text-sm text-rusak">File belum di-build. Jalankan <code>tools\log-dns\build.bat</code> di PC pengembang.</p>
                @endif
            </div>

            {{-- Syarat PC tujuan --}}
            <p class="mt-4 rounded-lg bg-aksen-tint px-3 py-2 text-[13px] text-aksen-hover"><strong>Pasang di PC / server yang menjalankan aplikasi SIMRS ini</strong> (ada folder proyek SIMRS dan PHP), yaitu PC yang menjadi tujuan kiriman log DNS MikroTik. Cukup satu PC. Tidak dipasang di PC user.</p>

            {{-- Langkah pasang --}}
            <h3 class="mt-5 text-sm font-bold">Cara pasang (cukup sekali)</h3>
            <ol class="mt-2 list-decimal space-y-2 pl-5 text-sm">
                {{-- 1 --}}
                <li>Klik <strong>Unduh SIMRS-LogDNS.exe</strong> di atas. Kalau browser memberi peringatan, pilih <strong>Keep / Simpan</strong>.</li>
                {{-- 2 --}}
                <li>Buka folder Downloads, <strong>klik dua kali</strong> SIMRS-LogDNS.exe. Kalau muncul layar biru "Windows protected your PC", klik <strong>More info</strong> lalu <strong>Run anyway</strong>.</li>
                {{-- 3 --}}
                <li>Kalau diminta, <strong>pilih folder proyek SIMRS</strong> (folder yang berisi file <code>artisan</code>, mis. <code>D:\worklog\simrs</code>). Kalau diminta <strong>php.exe</strong>, pilih mis. <code>D:\worklog\php\php.exe</code>. Pilihan ini diingat, tidak ditanya lagi.</li>
                {{-- 4 --}}
                <li>Muncul ikon bulat huruf <strong>D</strong> di area panah <strong>^</strong> pojok kanan bawah taskbar. <span class="font-semibold text-selesai">Hijau</span> = berjalan, abu-abu = dihentikan, <span class="font-semibold text-rusak">merah</span> = gagal (dicoba ulang otomatis).</li>
                {{-- 5 --}}
                <li><strong>Selesai. File di Downloads boleh dihapus</strong> — program sudah tersalin ke <code>%LocalAppData%\SIMRS-LogDNS</code>, lengkap dengan pintasan <strong>SIMRS Log DNS</strong> di Start Menu dan Desktop.</li>
            </ol>

            {{-- Memperbarui --}}
            <h3 class="mt-5 text-sm font-bold">Memperbarui ke versi baru</h3>
            <p class="mt-1 text-sm">Unduh lagi dari halaman ini lalu klik dua kali, sama seperti memasang. Versi lama otomatis dihentikan dan diganti; pengaturan tetap. Cara ini juga untuk PC yang dulu menjalankan exe langsung dari folder <code>tools\log-dns\dist</code>.</p>
        </x-kartu>

        {{-- ===== Kolom kanan: menyalakan lagi & uninstall ===== --}}
        <div class="space-y-6">
            {{-- Menyalakan lagi --}}
            <x-kartu class="kartu-3d">
                {{-- Judul --}}
                <h2 class="text-base font-bold">Menyalakan lagi</h2>
                {{-- Daftar --}}
                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm">
                    {{-- Otomatis --}}
                    <li><strong>Setelah PC dinyalakan / restart:</strong> menyala sendiri saat Windows login, <strong>tidak perlu diklik</strong> (selama menu "Jalan otomatis saat Windows login" di ikon masih tercentang). Cek dengan klik panah <strong>^</strong> di pojok kanan bawah.</li>
                    {{-- Setelah Keluar --}}
                    <li><strong>Setelah sempat "Keluar":</strong> tekan tombol <strong>Windows</strong>, ketik <strong>SIMRS Log DNS</strong>, Enter — atau klik dua kali pintasan <strong>SIMRS Log DNS</strong> di Desktop. Tidak perlu file unduhan lagi.</li>
                    {{-- Stop sementara --}}
                    <li><strong>Hanya ingin berhenti sebentar:</strong> klik kanan ikon → <strong>Stop penerima</strong> (ikon tetap ada), lalu <strong>Start penerima</strong> untuk menyalakan lagi. Lebih praktis daripada Keluar.</li>
                    {{-- Proyek dipindah --}}
                    <li><strong>Folder proyek SIMRS dipindah:</strong> klik kanan ikon → <strong>Ganti folder proyek...</strong></li>
                </ul>
            </x-kartu>

            {{-- Uninstall --}}
            <x-kartu class="kartu-3d">
                {{-- Judul --}}
                <h2 class="text-base font-bold">Uninstall (menghapus dari PC)</h2>
                {{-- Keterangan --}}
                <p class="mt-1 text-[13px] text-teks-sekunder">Pilih salah satu cara. Tidak perlu hak admin. Yang dihapus: penerima dihentikan, jalan otomatis, pintasan Start Menu &amp; Desktop, pengaturan, dan folder program. <strong>Log DNS yang sudah tersimpan tidak ikut terhapus.</strong></p>

                {{-- Cara 1 --}}
                <h3 class="mt-4 text-sm font-bold">Cara 1 — lewat ikon (paling mudah)</h3>
                <p class="mt-1 text-sm">Klik panah <strong>^</strong> pojok kanan bawah → klik kanan ikon <strong>D</strong> → <strong>Uninstall...</strong> → <strong>Yes</strong>.</p>

                {{-- Cara 2 --}}
                <h3 class="mt-4 text-sm font-bold">Cara 2 — lewat kotak Run</h3>
                <ol class="mt-1 list-decimal space-y-2 pl-5 text-sm">
                    {{-- Buka Run --}}
                    <li>Tekan <strong>Windows + R</strong>.</li>
                    {{-- Tempel --}}
                    <li>Salin–tempel baris ini persis, lalu Enter:
                        <code class="mt-1 block rounded bg-latar-tab px-2 py-1 text-[12px] break-all">%LocalAppData%\SIMRS-LogDNS\SIMRS-LogDNS.exe --uninstall</code>
                    </li>
                </ol>

                {{-- Cara 3 --}}
                <h3 class="mt-4 text-sm font-bold">Cara 3 — lewat Command Prompt (CMD)</h3>
                <p class="mt-1 text-sm">Buka <strong>Command Prompt</strong> (Windows → ketik <strong>cmd</strong> → Enter), tempel baris ini (pakai tanda kutip), Enter:</p>
                <code class="mt-1 block rounded bg-latar-tab px-2 py-1 text-[12px] break-all">"%LocalAppData%\SIMRS-LogDNS\SIMRS-LogDNS.exe" --uninstall</code>

                {{-- Tanda berhasil --}}
                <p class="mt-4 rounded-lg bg-selesai-latar px-3 py-2 text-[13px] text-selesai"><strong>Berhasil</strong> kalau muncul pesan "SIMRS-LogDNS sudah di-uninstall", ikon hilang, dan pintasan di Desktop hilang. Folder program terhapus beberapa detik kemudian.</p>
            </x-kartu>
        </div>
    </div>
</x-app-layout>
