{{-- Form tambah / ubah Surat Keluar (R10 6 Des 2026). Variabel: $surat, $daftarJenis (dengan template & format), $pejabat (Setting Parameter).
     $surat->exists = true berarti mode ubah: jenis & nomor terkunci.
     Jenis berformat Berita Acara (11.2): tanpa Sifat / Lamp / Tujuan / Mengetahui, ada isian hari-tanggal-tempat + daftar penanda tangan. --}}
@use('App\Support\Parameter')
@use('Modules\SuratKeluar\Models\SuratKeluar')
@php
    // Format jenis awal (ubah = jenis surat itu; tambah = pilihan lama di form)
    $jenisAwal = $surat->exists ? $surat->jenis : $daftarJenis->firstWhere('id', (int) old('jenis_surat_id'));
    // Daftar penanda tangan BA awal: isian lama (gagal validasi) → data tersimpan → bawaan Dibuat oleh Kepala Unit IT
    $ttdAwal = old('ttd', $surat->exists && $surat->ttd->isNotEmpty()
        ? $surat->ttd->map(fn ($t) => ['peran' => $t->peran, 'kode' => (string) $t->kode_parameter, 'nama' => (string) $t->nama, 'jabatan' => (string) $t->jabatan])->all()
        : [['peran' => 'Dibuat oleh', 'kode' => array_key_exists('kanit_it', $pejabat) ? 'kanit_it' : '', 'nama' => '', 'jabatan' => '']]);
    // Isian hari-tanggal-tempat BA awal
    $baAwal = ['hari' => old('ba_hari', $surat->ba_hari), 'tanggal' => old('ba_tanggal', $surat->ba_tanggal), 'bulan' => old('ba_bulan', $surat->ba_bulan), 'tahun' => old('ba_tahun', $surat->ba_tahun), 'tempat' => old('ba_tempat', $surat->ba_tempat ?? Parameter::namaRs())];
    // Galat daftar penanda tangan (semua baris digabung)
    $galatTtd = collect($errors->getMessages())->filter(fn ($v, $k) => str_starts_with($k, 'ttd'))->flatten()->unique()->values()->all();
@endphp

{{-- Editor Jodit (entry Vite terpisah, hanya di halaman ini) --}}
@push('skrip-awal')
    @vite('resources/js/editor-surat.js')
@endpush

<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $surat->exists ? 'Ubah surat '.$surat->nomor : 'Buat surat keluar' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Surat Keluar</x-slot>

    {{-- Template isi per jenis untuk tombol "Template" di editor --}}
    <script type="application/json" id="template-surat">@json($daftarJenis->pluck('template', 'id'))</script>

    {{-- Form: ke route update (ubah) atau store (tambah); multipart untuk berkas lampiran --}}
    <form method="POST" action="{{ $surat->exists ? route('surat-keluar.update', $surat) : route('surat-keluar.store') }}" enctype="multipart/form-data"
          x-data="formSurat({
              kode: @js($jenisAwal?->kode ?? ''),
              format: @js($jenisAwal?->format ?? 'surat'),
              ba: @js($baAwal),
              ttd: @js(array_values($ttdAwal)),
              pejabat: @js($pejabat),
          })" class="flex max-w-5xl flex-col gap-6">
        {{-- Token keamanan form --}}
        @csrf
        {{-- Mode ubah memakai method PUT --}}
        @if ($surat->exists) @method('PUT') @endif

        {{-- ===== Kartu kepala surat ===== --}}
        <x-kartu class="sm:p-8">
            <div class="grid gap-5 md:grid-cols-2">
                {{-- Jenis surat --}}
                @if ($surat->exists)
                    <div>
                        {{-- Label --}}
                        <x-input-label for="jenis_tampil">Jenis surat</x-input-label>
                        {{-- Hanya dibaca: jenis menentukan nomor --}}
                        <x-text-input id="jenis_tampil" :value="$surat->jenis->nama" class="mt-1 block w-full" disabled />
                        {{-- Untuk tombol Template editor --}}
                        <input type="hidden" id="jenis_surat_id" value="{{ $surat->jenis_surat_id }}">
                    </div>
                @else
                    {{-- Pilihan jenis; kode ikut berubah di contoh nomor --}}
                    <x-isian-pilihan label="Jenis surat" name="jenis_surat_id" required
                        x-on:change="kode = $event.target.selectedOptions[0]?.dataset.kode || ''; format = $event.target.selectedOptions[0]?.dataset.format || 'surat'">
                        {{-- Belum dipilih --}}
                        <option value="">— Pilih jenis —</option>
                        {{-- Satu pilihan per jenis --}}
                        @foreach ($daftarJenis as $j)
                            <option value="{{ $j->id }}" data-kode="{{ $j->kode }}" data-format="{{ $j->format }}" @selected(old('jenis_surat_id') == $j->id)>{{ $j->nama }} ({{ $j->kode }})</option>
                        @endforeach
                    </x-isian-pilihan>
                @endif

                {{-- Nomor surat --}}
                <div>
                    {{-- Label --}}
                    <x-input-label for="nomor">Nomor</x-input-label>
                    @if ($surat->exists)
                        {{-- Nomor tetap --}}
                        <x-text-input id="nomor" :value="$surat->nomor" class="mt-1 block w-full font-mono" disabled />
                    @else
                        {{-- Contoh nomor; angka urut diambil saat disimpan --}}
                        <div id="nomor" class="mt-1 flex h-11 items-center rounded-[10px] border border-garis-input bg-latar px-3.5 font-mono text-sm text-teks-sekunder">
                            ###/<span x-text="kode || '…'"></span>/{{ Parameter::ambil('surat_kode_instansi', 'SIMRS/RSBH-II') }}/{{ SuratKeluar::BULAN_ROMAWI[now()->month] }}/{{ now()->year }}
                        </div>
                        {{-- Penjelasan --}}
                        <p class="mt-1 text-xs text-teks-sekunder">Nomor urut otomatis saat disimpan, urut per jenis, kembali ke 001 setiap 1 Januari.</p>
                    @endif
                </div>

                {{-- Sifat + Lamp: hanya surat biasa (Berita Acara tidak memakai) --}}
                <template x-if="format !== 'berita_acara'">
                    <div class="grid gap-5 md:col-span-2 md:grid-cols-2">
                {{-- Sifat --}}
                <div>
                    {{-- Label --}}
                    <x-input-label>Sifat <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                    {{-- Pilihan radio --}}
                    <div class="mt-2 flex gap-6">
                        @foreach (SuratKeluar::SIFAT as $nilai => $label)
                            <label class="inline-flex items-center gap-2 text-sm">
                                {{-- Radio --}}
                                <input type="radio" name="sifat" value="{{ $nilai }}" class="text-aksen focus:ring-aksen" @checked(old('sifat', $surat->sifat) === $nilai) required>
                                {{-- Label --}}
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    {{-- Pesan error --}}
                    <x-input-error :messages="$errors->get('sifat')" class="mt-2" />
                </div>

                {{-- Lamp --}}
                <x-isian label="Lamp" name="lampiran" :value="old('lampiran', $surat->lampiran)" maxlength="100" placeholder="mis. 1 Berkas" petunjuk="Kosong = ditulis “-”." />

                    </div>
                </template>

                {{-- Perihal (lebar penuh) --}}
                <div class="md:col-span-2">
                    {{-- Label berganti: surat = Perihal, BA = Judul berita acara --}}
                    <x-input-label for="perihal"><span x-text="format === 'berita_acara' ? 'Judul berita acara' : 'Perihal'">Perihal</span> <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                    {{-- Isian --}}
                    <x-text-input id="perihal" name="perihal" :value="old('perihal', $surat->perihal)" required maxlength="200" class="mt-1 block w-full"
                        x-bind:placeholder="format === 'berita_acara' ? 'mis. Pemanggilan Mabes Polri (dicetak huruf besar di bawah tulisan BERITA ACARA)' : 'mis. Pengajuan Printer Epson L121 Kesling'" />
                    {{-- Pesan error --}}
                    <x-input-error :messages="$errors->get('perihal')" class="mt-2" />
                </div>

                {{-- Tujuan surat: hanya surat biasa --}}
                <template x-if="format !== 'berita_acara'">
                {{-- Tujuan surat --}}
                <div class="md:col-span-2">
                    {{-- Label --}}
                    <x-input-label for="tujuan">Tujuan <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                    {{-- Teks tetap di atas --}}
                    <p class="mt-1 text-sm text-teks-sekunder">Yang terhormat.</p>
                    {{-- Isian tujuan --}}
                    <x-textarea id="tujuan" name="tujuan" rows="2" maxlength="500" required class="mt-1" placeholder="mis. Kabid Umum">{{ old('tujuan', $surat->tujuan) }}</x-textarea>
                    {{-- Teks tetap di bawah --}}
                    <p class="mt-1 text-sm text-teks-sekunder">Di<br>Tempat<br><br>Dengan hormat,</p>
                    {{-- Pesan error --}}
                    <x-input-error :messages="$errors->get('tujuan')" class="mt-2" />
                </div>
                </template>
            </div>
        </x-kartu>

        {{-- ===== Kartu hari, tanggal & tempat (khusus Berita Acara) ===== --}}
        <template x-if="format === 'berita_acara'">
            <x-kartu class="sm:p-8">
                {{-- Judul kartu --}}
                <h2 class="text-base font-bold">Hari, tanggal &amp; tempat</h2>
                {{-- Penjelasan --}}
                <p class="mt-1 text-xs text-teks-sekunder">Teks bebas. Muncul di isi berita acara pada posisi penanda <code class="rounded bg-latar px-1">{{ SuratKeluar::PENANDA_HARI_TANGGAL }}</code> (tombol <strong>Hari/Tanggal</strong> di toolbar editor), dicetak tebal miring.</p>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    {{-- Bantuan kalender: pilih tanggal → 4 kolom terisi huruf (tetap bisa diubah) --}}
                    <div>
                        <x-input-label for="ba_kalender">Bantuan kalender</x-input-label>
                        <x-text-input id="ba_kalender" type="date" class="mt-1 block w-full" x-on:change="isiDariKalender($event.target.value)" />
                        <p class="mt-1 text-xs text-teks-sekunder">Opsional: hari, tanggal, bulan, tahun terisi otomatis dalam huruf.</p>
                    </div>
                    {{-- Hari --}}
                    <div>
                        <x-input-label for="ba_hari">Hari <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                        <x-text-input id="ba_hari" name="ba_hari" x-model="ba.hari" required maxlength="60" class="mt-1 block w-full" placeholder="mis. Selasa" />
                        <x-input-error :messages="$errors->get('ba_hari')" class="mt-2" />
                    </div>
                    {{-- Tanggal --}}
                    <div>
                        <x-input-label for="ba_tanggal">Tanggal <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                        <x-text-input id="ba_tanggal" name="ba_tanggal" x-model="ba.tanggal" required maxlength="60" class="mt-1 block w-full" placeholder="mis. Dua Puluh Enam" />
                        <x-input-error :messages="$errors->get('ba_tanggal')" class="mt-2" />
                    </div>
                    {{-- Bulan --}}
                    <div>
                        <x-input-label for="ba_bulan">Bulan <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                        <x-text-input id="ba_bulan" name="ba_bulan" x-model="ba.bulan" required maxlength="60" class="mt-1 block w-full" placeholder="mis. Agustus" />
                        <x-input-error :messages="$errors->get('ba_bulan')" class="mt-2" />
                    </div>
                    {{-- Tahun --}}
                    <div>
                        <x-input-label for="ba_tahun">Tahun <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                        <x-text-input id="ba_tahun" name="ba_tahun" x-model="ba.tahun" required maxlength="60" class="mt-1 block w-full" placeholder="mis. Dua Ribu Dua Puluh Enam" />
                        <x-input-error :messages="$errors->get('ba_tahun')" class="mt-2" />
                    </div>
                    {{-- Tempat --}}
                    <div>
                        <x-input-label for="ba_tempat">Di (tempat) <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                        <x-text-input id="ba_tempat" name="ba_tempat" x-model="ba.tempat" required maxlength="150" class="mt-1 block w-full" placeholder="mis. RS Bhakti Husada II Purwakarta" />
                        <x-input-error :messages="$errors->get('ba_tempat')" class="mt-2" />
                    </div>
                </div>
                {{-- Pratinjau kalimat --}}
                <p class="mt-4 rounded-lg bg-latar p-3 text-sm">Tampil di isi: <strong><em x-text="kalimat()"></em></strong></p>
            </x-kartu>
        </template>

        {{-- ===== Kartu isi surat ===== --}}
        <x-kartu class="sm:p-8">
            {{-- Label --}}
            <x-input-label for="isi">Isi surat <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
            {{-- Petunjuk --}}
            <p class="mb-2 mt-1 text-xs text-teks-sekunder">Tombol <strong>Template</strong> (ujung kanan toolbar) mengisi contoh isi sesuai jenis surat. Gambar ditempel langsung ke surat. Suara / video tidak ikut tercetak di PDF & Word.
                <span x-show="format === 'berita_acara'" x-cloak>Berita acara: tombol <strong>Hari/Tanggal</strong> menyisipkan <code class="rounded bg-latar px-1">{{ SuratKeluar::PENANDA_HARI_TANGGAL }}</code> di posisi kursor (wajib ada).</span></p>
            {{-- Editor Jodit --}}
            <textarea id="isi" name="isi" data-editor-surat data-template="1">{{ old('isi', $surat->isi) }}</textarea>
            {{-- Pesan error --}}
            <x-input-error :messages="$errors->get('isi')" class="mt-2" />
        </x-kartu>

        {{-- ===== Kartu tanda tangan & lampiran ===== --}}
        <x-kartu class="sm:p-8">
            {{-- Penanda tangan Berita Acara: daftar yang bisa ditambah (Pihak Pertama, Pihak Kedua, Mengetahui, ...) --}}
            <template x-if="format === 'berita_acara'">
                <div class="mb-6">
                    {{-- Judul + penjelasan --}}
                    <h2 class="text-base font-bold">Penanda tangan</h2>
                    <p class="mt-1 text-xs text-teks-sekunder">Dicetak 2 kolom per baris (kiri–kanan, urutan dari atas); kalau jumlahnya ganjil, yang terakhir di tengah. Sumber dari Setting Parameter = nama & jabatan diambil saat disimpan; pilih "Ketik manual" untuk pihak luar.</p>
                    {{-- Saran peran --}}
                    <datalist id="saran-peran">
                        <option value="Pihak Pertama"></option><option value="Pihak Kedua"></option><option value="Pihak Ketiga"></option>
                        <option value="Mengetahui"></option><option value="Menyetujui"></option><option value="Dibuat oleh"></option><option value="Saksi"></option>
                    </datalist>
                    {{-- Satu baris per penanda tangan --}}
                    <div class="mt-4 flex flex-col gap-3">
                        <template x-for="(t, i) in ttd" :key="i">
                            <div class="grid items-end gap-3 rounded-xl border border-garis bg-latar/50 p-3 md:grid-cols-[2rem_1fr_1.2fr_1fr_1fr_auto]">
                                {{-- Nomor urut --}}
                                <span class="pb-2.5 text-sm font-bold tabular-nums text-teks-sekunder" x-text="(i + 1) + '.'"></span>
                                {{-- Peran --}}
                                <div>
                                    <label class="text-xs font-semibold" x-bind:for="'ttd-peran-' + i">Peran <span class="text-rusak">*</span></label>
                                    <input type="text" list="saran-peran" required maxlength="60" x-model="t.peran" x-bind:id="'ttd-peran-' + i" x-bind:name="'ttd[' + i + '][peran]'" placeholder="mis. Pihak Pertama"
                                           class="mt-1 block w-full rounded-[10px] border-garis-input text-sm focus:border-aksen focus:ring-aksen">
                                </div>
                                {{-- Sumber --}}
                                <div>
                                    <label class="text-xs font-semibold" x-bind:for="'ttd-kode-' + i">Sumber</label>
                                    <select x-model="t.kode" x-bind:id="'ttd-kode-' + i" x-bind:name="'ttd[' + i + '][kode]'"
                                            class="mt-1 block w-full rounded-[10px] border-garis-input text-sm focus:border-aksen focus:ring-aksen">
                                        <option value="">Ketik manual</option>
                                        @foreach ($pejabat as $kode => $p)
                                            <option value="{{ $kode }}">{{ $p['jabatan'] }} (Setting Parameter)</option>
                                        @endforeach
                                    </select>
                                </div>
                                {{-- Nama: dari parameter (dibaca saja) atau ketik --}}
                                <div>
                                    <label class="text-xs font-semibold" x-bind:for="'ttd-nama-' + i">Nama</label>
                                    <input type="text" maxlength="150" x-bind:id="'ttd-nama-' + i" x-bind:name="t.kode ? null : 'ttd[' + i + '][nama]'"
                                           x-bind:value="t.kode ? (pejabat[t.kode]?.nama || '') : t.nama" x-on:input="t.nama = $event.target.value" x-bind:readonly="!! t.kode"
                                           x-bind:class="t.kode ? 'bg-latar text-teks-sekunder' : ''" placeholder="kosong = garis titik-titik"
                                           class="mt-1 block w-full rounded-[10px] border-garis-input text-sm focus:border-aksen focus:ring-aksen">
                                </div>
                                {{-- Jabatan --}}
                                <div>
                                    <label class="text-xs font-semibold" x-bind:for="'ttd-jabatan-' + i">Jabatan</label>
                                    <input type="text" maxlength="150" x-bind:id="'ttd-jabatan-' + i" x-bind:name="t.kode ? null : 'ttd[' + i + '][jabatan]'"
                                           x-bind:value="t.kode ? (pejabat[t.kode]?.jabatan || '') : t.jabatan" x-on:input="t.jabatan = $event.target.value" x-bind:readonly="!! t.kode"
                                           x-bind:class="t.kode ? 'bg-latar text-teks-sekunder' : ''" placeholder="mis. Penyidik"
                                           class="mt-1 block w-full rounded-[10px] border-garis-input text-sm focus:border-aksen focus:ring-aksen">
                                </div>
                                {{-- Naik / turun / hapus --}}
                                <div class="flex gap-1 pb-1">
                                    <button type="button" class="h-9 w-9 rounded-lg border border-garis bg-white text-sm disabled:opacity-40" title="Naik" x-on:click="geser(i, -1)" x-bind:disabled="i === 0">↑</button>
                                    <button type="button" class="h-9 w-9 rounded-lg border border-garis bg-white text-sm disabled:opacity-40" title="Turun" x-on:click="geser(i, 1)" x-bind:disabled="i === ttd.length - 1">↓</button>
                                    <button type="button" class="h-9 w-9 rounded-lg border border-garis bg-white text-sm text-rusak disabled:opacity-40" title="Hapus" x-on:click="ttd.splice(i, 1)" x-bind:disabled="ttd.length === 1">✕</button>
                                </div>
                            </div>
                        </template>
                    </div>
                    {{-- Tambah baris (maks. 10) --}}
                    <button type="button" class="mt-3 text-sm font-semibold text-aksen hover:underline disabled:opacity-40" x-on:click="ttd.push({ peran: '', kode: '', nama: '', jabatan: '' })" x-bind:disabled="ttd.length >= 10">+ Tambah penanda tangan</button>
                    {{-- Pesan error --}}
                    <x-input-error :messages="$galatTtd" class="mt-2" />
                </div>
            </template>

            <div class="grid gap-5 md:grid-cols-2">
                {{-- Mengetahui + Dibuat oleh: hanya surat biasa --}}
                <template x-if="format !== 'berita_acara'">
                <div class="grid gap-5 md:col-span-2 md:grid-cols-2">
                {{-- Mengetahui: pejabat dari Setting Parameter --}}
                <x-isian-pilihan label="Mengetahui (TTD kiri)" name="mengetahui_kode" required petunjuk="Daftar dari Setting Parameter: kode + jabatan_kode, mis. kabid_umum & jabatan_kabid_umum.">
                    {{-- Satu pilihan per pejabat --}}
                    @foreach ($pejabat as $kode => $p)
                        <option value="{{ $kode }}" @selected(old('mengetahui_kode', $surat->mengetahui_kode) === $kode)>{{ $p['jabatan'] }} — {{ $p['nama'] !== '' ? $p['nama'] : '(nama belum diisi)' }}</option>
                    @endforeach
                </x-isian-pilihan>

                {{-- Dibuat oleh: tetap Kepala Unit IT --}}
                <div>
                    {{-- Label --}}
                    <x-input-label for="pembuat">Dibuat oleh (TTD kanan)</x-input-label>
                    {{-- Hanya dibaca --}}
                    <x-text-input id="pembuat" :value="Parameter::ambil('jabatan_kanit_it', 'Kepala Unit IT').' — '.(Parameter::ambil('kanit_it') ?: '(nama belum diisi)')" class="mt-1 block w-full" disabled />
                    {{-- Penjelasan --}}
                    <p class="mt-1 text-xs text-teks-sekunder">Dari Setting Parameter kanit_it. Nama & jabatan disimpan ke surat saat disimpan.</p>
                </div>
                </div>
                </template>

                {{-- Berkas lampiran --}}
                <div class="md:col-span-2">
                    {{-- Label --}}
                    <x-input-label for="berkas">Berkas lampiran</x-input-label>
                    {{-- Input banyak file --}}
                    <input type="file" id="berkas" name="berkas[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                           class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold">
                    {{-- Petunjuk --}}
                    <p class="mt-1 text-xs text-teks-sekunder">PDF, gambar, Word, Excel; maks. {{ \App\Support\Unggahan::mb('lampiran') }} MB per berkas, 10 berkas sekali unggah.@if ($surat->exists && $surat->berkas->isNotEmpty()) Sudah ada {{ $surat->berkas->count() }} berkas (hapus di halaman detail).@endif</p>
                    {{-- Pesan error --}}
                    <x-input-error :messages="array_merge($errors->get('berkas'), $errors->get('berkas.*') ? array_merge(...array_values($errors->get('berkas.*'))) : [])" class="mt-2" />
                </div>
            </div>
        </x-kartu>

        {{-- Tombol simpan dan batal --}}
        <div class="flex items-center gap-3">
            {{-- Simpan --}}
            <x-primary-button>Simpan</x-primary-button>
            {{-- Batal --}}
            <x-secondary-button :href="$surat->exists ? route('surat-keluar.show', $surat) : route('surat-keluar.index')">Batal</x-secondary-button>
        </div>
    </form>
</x-app-layout>
