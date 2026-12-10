<?php

// Lokasi model modul SPO & Formulir
namespace Modules\Spo\Models;

// Model unit pemohon
// Pilihan perihal
use Modules\Spo\Enums\PerihalFormulir;
use App\Models\Unit;
// Model pengguna (pencatat)
use App\Models\User;
// Parameter sistem (kode instansi)
use App\Support\Parameter;
// Model dasar Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi milik
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Hapus lunak
use Illuminate\Database\Eloquent\SoftDeletes;
// Tanggal
use Illuminate\Support\Carbon;
// Nomor urut tahunan bersama SPO
use Modules\Spo\Models\Concerns\PunyaNomorTahunan;

// Arsip Formulir (langkah 13.11): formulir yang SUDAH DIISI & di-TTD user (hasil scan), berasal dari salah satu Master Formulir.
// Nomor: 001/FORM-1/SIMRS/RSBH-II/XII/2026 — urut per jenis formulir per tahun, bulan Romawi & tahun dari tanggal pembuatan.
class Formulir extends Model
{
    // Nomor urut tahunan + hapus lunak
    use PunyaNomorTahunan, SoftDeletes;

    // Nama tabel (tidak dijamakkan)
    protected $table = 'formulir';

    // Kolom yang boleh diisi massal (nomor, nomor_urut, tahun diatur lewat PunyaNomorTahunan)
    protected $fillable = ['master_formulir_id', 'tanggal', 'unit_id', 'nama_pemohon', 'perihal', 'file', 'nama_file', 'created_by'];

    // Konversi tipe kolom
    protected function casts(): array
    {
        // Tanggal pembuatan = tanggal; perihal = pilihan tetap (enum)
        return ['tanggal' => 'date', 'perihal' => PerihalFormulir::class];
    }

    // Hitungan nomor dipisah per jenis formulir (FORM-1 001, 002…; FORM-2 mulai 001 lagi)
    protected static function lingkupNomor(array $data): array
    {
        // Per master formulir
        return ['master_formulir_id' => $data['master_formulir_id'] ?? null];
    }

    // Susun nomor otomatis: 3 digit / kode formulir / kode instansi / bulan Romawi tanggal pembuatan / tahun
    public static function susunNomor(int $urut, Carbon $tanggal, array $data = []): string
    {
        // Kode jenis formulir (FORM-1), dari data yang disimpan
        $kode = MasterFormulir::withTrashed()->whereKey($data['master_formulir_id'] ?? 0)->value('kode') ?? 'FORM-?';

        // Contoh: 001/FORM-1/SIMRS/RSBH-II/XII/2026
        return sprintf('%03d/%s/%s/%s/%d', $urut, $kode, Parameter::ambil('surat_kode_instansi', 'SIMRS/RSBH-II'), static::bulanRomawi($tanggal->month), $tanggal->year);
    }

    // Relasi: asal formulir (jenis); yang sudah dihapus tetap terbaca
    public function master(): BelongsTo
    {
        // Kolom master_formulir_id
        return $this->belongsTo(MasterFormulir::class, 'master_formulir_id')->withTrashed();
    }

    // Relasi: unit pemohon
    public function unit(): BelongsTo
    {
        // Kolom unit_id; unit yang sudah dihapus tetap terbaca namanya
        return $this->belongsTo(Unit::class, 'unit_id')->withTrashed();
    }

    // Relasi: pencatat
    public function pembuat(): BelongsTo
    {
        // Kolom created_by
        return $this->belongsTo(User::class, 'created_by');
    }
}
