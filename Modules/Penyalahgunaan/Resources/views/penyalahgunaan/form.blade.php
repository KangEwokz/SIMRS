{{-- Form Penyalahgunaan Internet: WAJIB diisi sebelum kunci layar / blokir dibuka.
     Isi: NIK/NIP, nama, unit (dari tabel unit), keterangan, foto (dikompres maks. 1280 px) --}}
@use('App\Support\Format')

{{-- Komponen kamera selfie (dimuat SEBELUM app.js supaya terdaftar sebelum Alpine mulai) --}}
@push('skrip-awal')
    <script>
        // Daftarkan komponen saat Alpine bersiap
        document.addEventListener('alpine:init', () => {
            // kameraSelfie(urlFotoLama): kamera depan langsung → jepret → isi input file "foto" → ikut terkirim bersama form
            window.Alpine.data('kameraSelfie', (urlFotoLama) => {
                // Aliran video kamera disimpan DI LUAR data Alpine (proxy reaktif Alpine ditolak oleh video.srcObject)
                let aliran = null;
                // Data & fungsi komponen
                return {
                // Kamera sedang menyala?
                hidup: false,
                // Sedang meminta izin / membuka kamera?
                membuka: false,
                // Alamat gambar yang ditampilkan (foto lama atau jepretan baru)
                pratinjau: urlFotoLama || '',
                // Sudah ada jepretan baru?
                baru: false,
                // Pesan error kamera
                galat: '',
                // Disiapkan saat komponen dibuat
                init() {
                    // Form induk
                    const form = this.$el.closest('form');
                    // Cek foto SEBELUM form terkirim (fase capture, jalan sebelum @submit form)
                    form.addEventListener('submit', (e) => {
                        // Foto wajib kalau belum ada foto lama dan belum ada jepretan
                        if (! urlFotoLama && ! this.baru) {
                            // Batalkan kirim
                            e.preventDefault();
                            // Jangan jalankan listener lain (tombol tidak berubah jadi "Menyimpan…")
                            e.stopImmediatePropagation();
                            // Pesan
                            this.galat = 'Foto selfie wajib diambil. Tekan "Buka kamera" lalu "Ambil foto".';
                            // Gulir ke bagian foto
                            this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }, true);
                    // Matikan kamera saat meninggalkan halaman
                    window.addEventListener('pagehide', () => this.matikan());
                },

                // Nyalakan kamera depan
                async buka() {
                    // Hapus error lama
                    this.galat = '';
                    // Browser hanya mengizinkan kamera di HTTPS atau localhost
                    if (! window.isSecureContext || ! navigator.mediaDevices?.getUserMedia) {
                        // Jelaskan penyebab + jalan keluarnya
                        this.galat = 'Kamera tidak bisa dibuka karena alamat ' + location.origin + ' bukan HTTPS. Buka aplikasi lewat HTTPS, atau di Chrome buka chrome://flags/#unsafely-treat-insecure-origin-as-secure, isi ' + location.origin + ', pilih Enabled, lalu Relaunch.';
                        // Berhenti
                        return;
                    }
                    // Tandai sedang membuka
                    this.membuka = true;
                    // Minta kamera
                    try {
                        // Kamera depan (selfie), resolusi cukup untuk 1280 px, tanpa suara
                        aliran = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false });
                        // Sambungkan ke elemen video
                        this.$refs.video.srcObject = aliran;
                        // Tampilkan layar kamera
                        this.hidup = true;
                    } catch (err) {
                        // Pesan sesuai penyebab
                        this.galat = err.name === 'NotAllowedError' ? 'Izin kamera ditolak. Klik ikon kamera di kolom alamat browser, pilih Izinkan, lalu coba lagi.'
                            // Tidak ada kamera
                            : (err.name === 'NotFoundError' ? 'Kamera tidak ditemukan di perangkat ini.'
                            // Kamera dipakai aplikasi lain
                            : (err.name === 'NotReadableError' ? 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi itu lalu coba lagi.'
                            // Lainnya
                            : 'Kamera gagal dibuka: ' + err.message));
                    } finally {
                        // Selesai membuka
                        this.membuka = false;
                    }
                },

                // Ambil gambar dari video → JPEG maks. lebar 1280 px → masukkan ke input file
                jepret() {
                    // Elemen video
                    const v = this.$refs.video;
                    // Video belum siap
                    if (! v.videoWidth) {
                        // Pesan
                        this.galat = 'Kamera belum siap, tunggu sebentar lalu tekan lagi.';
                        // Berhenti
                        return;
                    }
                    // Skala supaya lebar maks. 1280 px
                    const skala = Math.min(1, 1280 / v.videoWidth);
                    // Kanvas seukuran hasil
                    const kanvas = document.createElement('canvas');
                    // Lebar
                    kanvas.width = Math.round(v.videoWidth * skala);
                    // Tinggi
                    kanvas.height = Math.round(v.videoHeight * skala);
                    // Gambar bingkai video saat ini
                    kanvas.getContext('2d').drawImage(v, 0, 0, kanvas.width, kanvas.height);
                    // Ubah ke berkas JPEG kualitas 85%
                    kanvas.toBlob((blob) => {
                        // Gagal membuat gambar
                        if (! blob) { this.galat = 'Foto gagal dibuat, coba lagi.'; return; }
                        // Berkas dengan nama berisi waktu
                        const berkas = new File([blob], 'selfie-' + Date.now() + '.jpg', { type: 'image/jpeg' });
                        // Wadah berkas untuk input file
                        const wadah = new DataTransfer();
                        // Masukkan berkas
                        wadah.items.add(berkas);
                        // Isi input file "foto" (ikut terkirim bersama form)
                        this.$refs.berkas.files = wadah.files;
                        // Buang pratinjau jepretan sebelumnya dari memori
                        if (this.baru && this.pratinjau) URL.revokeObjectURL(this.pratinjau);
                        // Tampilkan hasil
                        this.pratinjau = URL.createObjectURL(blob);
                        // Tandai ada jepretan baru
                        this.baru = true;
                        // Hapus error
                        this.galat = '';
                        // Matikan kamera
                        this.matikan();
                    }, 'image/jpeg', 0.85);
                },

                // Matikan kamera (lampu kamera padam)
                matikan() {
                    // Hentikan semua jalur video
                    aliran?.getTracks().forEach((t) => t.stop());
                    // Lupakan aliran
                    aliran = null;
                    // Sembunyikan layar kamera
                    this.hidup = false;
                },
                };
            });
        });
    </script>
@endpush

<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Form Penyalahgunaan Internet</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Jaringan › Penyalahgunaan Internet › {{ $kasus->alamat_ip }}</x-slot>

    {{-- Ringkasan kasus --}}
    <div class="mb-6 max-w-3xl rounded-xl border border-garis bg-white px-5 py-4 text-sm">
        {{-- IP + tindakan --}}
        <p><span class="font-mono font-semibold">{{ $kasus->alamat_ip }}</span> · {{ $kasus->label_tindakan }} · {{ $kasus->nama_perangkat ?: 'perangkat tanpa nama' }}</p>
        {{-- Temuan + waktu --}}
        <p class="mt-1 text-teks-sekunder">Temuan: {{ $kasus->temuan ?: '—' }} · ditindak {{ Format::tanggal($kasus->ditindak_at) }} {{ $kasus->ditindak_at->format('H.i') }}</p>
    </div>

    {{-- x-data: tanda sedang mengirim. Sengaja di <div> biasa: @js tidak diolah di atribut tag komponen <x-...> --}}
    <div x-data="{ kirim: false }">
    {{-- Kartu form --}}
    <x-kartu class="kartu-3d max-w-3xl sm:p-8">
        {{-- Form dengan upload foto --}}
        <form method="POST" action="{{ route('penyalahgunaan.update', $kasus) }}" enctype="multipart/form-data" class="space-y-5" @submit="kirim = true">
            {{-- Token keamanan --}}
            @csrf
            {{-- Method PUT --}}
            @method('PUT')

            {{-- NIK + nama --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- NIK / NIP --}}
                <x-isian label="NIK / NIP" name="nik" :value="old('nik', $kasus->nik)" required maxlength="50" autofocus inputmode="numeric" />
                {{-- Nama --}}
                <x-isian label="Nama" name="nama" :value="old('nama', $kasus->nama)" required maxlength="150" />
            </div>

            {{-- Unit (dari tabel unit, bisa dicari) --}}
            <x-isian-pilihan label="Unit" name="unit_id" required>
                {{-- Belum dipilih --}}
                <option value="">— Pilih unit —</option>
                {{-- Daftar unit aktif --}}
                @foreach ($daftarUnit as $u)
                    <option value="{{ $u->id }}" @selected((string) old('unit_id', $kasus->unit_id) === (string) $u->id)>{{ $u->nama }}</option>
                @endforeach
            </x-isian-pilihan>

            {{-- Keterangan --}}
            <div>
                {{-- Label --}}
                <x-input-label for="keterangan">Keterangan <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Kotak teks --}}
                <x-textarea id="keterangan" name="keterangan" class="mt-1" rows="4" required maxlength="2000" placeholder="Kronologi, pengakuan, arahan yang diberikan…">{{ old('keterangan', $kasus->keterangan) }}</x-textarea>
                {{-- Error --}}
                <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
            </div>

            {{-- Foto selfie langsung dari kamera (bukan upload file). Komponen Alpine "kameraSelfie" di bawah --}}
            <div x-data="kameraSelfie(@js($kasus->url_foto))">
                {{-- Label --}}
                <x-input-label>Foto selfie pelanggar @unless ($kasus->foto)<span class="text-rusak" aria-hidden="true">*</span>@endunless</x-input-label>
                {{-- Input file tersembunyi: diisi hasil jepretan kamera, ikut terkirim bersama form --}}
                <input x-ref="berkas" name="foto" type="file" accept="image/jpeg" class="hidden" tabindex="-1" aria-hidden="true">

                {{-- Layar kamera langsung (kamera depan, dicerminkan supaya seperti cermin) --}}
                <div x-show="hidup" x-cloak class="mt-2 overflow-hidden rounded-xl border border-garis bg-black">
                    {{-- Video kamera --}}
                    <video x-ref="video" autoplay playsinline muted class="mx-auto max-h-80 w-full -scale-x-100 object-contain"></video>
                </div>

                {{-- Hasil foto (jepretan baru atau foto lama) --}}
                <img x-show="pratinjau && ! hidup" x-cloak :src="pratinjau" alt="Foto selfie" class="mt-2 max-h-72 rounded-xl border border-garis object-contain">

                {{-- Tombol kamera --}}
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    {{-- Buka kamera (belum hidup) --}}
                    <x-secondary-button type="button" x-show="! hidup" @click="buka()" x-bind:disabled="membuka === true">
                        {{-- Ikon kamera --}}
                        <x-ikon nama="kamera" class="size-4" />
                        {{-- Teks berubah: pertama kali / foto ulang --}}
                        <span x-text="membuka ? 'Membuka kamera…' : (pratinjau ? 'Foto ulang' : 'Buka kamera')">Buka kamera</span>
                    </x-secondary-button>
                    {{-- Ambil foto (kamera hidup) --}}
                    <x-primary-button type="button" x-show="hidup" x-cloak @click="jepret()">Ambil foto</x-primary-button>
                    {{-- Batal kamera --}}
                    <x-secondary-button type="button" x-show="hidup" x-cloak @click="matikan()">Batal</x-secondary-button>
                    {{-- Status jepretan baru --}}
                    <span x-show="baru && ! hidup" x-cloak class="text-xs font-semibold text-selesai">Foto siap dikirim</span>
                </div>

                {{-- Petunjuk --}}
                <p class="mt-1 text-xs text-teks-sekunder">Foto diambil langsung dari kamera saat form diisi (tidak bisa memilih file). Otomatis diperkecil ke lebar 1280 px.@if ($kasus->foto) Foto lama tetap dipakai kalau tidak difoto ulang.@endif</p>
                {{-- Error kamera (izin ditolak, tidak ada kamera, alamat bukan HTTPS) --}}
                <p x-show="galat" x-cloak role="alert" class="mt-2 rounded-lg bg-rusak-latar px-3 py-2 text-[13px] text-rusak" x-text="galat"></p>
                {{-- Error dari server --}}
                <x-input-error :messages="$errors->get('foto')" class="mt-2" />
            </div>

            {{-- Tombol --}}
            <div class="flex flex-wrap items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button x-bind:disabled="kirim"><span x-text="kirim ? 'Menyimpan…' : 'Simpan form'">Simpan form</span></x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="route('penyalahgunaan.show', $kasus)">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
    </div>
</x-app-layout>
