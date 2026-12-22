{{-- Form tambah / ubah catatan Server Visitor (11 data kunjungan ruang server).
     Variabel dari ServerVisitorController: $visitor, $daftarKategori, $daftarPetugas, $daftarUnit --}}
<x-app-layout>
    {{-- Judul halaman --}}
    <x-slot name="judul">{{ $visitor->exists ? 'Ubah Server Visitor' : 'Catat Server Visitor' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">
        <a href="{{ route('server-visitor.index') }}" class="hover:text-aksen hover:underline">Server Visitor</a> › {{ $visitor->exists ? 'Ubah' : 'Catat Baru' }}
    </x-slot>

    {{-- Tombol hapus saat mode ubah --}}
    @if ($visitor->exists)
        @akses('server_visitor', 'hapus')
            <x-slot name="aksi">
                <form method="POST" action="{{ route('server-visitor.destroy', $visitor) }}" onsubmit="return confirm(@js('Hapus catatan kunjungan '.$visitor->nama_pengunjung.'?'))">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>Hapus</x-danger-button>
                </form>
            </x-slot>
        @endakses
    @endif

    <x-kartu class="max-w-3xl sm:p-8">
        <form method="POST" action="{{ $visitor->exists ? route('server-visitor.update', $visitor) : route('server-visitor.store') }}" class="space-y-5">
            @csrf
            @if ($visitor->exists)
                @method('PUT')
            @endif

            {{-- Identitas pengunjung: Nama Pengunjung & Kategori --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <x-isian label="Nama Pengunjung" name="nama_pengunjung" :value="old('nama_pengunjung', $visitor->nama_pengunjung)" required maxlength="150" autofocus placeholder="Nama lengkap pengunjung" />

                <x-isian-pilihan label="Kategori" name="kategori" required>
                    @foreach ($daftarKategori as $k)
                        <option value="{{ $k->value }}" @selected(old('kategori', $visitor->kategori?->value) === $k->value)>{{ $k->label() }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Instansi / Unit & Pendamping IT --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-isian label="Instansi atau Unit" name="instansi_unit" :value="old('instansi_unit', $visitor->instansi_unit)" required maxlength="150" list="daftar-unit-saran" placeholder="mis. Unit Farmasi / PT Telkom Indonesia" petunjuk="Ketik nama instansi luar atau pilih dari saran unit RS." />
                    <datalist id="daftar-unit-saran">
                        @foreach ($daftarUnit as $namaUnit)
                            <option value="{{ $namaUnit }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <x-isian-pilihan label="Pendamping (Nama Petugas IT)" name="petugas_id" required>
                    <option value="">— Pilih petugas IT —</option>
                    @foreach ($daftarPetugas as $p)
                        <option value="{{ $p->id }}" @selected((string) old('petugas_id', $visitor->petugas_id) === (string) $p->id)>{{ $p->nama }}</option>
                    @endforeach
                </x-isian-pilihan>
            </div>

            {{-- Kontak & Identitas: No. HP & No. KTP / NIP --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <x-isian label="No. HP" name="no_hp" :value="old('no_hp', $visitor->no_hp)" required maxlength="30" placeholder="mis. 0812xxxxxxxx" />
                <x-isian label="No. KTP / NIP" name="no_identitas" :value="old('no_identitas', $visitor->no_identitas)" required maxlength="50" placeholder="NIK KTP (Eksternal) atau NIP (Internal)" />
            </div>

            {{-- Keperluan --}}
            <div>
                <x-input-label for="keperluan">Keperluan <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                <x-textarea id="keperluan" name="keperluan" rows="3" required maxlength="2000" placeholder="Jelaskan tujuan/aktivitas di ruang server…" class="mt-1">{{ old('keperluan', $visitor->keperluan) }}</x-textarea>
                <x-input-error :messages="$errors->get('keperluan')" class="mt-2" />
            </div>

            {{-- Waktu Masuk (In) --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <x-isian label="Tanggal In" name="tanggal_in" type="date" :value="old('tanggal_in', $visitor->tanggal_in?->format('Y-m-d'))" required />
                <x-isian label="Pukul In (WIB)" name="pukul_in" type="time" :value="old('pukul_in', $visitor->pukul_in ? substr((string) $visitor->pukul_in, 0, 5) : '')" required />
            </div>

            {{-- Waktu Keluar (Out) — boleh dikosongkan dulu jika masih di ruang server --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <x-isian label="Tanggal Out" name="tanggal_out" type="date" :value="old('tanggal_out', $visitor->tanggal_out?->format('Y-m-d'))" petunjuk="Boleh dikosongkan jika pengunjung masih di ruang server." />
                <x-isian label="Pukul Out (WIB)" name="pukul_out" type="time" :value="old('pukul_out', $visitor->pukul_out ? substr((string) $visitor->pukul_out, 0, 5) : '')" petunjuk="Wajib diisi bersama Tanggal Out." />
            </div>

            {{-- Tombol simpan & batal --}}
            <div class="flex items-center gap-3 pt-2">
                <x-primary-button>{{ $visitor->exists ? 'Simpan Perubahan' : 'Simpan' }}</x-primary-button>
                <x-secondary-button :href="route('server-visitor.index')">Batal</x-secondary-button>
            </div>
        </form>
    </x-kartu>
</x-app-layout>
