<?php

// Lokasi form request
namespace App\Http\Requests;

// Enum kelompok parameter (langkah 13.2)
use App\Enums\KelompokParameter;
// Enum tipe nilai parameter
use App\Enums\TipeParameter;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Pembuat aturan validasi lanjutan (unique, enum)
use Illuminate\Validation\Rule;

// Validasi form tambah / ubah Setting Parameter (R10 6 Des 2026)
class SettingParameterRequest extends FormRequest
{
    // Rapikan isian sebelum divalidasi
    protected function prepareForValidation(): void
    {
        // Spasi di awal/akhir kode & value dibuang
        $this->merge(['kode' => trim((string) $this->input('kode')), 'value' => trim((string) $this->input('value'))]);
        // Kelompok tidak dipilih → Umum
        if (! $this->filled('kelompok')) {
            // Isi bawaan
            $this->merge(['kelompok' => KelompokParameter::Umum->value]);
        }
    }

    // Aturan validasi
    public function rules(): array
    {
        // Parameter yang sedang diubah (null saat tambah)
        $parameter = $this->route('settingParameter');
        // Tipe terpilih (untuk aturan value)
        $tipe = TipeParameter::tryFrom((string) $this->input('tipe'));

        // Daftar aturan per kolom
        return [
            // Kode: wajib saat tambah / parameter biasa; parameter sistem kodenya terkunci (tidak divalidasi, tidak disimpan)
            'kode' => $parameter?->is_sistem ? [] : [
                // Wajib
                'required',
                // Maksimal 100 huruf
                'max:100',
                // Hanya huruf, angka, garis bawah (dirujuk kode program), mis. kabid_hrd
                'regex:/^[A-Za-z][A-Za-z0-9_]*$/',
                // Unik tanpa beda huruf besar/kecil di antara parameter yang belum dihapus
                Rule::unique('setting_parameter', 'kode')->ignore($parameter?->id)->whereNull('deleted_at'),
            ],
            // Tipe wajib, salah satu enum
            'tipe' => ['required', Rule::enum(TipeParameter::class)],
            // Value boleh kosong (maks. 5.000 huruf, cukup untuk daftar domain satu per baris); angka harus bilangan, Ya/Tidak harus Y atau T
            'value' => array_merge(['nullable', 'string', 'max:5000'], match ($tipe) {
                // Bilangan
                TipeParameter::Angka => ['numeric'],
                // Y / T
                TipeParameter::YaTidak => ['in:Y,T'],
                // Teks bebas
                default => [],
            }),
            // Kelompok tampilan (langkah 13.2): salah satu enum; parameter sistem kelompoknya terkunci (tidak disimpan)
            'kelompok' => ['required', Rule::enum(KelompokParameter::class)],
            // Keterangan boleh kosong
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }

    // Pemeriksaan tambahan untuk parameter yang dipakai sistem login (9 Des 2026)
    public function after(): array
    {
        // Satu pemeriksaan
        return [function (\Illuminate\Validation\Validator $validator) {
            // Kode parameter: yang sedang diubah, atau yang diketik saat tambah
            $kode = mb_strtolower((string) ($this->route('settingParameter')?->kode ?? $this->input('kode')));
            // Tipe & value isian
            [$tipe, $value] = [(string) $this->input('tipe'), (string) $this->input('value')];
            // Parameter bilangan bulat yang dipakai sistem (sesi, login, log audit, kontrak, ...): batasnya di Parameter::ANGKA
            if (isset(\App\Support\Parameter::ANGKA[$kode])) {
                // Batas & satuan
                [, $min, $maks, $satuan] = \App\Support\Parameter::ANGKA[$kode];
                // Tipe harus angka
                if ($tipe !== 'angka') {
                    // Pesan
                    $validator->errors()->add('tipe', "Parameter {$kode} harus bertipe Angka.");
                }
                // Value harus bilangan bulat dalam batas
                if (! ctype_digit($value) || (int) $value < $min || (int) $value > $maks) {
                    // Pesan, mis. "Isi bilangan bulat 5 sampai 1440 menit."
                    $validator->errors()->add('value', rtrim("Isi bilangan bulat {$min} sampai {$maks} {$satuan}").'.');
                }
                // Batas unggahan tidak boleh melebihi batas server PHP (berkas lebih besar sudah ditolak server lebih dulu)
                if (str_starts_with($kode, 'unggah_') && ctype_digit($value) && (int) $value > ($server = \App\Support\Unggahan::batasServerMb())) {
                    // Pesan
                    $validator->errors()->add('value', "Server hanya menerima berkas sampai {$server} MB (upload_max_filesize / post_max_size di php.ini). Isi paling besar {$server}, atau naikkan dulu batas di php.ini.");
                }
            }
            // Saklar bertipe Ya / Tidak (Y atau T): login satu perangkat & kecualikan IP/MAC di Laporan Platform Internet
            if (in_array($kode, ['login_satu_perangkat', 'laporan_dns_kecualikan_aktif'], true)) {
                // Tipe harus Ya / Tidak
                if ($tipe !== 'ya_tidak') {
                    // Pesan
                    $validator->errors()->add('tipe', "Parameter {$kode} harus bertipe Ya / Tidak.");
                }
                // Value wajib Y atau T
                if (! in_array($value, ['Y', 'T'], true)) {
                    // Pesan
                    $validator->errors()->add('value', 'Isi Y (aktif) atau T (mati).');
                }
            }
            // Daftar IP / MAC Address yang dikecualikan dari Laporan Platform Internet: tiap baris wajib IPv4 atau MAC sah
            if ($kode === 'laporan_dns_kecualikan_ip_mac') {
                // Baris yang bukan IPv4 dan bukan MAC Address (AA:BB:CC:DD:EE:FF / AA-BB-... / 12 digit hex)
                $salah = array_filter(array_map('trim', preg_split('/\R/', $value)), fn ($baris) => $baris !== ''
                    && ! filter_var($baris, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                    && ! preg_match('/^(?:[0-9A-Fa-f]{2}[:\-]){5}[0-9A-Fa-f]{2}$|^[0-9A-Fa-f]{12}$/', $baris));
                // Ada yang salah
                if ($salah) {
                    // Pesan menyebut baris yang salah
                    $validator->errors()->add('value', 'Isi satu alamat IP (mis. 10.11.12.10) atau MAC Address (mis. AA:BB:CC:DD:EE:FF) per baris. Format salah: '.implode(', ', array_slice($salah, 0, 5)).'.');
                }
            }
            // IP yang dilindungi Monitoring (langkah 13.5): setiap baris wajib alamat IP yang sah
            if ($kode === 'monitoring_ip_dilindungi') {
                // Baris yang bukan IP
                $salah = array_filter(array_map('trim', preg_split('/\R/', $value)), fn ($baris) => $baris !== '' && ! filter_var($baris, FILTER_VALIDATE_IP));
                // Ada yang salah
                if ($salah) {
                    // Pesan menyebut baris yang salah
                    $validator->errors()->add('value', 'Isi satu alamat IP per baris. Bukan IP: '.implode(', ', array_slice($salah, 0, 5)).'.');
                }
            }
            // IP layanan DNS terenkripsi (langkah 13.8): setiap baris wajib alamat IP yang sah
            if ($kode === 'monitoring_doh_ip') {
                // Baris yang bukan IP
                $salah = array_filter(array_map('trim', preg_split('/\R/', $value)), fn ($baris) => $baris !== '' && ! filter_var($baris, FILTER_VALIDATE_IP));
                // Ada yang salah
                if ($salah) {
                    // Pesan menyebut baris yang salah
                    $validator->errors()->add('value', 'Isi satu alamat IP per baris. Bukan IP: '.implode(', ', array_slice($salah, 0, 5)).'.');
                }
            }
            // Daftar domain Monitoring (langkah 13.8): setiap baris huruf kecil, angka, titik, strip (potongan domain, mis. ocsp.)
            if (in_array($kode, ['monitoring_abaikan_domain', 'monitoring_doh_domain'], true)) {
                // Baris yang formatnya salah
                $salah = array_filter(array_map('trim', preg_split('/\R/', $value)), fn ($baris) => $baris !== '' && ! preg_match('/^[a-z0-9.\-]+$/', $baris));
                // Ada yang salah
                if ($salah) {
                    // Pesan menyebut baris yang salah
                    $validator->errors()->add('value', 'Isi satu domain per baris, huruf kecil tanpa spasi / http://, mis. googleapis.com. Salah: '.implode(', ', array_slice($salah, 0, 5)).'.');
                }
            }
            // Identitas aplikasi (langkah 13.1): logo hanya lewat menu Identitas Aplikasi (berkas harus diunggah & diperiksa)
            if ($kode === 'logo_aplikasi' && $value !== (string) $this->route('settingParameter')?->value) {
                // Pesan
                $validator->errors()->add('value', 'Logo diganti lewat menu Pengaturan › Identitas Aplikasi, bukan di sini.');
            }
            // Nama aplikasi & nama RS singkat: wajib terisi dan pendek supaya muat di sidebar / header HP
            $batas = ['nama_aplikasi' => 30, 'nama_rs_singkat' => 40];
            // Hanya untuk kedua kode itu
            if (isset($batas[$kode]) && (trim($value) === '' || mb_strlen(trim($value)) > $batas[$kode])) {
                // Pesan
                $validator->errors()->add('value', "Isi 1 sampai {$batas[$kode]} huruf (tampil di sidebar & header HP).");
            }
        }];
    }

    // Pesan khusus
    public function messages(): array
    {
        // Pesan per aturan
        return [
            // Format kode
            'kode.regex' => 'Kode hanya boleh huruf, angka, dan garis bawah (_), diawali huruf. Contoh: kabid_hrd.',
            // Kode sudah ada
            'kode.unique' => 'Kode parameter ini sudah dipakai.',
            // Tipe Ya / Tidak
            'value.in' => 'Value untuk tipe Ya / Tidak harus Y atau T.',
        ];
    }
}
