<?php

// Lokasi model modul Surat Keluar
namespace Modules\SuratKeluar\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Relasi "punya banyak"
use Illuminate\Database\Eloquent\Relations\HasMany;

// Tindak Lanjut SPA (7 Des 2026): satu baris per surat Pengajuan Anggaran, diisi bertahap dan setiap tahap terkunci setelah disimpan.
// Urutan: kirim Logistik Umum → Keuangan → PT → estimasi (realisasi / menggantung) → pencairan → belanja → kembalian → serah terima.
class SuratKeluarTindakLanjut extends Model
{
    // Nama tabel di database
    protected $table = 'surat_keluar_tindak_lanjut';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        'surat_keluar_id', 'kirim_logistik_at', 'kirim_keuangan_at', 'kirim_pt_at', 'estimasi_realisasi', 'status_pt', 'info_dari', 'status_pt_catatan',
        'nominal_cair', 'cair_sesuai', 'cair_catatan', 'nominal_netto', 'barang_dibelanjakan', 'bukti_invoice',
        'nominal_kembalian', 'penerima_kembalian', 'bukti_serah_terima', 'status', 'selesai_at',
    ];

    // Konversi tipe kolom otomatis
    protected function casts(): array
    {
        // Daftar konversi
        return [
            'kirim_logistik_at' => 'datetime', 'kirim_keuangan_at' => 'datetime', 'kirim_pt_at' => 'datetime',
            'estimasi_realisasi' => 'date', 'selesai_at' => 'datetime',
            'nominal_cair' => 'decimal:2', 'nominal_netto' => 'decimal:2', 'nominal_kembalian' => 'decimal:2',
        ];
    }

    // Tahap berurutan: kunci => [kelompok, judul]
    public const TAHAP = [
        // Tahap 1: pengiriman surat
        'kirim_logistik' => ['Tahap 1 · Pengiriman surat', 'IT → Logistik Umum'],
        'kirim_keuangan' => ['Tahap 1 · Pengiriman surat', 'Logistik Umum → Keuangan'],
        'kirim_pt' => ['Tahap 1 · Pengiriman surat', 'Keuangan → PT'],
        // Tahap 2–6
        'estimasi' => ['Tahap 2 · Di PT', 'Estimasi realisasi & status'],
        'pencairan' => ['Tahap 3 · Realisasi', 'Nominal dicairkan'],
        'belanja' => ['Tahap 4 · Belanja', 'Barang dibelanjakan & invoice'],
        'kembalian' => ['Tahap 5 · Kembalian', 'Kembalian ke Keuangan'],
        'serah_terima' => ['Tahap 6 · Serah terima', 'Serah terima kembalian'],
    ];

    // Status di PT (tahap 2): nilai => [label, warna badge, keterangan]
    public const STATUS_PT = [
        // Masih menunggu, bisa diperbarui
        'proses' => ['Proses menunggu realisasi', 'dikerjakan', 'Masih menunggu keputusan; bisa diperbarui nanti.'],
        // Lanjut ke pencairan
        'realisasi' => ['Realisasi', 'selesai', 'Disetujui, lanjut ke pencairan dana.'],
        // Ada informasi tidak direalisasi → selesai
        'tidak_realisasi' => ['Tidak realisasi', 'rusak', 'Ada informasi dari Logistik Umum / Keuangan bahwa SPA tidak direalisasi. Tracking SELESAI.'],
        // Tidak ada informasi sama sekali → selesai
        'menggantung' => ['Menggantung', 'antri', 'Tidak ada informasi sama sekali tentang kelanjutan SPA. Tracking SELESAI.'],
    ];

    // Sumber informasi tidak realisasi: nilai => label
    public const INFO_DARI = ['logistik_umum' => 'Logistik Umum', 'keuangan' => 'Keuangan'];

    // Relasi: surat induk
    public function surat(): BelongsTo
    {
        // surat_keluar_id → surat_keluar.id
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id');
    }

    // Relasi: riwayat pencatatan
    public function log(): HasMany
    {
        // Urut waktu
        return $this->hasMany(SuratKeluarTindakLanjutLog::class, 'surat_keluar_tindak_lanjut_id')->orderBy('id');
    }

    // Relasi: riwayat follow up (terbaru di atas)
    public function followUp(): HasMany
    {
        // Urut waktu follow up terbaru
        return $this->hasMany(SuratKeluarTindakLanjutFollowUp::class, 'surat_keluar_tindak_lanjut_id')->orderByDesc('follow_up_at')->orderByDesc('id');
    }

    // Masih "Proses menunggu realisasi" dan tanggal estimasi sudah lewat (sebelum hari ini) → tampil berkedip + tombol Follow Up
    public function lewatEstimasi(): bool
    {
        // Proses + estimasi terisi + sebelum hari ini
        return $this->status_pt === 'proses' && $this->status !== 'selesai' && $this->estimasi_realisasi !== null && $this->estimasi_realisasi->lt(today());
    }

    // Tahap sudah selesai (terkunci)?
    public function selesaiTahap(string $tahap): bool
    {
        // Syarat selesai per tahap
        return match ($tahap) {
            // Waktu kirim terisi
            'kirim_logistik' => $this->kirim_logistik_at !== null,
            'kirim_keuangan' => $this->kirim_keuangan_at !== null,
            'kirim_pt' => $this->kirim_pt_at !== null,
            // Status di PT sudah final (Proses masih bisa diperbarui)
            'estimasi' => in_array($this->status_pt, ['realisasi', 'tidak_realisasi', 'menggantung'], true),
            // Nominal cair terisi
            'pencairan' => $this->nominal_cair !== null,
            // Netto terisi
            'belanja' => $this->nominal_netto !== null,
            // Kembalian terisi (0 boleh)
            'kembalian' => $this->nominal_kembalian !== null,
            // Bukti serah terima ada, atau dilewati karena kembalian 0
            'serah_terima' => $this->bukti_serah_terima !== null || ($this->nominal_kembalian !== null && (float) $this->nominal_kembalian == 0.0),
            // Kunci tidak dikenal
            default => false,
        };
    }

    // Tracking ditutup di PT (Tidak realisasi / Menggantung): tahap 3–6 tidak dilanjutkan
    public function ditutupDiPt(): bool
    {
        // Dua status penutup
        return in_array($this->status_pt, ['tidak_realisasi', 'menggantung'], true);
    }

    // Tahap tidak dilanjutkan (setelah tracking ditutup di PT)?
    public function tidakDilanjutkan(string $tahap): bool
    {
        // Tahap sesudah estimasi saat ditutup di PT
        return $this->ditutupDiPt() && in_array($tahap, ['pencairan', 'belanja', 'kembalian', 'serah_terima'], true);
    }

    // Tahap serah terima dilewati (tidak ada kembalian)?
    public function serahTerimaDilewati(): bool
    {
        // Kembalian 0
        return $this->nominal_kembalian !== null && (float) $this->nominal_kembalian == 0.0;
    }

    // Tahap yang sedang menunggu diisi (null kalau semua selesai)
    public function tahapAktif(): ?string
    {
        // Ditutup di PT → tidak ada tahap lagi
        if ($this->ditutupDiPt()) {
            // Selesai
            return null;
        }
        // Tahap pertama yang belum selesai
        foreach (array_keys(self::TAHAP) as $tahap) {
            // Belum selesai
            if (! $this->selesaiTahap($tahap)) {
                // Inilah tahap aktif
                return $tahap;
            }
        }

        // Semua selesai
        return null;
    }

    // Label & warna badge status saat ini: [label, warna]
    public function statusLabel(): array
    {
        // Sesuai tahap aktif
        return match ($this->tahapAktif()) {
            // Belum dikirim
            'kirim_logistik' => ['Belum dikirim', 'antri'],
            // Posisi surat
            'kirim_keuangan' => ['Di Logistik Umum', 'dikerjakan'],
            'kirim_pt' => ['Di Keuangan', 'dikerjakan'],
            // Di PT: belum ada status / proses menunggu realisasi
            'estimasi' => match (true) {
                // Estimasi sudah lewat → perlu follow up
                $this->lewatEstimasi() => ['Lewat estimasi · perlu follow up', 'rusak'],
                // Masih menunggu
                $this->status_pt === 'proses' => ['Proses menunggu realisasi', 'dikerjakan'],
                // Baru sampai di PT
                default => ['Di PT', 'dikerjakan'],
            },
            // Setelah realisasi
            'pencairan' => ['Realisasi · menunggu pencairan', 'dikerjakan'],
            'belanja' => ['Dana cair · belum dibelanjakan', 'dikerjakan'],
            'kembalian' => ['Menunggu data kembalian', 'antri'],
            'serah_terima' => ['Menunggu serah terima kembalian', 'antri'],
            // Semua selesai: ditutup di PT (Tidak realisasi / Menggantung) atau lengkap
            default => match ($this->status_pt) {
                'tidak_realisasi' => ['Selesai · Tidak realisasi', 'rusak'],
                'menggantung' => ['Selesai · Menggantung', 'antri'],
                default => ['Selesai', 'selesai'],
            },
        };
    }

    // Label status untuk surat tanpa baris tindak lanjut (belum ada tahap yang diisi)
    public static function labelKosong(): array
    {
        // Belum dikirim
        return ['Belum dikirim', 'antri'];
    }

    // Format rupiah, mis. "Rp 1.250.000"
    public static function rupiah($nilai): string
    {
        // Kosong
        if ($nilai === null) {
            // Tanda strip
            return '—';
        }
        // Desimal hanya tampil kalau ada sen
        $desimal = fmod((float) $nilai, 1.0) != 0.0 ? 2 : 0;

        // Titik ribuan, koma desimal
        return 'Rp '.number_format((float) $nilai, $desimal, ',', '.');
    }
}
