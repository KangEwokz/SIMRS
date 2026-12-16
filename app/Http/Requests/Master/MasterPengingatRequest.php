<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Model Master Pengingat (untuk konstanta batas durasi)
use App\Models\MasterPengingat;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi unique
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah Master Pengingat (Alert Peringatan Pertama, Tahap 14.2)
class MasterPengingatRequest extends FormRequest
{
    // Rapikan teks dan ubah checkbox Default ke boolean sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Kumpulan data yang dirapikan
        $data = [];

        // Rapikan judul jika dikirim
        if ($this->has('judul')) {
            // Buang spasi berlebih di awal/akhir
            $data['judul'] = trim((string) $this->input('judul'));
        }

        // Rapikan narasi jika dikirim
        if ($this->has('narasi')) {
            // Buang spasi berlebih di awal/akhir
            $data['narasi'] = trim((string) $this->input('narasi'));
        }

        // Checkbox is_default diubah jadi true / false
        $data['is_default'] = $this->boolean('is_default');

        // Gabungkan kembali ke request
        $this->merge($data);
    }

    // Aturan validasi setiap isian form
    public function rules(): array
    {
        // Baris yang sedang diubah (null saat tambah baru)
        $pengingat = $this->route('master_pengingat');

        // Daftar aturan validasi
        return [
            // Judul peringatan wajib, maksimal 150 karakter, unik (tanpa beda huruf via PemeriksaTanpaBedaHuruf)
            'judul' => [
                'required',
                'string',
                'max:150',
                Rule::unique('master_pengingat', 'judul')
                    ->whereNull('deleted_at')
                    ->ignore($pengingat?->id),
            ],
            // Narasi isi pesan peringatan wajib, maksimal 2.000 karakter
            'narasi' => ['required', 'string', 'max:2000'],
            // Durasi tampil dalam detik, bilangan bulat dalam rentang aman (5 s/d 3600 detik)
            'durasi_detik' => [
                'required',
                'integer',
                'min:'.MasterPengingat::DURASI_MIN,
                'max:'.MasterPengingat::DURASI_MAKS,
            ],
            // Penanda templat Default (boolean)
            'is_default' => ['boolean'],
        ];
    }

    // Nama ramah untuk pesan galat validasi
    public function attributes(): array
    {
        // Label kolom bahasa Indonesia
        return [
            // Judul
            'judul' => 'judul peringatan',
            // Narasi
            'narasi' => 'narasi peringatan',
            // Durasi
            'durasi_detik' => 'durasi (detik)',
            // Penanda Default
            'is_default' => 'templat default',
        ];
    }
}
