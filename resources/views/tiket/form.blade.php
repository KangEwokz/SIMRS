{{-- Form tiket maintenance: baru ($tiket->exists = false) atau ubah (langkah 2.3) --}}
<x-app-layout>
    {{-- Judul sesuai mode --}}
    <x-slot name="judul">{{ $tiket->exists ? 'Ubah tiket' : 'Tiket baru' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Maintenance{{ $tiket->exists ? ' › '.$tiket->no_reg : '' }}</x-slot>

    {{-- Kartu form, lebar maksimal 768px --}}
    <x-kartu class="max-w-3xl sm:p-8">
        {{-- Info no. reg --}}
        <p class="mb-6 text-[13px] text-teks-sekunder">
            {{-- Mode ubah: tampilkan no. reg; mode baru: jelaskan dibuat otomatis --}}
            @if ($tiket->exists)
                No. Reg: <strong class="text-teks">{{ $tiket->no_reg }}</strong>
            @else
                No. Reg dibuat otomatis saat disimpan (MAINT + tanggal &amp; jam panggil). Status awal: <strong class="text-teks">Antri</strong>.
            @endif
        </p>

        {{-- Form: ke route update (ubah) atau store (baru).
             x-data: unit terpilih + aset terpilih (menyaring pilihan aset sesuai unit),
             dan jam real time untuk tanggal/jam panggil di tiket baru --}}
        <form method="POST"
              action="{{ $tiket->exists ? route('tiket.update', $tiket) : route('tiket.store') }}"
              class="space-y-5"
              x-data="{
                  // Unit terpilih. Tiket downtime yang memakai baris khusus 'Semua unit' ditampilkan kosong
                  unit: @js((string) old('unit_id', $tiket->unit?->isDowntime() ? '' : $tiket->unit_id)),
                  // Dampak layanan terpilih (perbaikan_biasa / downtime): downtime = unit tidak wajib
                  dampak: @js(old('dampak_layanan', $tiket->dampak_layanan?->value)),
                  aset: @js((string) old('asset_id', $tiket->asset_id)),
                  semuaAset: @js($daftarAset),
                  get pilihanAset() { return this.semuaAset.filter(a => String(a.unit_id) === this.unit) },
                  // Tanggal dan jam panggil yang tampil di form
                  tanggal: @js(old('tanggal_panggil', $tiket->panggil_at?->format('Y-m-d'))),
                  jam: @js(old('jam_panggil', $tiket->panggil_at?->format('H:i'))),
                  // Tanggal hari ini (batas maksimal pilihan tanggal), ikut berganti lewat tengah malam
                  hariIni: @js(now()->format('Y-m-d')),
                  // Ikuti jam sekarang? Tiket baru: staf IT selalu; admin selama belum mengubah manual / form belum gagal validasi
                  ikutJam: @js(! $tiket->exists && ($bolehUbahWaktu ? ! old('tanggal_panggil') : true)),
                  // Selisih jam komputer pengguna terhadap jam server (milidetik), supaya jam tetap benar walau jam komputer meleset
                  selisih: {{ now()->getTimestampMs() }} - Date.now(),
                  // Selisih zona waktu aplikasi (WIB) terhadap UTC dalam milidetik
                  zona: {{ now()->utcOffset() }} * 60000,
                  // Hitung ulang tanggal + jam dari jam server
                  perbarui() {
                      // Waktu sekarang menurut server, digeser ke WIB lalu dibaca sebagai UTC
                      const w = new Date(Date.now() + this.selisih + this.zona).toISOString();
                      // Tanggal hari ini (YYYY-MM-DD)
                      this.hariIni = w.slice(0, 10);
                      // Isi tanggal dan jam hanya kalau masih mengikuti jam
                      if (this.ikutJam) { this.tanggal = this.hariIni; this.jam = w.slice(11, 16); }
                  },
                  // Dijalankan otomatis oleh Alpine saat form muncul: perbarui setiap detik
                  init() { this.perbarui(); setInterval(() => this.perbarui(), 1000); },
              }">
            {{-- Token keamanan form --}}
            @csrf
            {{-- Mode ubah memakai method PUT --}}
            @if ($tiket->exists) @method('PUT') @endif

            {{-- Tanggal dan jam panggil (jam server WIB).
                 Staf IT: hanya dibaca. Tiket baru otomatis real time, ubah tiket tetap waktu lama (server juga mengunci).
                 Admin: tiket baru mengikuti jam sekarang, boleh diubah manual (mis. panggilan dicatat terlambat) --}}
            <div class="grid gap-5 sm:grid-cols-2">
                @if ($bolehUbahWaktu)
                    {{-- Admin: tanggal panggil bisa diubah --}}
                    <x-isian label="Tanggal panggil" name="tanggal_panggil" type="date" :value="old('tanggal_panggil', $tiket->panggil_at?->format('Y-m-d'))" required x-model="tanggal" x-bind:max="hariIni" x-on:input="ikutJam = false" />
                    {{-- Admin: jam panggil bisa diubah --}}
                    <x-isian label="Jam panggil" name="jam_panggil" type="time" :value="old('jam_panggil', $tiket->panggil_at?->format('H:i'))" required x-model="jam" x-on:input="ikutJam = false" />
                @else
                    {{-- Staf IT: tanggal panggil hanya dibaca (kotak abu) --}}
                    <x-isian label="Tanggal panggil" name="tanggal_panggil" type="date" :value="$tiket->panggil_at?->format('Y-m-d')" x-model="tanggal" readonly tabindex="-1" class="bg-latar text-teks-sekunder" />
                    {{-- Staf IT: jam panggil hanya dibaca (kotak abu) --}}
                    <x-isian label="Jam panggil" name="jam_panggil" type="time" :value="$tiket->panggil_at?->format('H:i')" x-model="jam" readonly tabindex="-1" class="bg-latar text-teks-sekunder" />
                @endif
            </div>
            {{-- Keterangan waktu panggil --}}
            <p class="-mt-3 text-xs text-teks-sekunder">
                @if (! $bolehUbahWaktu)
                    {{-- Staf IT --}}
                    {{ $tiket->exists ? 'Waktu panggil tidak bisa diubah.' : 'Otomatis sesuai waktu sekarang (real time), tercatat saat tiket disimpan.' }}
                @elseif (! $tiket->exists)
                    {{-- Admin, tiket baru: sedang mengikuti jam --}}
                    <span x-show="ikutJam">Otomatis mengikuti jam sekarang.</span>
                    {{-- Admin, sudah diubah manual: tombol untuk kembali mengikuti jam --}}
                    <span x-show="! ikutJam" x-cloak>Waktu diisi manual. <button type="button" class="font-semibold text-aksen hover:underline" x-on:click="ikutJam = true; perbarui()">Pakai jam sekarang</button></span>
                @endif
            </p>
            {{-- Error gabungan tanggal + jam (mis. di masa depan) --}}
            <x-input-error :messages="$errors->get('panggil_at')" class="-mt-3" />

            {{-- Dampak layanan: radio button Perbaikan Biasa / Downtime. Diletakkan sebelum unit karena Downtime membuat unit tidak wajib --}}
            <fieldset>
                {{-- Judul kelompok + tanda wajib --}}
                <legend class="text-sm font-medium text-teks">Dampak Layanan <span class="text-rusak" aria-hidden="true">*</span></legend>
                {{-- Pilihan berjajar, menumpuk di layar sempit --}}
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    {{-- Satu kotak pilihan per dampak --}}
                    @foreach ($daftarDampak as $d)
                        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-[10px] border border-garis-input px-3.5 py-2.5 has-[:checked]:border-aksen has-[:checked]:bg-aksen-tint">
                            {{-- Radio; terpilih sesuai isian lama / data tiket, terhubung ke variabel dampak --}}
                            <input type="radio" name="dampak_layanan" value="{{ $d->value }}" required class="text-aksen focus:ring-aksen" x-model="dampak" @checked(old('dampak_layanan', $tiket->dampak_layanan?->value) === $d->value)>
                            {{-- Label pilihan + keterangan singkat --}}
                            <span>
                                {{-- Nama pilihan --}}
                                <span class="block text-sm font-semibold">{{ $d->label() }}</span>
                                {{-- Keterangan --}}
                                <span class="block text-xs text-teks-sekunder">{{ $d === \App\Enums\DampakLayanan::Downtime ? 'Layanan berhenti, tidak terikat satu unit' : 'Layanan unit tetap berjalan' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                {{-- Pesan error --}}
                <x-input-error :messages="$errors->get('dampak_layanan')" class="mt-2" />
            </fieldset>

            {{-- Unit pemanggil dan nama pemanggil --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Unit: wajib, kecuali Downtime (boleh kosong). Ganti unit = kosongkan pilihan aset --}}
                <div>
                    {{-- Label; tanda * hanya kalau bukan downtime --}}
                    <x-input-label for="unit_id">Unit pemanggil <span class="text-rusak" aria-hidden="true" x-show="dampak !== 'downtime'">*</span><span class="font-normal text-teks-sekunder" x-show="dampak === 'downtime'" x-cloak>(opsional)</span></x-input-label>
                    {{-- Dropdown unit --}}
                    <x-select id="unit_id" name="unit_id" class="mt-1 block w-full" x-model="unit" x-bind:required="dampak !== 'downtime'" x-on:change="aset = ''" :required="old('dampak_layanan', $tiket->dampak_layanan?->value) !== 'downtime'">
                        {{-- Pilihan kosong: teks berbeda untuk downtime --}}
                        <option value="" x-text="dampak === 'downtime' ? '— Semua unit / tidak terkait satu unit —' : '— Pilih unit —'">— Pilih unit —</option>
                        {{-- Unit aktif --}}
                        @foreach ($daftarUnit as $unit)
                            {{-- Satu unit --}}
                            <option value="{{ $unit->id }}">{{ $unit->nama }}</option>
                        @endforeach
                    </x-select>
                    {{-- Petunjuk saat downtime --}}
                    <p class="mt-1 text-xs text-teks-sekunder" x-show="dampak === 'downtime'" x-cloak>Downtime tidak wajib memilih unit. Kosong = tercatat sebagai "{{ \App\Models\Unit::NAMA_DOWNTIME }}".</p>
                    {{-- Pesan error unit --}}
                    <x-input-error :messages="$errors->get('unit_id')" class="mt-2" />
                </div>
                {{-- Nama pemanggil --}}
                <x-isian label="Nama pemanggil" name="nama_pemanggil" :value="old('nama_pemanggil', $tiket->nama_pemanggil)" required maxlength="100" placeholder="mis. Bu Yati" />
            </div>

            {{-- Perangkat dan kategori --}}
            <div class="grid gap-5 sm:grid-cols-2">
                {{-- Perangkat --}}
                <x-isian-pilihan label="Perangkat" name="perangkat_id" required>
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih perangkat —</option>
                    {{-- Perangkat aktif --}}
                    @foreach ($daftarPerangkat as $p)
                        {{-- Satu perangkat --}}
                        <option value="{{ $p->id }}" @selected(old('perangkat_id', $tiket->perangkat_id) == $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
                {{-- Kategori perbaikan --}}
                <x-isian-pilihan label="Kategori perbaikan" name="kategori_perbaikan_id" required>
                    {{-- Pilihan kosong --}}
                    <option value="">— Pilih kategori —</option>
                    {{-- Kategori aktif --}}
                    @foreach ($daftarKategori as $k)
                        {{-- Satu kategori --}}
                        <option value="{{ $k->id }}" @selected(old('kategori_perbaikan_id', $tiket->kategori_perbaikan_id) == $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Aset terkait (opsional), disaring sesuai unit terpilih --}}
            <div>
                {{-- Label --}}
                <x-input-label for="asset_id" value="Aset terkait (opsional)" />
                {{-- Dropdown aset; nonaktif sampai unit dipilih --}}
                <x-select id="asset_id" name="asset_id" class="mt-1 block w-full" x-model="aset" x-bind:disabled="! unit">
                    {{-- Tanpa aset --}}
                    <option value="">— Tanpa aset —</option>
                    {{-- Aset milik unit terpilih (dibuat oleh Alpine) --}}
                    <template x-for="a in pilihanAset" :key="a.id">
                        {{-- Satu aset --}}
                        <option :value="String(a.id)" x-text="a.label" :selected="String(a.id) === aset"></option>
                    </template>
                </x-select>
                {{-- Petunjuk --}}
                <p class="mt-1 text-xs text-teks-sekunder" x-text="unit ? (pilihanAset.length + ' aset tercatat di unit ini') : 'Pilih unit dulu'"></p>
                {{-- Pesan error aset --}}
                <x-input-error :messages="$errors->get('asset_id')" class="mt-2" />
            </div>

            {{-- Masalah --}}
            <div>
                {{-- Label + tanda wajib --}}
                <x-input-label for="problem">Masalah <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                {{-- Kotak teks masalah --}}
                <x-textarea id="problem" name="problem" class="mt-1" rows="3" required maxlength="2000" placeholder="Jelaskan keluhan dari unit">{{ old('problem', $tiket->problem) }}</x-textarea>
                {{-- Pesan error masalah --}}
                <x-input-error :messages="$errors->get('problem')" class="mt-2" />
            </div>

            {{-- Detail perbaikan: hanya saat ubah tiket yang sudah dikerjakan / selesai --}}
            @if ($tiket->exists && $tiket->status->value !== 'antri')
                <div>
                    {{-- Label --}}
                    <x-input-label for="detail_perbaikan" value="Detail perbaikan" />
                    {{-- Kotak teks detail perbaikan --}}
                    <x-textarea id="detail_perbaikan" name="detail_perbaikan" class="mt-1" rows="3" maxlength="2000">{{ old('detail_perbaikan', $tiket->detail_perbaikan) }}</x-textarea>
                    {{-- Pesan error --}}
                    <x-input-error :messages="$errors->get('detail_perbaikan')" class="mt-2" />
                </div>
            @endif

            {{-- Petugas dan jenis proses --}}
            <div class="grid gap-5 sm:grid-cols-2">
                @if ($tiket->exists)
                    {{-- Ubah tiket: petugas bisa diganti (mis. perbaikan belum selesai lalu dialihkan ke petugas lain) --}}
                    <x-isian-pilihan label="Petugas" name="petugas_id" required>
                        {{-- Pilihan kosong --}}
                        <option value="">— Pilih petugas —</option>
                        {{-- Petugas aktif --}}
                        @foreach ($daftarPetugas as $p)
                            {{-- Satu petugas --}}
                            <option value="{{ $p->id }}" @selected(old('petugas_id', $tiket->petugas_id) == $p->id)>{{ $p->nama }}</option>
                        @endforeach
                    </x-isian-pilihan>
                @else
                    {{-- Tiket baru: petugas otomatis dari akun yang login, hanya dibaca (tidak dikirim, server yang mengisi) --}}
                    <div>
                        {{-- Label --}}
                        <x-input-label for="petugas_tampil" value="Petugas" />
                        {{-- Kotak abu berisi nama petugas akun ini --}}
                        <x-text-input id="petugas_tampil" type="text" class="mt-1 block w-full bg-latar text-teks-sekunder" :value="auth()->user()->petugas?->nama ?? '— Akun belum terhubung ke petugas —'" readonly tabindex="-1" />
                        {{-- Petunjuk --}}
                        <p class="mt-1 text-xs text-teks-sekunder">Otomatis sesuai akun yang login. Bisa diganti lewat Ubah tiket kalau pekerjaan dialihkan.</p>
                        {{-- Pesan error (mis. akun belum terhubung ke petugas) --}}
                        <x-input-error :messages="$errors->get('petugas_id')" class="mt-2" />
                    </div>
                @endif
                {{-- Jenis proses --}}
                <x-isian-pilihan label="Jenis proses" name="jenis_proses" required>
                    {{-- Tiket data lama yang jenis prosesnya belum diisi: harus dipilih sendiri, tidak otomatis ke pilihan pertama --}}
                    @if ($tiket->jenis_proses === \App\Enums\JenisProses::BelumDiisi)
                        {{-- Pilihan kosong --}}
                        <option value="">— Pilih jenis proses —</option>
                    @endif
                    {{-- Pilihan tanpa "Belum diisi" --}}
                    @foreach ($daftarJenis as $j)
                        {{-- Satu jenis --}}
                        <option value="{{ $j->value }}" @selected(old('jenis_proses', $tiket->jenis_proses?->value) === $j->value)>{{ $j->label() }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Tombol simpan dan batal --}}
            <div class="flex flex-wrap items-center gap-3 pt-2">
                {{-- Simpan --}}
                <x-primary-button>{{ $tiket->exists ? 'Simpan perubahan' : 'Simpan tiket' }}</x-primary-button>
                {{-- Batal --}}
                <x-secondary-button :href="$tiket->exists ? route('tiket.show', $tiket) : route('tiket.index')">Batal</x-secondary-button>
                {{-- Keterangan --}}
                <p class="text-xs text-teks-sekunder">* wajib diisi</p>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
