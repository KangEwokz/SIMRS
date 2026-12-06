{{-- Tindak Lanjut SPA (7 Des 2026): tracking timeline + checklist. Hanya untuk jenis surat yang pakai_tindak_lanjut (Pengajuan Anggaran).
     Variabel: $surat (relasi tindakLanjut.log.pencatat sudah di-load). Tahap selesai = terkunci, hanya tahap aktif yang punya form. --}}
@use('App\Support\Format')
@use('Modules\SuratKeluar\Models\SuratKeluarTindakLanjut', 'TL')
@php
    // Baris tindak lanjut (objek kosong kalau belum ada tahap yang diisi)
    $tl = $surat->tindakLanjut ?? new TL(['status' => 'proses']);
    // Tahap aktif (null = selesai)
    $aktif = $tl->tahapAktif();
    // Status saat ini [label, warna]
    [$labelStatus, $warnaStatus] = $tl->statusLabel();
    // Jumlah tahap dihitung (serah terima tidak dihitung kalau dilewati)
    $semuaTahap = collect(array_keys(TL::TAHAP))->reject(fn ($k) => $k === 'serah_terima' && $tl->serahTerimaDilewati());
    // Tahap selesai
    $jumlahSelesai = $semuaTahap->filter(fn ($k) => $tl->selesaiTahap($k))->count();
    // Persen progres
    $persen = (int) round($jumlahSelesai / max(1, $semuaTahap->count()) * 100);
    // Riwayat terakhir per tahap (siapa & kapan dicatat)
    $logTerakhir = $tl->exists ? $tl->log->keyBy('tahap') : collect();
    // Boleh mengisi?
    $bolehUbah = auth()->user()->boleh('surat_keluar', 'ubah');
    // Kelas input bersama
    $kelasInput = 'block w-full rounded-[10px] border-garis-input text-sm focus:border-aksen focus:ring-aksen';
    // Format ribuan saat mengetik nominal
    $formatRupiah = "\$el.value = \$el.value.replace(/[^0-9]/g, '').replace(/\\B(?=(\\d{3})+(?!\\d))/g, '.')";
    // Kelompok tahap yang sudah ditulis judulnya
    $kelompokTertulis = [];
@endphp

<x-kartu id="tindak-lanjut" class="scroll-mt-6">
    {{-- Kepala: judul, status, progres --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            {{-- Judul --}}
            <h2 class="text-base font-bold">Tindak Lanjut SPA</h2>
            {{-- Keterangan --}}
            <p class="text-xs text-teks-sekunder">Setiap tahap yang disimpan langsung terkunci dan status pindah ke tahap berikutnya.</p>
        </div>
        {{-- Status saat ini --}}
        <x-badge :warna="$warnaStatus">{{ $tl->status === 'selesai' ? 'SELESAI / CLOSED' : $labelStatus }}</x-badge>
    </div>
    {{-- Bilah progres --}}
    <div class="mt-4 flex items-center gap-3">
        <div class="h-2 flex-1 overflow-hidden rounded-full bg-latar">
            {{-- Isi bilah --}}
            <div class="h-full rounded-full {{ $tl->status === 'selesai' ? 'bg-selesai' : 'bg-aksen' }}" style="width: {{ $persen }}%"></div>
        </div>
        {{-- Angka --}}
        <span class="text-xs font-semibold tabular-nums text-teks-sekunder">{{ $jumlahSelesai }}/{{ $semuaTahap->count() }} tahap</span>
    </div>
    {{-- Galat urutan / kunci --}}
    <x-input-error :messages="$errors->get('tahap')" class="mt-3" />

    {{-- ===== Timeline ===== --}}
    <ol class="mt-5">
        @foreach (TL::TAHAP as $kunci => [$kelompok, $judul])
            @php
                // Selesai / aktif / dilewati / menunggu
                $selesai = $tl->selesaiTahap($kunci);
                $dilewati = $kunci === 'serah_terima' && $tl->serahTerimaDilewati();
                $sedang = $aktif === $kunci;
                // Catatan siapa & kapan
                $log = $logTerakhir->get($kunci);
                // Tahap terakhir (tanpa garis ke bawah)
                $terakhir = $loop->last;
            @endphp

            {{-- Judul kelompok (Tahap 1 · Pengiriman surat, dst.) sekali per kelompok --}}
            @if (! in_array($kelompok, $kelompokTertulis, true))
                @php
                    // Tandai kelompok sudah ditulis
                    $kelompokTertulis[] = $kelompok;
                @endphp
                <li class="mb-2 mt-1 pl-11 text-xs font-bold uppercase tracking-wide text-teks-sekunder">{{ $kelompok }}</li>
            @endif

            <li class="relative flex gap-4 {{ $terakhir ? '' : 'pb-5' }}">
                {{-- Garis penghubung ke tahap berikutnya --}}
                @unless ($terakhir)
                    <span class="absolute left-[13px] top-7 h-full w-0.5 {{ $selesai ? 'bg-selesai' : 'bg-garis' }}" aria-hidden="true"></span>
                @endunless
                {{-- Bulatan status (checklist) --}}
                <span class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold
                    {{ $selesai ? 'bg-selesai text-white' : ($sedang ? 'bg-aksen text-white ring-4 ring-aksen-tint' : 'border-2 border-garis bg-white text-teks-sekunder') }}">
                    @if ($selesai)
                        {{-- Centang --}}
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>
                    @else
                        {{-- Nomor urut --}}
                        {{ $loop->iteration }}
                    @endif
                </span>

                {{-- Isi tahap --}}
                <div class="min-w-0 flex-1 pt-0.5">
                    {{-- Judul + tanda kunci --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold {{ $selesai || $sedang ? 'text-teks' : 'text-teks-sekunder' }}">{{ $judul }}</span>
                        @if ($selesai && ! $dilewati)
                            {{-- Terkunci --}}
                            <span class="inline-flex items-center gap-1 text-[11px] text-teks-sekunder" title="Sudah disimpan, tidak bisa diubah">
                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Terkunci
                            </span>
                        @endif
                    </div>

                    {{-- ===== Nilai tahap yang sudah diisi ===== --}}
                    @if ($selesai || ($kunci === 'estimasi' && $tl->status_pt === 'menggantung'))
                        <div class="mt-1 text-sm">
                            @switch($kunci)
                                @case('kirim_logistik') @case('kirim_keuangan') @case('kirim_pt')
                                    {{-- Waktu kirim --}}
                                    <span class="tabular-nums">{{ Format::tanggalJam($tl->{$kunci.'_at'}) }}</span>
                                    @break
                                @case('estimasi')
                                    {{-- Estimasi + status --}}
                                    Estimasi realisasi <span class="tabular-nums font-semibold">{{ Format::tanggal($tl->estimasi_realisasi) }}</span> ·
                                    <x-badge :warna="$tl->status_pt === 'realisasi' ? 'selesai' : 'rusak'">{{ $tl->status_pt === 'realisasi' ? 'Realisasi' : 'Menggantung' }}</x-badge>
                                    @break
                                @case('pencairan')
                                    {{-- Nominal + validasi --}}
                                    <span class="font-semibold tabular-nums">{{ TL::rupiah($tl->nominal_cair) }}</span> ·
                                    <x-badge :warna="$tl->cair_sesuai === 'sesuai' ? 'selesai' : 'rusak'">{{ $tl->cair_sesuai === 'sesuai' ? 'Sesuai' : 'Tidak sesuai' }}</x-badge>
                                    @if ($tl->cair_catatan)<div class="mt-1 text-xs text-teks-sekunder">{{ $tl->cair_catatan }}</div>@endif
                                    @break
                                @case('belanja')
                                    {{-- Netto, barang, invoice --}}
                                    Netto <span class="font-semibold tabular-nums">{{ TL::rupiah($tl->nominal_netto) }}</span> ·
                                    <a href="{{ asset('storage/'.$tl->bukti_invoice) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">Bukti invoice</a>
                                    <div class="mt-1 whitespace-pre-line text-xs text-teks-sekunder">{{ $tl->barang_dibelanjakan }}</div>
                                    @break
                                @case('kembalian')
                                    {{-- Kembalian --}}
                                    {!! (float) $tl->nominal_kembalian == 0.0 ? 'Tidak ada kembalian' : 'Dikembalikan ke Keuangan <span class="font-semibold tabular-nums">'.e(TL::rupiah($tl->nominal_kembalian)).'</span>' !!}
                                    @break
                                @case('serah_terima')
                                    @if ($dilewati)
                                        {{-- Dilewati --}}
                                        <span class="text-teks-sekunder">Dilewati (tidak ada kembalian).</span>
                                    @else
                                        {{-- Penerima + bukti --}}
                                        Diterima <span class="font-semibold">{{ $tl->penerima_kembalian }}</span> ·
                                        <a href="{{ asset('storage/'.$tl->bukti_serah_terima) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">Bukti serah terima</a>
                                    @endif
                                    @break
                            @endswitch
                        </div>
                        {{-- Dicatat oleh --}}
                        @if ($log)
                            <p class="mt-0.5 text-[11px] text-teks-sekunder">Dicatat {{ $log->pencatat?->name }} · {{ Format::tanggalJam($log->created_at) }}</p>
                        @endif
                    @endif

                    {{-- ===== Form tahap aktif ===== --}}
                    @if ($sedang && $bolehUbah)
                        <form method="POST" action="{{ route('surat-keluar.tindak-lanjut', [$surat, $kunci]) }}" enctype="multipart/form-data"
                              class="mt-3 rounded-xl border border-garis bg-latar/60 p-4" x-data="{ sesuai: @js(old('cair_sesuai', 'sesuai')) }">
                            {{-- Token keamanan --}}
                            @csrf
                            <div class="grid gap-4 sm:grid-cols-2">
                                @switch($kunci)
                                    @case('kirim_logistik') @case('kirim_keuangan') @case('kirim_pt')
                                        {{-- Tanggal pengiriman --}}
                                        <div>
                                            <label for="tanggal-{{ $kunci }}" class="text-xs font-semibold">Tanggal pengiriman <span class="text-rusak">*</span></label>
                                            <input type="date" id="tanggal-{{ $kunci }}" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="mt-1 {{ $kelasInput }}">
                                            <x-input-error :messages="$errors->get('tanggal')" class="mt-1" />
                                        </div>
                                        {{-- Jam pengiriman --}}
                                        <div>
                                            <label for="jam-{{ $kunci }}" class="text-xs font-semibold">Jam pengiriman <span class="text-rusak">*</span></label>
                                            <input type="time" id="jam-{{ $kunci }}" name="jam" value="{{ old('jam', now()->format('H:i')) }}" required class="mt-1 {{ $kelasInput }}">
                                            <x-input-error :messages="$errors->get('jam')" class="mt-1" />
                                        </div>
                                        @break

                                    @case('estimasi')
                                        {{-- Tanggal estimasi --}}
                                        <div>
                                            <label for="estimasi_realisasi" class="text-xs font-semibold">Tanggal estimasi realisasi <span class="text-rusak">*</span></label>
                                            <input type="date" id="estimasi_realisasi" name="estimasi_realisasi" value="{{ old('estimasi_realisasi', $tl->estimasi_realisasi?->toDateString()) }}" required class="mt-1 {{ $kelasInput }}">
                                            <x-input-error :messages="$errors->get('estimasi_realisasi')" class="mt-1" />
                                        </div>
                                        {{-- Status akhir --}}
                                        <div>
                                            <span class="text-xs font-semibold">Status <span class="text-rusak">*</span></span>
                                            <div class="mt-2 flex gap-5 text-sm">
                                                <label class="inline-flex items-center gap-2"><input type="radio" name="status_pt" value="realisasi" required class="text-aksen focus:ring-aksen" @checked(old('status_pt') === 'realisasi')> Realisasi</label>
                                                <label class="inline-flex items-center gap-2"><input type="radio" name="status_pt" value="menggantung" class="text-aksen focus:ring-aksen" @checked(old('status_pt', $tl->status_pt) === 'menggantung')> Menggantung</label>
                                            </div>
                                            <x-input-error :messages="$errors->get('status_pt')" class="mt-1" />
                                        </div>
                                        {{-- Penjelasan --}}
                                        <p class="text-xs text-teks-sekunder sm:col-span-2">Menggantung masih bisa diperbarui. Setelah <strong>Realisasi</strong> disimpan, tahap ini terkunci dan lanjut ke pencairan.</p>
                                        @break

                                    @case('pencairan')
                                        {{-- Nominal dicairkan --}}
                                        <div>
                                            <label for="nominal_cair" class="text-xs font-semibold">Nominal yang dicairkan (Rp) <span class="text-rusak">*</span></label>
                                            <input type="text" inputmode="numeric" id="nominal_cair" name="nominal_cair" value="{{ old('nominal_cair') }}" required placeholder="mis. 2.500.000" x-on:input="{{ $formatRupiah }}" class="mt-1 tabular-nums {{ $kelasInput }}">
                                            <x-input-error :messages="$errors->get('nominal_cair')" class="mt-1" />
                                        </div>
                                        {{-- Validasi sesuai / tidak --}}
                                        <div>
                                            <span class="text-xs font-semibold">Validasi <span class="text-rusak">*</span></span>
                                            <div class="mt-2 flex gap-5 text-sm">
                                                <label class="inline-flex items-center gap-2"><input type="radio" name="cair_sesuai" value="sesuai" x-model="sesuai" class="text-aksen focus:ring-aksen"> Sesuai</label>
                                                <label class="inline-flex items-center gap-2"><input type="radio" name="cair_sesuai" value="tidak_sesuai" x-model="sesuai" class="text-aksen focus:ring-aksen"> Tidak sesuai</label>
                                            </div>
                                            <x-input-error :messages="$errors->get('cair_sesuai')" class="mt-1" />
                                        </div>
                                        {{-- Catatan (wajib kalau tidak sesuai) --}}
                                        <div class="sm:col-span-2" x-show="sesuai === 'tidak_sesuai'" x-cloak>
                                            <label for="cair_catatan" class="text-xs font-semibold">Catatan ketidaksesuaian <span class="text-rusak">*</span></label>
                                            <textarea id="cair_catatan" name="cair_catatan" rows="2" maxlength="1000" class="mt-1 {{ $kelasInput }}" placeholder="mis. diajukan Rp 3.000.000, dicairkan Rp 2.500.000">{{ old('cair_catatan') }}</textarea>
                                            <x-input-error :messages="$errors->get('cair_catatan')" class="mt-1" />
                                        </div>
                                        @break

                                    @case('belanja')
                                        {{-- Netto --}}
                                        <div>
                                            <label for="nominal_netto" class="text-xs font-semibold">Nominal netto yang dibelanjakan (Rp) <span class="text-rusak">*</span></label>
                                            <input type="text" inputmode="numeric" id="nominal_netto" name="nominal_netto" value="{{ old('nominal_netto') }}" required x-on:input="{{ $formatRupiah }}" class="mt-1 tabular-nums {{ $kelasInput }}">
                                            <p class="mt-1 text-xs text-teks-sekunder">Dana dicairkan {{ TL::rupiah($tl->nominal_cair) }}.</p>
                                            <x-input-error :messages="$errors->get('nominal_netto')" class="mt-1" />
                                        </div>
                                        {{-- Invoice --}}
                                        <div>
                                            <label for="bukti_invoice" class="text-xs font-semibold">Bukti invoice <span class="text-rusak">*</span></label>
                                            <input type="file" id="bukti_invoice" name="bukti_invoice" accept="application/pdf,image/jpeg,image/png" required class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                                            <p class="mt-1 text-xs text-teks-sekunder">PDF / JPG / PNG, maks. 8 MB.</p>
                                            <x-input-error :messages="$errors->get('bukti_invoice')" class="mt-1" />
                                        </div>
                                        {{-- Nama barang --}}
                                        <div class="sm:col-span-2">
                                            <label for="barang_dibelanjakan" class="text-xs font-semibold">Nama barang yang dibelanjakan <span class="text-rusak">*</span></label>
                                            <textarea id="barang_dibelanjakan" name="barang_dibelanjakan" rows="2" maxlength="2000" required class="mt-1 {{ $kelasInput }}" placeholder="mis. Printer Epson L121 (1 unit)">{{ old('barang_dibelanjakan') }}</textarea>
                                            <x-input-error :messages="$errors->get('barang_dibelanjakan')" class="mt-1" />
                                        </div>
                                        @break

                                    @case('kembalian')
                                        @php
                                            // Selisih dicairkan − netto (bawaan kembalian)
                                            $selisih = max(0, (float) $tl->nominal_cair - (float) $tl->nominal_netto);
                                        @endphp
                                        {{-- Kembalian (bawaan = dicairkan − netto) --}}
                                        <div>
                                            <label for="nominal_kembalian" class="text-xs font-semibold">Nominal kembalian ke Keuangan (Rp) <span class="text-rusak">*</span></label>
                                            <input type="text" inputmode="numeric" id="nominal_kembalian" name="nominal_kembalian" value="{{ old('nominal_kembalian', number_format($selisih, 0, ',', '.')) }}" required x-on:input="{{ $formatRupiah }}" class="mt-1 tabular-nums {{ $kelasInput }}">
                                            <x-input-error :messages="$errors->get('nominal_kembalian')" class="mt-1" />
                                        </div>
                                        {{-- Penjelasan --}}
                                        <p class="self-center text-xs text-teks-sekunder">Dicairkan {{ TL::rupiah($tl->nominal_cair) }} − netto {{ TL::rupiah($tl->nominal_netto) }} = <strong>{{ TL::rupiah($selisih) }}</strong>. Isi <strong>0</strong> kalau tidak ada kembalian (langsung SELESAI).</p>
                                        @break

                                    @case('serah_terima')
                                        {{-- Penerima --}}
                                        <div>
                                            <label for="penerima_kembalian" class="text-xs font-semibold">Nama penerima uang kembalian <span class="text-rusak">*</span></label>
                                            <input type="text" id="penerima_kembalian" name="penerima_kembalian" value="{{ old('penerima_kembalian') }}" maxlength="150" required class="mt-1 {{ $kelasInput }}">
                                            <p class="mt-1 text-xs text-teks-sekunder">Kembalian {{ TL::rupiah($tl->nominal_kembalian) }}.</p>
                                            <x-input-error :messages="$errors->get('penerima_kembalian')" class="mt-1" />
                                        </div>
                                        {{-- Bukti --}}
                                        <div>
                                            <label for="bukti_serah_terima" class="text-xs font-semibold">Bukti serah terima kembalian <span class="text-rusak">*</span></label>
                                            <input type="file" id="bukti_serah_terima" name="bukti_serah_terima" accept="application/pdf,image/jpeg,image/png" required class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                                            <p class="mt-1 text-xs text-teks-sekunder">PDF / JPG / PNG, maks. 8 MB.</p>
                                            <x-input-error :messages="$errors->get('bukti_serah_terima')" class="mt-1" />
                                        </div>
                                        @break
                                @endswitch
                            </div>
                            {{-- Tombol simpan + peringatan kunci --}}
                            <div class="mt-4 flex flex-wrap items-center gap-3">
                                <x-primary-button onclick="return confirm('Simpan tahap ini? Setelah disimpan tidak bisa diubah lagi.')">Simpan &amp; kunci</x-primary-button>
                                <span class="text-xs text-teks-sekunder">Pastikan data benar, tahap yang disimpan terkunci.</span>
                            </div>
                        </form>
                    @elseif ($sedang)
                        {{-- Tanpa izin ubah --}}
                        <p class="mt-1 text-xs text-teks-sekunder">Menunggu diisi.</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>

    {{-- Selesai --}}
    @if ($tl->status === 'selesai')
        <p class="mt-5 rounded-xl bg-selesai-latar p-3 text-sm font-semibold text-selesai">Tindak lanjut SPA SELESAI / CLOSED pada {{ Format::tanggalJam($tl->selesai_at) }}.</p>
    @endif
</x-kartu>
