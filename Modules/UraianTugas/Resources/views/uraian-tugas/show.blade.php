{{-- Detail Uraian Tugas / JOBDESK: metadata, daftar SDM pemegang (cetak PDF/Word per SDM, upload/lihat/ganti/hapus berkas copy TTD & cap basah langsung tampil, tambah cepat SDM), 3 bagian isi, pratinjau 4 TTD.
     Variabel: $dokumen (relasi pembuat, pemegang.petugas, pemegang.pengunggahScan sudah di-load), $daftarPejabat, $daftarPetugas --}}
@use('App\Support\Format')
@use('App\Support\Unggahan')
@use('Modules\UraianTugas\Models\UraianTugas')
@php
    $jumlahSdm = $dokumen->pemegang->count();
    $jumlahScan = $dokumen->pemegang->filter(fn ($p) => $p->punyaScan())->count();
    $satuSdm = $jumlahSdm === 1 ? $dokumen->pemegang->first() : null;
    $petaPetugas = $daftarPetugas->mapWithKeys(fn ($pt) => ['petugas:'.$pt->id => $pt->nama])->all();
    $warnaBerkasRingkas = $jumlahScan === $jumlahSdm ? 'selesai' : ($jumlahScan > 0 ? 'antri' : 'rusak');
@endphp
<x-app-layout>
    {{-- Judul = nama jabatan / jobdesk --}}
    <x-slot name="judul">{{ $dokumen->nama_jabatan }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Uraian Tugas / Jobdesk › Detail</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        @if ($satuSdm)
            {{-- Jika pemegang hanya 1 orang, tombol atas langsung cetak untuk SDM tersebut --}}
            @akses('uraian_tugas', 'cetak')
                <x-secondary-button :href="route('uraian-tugas.pdf', [$dokumen, 'pemegang' => $satuSdm->id])" target="_blank" rel="noopener">Cetak PDF</x-secondary-button>
            @endakses
            @akses('uraian_tugas', 'ekspor')
                <x-secondary-button :href="route('uraian-tugas.word', [$dokumen, 'pemegang' => $satuSdm->id])">Unduh Word</x-secondary-button>
            @endakses
        @else
            {{-- Jika 0 atau > 1 SDM, tombol atas cetak template kosong (cetak per SDM ada di daftar SDM di bawah) --}}
            @akses('uraian_tugas', 'cetak')
                <x-secondary-button :href="route('uraian-tugas.pdf', [$dokumen, 'kosong' => 1])" target="_blank" rel="noopener">Cetak Template</x-secondary-button>
            @endakses
            @akses('uraian_tugas', 'ekspor')
                <x-secondary-button :href="route('uraian-tugas.word', [$dokumen, 'kosong' => 1])">Word Template</x-secondary-button>
            @endakses
        @endif
        {{-- Ubah --}}
        @akses('uraian_tugas', 'ubah')
            <x-primary-button :href="route('uraian-tugas.edit', $dokumen)">Ubah</x-primary-button>
        @endakses
    </x-slot>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- ===== Kiri (2/3): informasi, daftar SDM pemegang + upload berkas TTD per SDM, isi 3 bagian, dan pratinjau 4 kolom TTD ===== --}}
        <div class="flex flex-col gap-6 lg:col-span-2">
            {{-- Kartu identitas dokumen --}}
            <x-kartu>
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis pb-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-teks-sekunder">{{ $dokumen->judul }}</p>
                        <h2 class="mt-1 font-mono text-lg font-bold">{{ $dokumen->nomor }}</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge :warna="$jumlahSdm > 0 ? 'aksen' : 'netral'">{{ $jumlahSdm }} SDM Pemegang</x-badge>
                        @if ($jumlahSdm > 0)
                            <x-badge :warna="$warnaBerkasRingkas">Berkas TTD: {{ $jumlahScan }}/{{ $jumlahSdm }}</x-badge>
                        @endif
                        <x-badge warna="netral">{{ $dokumen->jumlah_halaman ? $dokumen->jumlah_halaman.' halaman' : 'Dokumen sistem' }}</x-badge>
                    </div>
                </div>

                <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-teks-sekunder">Lokasi Perusahaan</dt>
                        <dd class="mt-0.5 font-semibold">{{ $dokumen->lokasi_perusahaan }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-teks-sekunder">Nama Uraian Tugas / Jobdesk</dt>
                        <dd class="mt-0.5 font-semibold">{{ $dokumen->nama_jabatan }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-teks-sekunder">Dicatat</dt>
                        <dd class="mt-0.5">{{ $dokumen->pembuat?->name }} · {{ Format::tanggalJam($dokumen->created_at) }}</dd>
                    </div>
                </dl>
            </x-kartu>

            {{-- Kartu daftar SDM Pemegang Jabatan + upload berkas copy (TTD & cap basah) per SDM + form cepat tambah SDM --}}
            <x-kartu id="pemegang-sdm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-garis pb-4">
                    <div>
                        <h2 class="text-base font-bold">Pemegang Jabatan / SDM &amp; Berkas TTD Cap Basah ({{ $jumlahSdm }})</h2>
                        <p class="mt-0.5 text-xs text-teks-sekunder">Setiap SDM menggunakan nomor dokumen yang sama ({{ $dokumen->nomor }}) dan memiliki <strong>file copy berkas yang sudah di-TTD &amp; cap basah</strong> masing-masing.</p>
                    </div>
                </div>

                {{-- Daftar SDM pemegang saat ini --}}
                @if ($dokumen->pemegang->isEmpty())
                    <div class="mt-4 rounded-xl border border-dashed border-garis bg-latar p-5 text-center text-sm text-teks-sekunder">
                        Belum ada SDM yang ditugaskan memegang jobdesk ini. Tambahkan Staff IT atau Kepala Unit melalui form di bawah.
                    </div>
                @else
                    <div class="mt-4 flex flex-col gap-4">
                        @foreach ($dokumen->pemegang as $p)
                            @php
                                $adaErrorBerkas = old('scan_pemegang_id') == $p->id && $errors->has('file_scan');
                            @endphp
                            <div id="sdm-{{ $p->id }}" x-data="{ gantiBerkas: {{ $adaErrorBerkas ? 'true' : 'false' }} }" class="rounded-xl border border-garis p-4 text-sm">
                                {{-- Baris atas: identitas SDM + tombol Cetak PDF/Word + Hapus SDM --}}
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-teks">{{ $p->nama }}</span>
                                            <x-badge :warna="$p->warnaSumber()">{{ $p->sumberLabel() }}</x-badge>
                                            <x-badge :warna="$p->punyaScan() ? 'selesai' : 'rusak'">
                                                {{ $p->punyaScan() ? 'Berkas TTD Ada' : 'Belum Upload Berkas' }}
                                            </x-badge>
                                            @if ($p->petugas?->kode)
                                                <span class="font-mono text-xs text-teks-sekunder">{{ $p->petugas->kode }}</span>
                                            @endif
                                        </div>
                                        <div class="mt-1 text-xs text-teks-sekunder">Jabatan TTD: {{ $p->jabatan }}</div>
                                    </div>

                                    <div class="inline-flex flex-wrap items-center gap-3 whitespace-nowrap">
                                        @akses('uraian_tugas', 'cetak')
                                            <a href="{{ route('uraian-tugas.pdf', [$dokumen, 'pemegang' => $p->id]) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-aksen hover:underline">PDF</a>
                                        @endakses
                                        @akses('uraian_tugas', 'ekspor')
                                            <a href="{{ route('uraian-tugas.word', [$dokumen, 'pemegang' => $p->id]) }}" class="text-sm font-semibold text-aksen hover:underline">Word</a>
                                        @endakses
                                        @akses('uraian_tugas', 'ubah')
                                            <form method="POST" action="{{ route('uraian-tugas.pemegang.destroy', [$dokumen, $p]) }}" onsubmit="return confirm(@js($p->punyaScan() ? 'Hapus '.$p->nama.' beserta berkas TTD-nya dari daftar pemegang jobdesk ini?' : 'Hapus '.$p->nama.' dari daftar pemegang jobdesk ini?'))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus SDM</button>
                                            </form>
                                        @endakses
                                    </div>
                                </div>

                                {{-- Kotak Berkas Copy (Sudah TTD & Cap Basah) — LANGSUNG tampil di setiap SDM --}}
                                <div class="mt-3 rounded-xl border border-garis bg-latar p-3.5">
                                    @if ($p->punyaScan())
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="text-xs">
                                                <a href="{{ route('uraian-tugas.pemegang.scan.lihat', [$dokumen, $p]) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">Lihat Berkas Copy (TTD &amp; Cap Basah)</a>
                                                <span class="text-teks-sekunder">· Diunggah oleh {{ $p->pengunggahScan?->name ?? 'Sistem' }} · {{ Format::tanggalJam($p->scan_at) }}</span>
                                            </div>
                                            @akses('uraian_tugas', 'ubah')
                                                <div class="inline-flex items-center gap-3 whitespace-nowrap text-xs">
                                                    <button type="button" @click="gantiBerkas = ! gantiBerkas" class="font-semibold text-aksen hover:underline" x-text="gantiBerkas ? 'Tutup' : 'Ganti Berkas'"></button>
                                                    <form method="POST" action="{{ route('uraian-tugas.pemegang.scan.hapus', [$dokumen, $p]) }}"
                                                          onsubmit="return confirm(@js('Hapus berkas TTD & cap basah milik '.$p->nama.'? SDM tetap terdaftar pada jobdesk ini.'))">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="font-semibold text-rusak hover:underline">Hapus Berkas</button>
                                                    </form>
                                                </div>
                                            @endakses
                                        </div>

                                        {{-- Form ganti berkas (muncul saat klik Ganti Berkas atau jika validasi gagal) --}}
                                        @akses('uraian_tugas', 'ubah')
                                            <form x-show="gantiBerkas" x-cloak method="POST" action="{{ route('uraian-tugas.pemegang.scan', [$dokumen, $p]) }}" enctype="multipart/form-data" class="mt-3 space-y-2 border-t border-garis pt-3">
                                                @csrf
                                                <input type="hidden" name="scan_pemegang_id" value="{{ $p->id }}">
                                                <label for="file_scan_{{ $p->id }}" class="block text-xs font-semibold text-teks">Pilih berkas baru untuk mengganti file lama</label>
                                                <div class="flex flex-wrap items-center gap-3">
                                                    <input type="file" name="file_scan" id="file_scan_{{ $p->id }}" accept="application/pdf,image/jpeg,image/png" required
                                                           class="block min-w-[220px] flex-1 text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                                                    <x-secondary-button type="submit">Simpan Berkas Baru</x-secondary-button>
                                                </div>
                                                @if ($adaErrorBerkas)
                                                    <x-input-error :messages="$errors->get('file_scan')" />
                                                @endif
                                                <p class="text-xs text-teks-sekunder">Format PDF / JPG / PNG, maks. {{ Unggahan::mb('scan') }} MB.</p>
                                            </form>
                                        @endakses
                                    @else
                                        {{-- Jika belum ada berkas: form upload LANGSUNG terbuka agar mudah dipakai --}}
                                        @akses('uraian_tugas', 'ubah')
                                            <form method="POST" action="{{ route('uraian-tugas.pemegang.scan', [$dokumen, $p]) }}" enctype="multipart/form-data" class="space-y-2">
                                                @csrf
                                                <input type="hidden" name="scan_pemegang_id" value="{{ $p->id }}">
                                                <label for="file_scan_{{ $p->id }}" class="block text-xs font-semibold text-teks">Upload Berkas Copy yang Sudah di-TTD &amp; Cap Basah ({{ $p->nama }})</label>
                                                <div class="flex flex-wrap items-center gap-3">
                                                    <input type="file" name="file_scan" id="file_scan_{{ $p->id }}" accept="application/pdf,image/jpeg,image/png" required
                                                           class="block min-w-[220px] flex-1 text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                                                    <x-secondary-button type="submit">Upload Berkas TTD</x-secondary-button>
                                                </div>
                                                @if ($adaErrorBerkas)
                                                    <x-input-error :messages="$errors->get('file_scan')" />
                                                @endif
                                                <p class="text-xs text-teks-sekunder">Format PDF / JPG / PNG, maks. {{ Unggahan::mb('scan') }} MB.</p>
                                            </form>
                                        @else
                                            <p class="text-xs text-teks-sekunder">Berkas copy yang sudah di-TTD &amp; cap basah belum diunggah.</p>
                                        @endakses
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Form cepat tambah SDM baru ke jobdesk ini (bisa sekalian upload berkas TTD-nya) --}}
                @akses('uraian_tugas', 'ubah')
                    <form method="POST" action="{{ route('uraian-tugas.pemegang.store', $dokumen) }}" enctype="multipart/form-data"
                          x-data="{
                              pejabat: @js($daftarPejabat),
                              petugas: @js($petaPetugas),
                              kode: @js((string) old('kode', '')),
                              nama: @js((string) old('nama', '')),
                              jabatan: @js((string) old('jabatan', 'Pemegang Jabatan')),
                              pilihPemegangBaru() {
                                  if (! this.kode) return;
                                  if (this.petugas[this.kode]) {
                                      this.nama = this.petugas[this.kode];
                                      if (! this.jabatan) this.jabatan = 'Pemegang Jabatan';
                                      return;
                                  }
                                  if (this.pejabat[this.kode]) {
                                      this.nama = this.pejabat[this.kode].nama || '';
                                      this.jabatan = this.pejabat[this.kode].jabatan || 'Pemegang Jabatan';
                                  }
                              },
                          }"
                          class="mt-5 rounded-xl border border-garis bg-latar p-4">
                        @csrf
                        <h3 class="text-sm font-bold text-teks">+ Tambah SDM ke Jobdesk Ini</h3>

                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            <div>
                                <x-input-label for="tambah_kode">Pilih SDM / Pejabat</x-input-label>
                                <x-select id="tambah_kode" name="kode" x-model="kode" @change="pilihPemegangBaru()" class="mt-1 block w-full">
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
                                <x-input-error :messages="$errors->get('kode')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="tambah_nama">Nama SDM <span class="text-rusak">*</span></x-input-label>
                                <x-text-input id="tambah_nama" name="nama" x-model="nama" required maxlength="150" placeholder="Nama pemegang jabatan" class="mt-1 block w-full" />
                                <x-input-error :messages="$errors->get('nama')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="tambah_jabatan">Jabatan di TTD</x-input-label>
                                <x-text-input id="tambah_jabatan" name="jabatan" x-model="jabatan" maxlength="150" placeholder="Pemegang Jabatan" class="mt-1 block w-full" />
                                <x-input-error :messages="$errors->get('jabatan')" class="mt-1" />
                            </div>
                        </div>

                        <div class="mt-3">
                            <x-input-label for="tambah_file_scan">Upload Berkas Copy (TTD &amp; Cap Basah) — Opsional</x-input-label>
                            <input type="file" name="file_scan" id="tambah_file_scan" accept="application/pdf,image/jpeg,image/png"
                                   class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                            @if (! old('scan_pemegang_id'))
                                <x-input-error :messages="$errors->get('file_scan')" class="mt-1" />
                            @endif
                            <p class="mt-1 text-xs text-teks-sekunder">Boleh dikosongkan dan diunggah belakangan setelah dokumen dicetak, di-TTD, dan dicap basah (PDF / JPG / PNG, maks. {{ Unggahan::mb('scan') }} MB).</p>
                        </div>

                        <div class="mt-3 flex justify-end">
                            <x-primary-button type="submit">Tambah SDM</x-primary-button>
                        </div>
                    </form>
                @endakses
            </x-kartu>

            {{-- Kartu isi 3 bagian (penataan isi sama seperti SPO) --}}
            <x-kartu :padding="false">
                <dl class="divide-y divide-garis text-sm">
                    @foreach (UraianTugas::BAGIAN as $kolom => $judul)
                        <div class="grid gap-2 p-4 sm:grid-cols-[160px_1fr] sm:p-5">
                            <dt class="font-semibold">{{ $judul }}</dt>
                            <dd class="isi-editor">{!! $dokumen->{$kolom} !!}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-kartu>

            {{-- Kartu pratinjau 4 kolom TTD (urut KIRI → KANAN sesuai posisi cetak) --}}
            <x-kartu>
                <h2 class="text-base font-bold">Pratinjau 4 Kolom Tanda Tangan (Kiri → Kanan)</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($dokumen->daftarTtd($satuSdm) as $ttd)
                        <div class="rounded-xl border border-garis bg-latar p-4 text-center text-sm">
                            <p class="text-xs text-teks-sekunder">{{ $ttd['peran'] }},</p>
                            <p class="mt-0.5 font-semibold text-teks">{{ $ttd['jabatan'] }}</p>
                            @if ($ttd['slot'] === 'penerima' && $jumlahSdm > 1)
                                <p class="mt-5 font-semibold text-aksen">Sesuai SDM dicetak</p>
                                <p class="mt-0.5 text-xs text-teks-sekunder">({{ $jumlahSdm }} SDM terdaftar)</p>
                            @else
                                <p class="mt-6 font-bold text-teks">{{ $ttd['nama'] !== '' ? $ttd['nama'] : '(...................)' }}</p>
                                <p class="mt-1 text-xs text-teks-sekunder">{{ $ttd['posisi'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-kartu>
        </div>

        {{-- ===== Kanan (1/3): panduan cetak & arsip berkas, & hapus ===== --}}
        <div class="flex flex-col gap-6">
            <x-kartu>
                <h2 class="text-base font-bold">Dokumen Cetak &amp; Berkas TTD</h2>
                <p class="mt-1 text-sm text-teks-sekunder">Cetak dokumen per SDM melalui tombol <strong>PDF / Word</strong> pada kartu Pemegang Jabatan, minta TTD &amp; cap basah, lalu upload berkas copy-nya di kotak masing-masing SDM.</p>
                @if ($jumlahSdm > 0)
                    <p class="mt-3 text-xs text-teks-sekunder">
                        Kelengkapan berkas TTD &amp; cap basah: <strong class="text-teks">{{ $jumlahScan }} dari {{ $jumlahSdm }} SDM</strong>.
                    </p>
                @endif
                <div class="mt-4 flex flex-wrap gap-2">
                    @akses('uraian_tugas', 'cetak')
                        <x-secondary-button :href="route('uraian-tugas.pdf', [$dokumen, 'kosong' => 1])" target="_blank" rel="noopener">Template Kosong (PDF)</x-secondary-button>
                    @endakses
                    @akses('uraian_tugas', 'ekspor')
                        <x-secondary-button :href="route('uraian-tugas.word', [$dokumen, 'kosong' => 1])">Template Kosong (Word)</x-secondary-button>
                    @endakses
                </div>
            </x-kartu>

            {{-- Hapus dokumen --}}
            @akses('uraian_tugas', 'hapus')
                <form method="POST" action="{{ route('uraian-tugas.destroy', $dokumen) }}" onsubmit="return confirm(@js('Hapus Uraian Tugas '.$dokumen->nomor.'? Nomornya tidak dipakai ulang.'))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-sm font-semibold text-rusak hover:underline">Hapus Uraian Tugas ini</button>
                </form>
            @endakses
        </div>
    </div>
</x-app-layout>
