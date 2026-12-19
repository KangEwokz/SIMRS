{{-- Form tambah / ubah Uraian Tugas / JOBDESK. Variabel: $dokumen, $daftarPejabat (Parameter::pejabat()), $daftarPetugas (Master Petugas aktif).
     1 dokumen master (1 nomor) + 3 kolom TTD pengesah + daftar SDM pemegang jabatan (kolom TTD ke-4, bisa lebih dari 1 SDM termasuk Kepala Unit). --}}
@use('App\Support\Unggahan')
@use('Modules\UraianTugas\Models\UraianTugas')
@php
    // Nilai awal 3 slot TTD pengesah (Direktur, HRD, Kepala Unit) untuk state Alpine
    $nilaiTtd = [];
    foreach (UraianTugas::SLOT_TTD_PENGESAH as $slot) {
        $info = UraianTugas::SLOT_TTD[$slot];
        $nilaiTtd[$slot] = [
            'kode' => (string) old("ttd_{$slot}_kode", $dokumen->{"ttd_{$slot}_kode"} ?? ''),
            'nama' => (string) old("ttd_{$slot}_nama", $dokumen->{"ttd_{$slot}_nama"} ?? ''),
            'jabatan' => (string) old("ttd_{$slot}_jabatan", $dokumen->{"ttd_{$slot}_jabatan"} ?? $info['jabatan_bawaan']),
        ];
    }

    // Nilai awal daftar SDM pemegang jabatan (old() bila validasi gagal, atau relasi pemegang saat ubah)
    $oldPemegang = old('pemegang');
    $petaScanLama = $dokumen->exists
        ? $dokumen->pemegang->mapWithKeys(fn ($p) => [
            $p->id => $p->punyaScan() ? route('uraian-tugas.pemegang.scan.lihat', [$dokumen, $p]) : null,
        ])->all()
        : [];
    if (is_array($oldPemegang)) {
        $nilaiPemegang = collect($oldPemegang)->values()->map(fn ($b, $idx) => [
            '_kunci' => $idx + 1,
            'id' => $b['id'] ?? null,
            'kode' => (string) ($b['kode'] ?? ''),
            'nama' => (string) ($b['nama'] ?? ''),
            'jabatan' => (string) ($b['jabatan'] ?? 'Pemegang Jabatan'),
            'url_scan' => isset($b['id']) ? ($petaScanLama[(int) $b['id']] ?? null) : null,
        ])->all();
    } elseif ($dokumen->exists && $dokumen->pemegang->isNotEmpty()) {
        $nilaiPemegang = $dokumen->pemegang->values()->map(fn ($p, $idx) => [
            '_kunci' => $idx + 1,
            'id' => $p->id,
            'kode' => (string) ($p->kode ?? ''),
            'nama' => (string) $p->nama,
            'jabatan' => (string) ($p->jabatan ?: 'Pemegang Jabatan'),
            'url_scan' => $p->punyaScan() ? route('uraian-tugas.pemegang.scan.lihat', [$dokumen, $p]) : null,
        ])->all();
    } else {
        // Bawaan: 1 baris kosong siap dipilih (boleh dikosongkan dan ditambah belakangan di halaman Detail)
        $nilaiPemegang = [[
            '_kunci' => 1,
            'id' => null,
            'kode' => '',
            'nama' => '',
            'jabatan' => 'Pemegang Jabatan',
            'url_scan' => null,
        ]];
    }

    // Peta Master Petugas untuk auto-isi nama saat dipilih: 'petugas:<id>' => nama
    $petaPetugas = $daftarPetugas->mapWithKeys(fn ($pt) => ['petugas:'.$pt->id => $pt->nama])->all();
@endphp

{{-- Editor Jodit (entry Vite terpisah, sama seperti halaman SPO) --}}
@push('skrip-awal')
    @vite('resources/js/editor-surat.js')
@endpush

<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $dokumen->exists ? 'Ubah Uraian Tugas '.$dokumen->nomor : 'Tambah Uraian Tugas / Jobdesk' }}</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Uraian Tugas / Jobdesk</x-slot>

    {{-- Form utama (multipart agar bisa sekalian upload berkas copy TTD & cap basah per SDM) --}}
    <form method="POST" action="{{ $dokumen->exists ? route('uraian-tugas.update', $dokumen) : route('uraian-tugas.store') }}" enctype="multipart/form-data"
          x-data="{
              pejabat: @js($daftarPejabat),
              petugas: @js($petaPetugas),
              ttd: @js($nilaiTtd),
              pemegang: @js($nilaiPemegang),
              kunciBerikutnya: {{ count($nilaiPemegang) + 1 }},
              pilihPenandaTangan(slot) {
                  const kode = this.ttd[slot].kode;
                  if (! kode || ! this.pejabat[kode]) return;
                  this.ttd[slot].nama = this.pejabat[kode].nama || '';
                  this.ttd[slot].jabatan = this.pejabat[kode].jabatan || this.ttd[slot].jabatan;
              },
              pilihPemegang(indeks) {
                  const baris = this.pemegang[indeks];
                  const kode = baris.kode;
                  if (! kode) return;
                  if (this.petugas[kode]) {
                      baris.nama = this.petugas[kode];
                      if (! baris.jabatan) baris.jabatan = 'Pemegang Jabatan';
                      return;
                  }
                  if (this.pejabat[kode]) {
                      baris.nama = this.pejabat[kode].nama || '';
                      baris.jabatan = this.pejabat[kode].jabatan || 'Pemegang Jabatan';
                  }
              },
              tambahPemegang() {
                  this.pemegang.push({ _kunci: this.kunciBerikutnya++, id: null, kode: '', nama: '', jabatan: 'Pemegang Jabatan', url_scan: null });
              },
              hapusPemegang(indeks) {
                  this.pemegang.splice(indeks, 1);
              },
          }"
          class="flex max-w-5xl flex-col gap-6">
        {{-- Token keamanan form --}}
        @csrf
        {{-- Mode ubah memakai method PUT --}}
        @if ($dokumen->exists) @method('PUT') @endif

        {{-- ===== Kartu 1: Informasi Dokumen ===== --}}
        <x-kartu class="sm:p-8">
            <div class="grid gap-5 md:grid-cols-2">
                {{-- 1. Judul Uraian Tugas atau JOBDESK --}}
                <x-isian label="Judul Uraian Tugas / Jobdesk" name="judul" :value="old('judul', $dokumen->judul)" required maxlength="200"
                    placeholder="mis. URAIAN TUGAS (JOBDESK)"
                    petunjuk="Dicetak huruf besar di kotak header dokumen (sama seperti judul SPO)." />

                {{-- Nomor Dokumen (otomatis 001/JOBDESK/SIMRS/bulan_romawi/tahun, reset setahun sekali) --}}
                <x-isian label="No. Dokumen" name="nomor" :value="old('nomor', $dokumen->exists ? $dokumen->nomor : '')" maxlength="80" class="font-mono"
                    :placeholder="$dokumen->exists ? '' : preg_replace('/^000/', '###', UraianTugas::susunNomor(0, now()))"
                    :petunjuk="$dokumen->exists ? 'Ubah hanya untuk koreksi nomor dokumen. Nomor ini dipakai bersama oleh seluruh SDM pemegang jobdesk.' : 'Kosongkan untuk nomor otomatis (###/JOBDESK/SIMRS/'.UraianTugas::bulanRomawi(now()->month).'/'.now()->year.'). Satu nomor dipakai bersama semua SDM pemegang.'" />

                {{-- 2. Lokasi Perusahaan --}}
                <x-isian label="Lokasi Perusahaan" name="lokasi_perusahaan" :value="old('lokasi_perusahaan', $dokumen->lokasi_perusahaan)" required maxlength="200"
                    placeholder="RS BHAKTI HUSADA II PURWAKARTA"
                    petunjuk="Otomatis dari Parameter Kop RS (Surat & Dokumen), tetap bisa disesuaikan bila perlu." />

                {{-- 3. Nama Uraian Tugas atau JOBDESK --}}
                <x-isian label="Nama Uraian Tugas / Jobdesk" name="nama_jabatan" :value="old('nama_jabatan', $dokumen->nama_jabatan)" required maxlength="200"
                    placeholder="mis. Staf IT / Teknisi Jaringan & Hardware"
                    petunjuk="Nama posisi atau peran yang memegang uraian tugas ini." />
            </div>
        </x-kartu>

        {{-- ===== Kartu 2: Penataan Isi (3 bagian memakai editor Jodit sama seperti SPO) ===== --}}
        <div class="flex flex-col gap-6">
            @foreach (UraianTugas::BAGIAN as $kolom => $judul)
                <x-kartu class="sm:p-6">
                    {{-- Judul bagian --}}
                    <x-input-label :for="$kolom" class="mb-2 text-base">{{ $judul }} <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                    {{-- Editor Jodit (Uraian Tugas lebih tinggi karena umumnya berisi banyak poin) --}}
                    <textarea id="{{ $kolom }}" name="{{ $kolom }}" data-editor-surat data-tinggi="{{ $kolom === 'uraian_tugas' ? 380 : 240 }}">{{ old($kolom, $dokumen->{$kolom}) }}</textarea>
                    {{-- Pesan error --}}
                    <x-input-error :messages="$errors->get($kolom)" class="mt-2" />
                </x-kartu>
            @endforeach
        </div>

        {{-- ===== Kartu 3: Penanda Tangan Pengesah (3 Kolom Kiri: Direktur, HRD, Kepala Unit) ===== --}}
        <x-kartu class="sm:p-8">
            <div class="border-b border-garis pb-4">
                <h2 class="text-base font-bold">Penanda Tangan Pengesah (Kolom 1–3 · Kiri ke Kanan)</h2>
                <p class="mt-1 text-xs text-teks-sekunder">Struktur TTD tetap 4 kolom (Direktur, HRD, Kepala Unit, Pemegang Jabatan). Tiga kolom pengesah diambil dari <strong>Setting Parameter › Surat &amp; Dokumen</strong>; kolom ke-4 otomatis diisi sesuai daftar SDM pemegang di bawah saat dokumen dicetak.</p>
            </div>

            <div class="mt-5 grid gap-5 md:grid-cols-3">
                @foreach (UraianTugas::SLOT_TTD_PENGESAH as $slot)
                    @php $info = UraianTugas::SLOT_TTD[$slot]; @endphp
                    <div class="space-y-3 rounded-xl border border-garis bg-latar p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-bold text-teks">{{ $loop->iteration }}. {{ $info['label'] }}</span>
                        </div>
                        <p class="text-xs text-teks-sekunder">{{ $info['posisi'] }}</p>

                        {{-- Dropdown pilihan Parameter › Surat & Dokumen --}}
                        <div>
                            <x-input-label :for="'ttd_'.$slot.'_kode'">Ambil dari Parameter</x-input-label>
                            <x-select :id="'ttd_'.$slot.'_kode'" :name="'ttd_'.$slot.'_kode'" x-model="ttd.{{ $slot }}.kode" @change="pilihPenandaTangan('{{ $slot }}')" class="mt-1 block w-full">
                                <option value="">— Ketik manual —</option>
                                @foreach ($daftarPejabat as $kode => $p)
                                    <option value="{{ $kode }}">{{ $p['jabatan'] }} — {{ $p['nama'] !== '' ? $p['nama'] : '(nama belum diisi)' }}</option>
                                @endforeach
                            </x-select>
                            <x-input-error :messages="$errors->get('ttd_'.$slot.'_kode')" class="mt-1" />
                        </div>

                        {{-- Nama penanda tangan --}}
                        <div>
                            <x-input-label :for="'ttd_'.$slot.'_nama'">Nama</x-input-label>
                            <x-text-input :id="'ttd_'.$slot.'_nama'" :name="'ttd_'.$slot.'_nama'" x-model="ttd.{{ $slot }}.nama" maxlength="150" placeholder="Kosong = garis titik-titik" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('ttd_'.$slot.'_nama')" class="mt-1" />
                        </div>

                        {{-- Jabatan tertulis di bawah peran TTD --}}
                        <div>
                            <x-input-label :for="'ttd_'.$slot.'_jabatan'">Jabatan ({{ $info['peran'] }})</x-input-label>
                            <x-text-input :id="'ttd_'.$slot.'_jabatan'" :name="'ttd_'.$slot.'_jabatan'" x-model="ttd.{{ $slot }}.jabatan" maxlength="150" :placeholder="$info['jabatan_bawaan']" class="mt-1 block w-full" />
                            <x-input-error :messages="$errors->get('ttd_'.$slot.'_jabatan')" class="mt-1" />
                        </div>
                    </div>
                @endforeach
            </div>
        </x-kartu>

        {{-- ===== Kartu 4: Daftar SDM Pemegang Jabatan (Kolom TTD ke-4 · Bisa > 1 SDM termasuk Kepala Unit) ===== --}}
        <x-kartu class="sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-garis pb-4">
                <div>
                    <h2 class="text-base font-bold">4. Pemegang Jabatan / SDM (Yang Menerima · Paling Kanan)</h2>
                    <p class="mt-1 text-xs text-teks-sekunder">Satu jobdesk bisa dimiliki oleh <strong>lebih dari 1 SDM</strong> — baik <strong>Staff IT (Master Petugas)</strong>, <strong>Kepala Unit / Pejabat (Setting Parameter)</strong>, maupun ketik manual. Boleh dikosongkan dulu dan ditambahkan kapan saja dari halaman Detail.</p>
                </div>
                <x-secondary-button type="button" @click="tambahPemegang()">+ Tambah SDM</x-secondary-button>
            </div>

            {{-- Tampilkan pesan validasi tingkat daftar pemegang jika ada --}}
            @if ($errors->has('pemegang') || $errors->has('pemegang.*'))
                <div class="mt-4 rounded-xl border border-rusak/30 bg-rusak-latar px-4 py-3 text-sm text-rusak">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->get('pemegang') as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                        @foreach ($errors->get('pemegang.*') as $daftarPesan)
                            @foreach ((array) $daftarPesan as $pesan)
                                <li>{{ $pesan }}</li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Pesan bila belum ada baris SDM --}}
            <div x-show="pemegang.length === 0" class="mt-5 rounded-xl border border-dashed border-garis bg-latar p-6 text-center text-sm text-teks-sekunder">
                Belum ada SDM pemegang jabatan dipilih. Klik <strong>+ Tambah SDM</strong> untuk menambahkan, atau simpan dulu sebagai master jobdesk.
            </div>

            {{-- Daftar baris SDM --}}
            <div class="mt-5 flex flex-col gap-4">
                <template x-for="(baris, i) in pemegang" :key="baris._kunci">
                    <div class="rounded-xl border border-garis bg-latar p-4">
                        <input type="hidden" :name="'pemegang[' + i + '][id]'" :value="baris.id ?? ''">

                        <div class="mb-3 flex items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wide text-teks-sekunder" x-text="'SDM #' + (i + 1)"></span>
                            <button type="button" @click="hapusPemegang(i)" class="text-xs font-semibold text-rusak hover:underline">Hapus baris</button>
                        </div>

                        <div class="grid gap-4 md:grid-cols-3">
                            {{-- Pilihan sumber SDM: Master Petugas (Staff IT) & Parameter Pejabat (Kepala Unit dll.) --}}
                            <div>
                                <x-input-label>Pilih SDM / Pejabat</x-input-label>
                                <x-select x-bind:name="'pemegang[' + i + '][kode]'" x-model="baris.kode" @change="pilihPemegang(i)" class="mt-1 block w-full">
                                    <option value="">— Ketik manual —</option>
                                    @if ($daftarPetugas->isNotEmpty())
                                        <optgroup label="Master Data › Petugas (Staff IT)">
                                            @foreach ($daftarPetugas as $pt)
                                                <option value="petugas:{{ $pt->id }}">{{ $pt->nama }} ({{ $pt->kode }})</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    @if (! empty($daftarPejabat))
                                        <optgroup label="Parameter › Surat &amp; Dokumen (Kepala Unit / Pejabat)">
                                            @foreach ($daftarPejabat as $kode => $p)
                                                <option value="{{ $kode }}">{{ $p['jabatan'] }} — {{ $p['nama'] !== '' ? $p['nama'] : '(nama belum diisi)' }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </x-select>
                            </div>

                            {{-- Nama SDM --}}
                            <div>
                                <x-input-label x-bind:for="'pemegang_nama_' + i">Nama SDM</x-input-label>
                                <x-text-input x-bind:id="'pemegang_nama_' + i" x-bind:name="'pemegang[' + i + '][nama]'" x-model="baris.nama" maxlength="150" placeholder="Nama lengkap pemegang jabatan" class="mt-1 block w-full" />
                            </div>

                            {{-- Jabatan tertulis di kolom 4 TTD --}}
                            <div>
                                <x-input-label x-bind:for="'pemegang_jabatan_' + i">Jabatan (Yang Menerima)</x-input-label>
                                <x-text-input x-bind:id="'pemegang_jabatan_' + i" x-bind:name="'pemegang[' + i + '][jabatan]'" x-model="baris.jabatan" maxlength="150" placeholder="Pemegang Jabatan" class="mt-1 block w-full" />
                            </div>
                        </div>

                        {{-- Upload berkas copy yang sudah di-TTD & cap basah untuk SDM ini (opsional) --}}
                        <div class="mt-3 border-t border-garis pt-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-input-label x-bind:for="'pemegang_scan_' + i">Upload Berkas Copy (TTD &amp; Cap Basah) — Opsional</x-input-label>
                                <template x-if="baris.url_scan">
                                    <a :href="baris.url_scan" target="_blank" rel="noopener" class="text-xs font-semibold text-selesai hover:underline">Berkas TTD sudah ada · Lihat Berkas</a>
                                </template>
                            </div>
                            <input type="file" x-bind:id="'pemegang_scan_' + i" x-bind:name="'pemegang[' + i + '][file_scan]'" accept="application/pdf,image/jpeg,image/png"
                                   class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                            <p class="mt-1 text-xs text-teks-sekunder">PDF / JPG / PNG, maks. {{ Unggahan::mb('scan') }} MB. Bisa diunggah sekarang atau menyusul dari halaman Detail.</p>
                        </div>
                    </div>
                </template>
            </div>
        </x-kartu>

        {{-- Tombol simpan dan batal --}}
        <div class="flex items-center gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <x-secondary-button :href="$dokumen->exists ? route('uraian-tugas.show', $dokumen) : route('uraian-tugas.index')">Batal</x-secondary-button>
        </div>
    </form>
</x-app-layout>
