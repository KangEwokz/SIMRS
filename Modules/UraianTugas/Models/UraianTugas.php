<?php

// Lokasi model modul Uraian Tugas / JOBDESK
namespace Modules\UraianTugas\Models;

// Model akun pencatat
use App\Models\User;
// Pembaca Setting Parameter
use App\Support\Parameter;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi milik satu
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi punya banyak
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Tanggal
use Illuminate\Support\Carbon;
// Nomor urut per tahun (reset 1 Januari, antre lewat pg_advisory_xact_lock)
use Modules\Spo\Models\Concerns\PunyaNomorTahunan;

// Dokumen Uraian Tugas / JOBDESK (tabel uraian_tugas, kelompok Pekerjaan).
// Format nomor otomatis: 001/JOBDESK/SIMRS/<bulan Romawi>/<tahun>, reset setahun sekali sama seperti SPO.
// Isi 3 bagian (Uraian Tugas, Tanggung Jawab, Wewenang) memakai editor Jodit & sanitasi HtmlAman seperti SPO.
// Empat tanda tangan di-snapshot saat disimpan agar arsip lama tidak berubah bila pejabat berganti.
class UraianTugas extends Model
{
    // Soft delete + nomor urut per tahun
    use PunyaNomorTahunan, SoftDeletes;

    // Tiga bagian isi dokumen (kolom => judul), urutan sesuai cetakan PDF & Word
    public const BAGIAN = [
        'uraian_tugas' => 'Uraian Tugas',
        'tanggung_jawab' => 'Tanggung Jawab',
        'wewenang' => 'Wewenang',
    ];

    // Empat slot tanda tangan berurutan dari KIRI ke KANAN (posisi menghadap monitor):
    //   1. Paling kiri        : Disetujui / Direktur
    //   2. Posisi ke-3 kanan  : Mengetahui / HRD
    //   3. Tengah (ke-2 kanan): Mengetahui / Kepala Unit
    //   4. Paling kanan       : Yang Menerima / Pemegang Jabatan
    public const SLOT_TTD = [
        'direktur' => [
            'peran' => 'Disetujui',
            'label' => 'Disetujui / Direktur',
            'posisi' => 'Paling kiri',
            'kode_bawaan' => 'direktur_rsbh2pwk',
            'jabatan_bawaan' => 'Direktur',
        ],
        'hrd' => [
            'peran' => 'Mengetahui',
            'label' => 'Mengetahui / HRD',
            'posisi' => 'Posisi ke-3 dari kanan',
            'kode_bawaan' => 'hrd',
            'jabatan_bawaan' => 'HRD',
        ],
        'kanit' => [
            'peran' => 'Mengetahui',
            'label' => 'Mengetahui / Kepala Unit',
            'posisi' => 'Tengah (ke-2 dari kanan)',
            'kode_bawaan' => 'kanit_it',
            'jabatan_bawaan' => 'Kepala Unit',
        ],
        'penerima' => [
            'peran' => 'Yang Menerima',
            'label' => 'Yang Menerima / Pemegang Jabatan',
            'posisi' => 'Paling kanan',
            'kode_bawaan' => '',
            'jabatan_bawaan' => 'Pemegang Jabatan',
        ],
    ];

    // Tiga slot TTD pengesah yang melekat pada master dokumen (slot 4 "penerima" diambil dari daftar pemegang SDM)
    public const SLOT_TTD_PENGESAH = ['direktur', 'hrd', 'kanit'];

    // Nama tabel di database
    protected $table = 'uraian_tugas';

    // Kolom yang boleh diisi lewat create() / update() (nomor, nomor_urut, tahun diisi lewat simpanBernomor / gantiNomor)
    protected $fillable = [
        'judul',
        'lokasi_perusahaan',
        'nama_jabatan',
        'uraian_tugas',
        'tanggung_jawab',
        'wewenang',
        'ttd_direktur_kode',
        'ttd_direktur_nama',
        'ttd_direktur_jabatan',
        'ttd_hrd_kode',
        'ttd_hrd_nama',
        'ttd_hrd_jabatan',
        'ttd_kanit_kode',
        'ttd_kanit_nama',
        'ttd_kanit_jabatan',
        'ttd_penerima_kode',
        'ttd_penerima_nama',
        'ttd_penerima_jabatan',
        'jumlah_halaman',
        'created_by',
    ];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Angka bulat
        return ['jumlah_halaman' => 'integer'];
    }

    // Susun nomor otomatis: No_urut_3_angka/JOBDESK/SIMRS/bulan_romawi/tahun (mis. 001/JOBDESK/SIMRS/XII/2026)
    public static function susunNomor(int $urut, Carbon $tanggal, array $data = []): string
    {
        // 3 digit / JOBDESK / SIMRS / bulan Romawi / tahun
        return sprintf('%03d/JOBDESK/SIMRS/%s/%d', $urut, static::bulanRomawi($tanggal->month), $tanggal->year);
    }

    // Lokasi perusahaan bawaan dari Parameter Kop RS (mis. "RS BHAKTI HUSADA II PURWAKARTA")
    public static function lokasiBawaan(): string
    {
        // Ambil nama RS + kota dari Setting Parameter
        $nama = trim(Parameter::namaRs());
        if ($nama === '') {
            // Cadangan bawaan
            return 'RS BHAKTI HUSADA II PURWAKARTA';
        }
        // Singkat "Rumah Sakit " menjadi "RS " lalu huruf besar semua
        $ringkas = preg_replace('/^Rumah Sakit\s+/i', 'RS ', $nama);

        // Huruf kapital
        return mb_strtoupper((string) $ringkas);
    }

    // Nilai awal 4 kolom TTD diambil dari Parameter › Surat & Dokumen (Parameter::pejabat())
    public static function bawaanTtd(): array
    {
        // Semua pasangan pejabat di Setting Parameter
        $pejabat = Parameter::pejabat();
        // Hasil kolom awal
        $hasil = [];

        foreach (self::SLOT_TTD as $slot => $info) {
            $kode = $info['kode_bawaan'];
            $p = $kode !== '' ? ($pejabat[$kode] ?? null) : null;

            $hasil["ttd_{$slot}_kode"] = $p !== null ? $kode : '';
            $hasil["ttd_{$slot}_nama"] = $p['nama'] ?? '';
            $hasil["ttd_{$slot}_jabatan"] = ($p['jabatan'] ?? '') !== '' ? $p['jabatan'] : $info['jabatan_bawaan'];
        }

        // Kembalikan nilai awal
        return $hasil;
    }

    // Daftar 4 tanda tangan berurutan KIRI → KANAN untuk tampilan detail, PDF, dan Word.
    // Bila $pemegang diberikan, slot ke-4 (Yang Menerima / Pemegang Jabatan) otomatis memakai nama & jabatan SDM tersebut.
    // Bila $pemegang null, slot ke-4 tampil kosong (garis titik-titik) sebagai template cetak master.
    public function daftarTtd(?UraianTugasPemegang $pemegang = null): array
    {
        $daftar = [];
        foreach (self::SLOT_TTD as $slot => $info) {
            if ($slot === 'penerima') {
                $nama = $pemegang !== null ? trim((string) $pemegang->nama) : '';
                $jabatan = $pemegang !== null
                    ? (trim((string) $pemegang->jabatan) ?: $info['jabatan_bawaan'])
                    : $info['jabatan_bawaan'];
            } else {
                $nama = trim((string) $this->{"ttd_{$slot}_nama"});
                $jabatan = trim((string) $this->{"ttd_{$slot}_jabatan"}) ?: $info['jabatan_bawaan'];
            }

            $daftar[] = [
                'slot' => $slot,
                'peran' => $info['peran'],
                'posisi' => $info['posisi'],
                'nama' => $nama,
                'jabatan' => $jabatan,
            ];
        }

        return $daftar;
    }

    // Tanggal dokumen format panjang bahasa Indonesia, mis. "19 Desember 2026"
    public function tanggalDokumenPanjang(): string
    {
        $tanggal = $this->created_at ?? now();

        return $tanggal->locale('id')->translatedFormat('j F Y');
    }

    // Relasi: daftar SDM pemegang Uraian Tugas / Jobdesk ini (bisa lebih dari 1 SDM, termasuk Kepala Unit)
    public function pemegang(): HasMany
    {
        return $this->hasMany(UraianTugasPemegang::class, 'uraian_tugas_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    // Relasi: akun pencatat
    public function pembuat(): BelongsTo
    {
        // created_by → users.id
        return $this->belongsTo(User::class, 'created_by');
    }
}
