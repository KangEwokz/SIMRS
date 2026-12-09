<?php

// Lokasi form request modul Surat Keluar
namespace Modules\SuratKeluar\Http\Requests;

// Master jenis surat (format cetak)
use App\Models\JenisSurat;
// Pembaca Setting Parameter (daftar pejabat)
use App\Support\Parameter;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;
// Model surat keluar (pilihan sifat)
use Modules\SuratKeluar\Models\SuratKeluar;

// Validasi form tambah / ubah Surat Keluar (R10 6 Des 2026). Jenis berformat Berita Acara (11.2) memakai aturan sendiri:
// tanpa sifat / tujuan / Mengetahui, wajib isian hari-tanggal-tempat + penanda [HARI_TANGGAL] di isi + daftar penanda tangan.
class SuratKeluarRequest extends FormRequest
{
    // Jenis surat (saat ubah dari surat di route, saat tambah dari pilihan form), disimpan sekali
    private ?JenisSurat $jenisTerpilih = null;

    // Jenis surat yang sedang diisi
    public function jenis(): ?JenisSurat
    {
        // Surat yang diubah
        $surat = $this->route('suratKeluar');

        // Hitung sekali
        return $this->jenisTerpilih ??= $surat ? $surat->jenis : JenisSurat::query()->find($this->integer('jenis_surat_id'));
    }

    // Form ini Berita Acara?
    public function beritaAcara(): bool
    {
        // Format jenis
        return $this->jenis()?->format === 'berita_acara';
    }

    // Aturan validasi
    public function rules(): array
    {
        // Mode ubah = ada surat di route
        $ubah = $this->route('suratKeluar') !== null;

        // Berita Acara: aturan khusus
        if ($this->beritaAcara()) {
            // Daftar aturan BA
            return [
                // Jenis surat (sama dengan surat biasa)
                'jenis_surat_id' => $ubah ? [] : ['required', Rule::exists('jenis_surat', 'id')->where('is_active', true)->whereNull('deleted_at')],
                // Judul BA, mis. "Pemanggilan Mabes Polri"
                'perihal' => ['required', 'string', 'max:200'],
                // "Pada hari … Tanggal … Bulan … Tahun …" teks bebas
                'ba_hari' => ['required', 'string', 'max:60'],
                'ba_tanggal' => ['required', 'string', 'max:60'],
                'ba_bulan' => ['required', 'string', 'max:60'],
                'ba_tahun' => ['required', 'string', 'max:60'],
                // "Di …"
                'ba_tempat' => ['required', 'string', 'max:150'],
                // Isi BA (HTML editor)
                'isi' => ['required', 'string', 'max:8000000'],
                // Daftar penanda tangan: minimal 1, maks. 10
                'ttd' => ['required', 'array', 'min:1', 'max:10'],
                // Peran, mis. Pihak Pertama
                'ttd.*.peran' => ['required', 'string', 'max:60'],
                // Sumber dari Setting Parameter (kosong = ketik manual)
                'ttd.*.kode' => ['nullable', Rule::in(array_keys(Parameter::pejabat()))],
                // Nama & jabatan manual (kosong = garis titik-titik)
                'ttd.*.nama' => ['nullable', 'string', 'max:150'],
                'ttd.*.jabatan' => ['nullable', 'string', 'max:150'],
                // Berkas lampiran (sama dengan surat biasa)
                'berkas' => ['nullable', 'array', 'max:10'],
                'berkas.*' => ['file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', \App\Support\Unggahan::aturan('lampiran')],
            ];
        }

        // Daftar aturan per kolom
        return [
            // Jenis surat: wajib saat tambah (saat ubah dikunci karena menentukan nomor), harus aktif
            'jenis_surat_id' => $ubah ? [] : ['required', Rule::exists('jenis_surat', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Sifat: penting / biasa
            'sifat' => ['required', Rule::in(array_keys(SuratKeluar::SIFAT))],
            // Perihal wajib
            'perihal' => ['required', 'string', 'max:200'],
            // Lamp boleh kosong, mis. "1 Berkas"
            'lampiran' => ['nullable', 'string', 'max:100'],
            // Tujuan di bawah "Yang terhormat." wajib
            'tujuan' => ['required', 'string', 'max:500'],
            // Isi surat (HTML editor; gambar tersisip membuat ukurannya besar, maks. ±8 MB)
            'isi' => ['required', 'string', 'max:8000000'],
            // Penanda tangan "Mengetahui": salah satu pejabat di Setting Parameter
            'mengetahui_kode' => ['required', Rule::in(array_keys(Parameter::pejabat()))],
            // Berkas lampiran (boleh beberapa)
            'berkas' => ['nullable', 'array', 'max:10'],
            // Setiap berkas: dokumen / gambar, maks. 10 MB
            'berkas.*' => ['file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', \App\Support\Unggahan::aturan('lampiran')],
        ];
    }

    // Pemeriksaan tambahan: isi BA wajib memuat penanda [HARI_TANGGAL] supaya kalimat hari & tempat muncul di isi
    public function after(): array
    {
        // Daftar pemeriksaan
        return [function ($validator) {
            // Hanya BA yang isinya terisi
            if ($this->beritaAcara() && filled($this->input('isi')) && ! str_contains((string) $this->input('isi'), SuratKeluar::PENANDA_HARI_TANGGAL)) {
                // Galat di kolom isi
                $validator->errors()->add('isi', 'Isi berita acara belum memuat penanda '.SuratKeluar::PENANDA_HARI_TANGGAL.'. Klik tombol "Hari/Tanggal" di toolbar editor untuk menyisipkannya.');
            }
        }];
    }

    // Nama tampilan kolom di pesan error
    public function attributes(): array
    {
        // Label ramah
        return [
            'jenis_surat_id' => 'jenis surat', 'mengetahui_kode' => 'mengetahui', 'lampiran' => 'lamp', 'berkas.*' => 'berkas lampiran',
            // Berita Acara
            'perihal' => $this->beritaAcara() ? 'judul berita acara' : 'perihal', 'ba_hari' => 'hari', 'ba_tanggal' => 'tanggal', 'ba_bulan' => 'bulan',
            'ba_tahun' => 'tahun', 'ba_tempat' => 'tempat', 'ttd' => 'penanda tangan', 'ttd.*.peran' => 'peran penanda tangan',
            'ttd.*.nama' => 'nama penanda tangan', 'ttd.*.jabatan' => 'jabatan penanda tangan', 'ttd.*.kode' => 'sumber penanda tangan',
        ];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Pejabat tidak ada di daftar
        return ['mengetahui_kode.in' => 'Pilih pejabat "Mengetahui" dari daftar (diatur di Setting Parameter).'];
    }
}
