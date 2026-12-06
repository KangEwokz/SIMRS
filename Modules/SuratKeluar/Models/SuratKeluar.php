<?php

// Lokasi model modul Surat Keluar
namespace Modules\SuratKeluar\Models;

// Master jenis surat
use App\Models\JenisSurat;
// Model akun
use App\Models\User;
// Pembaca Setting Parameter
use App\Support\Parameter;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;
// Relasi "punya satu"
use Illuminate\Database\Eloquent\Relations\HasOne;
// Fitur soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Tanggal
use Illuminate\Support\Carbon;
// Transaksi database
use Illuminate\Support\Facades\DB;

// Surat Keluar (R10 6 Des 2026): Pengajuan Anggaran, Undangan, Pemberitahuan, dst. (jenis dari master jenis_surat).
// Nomor otomatis 001/<kode jenis>/<surat_kode_instansi>/<bulan Romawi>/<tahun>, urut per jenis, reset tiap 1 Januari.
class SuratKeluar extends Model
{
    // Aktifkan soft delete (kolom deleted_at)
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'surat_keluar';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        'jenis_surat_id', 'tahun', 'nomor_urut', 'nomor', 'tanggal', 'sifat', 'perihal', 'lampiran', 'tujuan', 'isi',
        'mengetahui_kode', 'mengetahui_nama', 'mengetahui_jabatan', 'pembuat_nama', 'pembuat_jabatan',
        'file_scan', 'scan_oleh', 'scan_at', 'created_by',
    ];

    // Konversi tipe kolom otomatis
    protected function casts(): array
    {
        // Daftar konversi
        return ['tanggal' => 'date', 'scan_at' => 'datetime'];
    }

    // Pilihan sifat surat: nilai => label
    public const SIFAT = ['penting' => 'Penting', 'biasa' => 'Biasa'];

    // Angka bulan (1–12) ke angka Romawi
    public const BULAN_ROMAWI = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];

    // Relasi: jenis surat (termasuk yang sudah dinonaktifkan/dihapus supaya arsip tetap terbaca)
    public function jenis(): BelongsTo
    {
        // jenis_surat_id → jenis_surat.id
        return $this->belongsTo(JenisSurat::class, 'jenis_surat_id')->withTrashed();
    }

    // Relasi: akun pembuat
    public function pembuat(): BelongsTo
    {
        // created_by → users.id
        return $this->belongsTo(User::class, 'created_by');
    }

    // Relasi: akun pengunggah scan
    public function pengunggahScan(): BelongsTo
    {
        // scan_oleh → users.id
        return $this->belongsTo(User::class, 'scan_oleh');
    }

    // Relasi: berkas lampiran
    public function berkas(): HasMany
    {
        // surat_keluar_lampiran.surat_keluar_id
        return $this->hasMany(SuratKeluarLampiran::class, 'surat_keluar_id')->orderBy('id');
    }

    // Relasi: tindak lanjut anggaran (khusus jenis yang pakai_tindak_lanjut)
    public function tindakLanjut(): HasOne
    {
        // surat_keluar_tindak_lanjut.surat_keluar_id
        return $this->hasOne(SuratKeluarTindakLanjut::class, 'surat_keluar_id');
    }

    // Label sifat, mis. "Penting"
    public function labelSifat(): string
    {
        // Dari daftar
        return self::SIFAT[$this->sifat] ?? ucfirst((string) $this->sifat);
    }

    // Buat surat baru dengan nomor berikutnya (aman kalau dua orang menyimpan bersamaan)
    public static function buatBernomor(array $data, JenisSurat $jenis, Carbon $tanggal): self
    {
        // Satu transaksi: kunci baris jenis → hitung nomor → simpan
        return DB::transaction(function () use ($data, $jenis, $tanggal) {
            // Kunci baris jenis supaya penyimpanan bersamaan antre (tidak dapat nomor sama)
            JenisSurat::query()->whereKey($jenis->id)->lockForUpdate()->first();
            // Nomor terakhir jenis ini di tahun itu (termasuk yang dihapus, nomor tidak dipakai ulang)
            $terakhir = (int) static::withTrashed()->where('jenis_surat_id', $jenis->id)->where('tahun', $tanggal->year)->max('nomor_urut');
            // Nomor berikutnya
            $urut = $terakhir + 1;

            // Simpan
            return static::create($data + [
                // Jenis
                'jenis_surat_id' => $jenis->id,
                // Tahun urutan
                'tahun' => $tanggal->year,
                // Nomor urut
                'nomor_urut' => $urut,
                // Nomor lengkap
                'nomor' => self::susunNomor($urut, $jenis->kode, $tanggal),
                // Tanggal surat
                'tanggal' => $tanggal->toDateString(),
            ]);
        });
    }

    // Susun nomor lengkap, mis. 002/SPA/SIMRS/RSBH-II/XI/2026
    public static function susunNomor(int $urut, string $kode, Carbon $tanggal): string
    {
        // Bagian tengah dari Setting Parameter
        $instansi = Parameter::ambil('surat_kode_instansi', 'SIMRS/RSBH-II');

        // 3 digit / kode / instansi / bulan Romawi / tahun
        return sprintf('%03d/%s/%s/%s/%d', $urut, $kode, $instansi, self::BULAN_ROMAWI[$tanggal->month], $tanggal->year);
    }

    // Isi nama & jabatan penanda tangan dari Setting Parameter (dipanggil saat simpan)
    public static function penandaTangan(string $kodeMengetahui): array
    {
        // Pejabat "Mengetahui"
        $pejabat = Parameter::pejabat()[mb_strtolower($kodeMengetahui)] ?? ['nama' => '', 'jabatan' => ''];

        // Kolom snapshot
        return [
            // Mengetahui
            'mengetahui_kode' => mb_strtolower($kodeMengetahui),
            'mengetahui_nama' => $pejabat['nama'],
            'mengetahui_jabatan' => $pejabat['jabatan'],
            // Dibuat oleh: Kepala Unit IT
            'pembuat_nama' => Parameter::ambil('kanit_it'),
            'pembuat_jabatan' => Parameter::ambil('jabatan_kanit_it', 'Kepala Unit IT'),
        ];
    }
}
