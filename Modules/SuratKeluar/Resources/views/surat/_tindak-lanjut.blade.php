{{-- Tindak Lanjut SPA (7 Des 2026): tracking timeline + checklist. Hanya untuk jenis surat yang pakai_tindak_lanjut (Pengajuan Anggaran).
     Variabel: $surat (relasi tindakLanjut.log.pencatat sudah di-load). Tahap selesai = terkunci, hanya tahap aktif yang punya form. --}}
@use('App\Support\Format')
@use('Modules\SuratKeluar\Models\SuratKeluarTindakLanjut', 'TL')
@use('Modules\SuratKeluar\Models\SuratKeluarTindakLanjutFollowUp', 'FU')
@php
    // Baris tindak lanjut (objek kosong kalau belum ada tahap yang diisi)
    $tl = $surat->tindakLanjut ?? new TL(['status' => 'proses']);
    // Tahap aktif (null = selesai)
    $aktif = $tl->tahapAktif();
    // Status saat ini [label, warna]
    [$labelStatus, $warnaStatus] = $tl->statusLabel();
    // Jumlah tahap dihitung (serah terima dilewati / tahap sesudah ditutup di PT tidak dihitung)
    $semuaTahap = collect(array_keys(TL::TAHAP))->reject(fn ($k) => ($k === 'serah_terima' && $tl->serahTerimaDilewati()) || $tl->tidakDilanjutkan($k));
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
    // Riwayat follow up (terbaru di atas)
    $riwayatFollowUp = $tl->exists ? $tl->followUp : collect();
    // Galat form follow up (kantong terpisah)
    $galatFu = $errors->getBag('followUp');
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
                // Tidak dilanjutkan (tracking ditutup di PT: Tidak realisasi / Menggantung)
                $tidakLanjut = $tl->tidakDilanjutkan($kunci);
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
                    <span class="absolute left-[13px] top-7 h-full w-0.5 {{ $selesai && ! ($kunci === 'estimasi' && $tl->ditutupDiPt()) ? 'bg-selesai' : 'bg-garis' }}" aria-hidden="true"></span>
                @endunless
                {{-- Bulatan status (checklist) --}}
                <span class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold
                    {{ $selesai ? 'bg-selesai text-white' : ($sedang ? 'bg-aksen text-white ring-4 ring-aksen-tint' : ($tidakLanjut ? 'border-2 border-dashed border-garis bg-latar text-teks-sekunder' : 'border-2 border-garis bg-white text-teks-sekunder')) }}">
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
                    {{-- Tahap sesudah tracking ditutup di PT --}}
                    @if ($tidakLanjut)
                        <p class="mt-0.5 text-xs text-teks-sekunder">Tidak dilanjutkan ({{ TL::STATUS_PT[$tl->status_pt][0] }}).</p>
                    @endif

                    {{-- ===== Nilai tahap yang sudah diisi (Proses menunggu realisasi juga ditampilkan) ===== --}}
                    @if ($selesai || ($kunci === 'estimasi' && $tl->status_pt === 'proses'))
                        <div class="mt-1 text-sm">
                            @switch($kunci)
                                @case('kirim_logistik') @case('kirim_keuangan') @case('kirim_pt')
                                    {{-- Waktu kirim --}}
                                    <span class="tabular-nums">{{ Format::tanggalJam($tl->{$kunci.'_at'}) }}</span>
                                    @break
                                @case('estimasi')
                                    {{-- Status di PT --}}
                                    <x-badge :warna="TL::STATUS_PT[$tl->status_pt][1]">{{ TL::STATUS_PT[$tl->status_pt][0] }}</x-badge>
                                    {{-- Estimasi (kalau diisi); sudah lewat & masih proses = merah berkedip --}}
                                    @if ($tl->estimasi_realisasi)
                                        · Estimasi realisasi
                                        @if ($tl->lewatEstimasi())
                                            <span class="inline-flex animate-kedip items-center gap-1 rounded-md bg-rusak-latar px-1.5 py-0.5 font-bold tabular-nums text-rusak">{{ Format::tanggal($tl->estimasi_realisasi) }} · lewat {{ (int) $tl->estimasi_realisasi->diffInDays(today()) }} hari</span>
                                        @else
                                            <span class="tabular-nums font-semibold">{{ Format::tanggal($tl->estimasi_realisasi) }}</span>
                                        @endif
                                    @endif
                                    {{-- Sumber informasi tidak realisasi --}}
                                    @if ($tl->info_dari)
                                        · Info dari <span class="font-semibold">{{ TL::INFO_DARI[$tl->info_dari] ?? $tl->info_dari }}</span>
                                    @endif
                                    {{-- Keterangan --}}
                                    @if ($tl->status_pt_catatan)<div class="mt-1 whitespace-pre-line text-xs text-teks-sekunder">{{ $tl->status_pt_catatan }}</div>@endif
                                    {{-- Riwayat follow up --}}
                                    @if ($riwayatFollowUp->isNotEmpty())
                                        <div class="mt-3 rounded-[10px] border border-garis bg-white">
                                            <p class="border-b border-garis px-3 py-2 text-xs font-bold uppercase tracking-wide text-teks-sekunder">Riwayat follow up ({{ $riwayatFollowUp->count() }})</p>
                                            <ul class="divide-y divide-garis">
                                                @foreach ($riwayatFollowUp as $fu)
                                                    <li class="px-3 py-2 text-xs">
                                                        {{-- Waktu, tujuan, hasil --}}
                                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                                            <span class="font-semibold tabular-nums">{{ Format::tanggalJam($fu->follow_up_at) }}</span>
                                                            <span>ke {{ TL::INFO_DARI[$fu->ke] ?? $fu->ke }}</span>
                                                            <x-badge :warna="FU::HASIL[$fu->hasil][1]">{{ FU::HASIL[$fu->hasil][0] }}</x-badge>
                                                            {{-- Estimasi lama → baru --}}
                                                            @if ($fu->estimasi_baru)
                                                                <span class="tabular-nums text-teks-sekunder">estimasi {{ Format::tanggal($fu->estimasi_lama) }} → <span class="font-semibold text-teks">{{ Format::tanggal($fu->estimasi_baru) }}</span></span>
                                                            @endif
                                                            {{-- Bukti --}}
                                                            @if ($fu->bukti)
                                                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($fu->bukti) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">Bukti</a>
                                                            @endif
                                                        </div>
                                                        {{-- Keterangan --}}
                                                        @if ($fu->keterangan)<div class="mt-0.5 whitespace-pre-line text-teks-sekunder">{{ $fu->keterangan }}</div>@endif
                                                        {{-- Pencatat --}}
                                                        <div class="mt-0.5 text-[11px] text-teks-sekunder">Dicatat {{ $fu->pencatat?->name }}</div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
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
                                    <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($tl->bukti_invoice) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">Bukti invoice</a>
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
                                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($tl->bukti_serah_terima) }}" target="_blank" rel="noopener" class="font-semibold text-aksen hover:underline">Bukti serah terima</a>
                                    @endif
                                    @break
                            @endswitch
                        </div>
                        {{-- Dicatat oleh --}}
                        @if ($log)
                            <p class="mt-0.5 text-[11px] text-teks-sekunder">Dicatat {{ $log->pencatat?->name }} · {{ Format::tanggalJam($log->created_at) }}</p>
                        @endif
                    @endif

                    {{-- ===== Follow Up: estimasi realisasi lewat & belum ada kepastian ===== --}}
                    @if ($kunci === 'estimasi' && $tl->lewatEstimasi() && $bolehUbah)
                        <div class="mt-3" x-data="{ buka: @js($galatFu->any()), hasil: @js(old('hasil', '')) }">
                            {{-- Peringatan + tombol --}}
                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-rusak/30 bg-rusak-latar p-3">
                                <p class="flex-1 text-sm text-rusak"><span class="font-bold">Tanggal estimasi realisasi sudah lewat</span> dan belum ada kepastian. Lakukan follow up ke Logistik Umum / Keuangan.</p>
                                <button type="button" x-on:click="buka = ! buka" class="inline-flex h-10 items-center gap-2 rounded-[10px] bg-rusak px-4 text-sm font-semibold text-white hover:opacity-90">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>
                                    Follow Up
                                </button>
                            </div>
                            {{-- Form follow up --}}
                            <form method="POST" action="{{ route('surat-keluar.follow-up', $surat) }}" enctype="multipart/form-data" x-show="buka" x-cloak
                                  class="mt-3 rounded-xl border border-garis bg-latar/60 p-4">
                                {{-- Token keamanan --}}
                                @csrf
                                <p class="mb-3 text-sm font-bold">Follow up</p>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    {{-- Tujuan follow up --}}
                                    <div class="sm:col-span-2">
                                        <span class="text-xs font-semibold">Follow up ke <span class="text-rusak">*</span></span>
                                        <div class="mt-2 flex gap-5 text-sm">
                                            @foreach (TL::INFO_DARI as $nilai => $labelKe)
                                                <label class="inline-flex items-center gap-2"><input type="radio" name="ke" value="{{ $nilai }}" required class="text-aksen focus:ring-aksen" @checked(old('ke') === $nilai)> {{ $labelKe }}</label>
                                            @endforeach
                                        </div>
                                        <x-input-error :messages="$galatFu->get('ke')" class="mt-1" />
                                    </div>
                                    {{-- Tanggal (opsional) --}}
                                    <div>
                                        <label for="fu-tanggal" class="text-xs font-semibold">Tanggal follow up</label>
                                        <input type="date" id="fu-tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="mt-1 {{ $kelasInput }}">
                                        <x-input-error :messages="$galatFu->get('tanggal')" class="mt-1" />
                                    </div>
                                    {{-- Jam (opsional) --}}
                                    <div>
                                        <label for="fu-jam" class="text-xs font-semibold">Jam follow up</label>
                                        <input type="time" id="fu-jam" name="jam" value="{{ old('jam', now()->format('H:i')) }}" class="mt-1 {{ $kelasInput }}">
                                        <x-input-error :messages="$galatFu->get('jam')" class="mt-1" />
                                    </div>
                                    {{-- Bukti (opsional) --}}
                                    <div class="sm:col-span-2">
                                        <label for="fu-bukti" class="text-xs font-semibold">Bukti follow up (jika ada)</label>
                                        <input type="file" id="fu-bukti" name="bukti" accept="application/pdf,image/jpeg,image/png" class="mt-1 block w-full text-sm file:mr-3 file:rounded-[10px] file:border file:border-garis file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-semibold">
                                        <p class="mt-1 text-xs text-teks-sekunder">Opsional. PDF / JPG / PNG, maks. {{ \App\Support\Unggahan::mb('scan') }} MB (mis. tangkapan layar chat, memo).</p>
                                        <x-input-error :messages="$galatFu->get('bukti')" class="mt-1" />
                                    </div>
                                    {{-- Hasil follow up --}}
                                    <div class="sm:col-span-2">
                                        <span class="text-xs font-semibold">Hasil follow up <span class="text-rusak">*</span></span>
                                        <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                                            @foreach (FU::HASIL as $nilai => [$labelHasil])
                                                <label class="inline-flex items-center gap-2"><input type="radio" name="hasil" value="{{ $nilai }}" x-model="hasil" required class="text-aksen focus:ring-aksen"> {{ $labelHasil }}</label>
                                            @endforeach
                                        </div>
                                        <x-input-error :messages="$galatFu->get('hasil')" class="mt-1" />
                                        {{-- Penjelasan hasil tidak realisasi --}}
                                        <p class="mt-1 text-xs text-rusak" x-show="hasil === 'tidak_realisasi'" x-cloak>Status di PT otomatis menjadi <strong>Tidak realisasi</strong> (info dari tujuan follow up) dan tracking SELESAI / CLOSED.</p>
                                    </div>
                                    {{-- Tanggal estimasi baru: wajib kalau diperpanjang --}}
                                    <div x-show="hasil === 'perpanjang'" x-cloak>
                                        <label for="fu-estimasi" class="text-xs font-semibold">Tanggal estimasi realisasi baru <span class="text-rusak">*</span></label>
                                        <input type="date" id="fu-estimasi" name="estimasi_baru" value="{{ old('estimasi_baru') }}" x-bind:required="hasil === 'perpanjang'" x-bind:disabled="hasil !== 'perpanjang'" class="mt-1 {{ $kelasInput }}">
                                        <p class="mt-1 text-xs text-teks-sekunder">Estimasi lama {{ Format::tanggal($tl->estimasi_realisasi) }} tetap tersimpan di riwayat.</p>
                                        <x-input-error :messages="$galatFu->get('estimasi_baru')" class="mt-1" />
                                    </div>
                                    {{-- Keterangan --}}
                                    <div class="sm:col-span-2">
                                        <label for="fu-keterangan" class="text-xs font-semibold">Keterangan</label>
                                        <textarea id="fu-keterangan" name="keterangan" rows="2" maxlength="1000" class="mt-1 {{ $kelasInput }}" placeholder="mis. kata Keuangan menunggu dana dari PT minggu depan">{{ old('keterangan') }}</textarea>
                                        <x-input-error :messages="$galatFu->get('keterangan')" class="mt-1" />
                                    </div>
                                </div>
                                {{-- Tombol simpan --}}
                                <div class="mt-4 flex flex-wrap items-center gap-3">
                                    <x-primary-button>Simpan follow up</x-primary-button>
                                    <button type="button" x-on:click="buka = false" class="text-sm font-semibold text-teks-sekunder hover:text-teks">Batal</button>
                                </div>
                            </form>
                        </div>
                    @endif

                    {{-- ===== Form tahap aktif ===== --}}
                    @if ($sedang && $bolehUbah)
                        <form method="POST" action="{{ route('surat-keluar.tindak-lanjut', [$surat, $kunci]) }}" enctype="multipart/form-data"
                              class="mt-3 rounded-xl border border-garis bg-latar/60 p-4" x-data="{ sesuai: @js(old('cair_sesuai', 'sesuai')), statusPt: @js(old('status_pt', $tl->status_pt === 'proses' ? 'proses' : '')) }">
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
                                        {{-- Status di PT: 4 pilihan --}}
                                        <div class="sm:col-span-2">
                                            <span class="text-xs font-semibold">Status di PT <span class="text-rusak">*</span></span>
                                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                                @foreach (TL::STATUS_PT as $nilai => [$labelPt, $warnaPt, $ketPt])
                                                    {{-- Satu pilihan + penjelasan singkat --}}
                                                    <label class="flex cursor-pointer gap-2 rounded-[10px] border bg-white p-3 text-sm"
                                                           x-bind:class="statusPt === @js($nilai) ? 'border-aksen ring-1 ring-aksen' : 'border-garis'">
                                                        <input type="radio" name="status_pt" value="{{ $nilai }}" x-model="statusPt" required class="mt-0.5 text-aksen focus:ring-aksen">
                                                        <span><span class="font-semibold">{{ $labelPt }}</span><span class="mt-0.5 block text-xs text-teks-sekunder">{{ $ketPt }}</span></span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <x-input-error :messages="$errors->get('status_pt')" class="mt-1" />
                                        </div>
                                        {{-- Tanggal estimasi: wajib untuk Proses & Realisasi --}}
                                        <div x-show="statusPt === 'proses' || statusPt === 'realisasi'" x-cloak>
                                            <label for="estimasi_realisasi" class="text-xs font-semibold">Tanggal estimasi realisasi <span class="text-rusak">*</span></label>
                                            <input type="date" id="estimasi_realisasi" name="estimasi_realisasi" value="{{ old('estimasi_realisasi', $tl->estimasi_realisasi?->toDateString()) }}" x-bind:required="statusPt === 'proses' || statusPt === 'realisasi'" x-bind:disabled="!(statusPt === 'proses' || statusPt === 'realisasi')" class="mt-1 {{ $kelasInput }}">
                                            <x-input-error :messages="$errors->get('estimasi_realisasi')" class="mt-1" />
                                        </div>
                                        {{-- Sumber informasi: wajib untuk Tidak realisasi --}}
                                        <div x-show="statusPt === 'tidak_realisasi'" x-cloak>
                                            <span class="text-xs font-semibold">Informasi tidak realisasi dari <span class="text-rusak">*</span></span>
                                            <div class="mt-2 flex gap-5 text-sm">
                                                @foreach (TL::INFO_DARI as $nilai => $labelInfo)
                                                    <label class="inline-flex items-center gap-2"><input type="radio" name="info_dari" value="{{ $nilai }}" x-bind:required="statusPt === 'tidak_realisasi'" class="text-aksen focus:ring-aksen" @checked(old('info_dari') === $nilai)> {{ $labelInfo }}</label>
                                                @endforeach
                                            </div>
                                            <x-input-error :messages="$errors->get('info_dari')" class="mt-1" />
                                        </div>
                                        {{-- Keterangan (opsional) --}}
                                        <div class="sm:col-span-2" x-show="statusPt !== ''" x-cloak>
                                            <label for="status_pt_catatan" class="text-xs font-semibold">Keterangan</label>
                                            <textarea id="status_pt_catatan" name="status_pt_catatan" rows="2" maxlength="1000" class="mt-1 {{ $kelasInput }}" placeholder="mis. isi informasi / alasan, nama pemberi informasi">{{ old('status_pt_catatan', $tl->status_pt_catatan) }}</textarea>
                                            <x-input-error :messages="$errors->get('status_pt_catatan')" class="mt-1" />
                                        </div>
                                        {{-- Penjelasan --}}
                                        <p class="text-xs text-teks-sekunder sm:col-span-2"><strong>Proses menunggu realisasi</strong> masih bisa diperbarui. <strong>Realisasi</strong> lanjut ke pencairan. <strong>Tidak realisasi</strong> dan <strong>Menggantung</strong> langsung menutup tracking (SELESAI / CLOSED).</p>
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
                                            <p class="mt-1 text-xs text-teks-sekunder">PDF / JPG / PNG, maks. {{ \App\Support\Unggahan::mb('scan') }} MB.</p>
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
                                            <p class="mt-1 text-xs text-teks-sekunder">PDF / JPG / PNG, maks. {{ \App\Support\Unggahan::mb('scan') }} MB.</p>
                                            <x-input-error :messages="$errors->get('bukti_serah_terima')" class="mt-1" />
                                        </div>
                                        @break
                                @endswitch
                            </div>
                            {{-- Tombol simpan + peringatan kunci --}}
                            <div class="mt-4 flex flex-wrap items-center gap-3">
                                <x-primary-button onclick="return confirm(@js($kunci === 'estimasi' ? 'Simpan status di PT? Proses menunggu realisasi masih bisa diperbarui; Realisasi / Tidak realisasi / Menggantung langsung terkunci.' : 'Simpan tahap ini? Setelah disimpan tidak bisa diubah lagi.'))">Simpan &amp; kunci</x-primary-button>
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
        @if ($tl->ditutupDiPt())
            {{-- Ditutup di PT --}}
            <p class="mt-5 rounded-xl p-3 text-sm font-semibold {{ $tl->status_pt === 'tidak_realisasi' ? 'bg-rusak-latar text-rusak' : 'bg-antri-latar text-antri' }}">Tindak lanjut SPA SELESAI / CLOSED pada {{ Format::tanggalJam($tl->selesai_at) }} · {{ TL::STATUS_PT[$tl->status_pt][0] }}{{ $tl->info_dari ? ' (info dari '.(TL::INFO_DARI[$tl->info_dari] ?? $tl->info_dari).')' : '' }}.</p>
        @else
            {{-- Selesai lengkap --}}
            <p class="mt-5 rounded-xl bg-selesai-latar p-3 text-sm font-semibold text-selesai">Tindak lanjut SPA SELESAI / CLOSED pada {{ Format::tanggalJam($tl->selesai_at) }}.</p>
        @endif
    @endif
</x-kartu>
