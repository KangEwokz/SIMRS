{{-- Halaman Monitoring Pekerjaan Rutin (sesuai mockup): ringkasan, checklist per shift, temuan, rekap kepatuhan --}}
@use('App\Support\Format')
@use('App\Enums\Shift')
<x-app-layout>
    {{-- Judul --}}
    <x-slot name="judul">Monitoring Pekerjaan Rutin</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Pekerjaan Rutin</x-slot>
    {{-- Aksi header --}}
    <x-slot name="aksi">
        {{-- Pilih tanggal checklist (untuk melengkapi hari sebelumnya) --}}
        <form method="GET" class="flex items-center gap-2">
            {{-- Pertahankan shift terpilih --}}
            <input type="hidden" name="shift" value="{{ $shift->value }}">
            {{-- Label --}}
            <label for="tanggal" class="text-[13px] text-teks-sekunder">Tanggal</label>
            {{-- Input tanggal, langsung dikirim saat berubah --}}
            <x-text-input id="tanggal" name="tanggal" type="date" :value="$tanggal->format('Y-m-d')" :max="Shift::tanggalUntuk()->format('Y-m-d')" onchange="this.form.submit()" />
        </form>
        {{-- Atur item checklist: grup yang boleh melihat master item checklist --}}
        @akses('master_checklist', 'lihat')
            <x-secondary-button :href="route('master.checklist-item.index')">Atur item checklist</x-secondary-button>
        @endakses
    </x-slot>

    {{-- Isi halaman ke bawah --}}
    <div class="flex flex-col gap-6">
        {{-- Kartu ringkasan (lengkap di langkah 5.3) --}}
        @includeIf('rutin::rutin._ringkasan')

        {{-- Checklist (kiri) dan temuan (kanan) --}}
        <div class="flex flex-wrap items-start gap-6">
            {{-- Kartu checklist --}}
            <section class="min-w-0 flex-[999_1_560px] rounded-xl border border-garis bg-white">
                {{-- Kepala kartu: judul tanggal + tab shift --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-garis px-5 py-4">
                    {{-- Judul, mis. "Checklist Sabtu, 7 Nov 2026" --}}
                    <h2 class="text-base font-bold">Checklist {{ $tanggal->translatedFormat('l, j M Y') }}</h2>
                    {{-- Tab shift --}}
                    <nav aria-label="Pilih shift" class="flex gap-1.5 rounded-[10px] bg-latar-tab p-1">
                        {{-- Ulangi setiap shift --}}
                        @foreach (Shift::cases() as $s)
                            {{-- Tautan tab; tanggal tetap --}}
                            <a href="{{ route('rutin.index', ['tanggal' => $tanggal->format('Y-m-d'), 'shift' => $s->value]) }}"
                               @if ($s === $shift) aria-current="page" @endif
                               class="inline-flex h-9 items-center gap-1 rounded-lg px-3.5 text-[13px] {{ $s === $shift ? 'bg-white font-semibold text-teks shadow-[0_1px_2px_rgba(22,34,43,0.12)]' : 'font-medium text-teks-menu hover:text-teks' }}">
                                {{-- Nama shift --}}
                                {{ $s->label() }}
                                {{-- Jam shift --}}
                                <span class="font-medium text-teks-sekunder">{{ $s->labelJam() }}</span>
                            </a>
                        @endforeach
                    </nav>
                </div>

                {{-- Shift belum dimulai: pemberitahuan --}}
                @unless ($sudahMulai)
                    <p class="border-b border-garis-tipis bg-antri-latar px-5 py-3 text-[13px] text-antri">Shift {{ strtolower($shift->label()) }} belum dimulai (mulai {{ $shift->mulaiPada($tanggal)->format('H.i') }}). Checklist bisa diisi setelah shift berjalan.</p>
                @endunless

                {{-- Satu baris per item checklist --}}
                @forelse ($items as $item)
                    @php
                        // Catatan item ini di shift terpilih (null kalau belum ada)
                        $c = $catatan[$item->id] ?? null;
                        // Sudah dicentang?
                        $selesai = $c && $c->status === 'selesai';
                        // Data form tersembunyi untuk centang / batal
                        $kunci = ['tanggal' => $tanggal->format('Y-m-d'), 'shift' => $shift->value, 'checklist_item_id' => $item->id];
                    @endphp
                    <div class="flex flex-wrap items-center gap-4 border-b border-garis-tipis px-5 py-[18px]">
                        {{-- Ikon status: centang hijau atau lingkaran kosong --}}
                        @if ($selesai)
                            <svg class="size-7 shrink-0" viewBox="0 0 24 24" role="img" aria-label="Selesai"><circle cx="12" cy="12" r="11" fill="#1F7A3D"></circle><path d="M7 12.5l3.2 3L17 9" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                        @else
                            <svg class="size-7 shrink-0" viewBox="0 0 24 24" role="img" aria-label="Belum"><circle cx="12" cy="12" r="10" fill="none" stroke="#9AA8B1" stroke-width="2"></circle></svg>
                        @endif

                        {{-- Nama item + keterangan --}}
                        <div class="min-w-0 flex-[1_1_260px]">
                            {{-- Nama item --}}
                            <p class="text-[15px] font-semibold">{{ $item->nama }}</p>
                            {{-- Keterangan: jam + petugas, atau belum dicek --}}
                            <p class="mt-0.5 text-[13px] text-teks-sekunder">{{ $selesai ? 'Selesai '.substr($c->jam, 0, 5).' · '.$c->petugas->nama : 'Belum dicek' }}</p>
                        </div>

                        {{-- Tombol aksi --}}
                        <div class="flex gap-2">
                            {{-- Catat temuan (langkah 5.2) --}}
                            @if (auth()->user()->boleh('rutin', 'tambah'))
                                <a href="{{ route('rutin.index', [...request()->only(['tanggal', 'shift']), 'temuan' => $item->id]) }}#form-temuan" class="inline-flex h-10 items-center rounded-lg border border-garis-input bg-white px-3.5 text-[13px] font-semibold hover:bg-latar">Catat temuan</a>
                            @endif
                            {{-- Belum selesai: tombol tandai selesai --}}
                            @if (! $selesai)
                                {{-- Hanya untuk grup yang punya izin tambah rutin --}}
                                @akses('rutin', 'tambah')
                                <form method="POST" action="{{ route('rutin.centang') }}">
                                    {{-- Token keamanan --}}
                                    @csrf
                                    {{-- Kunci item --}}
                                    @foreach ($kunci as $nama => $nilai)<input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">@endforeach
                                    {{-- Tombol tosca (mati kalau shift belum mulai) --}}
                                    <button type="submit" @disabled(! $sudahMulai) class="inline-flex h-10 items-center rounded-lg bg-aksen px-3.5 text-[13px] font-semibold text-white hover:bg-aksen-hover disabled:cursor-not-allowed disabled:opacity-50">Tandai selesai</button>
                                </form>
                                @endakses
                            @else
                                {{-- Sudah selesai: tombol batalkan --}}
                                {{-- Hanya untuk grup yang punya izin ubah rutin --}}
                                @akses('rutin', 'ubah')
                                <form method="POST" action="{{ route('rutin.batal') }}">
                                    {{-- Token keamanan --}}
                                    @csrf
                                    {{-- Method PATCH --}}
                                    @method('PATCH')
                                    {{-- Kunci item --}}
                                    @foreach ($kunci as $nama => $nilai)<input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">@endforeach
                                    {{-- Tombol putih --}}
                                    <button type="submit" class="inline-flex h-10 items-center rounded-lg border border-garis-input bg-white px-3.5 text-[13px] font-medium text-teks-menu hover:bg-latar">Batalkan</button>
                                </form>
                                @endakses
                            @endif
                        </div>
                    </div>
                @empty
                    {{-- Belum ada item aktif --}}
                    <p class="px-5 py-6 text-sm text-teks-sekunder">Belum ada item checklist aktif.</p>
                @endforelse

                {{-- Catatan bawah --}}
                <p class="px-5 py-3.5 text-[13px] text-teks-sekunder">Item checklist diatur Admin di Master Data. Jam tercatat otomatis saat ditandai selesai.</p>
            </section>

            {{-- Panel temuan (langkah 5.2) --}}
            @includeIf('rutin::rutin._temuan')
        </div>

        {{-- Grid kepatuhan 7 hari (langkah 5.3) --}}
        @includeIf('rutin::rutin._kepatuhan')
    </div>
</x-app-layout>
