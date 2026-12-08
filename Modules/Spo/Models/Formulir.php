<?php

// Lokasi model modul SPO
namespace Modules\Spo\Models;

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
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;
// Tanggal
use Illuminate\Support\Carbon;
// Nomor urut per tahun
use Modules\Spo\Models\Concerns\PunyaNomorTahunan;

// Register Formulir (tabel formulir, langkah 12.1): berkas formulir diunggah (tidak ada format baku),
// nomor otomatis FORM-<urut>/<surat_kode_instansi>/<bulan Romawi>/<tahun> atau diketik untuk formulir lama.
class Formulir extends Model
{
    // Soft delete + nomor urut per tahun
    use PunyaNomorTahunan, SoftDeletes;

    // Nama tabel di database
    protected $table = 'formulir';

    // Kolom yang boleh diisi lewat create() / update() (nomor diisi lewat simpanBernomor / gantiNomor)
    protected $fillable = ['nama', 'tanggal', 'file', 'nama_file', 'keterangan', 'created_by'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Tanggal dibaca sebagai Carbon
        return ['tanggal' => 'date'];
    }

    // Susun nomor otomatis, mis. FORM-1/SIMRS/RSBH-II/XII/2026
    public static function susunNomor(int $urut, Carbon $tanggal): string
    {
        // FORM-urut / instansi / bulan Romawi / tahun
        return sprintf('FORM-%d/%s/%s/%d', $urut, Parameter::ambil('surat_kode_instansi', 'SIMRS/RSBH-II'), static::bulanRomawi($tanggal->month), $tanggal->year);
    }

    // Relasi: SPO yang merujuk formulir ini (Form Terkait)
    public function spo(): BelongsToMany
    {
        // Lewat tabel spo_formulir
        return $this->belongsToMany(Spo::class, 'spo_formulir')->withTimestamps();
    }

    // Relasi: akun pencatat
    public function pembuat(): BelongsTo
    {
        // created_by → users.id
        return $this->belongsTo(User::class, 'created_by');
    }

    // Teks untuk daftar Form Terkait, mis. "Formulir Permintaan Akses (FORM-1/SIMRS/RSBH-II/XII/2026)"
    public function labelLengkap(): string
    {
        // Nama + nomor
        return "{$this->nama} ({$this->nomor})";
    }
}
