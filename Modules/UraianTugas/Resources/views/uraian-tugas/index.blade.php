{{-- Daftar Uraian Tugas / JOBDESK (kelompok Pekerjaan). Variabel: $tab ('jobdesk'|'sdm'), $daftar, $daftarSdm, $daftarTahun --}}
@use('App\Support\Format')
<x-app-layout>
    {{-- Judul besar di header --}}
    <x-slot name="judul">Uraian Tugas / Jobdesk</x-slot>
    {{-- Breadcrumb di atas judul --}}
    <x-slot name="breadcrumb">Pekerjaan › Uraian Tugas / Jobdesk</x-slot>
    {{-- Tombol aksi di kanan header --}}
    <x-slot name="aksi">
        {{-- Tambah Uraian Tugas --}}
        @akses('uraian_tugas', 'tambah')
            <x-primary-button :href="route('uraian-tugas.create')">+ Tambah Uraian Tugas</x-primary-button>
        @endakses
    </x-slot>

    {{-- Kartu berisi tab, filter, tabel, dan pagination --}}
    <x-kartu :padding="false">
        {{-- Tab tampilan: Per Jobdesk (bawaan) & Per SDM --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-garis px-4 pt-3">
            @php
                $queryFilter = array_filter([
                    'cari' => request('cari'),
                    'tahun' => request('tahun'),
                ], fn ($v) => $v !== null && $v !== '');
            @endphp
            <a href="{{ route('uraian-tugas.index', $queryFilter) }}"
               class="-mb-px border-b-2 px-3 py-2.5 text-sm font-semibold transition {{ $tab === 'jobdesk' ? 'border-aksen text-aksen' : 'border-transparent text-teks-sekunder hover:text-teks' }}">
                Per Jobdesk
            </a>
            <a href="{{ route('uraian-tugas.index', ['tab' => 'sdm'] + $queryFilter) }}"
               class="-mb-px border-b-2 px-3 py-2.5 text-sm font-semibold transition {{ $tab === 'sdm' ? 'border-aksen text-aksen' : 'border-transparent text-teks-sekunder hover:text-teks' }}">
                Per SDM
            </a>
        </div>

        {{-- Filter (form GET supaya bisa di-bookmark) --}}
        <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-garis p-4">
            {{-- Pertahankan tab aktif saat filter diterapkan --}}
            @if ($tab === 'sdm')
                <input type="hidden" name="tab" value="sdm">
            @endif
            {{-- Kotak cari --}}
            <div class="min-w-[220px] flex-1">
                {{-- Label untuk pembaca layar --}}
                <label for="cari" class="sr-only">Cari</label>
                {{-- Input cari --}}
                <x-text-input id="cari" name="cari" type="search" :value="request('cari')"
                    :placeholder="$tab === 'sdm' ? 'Cari nama SDM, jabatan TTD, nama jobdesk, atau nomor dokumen…' : 'Cari nama jobdesk, nomor dokumen, atau nama SDM pemegang…'"
                    class="w-full" />
            </div>
            {{-- Filter tahun nomor --}}
            <div>
                {{-- Label untuk pembaca layar --}}
                <label for="tahun" class="sr-only">Tahun</label>
                {{-- Dropdown tahun --}}
                <x-select id="tahun" name="tahun">
                    {{-- Semua tahun (bawaan) --}}
                    <option value="">Semua tahun</option>
                    {{-- Satu pilihan per tahun --}}
                    @foreach ($daftarTahun as $t)
                        <option value="{{ $t }}" @selected(request('tahun') == $t)>{{ $t }}</option>
                    @endforeach
                </x-select>
            </div>
            {{-- Terapkan --}}
            <x-secondary-button type="submit">Terapkan</x-secondary-button>
            {{-- Reset, hanya kalau ada filter --}}
            @if (request()->hasAny(['cari', 'tahun']))
                <a href="{{ route('uraian-tugas.index', $tab === 'sdm' ? ['tab' => 'sdm'] : []) }}" class="inline-flex h-11 items-center text-sm font-semibold text-aksen hover:underline">Reset</a>
            @endif
        </form>

        @if ($tab === 'sdm')
            {{-- ===== TAB PER SDM: lihat semua jobdesk yang dipegang masing-masing SDM (termasuk Kepala Unit) ===== --}}
            <x-tabel>
                <x-slot name="kepala">
                    <th class="w-12">No.</th>
                    <th>Nama SDM</th>
                    <th>Sumber</th>
                    <th>Uraian Tugas / Jobdesk yang Dipegang</th>
                </x-slot>

                @forelse ($daftarSdm as $sdm)
                    <tr>
                        <td class="align-top tabular-nums text-teks-sekunder">{{ $loop->iteration }}</td>
                        <td class="align-top">
                            <div class="font-semibold text-teks">{{ $sdm['nama'] }}</div>
                            @if ($sdm['kode_petugas'])
                                <div class="font-mono text-xs text-teks-sekunder">{{ $sdm['kode_petugas'] }}</div>
                            @endif
                            <div class="mt-1 text-xs text-teks-sekunder">{{ $sdm['item']->count() }} jobdesk</div>
                        </td>
                        <td class="align-top">
                            <x-badge :warna="$sdm['warna_sumber']">{{ $sdm['sumber'] }}</x-badge>
                        </td>
                        <td class="align-top">
                            <div class="divide-y divide-garis">
                                @foreach ($sdm['item'] as $p)
                                    <div class="flex flex-wrap items-center justify-between gap-2 py-2 first:pt-0 last:pb-0">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <a href="{{ route('uraian-tugas.show', $p->uraianTugas) }}" class="font-semibold text-aksen hover:underline">
                                                    {{ $p->uraianTugas->nama_jabatan }}
                                                </a>
                                                <x-badge :warna="$p->punyaScan() ? 'selesai' : 'rusak'">
                                                    {{ $p->punyaScan() ? 'Berkas TTD Ada' : 'Belum Upload' }}
                                                </x-badge>
                                            </div>
                                            <div class="text-xs text-teks-sekunder">
                                                <span class="font-mono">{{ $p->uraianTugas->nomor }}</span>
                                                · TTD: {{ $p->jabatan }}
                                            </div>
                                        </div>
                                        <div class="inline-flex flex-wrap items-center gap-3 whitespace-nowrap">
                                            @if ($p->punyaScan())
                                                <a href="{{ route('uraian-tugas.pemegang.scan.lihat', [$p->uraianTugas, $p]) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-selesai hover:underline">Lihat Berkas</a>
                                                @akses('uraian_tugas', 'ubah')
                                                    <a href="{{ route('uraian-tugas.show', $p->uraianTugas) }}#sdm-{{ $p->id }}" class="text-sm font-semibold text-aksen hover:underline">Ganti Berkas</a>
                                                @endakses
                                            @else
                                                @akses('uraian_tugas', 'ubah')
                                                    <a href="{{ route('uraian-tugas.show', $p->uraianTugas) }}#sdm-{{ $p->id }}" class="text-sm font-semibold text-aksen hover:underline">Upload Berkas</a>
                                                @endakses
                                            @endif
                                            @akses('uraian_tugas', 'cetak')
                                                <a href="{{ route('uraian-tugas.pdf', [$p->uraianTugas, 'pemegang' => $p->id]) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-aksen hover:underline">PDF</a>
                                            @endakses
                                            @akses('uraian_tugas', 'ekspor')
                                                <a href="{{ route('uraian-tugas.word', [$p->uraianTugas, 'pemegang' => $p->id]) }}" class="text-sm font-semibold text-aksen hover:underline">Word</a>
                                            @endakses
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-10 text-center text-teks-sekunder">Belum ada SDM yang ditugaskan pada Uraian Tugas / Jobdesk.</td></tr>
                @endforelse
            </x-tabel>
        @else
            {{-- ===== TAB PER JOBDESK (bawaan): 1 baris = 1 dokumen master + daftar SDM pemegangnya ===== --}}
            <x-tabel>
                {{-- Judul kolom --}}
                <x-slot name="kepala">
                    <th class="w-12">No.</th>
                    <th>Nama Uraian Tugas / Jobdesk</th>
                    <th>No. Dokumen</th>
                    <th>Pemegang Jabatan (SDM)</th>
                    <th>Berkas TTD &amp; Cap Basah</th>
                    <th>Tanggal</th>
                    <th class="text-right">Hal.</th>
                    <th class="text-right">Aksi</th>
                </x-slot>

                {{-- Satu baris per Uraian Tugas --}}
                @forelse ($daftar as $d)
                    @php
                        $jumlahSdm = $d->pemegang->count();
                        $jumlahScan = $d->pemegang->filter(fn ($p) => $p->punyaScan())->count();
                    @endphp
                    <tr>
                        {{-- Nomor baris lintas halaman --}}
                        <td class="tabular-nums text-teks-sekunder">{{ $daftar->firstItem() + $loop->index }}</td>
                        {{-- Nama jabatan (tautan ke detail) + judul dokumen --}}
                        <td class="max-w-md">
                            <a href="{{ route('uraian-tugas.show', $d) }}" class="font-semibold text-aksen hover:underline">{{ $d->nama_jabatan }}</a>
                            <div class="text-xs text-teks-sekunder">{{ $d->judul }} · {{ $d->lokasi_perusahaan }}</div>
                        </td>
                        {{-- Nomor dokumen --}}
                        <td class="whitespace-nowrap font-mono text-xs tabular-nums">{{ $d->nomor }}</td>
                        {{-- Daftar SDM pemegang jabatan --}}
                        <td>
                            @if ($jumlahSdm === 0)
                                <span class="text-xs text-teks-sekunder">Belum ada SDM</span>
                            @elseif ($jumlahSdm === 1)
                                @php $satu = $d->pemegang->first(); @endphp
                                <div>{{ $satu->nama }}</div>
                                <div class="text-xs text-teks-sekunder">{{ $satu->jabatan }}</div>
                            @else
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-badge warna="aksen">{{ $jumlahSdm }} SDM</x-badge>
                                    @foreach ($d->pemegang->take(3) as $p)
                                        <span class="rounded-md bg-latar px-2 py-0.5 text-xs text-teks">{{ $p->nama }}</span>
                                    @endforeach
                                    @if ($jumlahSdm > 3)
                                        <span class="text-xs text-teks-sekunder">+{{ $jumlahSdm - 3 }} lainnya</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        {{-- Kelengkapan berkas copy TTD & cap basah per SDM --}}
                        <td class="whitespace-nowrap">
                            @if ($jumlahSdm === 0)
                                <span class="text-xs text-teks-sekunder">—</span>
                            @else
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge :warna="$jumlahScan === $jumlahSdm ? 'selesai' : ($jumlahScan > 0 ? 'antri' : 'rusak')">
                                        {{ $jumlahScan }}/{{ $jumlahSdm }}
                                    </x-badge>
                                    @akses('uraian_tugas', 'ubah')
                                        <a href="{{ route('uraian-tugas.show', $d) }}#pemegang-sdm" class="text-xs font-semibold text-aksen hover:underline">
                                            {{ $jumlahScan === $jumlahSdm ? 'Kelola' : 'Upload Berkas' }}
                                        </a>
                                    @endakses
                                </div>
                            @endif
                        </td>
                        {{-- Tanggal dokumen --}}
                        <td class="whitespace-nowrap tabular-nums text-teks-sekunder">{{ Format::tanggal($d->created_at) }}</td>
                        {{-- Jumlah halaman --}}
                        <td class="text-right tabular-nums">{{ $d->jumlah_halaman ?? '—' }}</td>
                        {{-- Aksi --}}
                        <td class="whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-3">
                                @if ($jumlahSdm > 1)
                                    <a href="{{ route('uraian-tugas.show', $d) }}" class="text-sm font-semibold text-aksen hover:underline">Detail &amp; Cetak</a>
                                @else
                                    {{-- Cetak PDF --}}
                                    @akses('uraian_tugas', 'cetak')
                                        <a href="{{ route('uraian-tugas.pdf', $d) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-aksen hover:underline">PDF</a>
                                    @endakses
                                    {{-- Unduh Word --}}
                                    @akses('uraian_tugas', 'ekspor')
                                        <a href="{{ route('uraian-tugas.word', $d) }}" class="text-sm font-semibold text-aksen hover:underline">Word</a>
                                    @endakses
                                @endif
                                {{-- Ubah --}}
                                @akses('uraian_tugas', 'ubah')
                                    <a href="{{ route('uraian-tugas.edit', $d) }}" class="text-sm font-semibold text-aksen hover:underline">Ubah</a>
                                @endakses
                            </div>
                        </td>
                    </tr>
                @empty
                    {{-- Pesan kalau belum ada data --}}
                    <tr><td colspan="8" class="py-10 text-center text-teks-sekunder">Belum ada Uraian Tugas / Jobdesk.</td></tr>
                @endforelse
            </x-tabel>

            {{-- Info jumlah data + nomor halaman --}}
            <div class="border-t border-garis p-4">{{ $daftar->links() }}</div>
        @endif
    </x-kartu>
</x-app-layout>
