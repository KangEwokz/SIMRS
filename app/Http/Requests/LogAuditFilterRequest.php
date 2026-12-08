<?php

// Lokasi Form Request inti
namespace App\Http\Requests;

// Enum jenis aktivitas
use App\Enums\AktivitasAudit;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Aturan validasi enum
use Illuminate\Validation\Rule;

// Filter halaman Log Audit (tanggal awal–akhir, akun, aktivitas, modul, cari)
class LogAuditFilterRequest extends FormRequest
{
    // Izin dijaga middleware akses:log_audit
    public function authorize(): bool
    {
        // Selalu boleh sampai sini
        return true;
    }

    // Aturan filter (semua opsional)
    public function rules(): array
    {
        // Daftar aturan
        return [
            // Tanggal awal & akhir
            'awal' => ['nullable', 'date'],
            'akhir' => ['nullable', 'date'],
            // Id akun
            'akun' => ['nullable', 'integer'],
            // Jenis aktivitas
            'aktivitas' => ['nullable', Rule::enum(AktivitasAudit::class)],
            // Modul hak akses
            'modul' => ['nullable', 'string', 'max:50'],
            // Kata kunci
            'cari' => ['nullable', 'string', 'max:100'],
        ];
    }

    // Tanggal awal (bawaan hari ini), format Y-m-d
    public function awal(): string
    {
        // Isian atau hari ini
        return $this->validated('awal') ? date('Y-m-d', strtotime($this->validated('awal'))) : today()->toDateString();
    }

    // Tanggal akhir (bawaan = tanggal awal), tidak boleh sebelum tanggal awal
    public function akhir(): string
    {
        // Isian atau tanggal awal
        $akhir = $this->validated('akhir') ? date('Y-m-d', strtotime($this->validated('akhir'))) : $this->awal();

        // Terbalik: pakai tanggal awal
        return $akhir < $this->awal() ? $this->awal() : $akhir;
    }
}
