<?php

// Lokasi Form Request modul Monitoring
namespace Modules\Monitoring\Http\Requests;

// Model Master Pengingat (batas durasi aman)
use App\Models\MasterPengingat;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;

// Validasi pengiriman Peringatan Pertama dari tombol Peringatkan di halaman Monitoring (Tahap 14.3).
// Terpisah total dari KunciLayarRequest di Modules/Penyalahgunaan (jaminan 0 perubahan).
class KirimPeringatanPertamaRequest extends FormRequest
{
    // Rapikan teks sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Kumpulan kolom yang dirapikan
        $data = [];

        // Rapikan alamat IP
        if ($this->has('alamat_ip')) {
            // Buang spasi berlebih
            $data['alamat_ip'] = trim((string) $this->input('alamat_ip'));
        }

        // Rapikan nama perangkat (kosong / "-" dijadikan null)
        if ($this->has('nama_perangkat')) {
            // Bersihkan spasi
            $nama = trim((string) $this->input('nama_perangkat'));
            // Strip dianggap kosong
            $data['nama_perangkat'] = ($nama === '' || $nama === '-') ? null : $nama;
        }

        // Rapikan judul
        if ($this->has('judul')) {
            // Buang spasi awal/akhir
            $data['judul'] = trim((string) $this->input('judul'));
        }

        // Rapikan narasi pesan
        if ($this->has('pesan')) {
            // Buang spasi awal/akhir
            $data['pesan'] = trim((string) $this->input('pesan'));
        }

        // Rapikan temuan URL (kosong dijadikan null)
        if ($this->has('temuan')) {
            // Buang spasi awal/akhir
            $temuan = trim((string) $this->input('temuan'));
            // Kosong disimpan sebagai null
            $data['temuan'] = $temuan === '' ? null : $temuan;
        }

        // Gabungkan ke request
        $this->merge($data);
    }

    // Aturan validasi isian modal Peringatkan
    public function rules(): array
    {
        // Daftar aturan tiap kolom
        return [
            // Alamat IPv4 PC tujuan wajib valid
            'alamat_ip' => ['required', 'ipv4'],
            // ID perangkat MikroTik asal (opsional)
            'perangkat_jaringan_id' => ['nullable', 'integer', 'exists:perangkat_jaringan,id'],
            // ID templat Master Pengingat asal (opsional)
            'master_pengingat_id' => ['nullable', 'integer', 'exists:master_pengingat,id'],
            // Nama perangkat dari Monitoring (opsional; server juga cek Master IP per Unit)
            'nama_perangkat' => ['nullable', 'string', 'max:150'],
            // Judul peringatan wajib diisi
            'judul' => ['required', 'string', 'max:150'],
            // Narasi isi peringatan wajib diisi
            'pesan' => ['required', 'string', 'max:2000'],
            // Durasi tampil dalam detik (rentang aman 5–3600 detik)
            'durasi_detik' => [
                'required',
                'integer',
                'min:'.MasterPengingat::DURASI_MIN,
                'max:'.MasterPengingat::DURASI_MAKS,
            ],
            // Temuan URL / aktivitas web (opsional)
            'temuan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    // Nama ramah bahasa Indonesia untuk pesan validasi
    public function attributes(): array
    {
        // Daftar label
        return [
            // IP tujuan
            'alamat_ip' => 'alamat IP',
            // Perangkat jaringan
            'perangkat_jaringan_id' => 'perangkat jaringan',
            // Master pengingat
            'master_pengingat_id' => 'templat pengingat',
            // Nama perangkat
            'nama_perangkat' => 'nama perangkat',
            // Judul
            'judul' => 'judul peringatan',
            // Pesan
            'pesan' => 'narasi peringatan',
            // Durasi
            'durasi_detik' => 'durasi (detik)',
            // Temuan
            'temuan' => 'temuan URL',
        ];
    }
}
