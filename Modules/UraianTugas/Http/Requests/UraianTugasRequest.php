<?php

// Lokasi form request modul Uraian Tugas / JOBDESK
namespace Modules\UraianTugas\Http\Requests;

// Helper batas ukuran unggahan dari Setting Parameter (unggah_scan_mb)
use App\Support\Unggahan;
// Class dasar Form Request
use Illuminate\Foundation\Http\FormRequest;
// Query builder untuk validasi unik tanpa beda huruf besar/kecil
use Illuminate\Support\Facades\DB;
// Validator untuk validasi lanjutan daftar pemegang
use Illuminate\Validation\Validator;
// Model Uraian Tugas
use Modules\UraianTugas\Models\UraianTugas;

// Validasi form tambah / ubah Uraian Tugas / JOBDESK (1 dokumen master + 0 atau banyak SDM pemegang jabatan)
class UraianTugasRequest extends FormRequest
{
    // Dokumen yang sedang diubah (null saat tambah)
    public function uraianTugas(): ?UraianTugas
    {
        // Parameter route {uraianTugas}
        return $this->route('uraianTugas');
    }

    // Rapikan teks dan susun daftar pemegang SDM sebelum divalidasi
    protected function prepareForValidation(): void
    {
        $data = [];
        // Rapikan spasi pada kolom teks tunggal
        foreach (['nomor', 'judul', 'lokasi_perusahaan', 'nama_jabatan'] as $kolom) {
            if ($this->has($kolom)) {
                $nilai = trim((string) $this->input($kolom));
                $data[$kolom] = $kolom === 'nomor' ? ($nilai === '' ? null : preg_replace('/\s+/', ' ', $nilai)) : $nilai;
            }
        }
        // Rapikan kolom 3 tanda tangan pengesah (Direktur, HRD, Kepala Unit)
        foreach (UraianTugas::SLOT_TTD_PENGESAH as $slot) {
            foreach (['kode', 'nama', 'jabatan'] as $bagian) {
                $kolom = "ttd_{$slot}_{$bagian}";
                if ($this->has($kolom)) {
                    $nilai = trim((string) $this->input($kolom));
                    $data[$kolom] = $nilai === '' ? null : $nilai;
                }
            }
        }

        // Susun ulang daftar pemegang jabatan (pertahankan kunci indeks asli agar cocok dengan berkas pemegang.*.file_scan)
        $pemegangMasuk = $this->input('pemegang');
        if (is_array($pemegangMasuk)) {
            $pemegangRapi = [];
            foreach ($pemegangMasuk as $indeksAsli => $baris) {
                if (! is_array($baris)) {
                    continue;
                }
                $id = isset($baris['id']) && $baris['id'] !== '' ? (int) $baris['id'] : null;
                $kode = trim((string) ($baris['kode'] ?? ''));
                $nama = trim((string) ($baris['nama'] ?? ''));
                $jabatan = trim((string) ($baris['jabatan'] ?? ''));
                $adaBerkas = $this->hasFile("pemegang.{$indeksAsli}.file_scan");

                // Abaikan baris kosong (belum dipilih, belum diketik, dan tidak ada file)
                if ($kode === '' && $nama === '' && ! $adaBerkas) {
                    continue;
                }

                $pemegangRapi[$indeksAsli] = [
                    'id' => $id,
                    'kode' => $kode === '' ? null : $kode,
                    'nama' => $nama,
                    'jabatan' => $jabatan === '' ? 'Pemegang Jabatan' : $jabatan,
                ];
            }
            $data['pemegang'] = $pemegangRapi;
        } elseif (! $this->has('pemegang') && trim((string) $this->input('ttd_penerima_nama', '')) !== '') {
            // Kompatibilitas bila request lama masih mengirim ttd_penerima_*
            $kodeLama = trim((string) $this->input('ttd_penerima_kode', ''));
            $jabatanLama = trim((string) $this->input('ttd_penerima_jabatan', ''));
            $data['pemegang'] = [[
                'id' => null,
                'kode' => $kodeLama === '' ? null : $kodeLama,
                'nama' => trim((string) $this->input('ttd_penerima_nama')),
                'jabatan' => $jabatanLama === '' ? 'Pemegang Jabatan' : $jabatanLama,
            ]];
        }

        $this->merge($data);
    }

    // Aturan validasi
    public function rules(): array
    {
        // Dokumen lama (null saat tambah)
        $dokumen = $this->uraianTugas();

        // Aturan dasar
        $aturan = [
            // Nomor dokumen: kosong = otomatis (tambah) / tetap (ubah); tidak boleh duplikat (case-insensitive)
            'nomor' => [
                'nullable',
                'string',
                'max:80',
                function (string $attribute, mixed $value, \Closure $fail) use ($dokumen): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $duplikat = DB::table('uraian_tugas')
                        ->whereRaw('LOWER(nomor) = ?', [mb_strtolower((string) $value)])
                        ->whereNull('deleted_at')
                        ->when($dokumen, fn ($q) => $q->where('id', '!=', $dokumen->id))
                        ->exists();
                    if ($duplikat) {
                        $fail('Nomor dokumen ini sudah dipakai Uraian Tugas lain.');
                    }
                },
            ],
            // 1. Judul Uraian Tugas atau JOBDESK
            'judul' => ['required', 'string', 'max:200'],
            // 2. Lokasi Perusahaan
            'lokasi_perusahaan' => ['required', 'string', 'max:200'],
            // 3. Nama Uraian Tugas atau JOBDESK
            'nama_jabatan' => ['required', 'string', 'max:200'],
            // 4. Uraian Tugas (HTML editor)
            'uraian_tugas' => ['required', 'string', 'max:2000000'],
            // 5. Tanggung Jawab (HTML editor)
            'tanggung_jawab' => ['required', 'string', 'max:2000000'],
            // 6. Wewenang (HTML editor)
            'wewenang' => ['required', 'string', 'max:2000000'],
            // Daftar SDM pemegang jabatan (boleh 0, 1, atau banyak SDM; opsional langsung upload berkas TTD & cap basah per SDM)
            'pemegang' => ['nullable', 'array', 'max:100'],
            'pemegang.*.id' => ['nullable', 'integer'],
            'pemegang.*.kode' => ['nullable', 'string', 'max:100'],
            'pemegang.*.nama' => ['required', 'string', 'max:150'],
            'pemegang.*.jabatan' => ['nullable', 'string', 'max:150'],
            'pemegang.*.file_scan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', Unggahan::aturan('scan')],
        ];

        // 7–9. Tiga kolom tanda tangan pengesah (Direktur, HRD, Kepala Unit)
        foreach (UraianTugas::SLOT_TTD_PENGESAH as $slot) {
            $aturan["ttd_{$slot}_kode"] = ['nullable', 'string', 'max:100'];
            $aturan["ttd_{$slot}_nama"] = ['nullable', 'string', 'max:150'];
            $aturan["ttd_{$slot}_jabatan"] = ['nullable', 'string', 'max:150'];
        }

        return $aturan;
    }

    // Cegah SDM yang sama masuk lebih dari satu kali dalam satu dokumen jobdesk
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $pemegang = $this->input('pemegang');
                if (! is_array($pemegang)) {
                    return;
                }

                $terpakai = [];
                foreach ($pemegang as $indeks => $baris) {
                    $kode = $baris['kode'] ?? null;
                    $nama = (string) ($baris['nama'] ?? '');
                    if ($nama === '') {
                        continue;
                    }

                    $kunci = $kode !== null && $kode !== ''
                        ? 'kode:'.mb_strtolower((string) $kode)
                        : 'nama:'.mb_strtolower($nama);

                    if (isset($terpakai[$kunci])) {
                        $validator->errors()->add("pemegang.{$indeks}.nama", 'SDM yang sama tidak boleh ditambahkan lebih dari sekali pada satu jobdesk.');
                    } else {
                        $terpakai[$kunci] = true;
                    }
                }
            },
        ];
    }

    // Nama kolom ramah bahasa Indonesia untuk pesan validasi
    public function attributes(): array
    {
        $label = [
            'nomor' => 'nomor dokumen',
            'judul' => 'judul Uraian Tugas / Jobdesk',
            'lokasi_perusahaan' => 'lokasi perusahaan',
            'nama_jabatan' => 'nama Uraian Tugas / Jobdesk',
            'uraian_tugas' => 'uraian tugas',
            'tanggung_jawab' => 'tanggung jawab',
            'wewenang' => 'wewenang',
            'pemegang' => 'daftar pemegang jabatan',
            'pemegang.*.kode' => 'pilihan SDM',
            'pemegang.*.nama' => 'nama SDM pemegang jabatan',
            'pemegang.*.jabatan' => 'jabatan pada TTD',
            'pemegang.*.file_scan' => 'berkas copy TTD & cap basah',
        ];

        foreach (UraianTugas::SLOT_TTD_PENGESAH as $slot) {
            $info = UraianTugas::SLOT_TTD[$slot];
            $label["ttd_{$slot}_kode"] = "parameter TTD {$info['label']}";
            $label["ttd_{$slot}_nama"] = "nama {$info['label']}";
            $label["ttd_{$slot}_jabatan"] = "jabatan {$info['label']}";
        }

        return $label;
    }
}
