<?php

// Lokasi form request modul Server Visitor
namespace Modules\ServerVisitor\Http\Requests;

// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Helper waktu untuk validasi urutan waktu keluar >= waktu masuk
use Illuminate\Support\Carbon;
// Aturan validasi enum & exists
use Illuminate\Validation\Rule;
// Validator
use Illuminate\Validation\Validator;
// Enum kategori pengunjung
use Modules\ServerVisitor\Enums\KategoriVisitor;

// Validasi form tambah & ubah Server Visitor (11 data kunjungan ruang server)
class ServerVisitorRequest extends FormRequest
{
    // Rapikan teks sebelum divalidasi
    protected function prepareForValidation(): void
    {
        $rapikan = [];
        foreach (['nama_pengunjung', 'instansi_unit', 'keperluan', 'no_hp', 'no_identitas'] as $kolom) {
            if ($this->has($kolom)) {
                $rapikan[$kolom] = trim((string) $this->input($kolom));
            }
        }
        // Potong detik bila browser mengirim HH:MM:SS
        foreach (['pukul_in', 'pukul_out'] as $kolom) {
            if ($this->filled($kolom)) {
                $rapikan[$kolom] = substr(trim((string) $this->input($kolom)), 0, 5);
            }
        }
        if ($rapikan !== []) {
            $this->merge($rapikan);
        }
    }

    // Aturan validasi
    public function rules(): array
    {
        // Saat ubah, petugas pendamping lama tetap diperbolehkan walau sudah dinonaktifkan
        $petugasLamaId = $this->route('serverVisitor')?->petugas_id;

        return [
            'nama_pengunjung' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::enum(KategoriVisitor::class)],
            'instansi_unit' => ['required', 'string', 'max:150'],
            'keperluan' => ['required', 'string', 'max:2000'],
            'tanggal_in' => ['required', 'date'],
            'pukul_in' => ['required', 'date_format:H:i'],
            'tanggal_out' => ['nullable', 'required_with:pukul_out', 'date', 'after_or_equal:tanggal_in'],
            'pukul_out' => ['nullable', 'required_with:tanggal_out', 'date_format:H:i'],
            'no_hp' => ['required', 'string', 'max:30'],
            'no_identitas' => ['required', 'string', 'max:50'],
            'petugas_id' => [
                'required',
                'integer',
                Rule::exists('petugas', 'id')->where(function ($q) use ($petugasLamaId) {
                    $q->whereNull('deleted_at')
                        ->where(function ($sub) use ($petugasLamaId) {
                            $sub->where('is_active', true);
                            if ($petugasLamaId) {
                                $sub->orWhere('id', $petugasLamaId);
                            }
                        });
                }),
            ],
        ];
    }

    // Validasi lanjutan: bila Tanggal Out = Tanggal In, Pukul Out tidak boleh lebih awal dari Pukul In
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->any()) {
                return;
            }
            $tglIn = $this->input('tanggal_in');
            $jamIn = $this->input('pukul_in');
            $tglOut = $this->input('tanggal_out');
            $jamOut = $this->input('pukul_out');

            if ($tglIn && $jamIn && $tglOut && $jamOut) {
                $masuk = Carbon::parse($tglIn.' '.$jamIn);
                $keluar = Carbon::parse($tglOut.' '.$jamOut);
                if ($keluar->lessThan($masuk)) {
                    $v->errors()->add('pukul_out', 'Pukul Out tidak boleh lebih awal dari Pukul In pada tanggal yang sama.');
                }
            }
        });
    }

    // Label kolom pada pesan validasi
    public function attributes(): array
    {
        return [
            'nama_pengunjung' => 'nama pengunjung',
            'kategori' => 'kategori',
            'instansi_unit' => 'instansi atau unit',
            'keperluan' => 'keperluan',
            'tanggal_in' => 'tanggal in',
            'pukul_in' => 'pukul in (WIB)',
            'tanggal_out' => 'tanggal out',
            'pukul_out' => 'pukul out (WIB)',
            'no_hp' => 'no. HP',
            'no_identitas' => 'no. KTP / NIP',
            'petugas_id' => 'pendamping (petugas IT)',
        ];
    }
}
