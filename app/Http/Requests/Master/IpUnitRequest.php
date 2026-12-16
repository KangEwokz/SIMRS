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

// Validasi form tambah / ubah IP per unit (langkah 10.2, diubah 7 Des 2026): satu perangkat per baris = unit + nama perangkat
// + satu IP (ip_akhir otomatis sama) + MAC address (boleh kosong). IP & MAC tidak boleh dipakai perangkat aktif lain.
class IpUnitRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // IP tanpa spasi
        $ip = trim((string) $this->input('ip_awal'));
        // MAC: buang pemisah (: - . spasi); 12 digit heksadesimal → AA:BB:CC:DD:EE:FF huruf besar
        $mac = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', (string) $this->input('mac_address')));
        // Isian MAC asli (untuk pesan kalau formatnya salah)
        $macAsli = trim((string) $this->input('mac_address'));

        // Simpan isian yang sudah dirapikan
        $this->merge([
            // Unit opsional (string kosong diubah jadi null)
            'unit_id' => $this->filled('unit_id') ? $this->input('unit_id') : null,
            // Satu IP: awal = akhir
            'ip_awal' => $ip, 'ip_akhir' => $ip,
            // MAC rapi kalau 12 digit, selain itu isian asli (akan ditolak aturan format)
            'mac_address' => strlen($mac) === 12 ? implode(':', str_split($mac, 2)) : ($macAsli !== '' ? $macAsli : null),
            // Nama perangkat & keterangan tanpa spasi tepi
            'nama_perangkat' => trim((string) $this->input('nama_perangkat')),
            'keterangan' => trim((string) $this->input('keterangan')) ?: null,
        ]);
    }

    // Aturan validasi dasar
    public function rules(): array
    {
        // Daftar aturan per kolom
        return [
            // Unit opsional; kalau diisi harus ada di tabel units (belum dihapus)
            'unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            // Nama perangkat wajib, mis. PC-LOKET-01
            'nama_perangkat' => ['required', 'string', 'max:100'],
            // IP wajib, satu alamat IPv4
            'ip_awal' => ['required', 'ipv4'],
            // Salinan IP (diisi otomatis)
            'ip_akhir' => ['required', 'ipv4'],
            // MAC boleh kosong, format AA:BB:CC:DD:EE:FF
            'mac_address' => ['nullable', 'regex:/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/'],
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
            // IP (awal = akhir)
            $awal = (string) $this->input('ip_awal');
            $akhir = $awal;

            // Data yang sedang diubah (null saat tambah)
            $ipUnit = $this->route('ip_unit');
            // Data nonaktif tidak dipakai mencocokkan IP, jadi boleh sama
            if ($ipUnit && ! $ipUnit->is_active) {
                // Keluar
                return;
            }

            // MAC yang sama di perangkat aktif lain
            if (filled($this->input('mac_address'))) {
                // Cari pemakai MAC
                $sama = IpUnit::aktif()->where('mac_address', $this->input('mac_address'))
                    // Selain data ini sendiri
                    ->when($ipUnit, fn ($q) => $q->whereKeyNot($ipUnit->id))
                    // Nama unit untuk pesan
                    ->with('unit:id,nama')->first();
                // Ada
                if ($sama) {
                    // Nama unit pemakai MAC (aman jika unit masih kosong)
                    $namaUnit = $sama->unit?->nama ?? 'Tanpa unit';
                    // Pesan error menyebut perangkat & unit
                    $validator->errors()->add('mac_address', 'MAC address ini sudah dipakai '.($sama->nama_perangkat ?: $sama->rentang).' ('.$namaUnit.').');
                }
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
                // Nama unit pemakai IP (aman jika unit masih kosong)
                $namaUnit = $tumpuk->unit?->nama ?? 'Tanpa unit';
                // Pesan error menyebut perangkat / rentang & unit yang bentrok
                $validator->errors()->add('ip_awal', 'IP ini sudah dipakai '.($tumpuk->nama_perangkat ? $tumpuk->nama_perangkat.' – '.$tumpuk->rentang : $tumpuk->rentang).' ('.$namaUnit.').');
            }
        }];
    }

    // Nama tampilan kolom di pesan error
    public function attributes(): array
    {
        // Daftar nama kolom
        return ['unit_id' => 'unit', 'nama_perangkat' => 'nama perangkat', 'ip_awal' => 'IP address', 'ip_akhir' => 'IP address', 'mac_address' => 'MAC address'];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Format MAC
        return ['mac_address.regex' => 'Format MAC address tidak benar, mis. AA:BB:CC:DD:EE:FF (12 digit heksadesimal; pemisah : atau - boleh).'];
    }
}
