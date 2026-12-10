<?php

// Lokasi form request modul SPO
namespace Modules\Spo\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;
// Model SPO
use Modules\Spo\Models\Spo;

// Validasi form tambah / ubah SPO (langkah 12.1)
class SpoRequest extends FormRequest
{
    // SPO yang sedang diubah (null saat tambah)
    public function spo(): ?Spo
    {
        // Parameter route {spo}
        return $this->route('spo');
    }

    // Sumber SPO: saat ubah tetap sumber lama, saat tambah dari pilihan form
    public function sumber(): string
    {
        // Ubah → sumber tersimpan
        return $this->spo()?->sumber ?? (string) $this->input('sumber');
    }

    // Aturan validasi
    public function rules(): array
    {
        // SPO lama (null saat tambah)
        $spo = $this->spo();
        // Sumber SPO
        $sistem = $this->sumber() === 'sistem';

        // Aturan per kolom
        return [
            // Sumber hanya dipilih saat tambah
            'sumber' => [$spo ? 'nullable' : 'required', Rule::in(array_keys(Spo::SUMBER))],
            // Kelompok aktif (atau kelompok lama SPO ini walau sudah nonaktif)
            'kelompok_spo_id' => ['required', 'integer', Rule::exists('kelompok_spo', 'id')->whereNull('deleted_at')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $spo?->kelompok_spo_id ?? 0))],
            // Judul / nama SPO
            'judul' => ['required', 'string', 'max:200'],
            // Nomor: kosong = otomatis (tambah) / tetap (ubah); diketik untuk SPO lama, tidak boleh sama dengan SPO lain
            'nomor' => ['nullable', 'string', 'max:80', Rule::unique('spo', 'nomor')->whereNull('deleted_at')->ignore($spo?->id)],
            // Tanggal terbit (boleh kosong selama konsep)
            'tanggal_terbit' => ['nullable', 'date'],
            // No. Revisi hanya diisi saat mencatat SPO lama (revisi berikutnya lewat tombol Buat revisi)
            'revisi' => ['nullable', 'integer', 'min:0', 'max:99'],
            // Lima bagian isi: wajib untuk SPO buatan sistem
            'pengertian' => [$sistem ? 'required' : 'nullable', 'string', 'max:200000'],
            'tujuan' => [$sistem ? 'required' : 'nullable', 'string', 'max:200000'],
            'kebijakan' => [$sistem ? 'required' : 'nullable', 'string', 'max:200000'],
            'prosedur' => [$sistem ? 'required' : 'nullable', 'string', 'max:2000000'],
            'unit_terkait' => [$sistem ? 'required' : 'nullable', 'string', 'max:200000'],
            // Jumlah halaman SPO lama (SPO sistem dihitung otomatis dari PDF)
            'jumlah_halaman' => ['nullable', 'integer', 'min:1', 'max:500'],
            // Berkas SPO lama: wajib saat tambah / kalau belum ada berkas (mis. setelah Buat revisi)
            'file_dokumen' => [! $sistem && ! $spo?->file_dokumen ? 'required' : 'nullable', 'file', 'mimes:pdf,doc,docx', \App\Support\Unggahan::aturan('dokumen')],
            // Form terkait = Master Formulir yang belum dihapus (langkah 13.11)
            'formulir' => ['nullable', 'array', 'max:50'],
            'formulir.*' => ['integer', 'distinct', Rule::exists('master_formulir', 'id')->whereNull('deleted_at')],
        ];
    }

    // Nama kolom di pesan galat
    public function attributes(): array
    {
        // Label tampilan
        return [
            'kelompok_spo_id' => 'kelompok', 'judul' => 'judul SPO', 'tanggal_terbit' => 'tanggal terbit', 'revisi' => 'No. Revisi',
            'unit_terkait' => 'unit terkait', 'jumlah_halaman' => 'jumlah halaman', 'file_dokumen' => 'berkas SPO', 'formulir.*' => 'form terkait',
        ];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Nomor sudah dipakai
        return ['nomor.unique' => 'Nomor SPO ini sudah dipakai SPO lain.'];
    }
}
