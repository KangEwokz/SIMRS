<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi database
use Illuminate\Validation\Rule;
// Validator untuk pemeriksaan tambahan rentang IP
use Illuminate\Validation\Validator;

// Validasi form salin tabel ARP MikroTik ke master IP per Unit (khusus segmen 10.11.12.x beserta opsi stok IP Kosong)
class SalinArpIpUnitRequest extends FormRequest
{
    // Awalan segmen LAN yang diizinkan untuk disalin (segmen 10.11.12.1/24)
    public const AWALAN_SEGMEN = '10.11.12.';

    // Batas minimal & maksimal host pada segmen 10.11.12.0/24
    public const IP_MIN = '10.11.12.1';

    public const IP_MAKS = '10.11.12.254';

    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Hapus spasi tepi alamat IP & pastikan checkbox bernilai boolean
        $this->merge([
            // IP awal rentang
            'ip_dari' => trim((string) $this->input('ip_dari')),
            // IP akhir rentang
            'ip_sampai' => trim((string) $this->input('ip_sampai')),
            // Isi IP yang belum ada di ARP sebagai stok "IP Kosong"
            'isi_kosong' => $this->boolean('isi_kosong'),
        ]);
    }

    // Aturan validasi dasar
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Router MikroTik aktif yang menjadi sumber ARP
            'perangkat_jaringan_id' => ['required', 'integer', Rule::exists('perangkat_jaringan', 'id')->where('kategori', 'mikrotik')->where('is_active', true)->whereNull('deleted_at')],
            // Unit bawaan untuk stok IP Kosong & perangkat ARP yang komentarnya tidak cocok nama unit
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // IP awal rentang (IPv4)
            'ip_dari' => ['required', 'ipv4'],
            // IP akhir rentang (IPv4)
            'ip_sampai' => ['required', 'ipv4'],
            // Opsi pengisian stok IP Kosong
            'isi_kosong' => ['required', 'boolean'],
        ];
    }

    // Pemeriksaan tambahan: wajib berada di segmen 10.11.12.x (10.11.12.1–10.11.12.254) & urutan rentang benar
    public function after(): array
    {
        // Dijalankan setelah aturan dasar lolos
        return [function (Validator $validator) {
            // Sudah ada error dasar: tidak perlu lanjut
            if ($validator->errors()->isNotEmpty()) {
                // Keluar
                return;
            }
            // Nilai angka unsigned batas segmen 10.11.12.1 – 10.11.12.254
            $minSegmen = (int) sprintf('%u', ip2long(self::IP_MIN));
            $maksSegmen = (int) sprintf('%u', ip2long(self::IP_MAKS));
            // Nilai angka unsigned IP awal & akhir yang dikirim
            $awal = (int) sprintf('%u', ip2long((string) $this->input('ip_dari')));
            $akhir = (int) sprintf('%u', ip2long((string) $this->input('ip_sampai')));
            // Tolak jika IP awal di luar segmen 10.11.12.x
            if ($awal < $minSegmen || $awal > $maksSegmen) {
                // Tambah error pada IP awal
                $validator->errors()->add('ip_dari', 'Hanya segmen '.self::AWALAN_SEGMEN.'x ('.self::IP_MIN.' – '.self::IP_MAKS.') yang boleh disalin.');
            }
            // Tolak jika IP akhir di luar segmen 10.11.12.x
            if ($akhir < $minSegmen || $akhir > $maksSegmen) {
                // Tambah error pada IP akhir
                $validator->errors()->add('ip_sampai', 'Hanya segmen '.self::AWALAN_SEGMEN.'x ('.self::IP_MIN.' – '.self::IP_MAKS.') yang boleh disalin.');
            }
            // IP akhir tidak boleh lebih kecil dari IP awal
            if ($validator->errors()->isEmpty() && $akhir < $awal) {
                // Tambah error pada IP akhir
                $validator->errors()->add('ip_sampai', 'IP akhir harus sama dengan atau lebih besar dari IP awal.');
            }
        }];
    }

    // Nama kolom yang ramah dibaca pada pesan error
    public function attributes(): array
    {
        // Daftar label kolom
        return [
            // Router
            'perangkat_jaringan_id' => 'router MikroTik',
            // Unit bawaan
            'unit_id' => 'unit bawaan',
            // IP awal
            'ip_dari' => 'IP awal',
            // IP akhir
            'ip_sampai' => 'IP akhir',
        ];
    }
}
