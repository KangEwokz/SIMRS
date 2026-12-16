<?php

// Lokasi model modul Monitoring
namespace Modules\Monitoring\Models;

// Model Master Pengingat dari inti aplikasi
use App\Models\MasterPengingat;
// Model akun pengguna dari inti aplikasi
use App\Models\User;
// Antarmuka tanggal Carbon
use Carbon\CarbonInterface;
// Query builder untuk scope
use Illuminate\Database\Eloquent\Builder;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Tipe relasi "milik satu"
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// Trait hapus lunak
use Illuminate\Database\Eloquent\SoftDeletes;
// Facade waktu Carbon
use Illuminate\Support\Carbon;

// Model antrean & riwayat Peringatan Pertama (tabel pengingat_klien, Tahap 14).
// Terpisah total dari peringatan_klien (Kunci Layar) & penyalahgunaan_internet (Modul Penyalahgunaan).
// Mendukung cara alternatif: sisa_detik hanya berkurang saat benar-benar tampil di layar PC user.
class PengingatKlien extends Model
{
    // Hapus lunak (standar tabel transaksi)
    use SoftDeletes;

    // Nama tabel di database
    protected $table = 'pengingat_klien';

    // Nilai status: peringatan masih aktif / harus tampil di PC user
    public const STATUS_AKTIF = 'aktif';

    // Nilai status: durasi peringatan sudah habis ditonton (00:00)
    public const STATUS_SELESAI = 'selesai';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = [
        // Rujukan templat Master Pengingat asal
        'master_pengingat_id',
        // Rujukan perangkat jaringan (MikroTik) asal
        'perangkat_jaringan_id',
        // Alamat IP PC tujuan
        'alamat_ip',
        // Salinan nama perangkat saat diperingati
        'nama_perangkat',
        // Salinan judul peringatan
        'judul',
        // Salinan narasi peringatan
        'pesan',
        // Temuan URL / situs yang diakses
        'temuan',
        // Total durasi awal (detik)
        'durasi_detik',
        // Sisa durasi yang belum ditonton (detik)
        'sisa_detik',
        // Status: aktif / selesai
        'status',
        // Akun petugas pengirim
        'dibuat_oleh',
        // Tanggal & jam diperingati
        'diperingati_at',
        // Waktu pertama kali tampil di PC user
        'mulai_tampil_at',
        // Waktu terakhir agent melapor progres
        'terakhir_lapor_at',
        // Waktu selesai ditonton (sisa_detik = 0)
        'selesai_at',
    ];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar konversi tipe
        return [
            // Total durasi sebagai angka bulat
            'durasi_detik' => 'integer',
            // Sisa durasi sebagai angka bulat
            'sisa_detik' => 'integer',
            // Waktu diperingati sebagai objek tanggal
            'diperingati_at' => 'datetime',
            // Waktu mulai tampil di layar PC
            'mulai_tampil_at' => 'datetime',
            // Waktu terakhir laporan progres dari agent
            'terakhir_lapor_at' => 'datetime',
            // Waktu selesai ditonton
            'selesai_at' => 'datetime',
        ];
    }

    // Relasi: templat Master Pengingat asal
    public function masterPengingat(): BelongsTo
    {
        // pengingat_klien.master_pengingat_id → master_pengingat.id
        return $this->belongsTo(MasterPengingat::class, 'master_pengingat_id');
    }

    // Relasi: perangkat jaringan asal
    public function perangkatJaringan(): BelongsTo
    {
        // pengingat_klien.perangkat_jaringan_id → perangkat_jaringan.id
        return $this->belongsTo(PerangkatJaringan::class, 'perangkat_jaringan_id');
    }

    // Relasi: akun petugas IT yang mengirim peringatan pertama
    public function pembuat(): BelongsTo
    {
        // pengingat_klien.dibuat_oleh → users.id
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    // Scope: hanya Peringatan Pertama yang masih aktif dan sisa detiknya masih di atas 0
    public function scopeAktif(Builder $query): void
    {
        // Status aktif dan belum habis waktunya
        $query->where('status', self::STATUS_AKTIF)->where('sisa_detik', '>', 0);
    }

    // Scope: catatan pada 1 bulan berjalan (otomatis reset tepat pukul 00:00 saat berganti bulan)
    public function scopeBulanBerjalan(Builder $query, ?CarbonInterface $waktu = null): void
    {
        // Acuan waktu WIB (bawaan waktu sekarang)
        $acuan = $waktu ? Carbon::instance($waktu)->timezone('Asia/Jakarta') : now('Asia/Jakarta');
        // Awal bulan tgl 1 pukul 00:00:00
        $awalBulan = $acuan->copy()->startOfMonth();
        // Awal bulan berikutnya tgl 1 pukul 00:00:00 (batas eksklusif tanpa celah milidetik di 23:59:59)
        $awalBulanBerikutnya = $awalBulan->copy()->addMonth();

        // Filter catatan pada rentang [awal bulan, awal bulan berikutnya)
        $query->where('diperingati_at', '>=', $awalBulan)->where('diperingati_at', '<', $awalBulanBerikutnya);
    }

    // Hitung jumlah Peringatan Pertama pada bulan berjalan per alamat IP dalam 1 query GROUP BY.
    // Dipakai untuk mengisi kolom penanda paling terakhir di 3 tabel Monitoring (Hotspot, LAN ARP, Live Torch).
    // Otomatis kembali kosong saat pergantian bulan pukul 00:00 tanpa menghapus data riwayat laporan.
    public static function jumlahBulanIniPerIp(?array $daftarIp = null, ?CarbonInterface $waktu = null): array
    {
        // Mulai query dari rentang bulan berjalan
        $query = static::query()->bulanBerjalan($waktu);

        // Jika diberikan daftar IP tertentu, batasi query hanya untuk IP tersebut
        if ($daftarIp !== null) {
            // Rapikan daftar IP unik yang tidak kosong
            $ipUnik = array_values(array_unique(array_filter(array_map('trim', $daftarIp), fn ($ip) => $ip !== '')));
            // Jika daftar kosong, tidak perlu query ke database
            if ($ipUnik === []) {
                // Kembalikan peta kosong
                return [];
            }
            // Filter alamat_ip sesuai daftar
            $query->whereIn('alamat_ip', $ipUnik);
        }

        // Hitung jumlah per IP di database (GROUP BY, bukan di PHP)
        return $query
            // Pilih alamat IP dan jumlah peringatan
            ->selectRaw('alamat_ip, COUNT(*) AS total')
            // Kelompokkan berdasarkan alamat IP
            ->groupBy('alamat_ip')
            // Hasilkan peta ['10.10.10.25' => 1, ...]
            ->pluck('total', 'alamat_ip')
            // Pastikan nilai bertipe integer
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    // Teks tampilan kolom penanda di Monitoring: kosong jika belum pernah, "Sudah 1x Diperingatkan" jika sudah
    public static function teksPenandaBulanIni(int $jumlah): string
    {
        // Belum pernah diperingatkan bulan ini → kosongkan kolom
        if ($jumlah <= 0) {
            // Teks kosong
            return '';
        }

        // Sudah pernah diperingatkan (1x → "Sudah 1x Diperingatkan", dst.)
        return "Sudah {$jumlah}x Diperingatkan";
    }

    // Format payload JSON untuk dikirim ke Agent PC pada cabang Peringatan Pertama
    public function untukAgent(): array
    {
        // Data peringatan sementara dengan penanda tipe & sisa detik
        return [
            // ID catatan pengingat_klien (dipakai agent untuk melapor progres sisa detik)
            'id' => (int) $this->id,
            // Penanda cabang Peringatan Pertama (membedakan dari Kunci Layar Merah)
            'tipe' => 'peringatan_pertama',
            // Alamat IP tujuan
            'target_ip' => $this->alamat_ip,
            // Nama perangkat
            'device_name' => $this->nama_perangkat,
            // Judul header
            'title' => $this->judul,
            // Isi pesan / narasi peringatan
            'message' => $this->pesan,
            // Total durasi awal (detik)
            'durasi_detik' => (int) $this->durasi_detik,
            // Sisa durasi yang masih harus ditonton (detik)
            'sisa_detik' => (int) $this->sisa_detik,
            // Status aktif / selesai
            'status' => $this->status,
            // Waktu dikirim dalam format WIB yang mudah dibaca
            'created_at' => $this->diperingati_at ? $this->diperingati_at->translatedFormat('j M Y H.i').' WIB' : null,
        ];
    }
}
