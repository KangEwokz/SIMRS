{{-- Form tambah / ubah Rekapitulasi Jadwal Kerja. Variabel: $jadwalKerja, $daftarSdm, $daftarJenis --}}
<x-app-layout>
    {{-- Judul berubah sesuai mode --}}
    <x-slot name="judul">{{ $jadwalKerja->exists ? 'Ubah Rekapitulasi Jadwal Kerja #'.$jadwalKerja->no_urut : 'Tambah Rekapitulasi Jadwal Kerja' }}</x-slot>
    {{-- Breadcrumb --}}
    <x-slot name="breadcrumb">Pekerjaan › Rekapitulasi Jadwal Kerja</x-slot>

    <form method="POST"
          action="{{ $jadwalKerja->exists ? route('jadwal-kerja.update', $jadwalKerja) : route('jadwal-kerja.store') }}"
          class="flex max-w-2xl flex-col gap-6">
        @csrf
        @if ($jadwalKerja->exists) @method('PUT') @endif

        <x-kartu class="sm:p-8">
            <div class="grid gap-5 md:grid-cols-2">
                {{-- No Urut --}}
                <x-isian label="No. Urut" name="no_urut" type="number" min="1" :value="old('no_urut', $jadwalKerja->no_urut)" class="font-mono"
                    petunjuk="Otomatis mengikuti urutan berikutnya, tetap bisa disesuaikan manual." />

                {{-- Tanggal --}}
                <x-isian label="Tanggal" name="tanggal" type="date" :value="old('tanggal', $jadwalKerja->tanggal?->format('Y-m-d'))" required />

                {{-- Nama SDM (Master Petugas aktif + Agung Cipta Jaya & Bayu Kuswara) --}}
                <div class="md:col-span-2">
                    <x-input-label for="petugas_id">Nama SDM <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                    <x-select id="petugas_id" name="petugas_id" required class="mt-1 block w-full">
                        <option value="">— Pilih Nama SDM —</option>
                        @foreach ($daftarSdm as $sdm)
                            <option value="{{ $sdm->id }}" @selected(old('petugas_id', $jadwalKerja->petugas_id) == $sdm->id)>
                                {{ $sdm->nama }} ({{ $sdm->kode }})
                            </option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('petugas_id')" class="mt-1.5" />
                    <p class="mt-1 text-xs text-teks-sekunder">Diambil dari Master Data › Petugas aktif (termasuk Agung Cipta Jaya &amp; Bayu Kuswara).</p>
                </div>

                {{-- Jenis (Sakit, Cuti, Izin, Alpa) --}}
                <div class="md:col-span-2">
                    <x-input-label for="jenis">Jenis <span class="text-rusak" aria-hidden="true">*</span></x-input-label>
                    <x-select id="jenis" name="jenis" required class="mt-1 block w-full">
                        <option value="">— Pilih Jenis —</option>
                        @foreach ($daftarJenis as $j)
                            <option value="{{ $j->value }}" @selected(old('jenis', $jadwalKerja->jenis?->value) === $j->value)>
                                {{ $j->label() }}
                            </option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('jenis')" class="mt-1.5" />
                </div>
            </div>
        </x-kartu>

        <div class="flex items-center gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <x-secondary-button :href="route('jadwal-kerja.index')">Batal</x-secondary-button>
        </div>
    </form>
</x-app-layout>
