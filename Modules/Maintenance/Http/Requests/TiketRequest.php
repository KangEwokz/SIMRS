<?php

// Lokasi form request di dalam aplikasi
namespace Modules\Maintenance\Http\Requests;

// Enum dampak layanan (perbaikan biasa / downtime)
use App\Enums\DampakLayanan;
// Enum jenis proses (pilihan form tanpa "Belum diisi")
use App\Enums\JenisProses;
// Model unit (baris khusus downtime)
use App\Models\Unit;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;

// Validasi form tiket maintenance (baru dan ubah).
// Field wajib sesuai CLAUDE.md: panggil_at, unit_id, nama_pemanggil, perangkat_id, kategori_perbaikan_id, problem, petugas_id, jenis_proses
class TiketRequest extends FormRequest
{
    // Gabungkan tanggal + jam panggil menjadi satu nilai panggil_at sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Akun tanpa privilege "Ubah waktu panggil" tidak boleh mengisi waktu panggil sendiri (isian dari browser diabaikan):
        // tiket baru = waktu sekarang (real time), ubah tiket = waktu panggil lama tetap
        if (! $this->bolehUbahWaktu()) {
            // Waktu acuan: sekarang untuk tiket baru, waktu panggil lama untuk ubah tiket
            $waktu = $this->tiketDiubah() ? $this->route('tiket')->panggil_at : now();
            // Timpa isian tanggal dan jam
            $this->merge(['tanggal_panggil' => $waktu->format('Y-m-d'), 'jam_panggil' => $waktu->format('H:i')]);
        }

        // Ambil isian tanggal dan jam
        $tanggal = $this->input('tanggal_panggil');
        // Jam, mis. "10:30"
        $jam = $this->input('jam_panggil');

        // Kalau keduanya terisi, gabungkan jadi "2026-11-07 10:30"
        if ($tanggal && $jam) {
            // Simpan ke field panggil_at
            $this->merge(['panggil_at' => "{$tanggal} {$jam}"]);
        }

        // Tiket baru: petugas SELALU petugas milik akun yang login (isian dari browser diabaikan).
        // Saat ubah tiket, petugas boleh diganti (mis. pekerjaan dialihkan ke petugas lain)
        if (! $this->tiketDiubah()) {
            // Ambil petugas akun ini (null kalau akun belum dihubungkan ke data petugas)
            $this->merge(['petugas_id' => $this->user()->petugas?->id]);
        }

        // Tiket downtime: unit boleh dikosongkan (downtime biasanya tidak hanya satu unit)
        if ($this->input('dampak_layanan') === DampakLayanan::Downtime->value && ! $this->filled('unit_id')) {
            // Kosongkan unit dan aset (aset selalu milik unit tertentu)
            $this->merge(['unit_id' => null, 'asset_id' => null]);
        }
    }

    // Apakah akun ini boleh mengisi tanggal + jam panggil sendiri? Butuh privilege "Maintenance › Ubah waktu panggil";
    // tanpa itu waktu panggil otomatis real time dan terkunci
    public function bolehUbahWaktu(): bool
    {
        // Cek privilege grup akun
        return $this->user()->boleh('tiket_waktu', 'ubah');
    }

    // Apakah tiket ini downtime?
    private function downtime(): bool
    {
        // Bandingkan isian dampak layanan
        return $this->input('dampak_layanan') === DampakLayanan::Downtime->value;
    }

    // Apakah form ini mengubah tiket yang sudah ada? (route tiket.update membawa parameter {tiket})
    private function tiketDiubah(): bool
    {
        // Ada parameter tiket di route = mode ubah
        return $this->route('tiket') !== null;
    }

    // Aturan validasi
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Tanggal panggil wajib, format YYYY-MM-DD
            'tanggal_panggil' => ['required', 'date_format:Y-m-d'],
            // Jam panggil wajib, format HH:MM
            'jam_panggil' => ['required', 'date_format:H:i'],
            // Gabungan tanggal + jam: tanggal valid dan tidak boleh di masa depan
            'panggil_at' => ['required', 'date', 'before_or_equal:now'],
            // Unit wajib (kecuali tiket downtime: boleh kosong) dan harus unit aktif
            'unit_id' => [Rule::requiredIf(! $this->downtime()), 'nullable', 'integer', Rule::exists('units', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Nama pemanggil wajib
            'nama_pemanggil' => ['required', 'string', 'max:100'],
            // Perangkat wajib dan harus aktif
            'perangkat_id' => ['required', 'integer', Rule::exists('perangkat', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Kategori wajib dan harus aktif (kategori "Belum diisi" nonaktif, jadi otomatis ditolak)
            'kategori_perbaikan_id' => ['required', 'integer', Rule::exists('kategori_perbaikan', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Aset boleh kosong; kalau diisi harus aset milik unit yang dipilih
            'asset_id' => ['nullable', 'integer', Rule::exists('assets', 'id')->where('unit_id', $this->integer('unit_id'))->whereNull('deleted_at')],
            // Masalah wajib
            'problem' => ['required', 'string', 'max:2000'],
            // Petugas wajib dan harus aktif (petugas "Belum diisi" nonaktif, jadi otomatis ditolak)
            'petugas_id' => ['required', 'integer', Rule::exists('petugas', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Jenis proses wajib, salah satu pilihan form (tanpa "belum_diisi")
            'jenis_proses' => ['required', Rule::in(array_map(fn (JenisProses $j) => $j->value, JenisProses::pilihanForm()))],
            // Dampak layanan wajib: perbaikan biasa / downtime
            'dampak_layanan' => ['required', Rule::enum(DampakLayanan::class)],
            // Detail perbaikan boleh kosong (diisi saat ubah tiket yang sudah dikerjakan)
            'detail_perbaikan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    // Nama tampilan kolom khusus form ini
    public function attributes(): array
    {
        // Daftar nama kolom
        return [
            // Tanggal panggil
            'tanggal_panggil' => 'tanggal panggil',
            // Jam panggil
            'jam_panggil' => 'jam panggil',
            // Masalah
            'problem' => 'masalah',
            // Aset
            'asset_id' => 'aset',
            // Dampak layanan
            'dampak_layanan' => 'dampak layanan',
        ];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Daftar pesan
        return [
            // Waktu panggil di masa depan
            'panggil_at.before_or_equal' => 'Waktu panggil tidak boleh lebih dari waktu sekarang.',
            // Aset bukan milik unit yang dipilih
            'asset_id.exists' => 'Aset yang dipilih bukan milik unit pemanggil.',
            // Unit kosong padahal bukan downtime
            'unit_id.required' => 'Unit pemanggil wajib diisi (boleh kosong hanya untuk Downtime).',
            // Tiket baru dari akun yang belum terhubung ke data petugas (atau petugasnya nonaktif)
            'petugas_id.required' => 'Akun Anda belum terhubung ke data petugas. Minta admin menghubungkannya di Master data › Petugas.',
            // Petugas nonaktif / tidak ditemukan
            'petugas_id.exists' => $this->tiketDiubah() ? 'Petugas yang dipilih tidak aktif.' : 'Data petugas akun Anda tidak aktif. Hubungi admin.',
        ];
    }

    // Data siap simpan: tanpa field bantu tanggal_panggil dan jam_panggil
    public function dataTiket(): array
    {
        // Ambil data valid kecuali dua field bantu
        $data = collect($this->validated())->except(['tanggal_panggil', 'jam_panggil']);

        // Staf IT mengubah tiket: waktu panggil lama tidak disentuh sama sekali (detiknya juga tetap)
        if (! $this->bolehUbahWaktu() && $this->tiketDiubah()) {
            // Buang panggil_at dari data simpan
            $data->forget('panggil_at');
        }

        // Downtime tanpa unit: pakai baris khusus "Semua unit (Downtime)" (kolom unit_id wajib di database)
        if (empty($data['unit_id'])) {
            // Id baris khusus (dibuat otomatis kalau belum ada)
            $data['unit_id'] = Unit::downtime()->id;
        }

        // Data siap disimpan
        return $data->all();
    }
}
