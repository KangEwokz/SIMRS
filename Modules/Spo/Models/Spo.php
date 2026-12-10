<?php

// Lokasi model modul SPO
namespace Modules\Spo\Models;

// Master kelompok SPO
use App\Models\KelompokSpo;
// Model akun
use App\Models\User;
// Pembaca Setting Parameter
use App\Support\Parameter;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi milik satu
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Tipe relasi banyak ke banyak
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
// Tipe relasi satu ke banyak
use Illuminate\Database\Eloquent\Relations\HasMany;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Tanggal
use Illuminate\Support\Carbon;
// Nomor urut per tahun
use Modules\Spo\Models\Concerns\PunyaNomorTahunan;

// Register SPO / Standar Prosedur Operasional (tabel spo, langkah 12.1).
//   sumber 'sistem' : isi 5 bagian tetap (Pengertian, Tujuan, Kebijakan, Prosedur, Unit Terkait) dibuat lewat editor, dicetak PDF / Word
//   sumber 'unggah' : SPO lama, file dokumennya diunggah (tombol View membuka file)
// Nomor otomatis 001/SPO/<surat_kode_instansi>/<bulan Romawi>/<tahun>, urut per tahun (reset 1 Januari), atau diketik untuk SPO lama.
// Revisi: nomor tetap, No. Revisi naik, versi lama disimpan di spo_revisi.
class Spo extends Model
{
    // Soft delete + nomor urut per tahun
    use PunyaNomorTahunan, SoftDeletes;

    // Lima bagian isi SPO (kolom => judul), urutan sesuai cetakan
    public const BAGIAN = ['pengertian' => 'Pengertian', 'tujuan' => 'Tujuan', 'kebijakan' => 'Kebijakan', 'prosedur' => 'Prosedur', 'unit_terkait' => 'Unit Terkait'];

    // Sumber SPO: nilai => label
    public const SUMBER = ['sistem' => 'Dibuat di sistem', 'unggah' => 'Unggah (SPO lama)'];

    // Nama tabel di database
    protected $table = 'spo';

    // Kolom yang boleh diisi lewat create() / update() (nomor diisi lewat simpanBernomor / gantiNomor)
    protected $fillable = [
        'kelompok_spo_id', 'judul', 'tanggal_terbit', 'revisi', 'sumber',
        'pengertian', 'tujuan', 'kebijakan', 'prosedur', 'unit_terkait',
        'ditetapkan_nama', 'ditetapkan_jabatan', 'jumlah_halaman',
        'file_dokumen', 'nama_file_dokumen', 'file_scan', 'scan_oleh', 'scan_at', 'created_by',
    ];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Tanggal & angka
        return ['tanggal_terbit' => 'date', 'scan_at' => 'datetime', 'revisi' => 'integer', 'jumlah_halaman' => 'integer'];
    }

    // Susun nomor otomatis, mis. 001/SPO/SIMRS/RSBH-II/XII/2026
    public static function susunNomor(int $urut, Carbon $tanggal, array $data = []): string
    {
        // 3 digit / SPO / instansi / bulan Romawi / tahun
        return sprintf('%03d/SPO/%s/%s/%d', $urut, Parameter::ambil('surat_kode_instansi', 'SIMRS/RSBH-II'), static::bulanRomawi($tanggal->month), $tanggal->year);
    }

    // Penanda tangan "Ditetapkan" dari Setting Parameter (disimpan ke SPO saat disimpan, arsip tidak berubah kalau Direktur berganti)
    public static function penandaTangan(): array
    {
        // Nama RS ditulis "RS. ..." seperti contoh SPO, mis. "Direktur RS. Bhakti Husada II Purwakarta"
        $rs = preg_replace('/^Rumah Sakit\s+/i', 'RS. ', Parameter::namaRs());

        // Kolom snapshot
        return [
            // Nama Direktur
            'ditetapkan_nama' => Parameter::ambil('direktur_rsbh2pwk') ?: null,
            // Jabatan lengkap
            'ditetapkan_jabatan' => trim(Parameter::ambil('jabatan_direktur', 'Direktur').' '.$rs),
        ];
    }

    // Relasi: kelompok SPO (termasuk yang sudah dinonaktifkan/dihapus supaya arsip tetap terbaca)
    public function kelompok(): BelongsTo
    {
        // kelompok_spo_id → kelompok_spo.id
        return $this->belongsTo(KelompokSpo::class, 'kelompok_spo_id')->withTrashed();
    }

    // Relasi: Form Terkait = Master Formulir (formulir kosong) yang dirujuk SPO ini (langkah 13.11)
    public function formulir(): BelongsToMany
    {
        // Lewat tabel spo_formulir; formulir yang sudah dihapus tetap terbaca; urut kode FORM-1, FORM-2, …
        return $this->belongsToMany(MasterFormulir::class, 'spo_formulir', 'spo_id', 'master_formulir_id')->withTimestamps()->withTrashed()->orderBy('master_formulir.kode_urut');
    }

    // Relasi: riwayat revisi (versi lama), terbaru dulu
    public function riwayat(): HasMany
    {
        // spo_revisi.spo_id → spo.id
        return $this->hasMany(SpoRevisi::class, 'spo_id')->orderByDesc('revisi');
    }

    // Relasi: akun pencatat
    public function pembuat(): BelongsTo
    {
        // created_by → users.id
        return $this->belongsTo(User::class, 'created_by');
    }

    // Relasi: akun pengunggah scan TTD
    public function pengunggahScan(): BelongsTo
    {
        // scan_oleh → users.id
        return $this->belongsTo(User::class, 'scan_oleh');
    }

    // SPO dibuat di sistem (punya isi 5 bagian)?
    public function buatanSistem(): bool
    {
        // Bandingkan sumber
        return $this->sumber === 'sistem';
    }

    // No. Revisi 2 digit, mis. 0 → "00"
    public function labelRevisi(): string
    {
        // Rata kiri nol
        return sprintf('%02d', (int) $this->revisi);
    }

    // Label sumber untuk tampilan
    public function labelSumber(): string
    {
        // Dari daftar sumber
        return self::SUMBER[$this->sumber] ?? $this->sumber;
    }

    // Tanggal terbit seperti contoh SPO: "16 November 2026" (kosong = "-")
    public function tanggalTerbitPanjang(): string
    {
        // Format panjang bahasa Indonesia
        return $this->tanggal_terbit ? $this->tanggal_terbit->locale('id')->translatedFormat('j F Y') : '-';
    }

    // Salinan isi versi sekarang untuk riwayat revisi (kolom data spo_revisi)
    public function salinan(): array
    {
        // Kolom isi + nama kelompok + daftar formulir
        return [
            'nomor' => $this->nomor,
            'judul' => $this->judul,
            'kelompok_spo_id' => $this->kelompok_spo_id,
            'kelompok' => $this->kelompok?->nama,
            'tanggal_terbit' => $this->tanggal_terbit?->toDateString(),
            'sumber' => $this->sumber,
            'pengertian' => $this->pengertian,
            'tujuan' => $this->tujuan,
            'kebijakan' => $this->kebijakan,
            'prosedur' => $this->prosedur,
            'unit_terkait' => $this->unit_terkait,
            'ditetapkan_nama' => $this->ditetapkan_nama,
            'ditetapkan_jabatan' => $this->ditetapkan_jabatan,
            'jumlah_halaman' => $this->jumlah_halaman,
            'scan_at' => $this->scan_at?->toDateTimeString(),
            // Form terkait saat itu
            'formulir' => $this->formulir->map(fn (MasterFormulir $f) => ['id' => $f->id, 'nomor' => $f->nomor, 'nama' => $f->nama])->values()->all(),
        ];
    }

    // Bentuk ulang SPO versi lama dari riwayat revisi (tidak disimpan, hanya untuk dilihat / dicetak)
    public static function dariRevisi(self $spo, SpoRevisi $revisi): self
    {
        // Data salinan
        $d = $revisi->data;
        // Model sementara dengan isi versi lama
        $lama = new self(collect($d)->only(['judul', 'kelompok_spo_id', 'tanggal_terbit', 'sumber', 'pengertian', 'tujuan', 'kebijakan', 'prosedur', 'unit_terkait', 'ditetapkan_nama', 'ditetapkan_jabatan', 'jumlah_halaman'])->all());
        // Nomor & No. Revisi versi itu
        $lama->forceFill(['id' => $spo->id, 'nomor' => $d['nomor'] ?? $spo->nomor, 'revisi' => $revisi->revisi, 'file_dokumen' => $revisi->file_dokumen, 'nama_file_dokumen' => $revisi->nama_file_dokumen, 'file_scan' => $revisi->file_scan]);
        // Kelompok (nama saat itu)
        $lama->setRelation('kelompok', new KelompokSpo(['nama' => $d['kelompok'] ?? '-']));
        // Form terkait saat itu
        $lama->setRelation('formulir', collect($d['formulir'] ?? [])->map(fn ($f) => (new MasterFormulir())->forceFill($f)));

        // Model versi lama
        return $lama;
    }
}
