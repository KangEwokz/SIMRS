<?php

// Lokasi form request master data
namespace App\Http\Requests\Master;

// Model IP per unit (cek rentang bertumpuk)
use App\Models\IpUnit;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (exists)
use Illuminate\Validation\Rule;
// Validator (pemeriksaan tambahan setelah aturan dasar)
use Illuminate\Validation\Validator;

// Validasi form tambah / ubah IP per unit (langkah 10.2).
// IP awal boleh ditulis dengan CIDR (mis. 10.10.10.0/24) dan IP akhir dikosongkan → rentang dihitung otomatis.
// IP akhir kosong tanpa CIDR = satu IP. Rentang tidak boleh bertumpuk dengan rentang aktif lain.
class IpUnitRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // IP awal tanpa spasi
        $awal = trim((string) $this->input('ip_awal'));
        // IP akhir tanpa spasi
        $akhir = trim((string) $this->input('ip_akhir'));

        // Format CIDR "a.b.c.d/n" (n 16–32) dengan IP akhir kosong → hitung awal & akhir rentang
        if ($akhir === '' && preg_match('#^(\d{1,3}(?:\.\d{1,3}){3})/(\d{1,2})$#', $awal, $m) && filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && (int) $m[2] >= 16 && (int) $m[2] <= 32) {
            // Mask jaringan, mis. /24 = 255.255.255.0
            $mask = (0xFFFFFFFF << (32 - (int) $m[2])) & 0xFFFFFFFF;
            // Alamat jaringan (awal rentang)
            $jaringan = ip2long($m[1]) & $mask;
            // Awal rentang
            $awal = long2ip($jaringan);
            // Akhir rentang (alamat broadcast)
            $akhir = long2ip($jaringan | (~$mask & 0xFFFFFFFF));
        }

        // Simpan isian yang sudah dirapikan; IP akhir kosong = sama dengan awal (satu IP)
        $this->merge(['ip_awal' => $awal, 'ip_akhir' => $akhir !== '' ? $akhir : $awal, 'keterangan' => trim((string) $this->input('keterangan')) ?: null]);
    }

    // Aturan validasi dasar
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Unit wajib dan harus ada (belum dihapus)
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            // IP awal wajib, IPv4
            'ip_awal' => ['required', 'ipv4'],
            // IP akhir wajib (otomatis = awal kalau dikosongkan), IPv4
            'ip_akhir' => ['required', 'ipv4'],
            // Keterangan boleh kosong
            'keterangan' => ['nullable', 'string', 'max:150'],
        ];
    }

    // Pemeriksaan tambahan: urutan rentang & tidak bertumpuk
    public function after(): array
    {
        // Satu pemeriksaan, dijalankan setelah aturan dasar
        return [function (Validator $validator) {
            // Aturan dasar sudah gagal: tidak perlu cek lanjutan
            if ($validator->errors()->isNotEmpty()) {
                // Keluar
                return;
            }
            // IP awal
            $awal = (string) $this->input('ip_awal');
            // IP akhir
            $akhir = (string) $this->input('ip_akhir');

            // Akhir tidak boleh lebih kecil dari awal
            if (ip2long($akhir) < ip2long($awal)) {
                // Pesan error
                $validator->errors()->add('ip_akhir', 'IP akhir tidak boleh lebih kecil dari IP awal.');

                // Keluar
                return;
            }

            // Data yang sedang diubah (null saat tambah)
            $ipUnit = $this->route('ip_unit');
            // Data nonaktif tidak dipakai mencocokkan IP, jadi boleh bertumpuk
            if ($ipUnit && ! $ipUnit->is_active) {
                // Keluar
                return;
            }

            // Rentang aktif lain yang bertumpuk (soft delete otomatis tidak ikut)
            $tumpuk = IpUnit::aktif()->bertumpuk($awal, $akhir)
                // Selain data ini sendiri
                ->when($ipUnit, fn ($q) => $q->whereKeyNot($ipUnit->id))
                // Nama unit untuk pesan
                ->with('unit:id,nama')
                // Satu contoh cukup
                ->first();
            // Ada yang bertumpuk
            if ($tumpuk) {
                // Pesan error menyebut rentang & unit yang bentrok
                $validator->errors()->add('ip_awal', "Rentang ini bertumpuk dengan {$tumpuk->rentang} ({$tumpuk->unit->nama}).");
            }
        }];
    }

    // Nama tampilan kolom di pesan error
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['unit_id' => 'unit', 'ip_awal' => 'IP awal', 'ip_akhir' => 'IP akhir'];
    }
}
