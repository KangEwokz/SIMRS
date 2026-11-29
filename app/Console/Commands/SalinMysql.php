<?php

// Lokasi command di dalam aplikasi
namespace App\Console\Commands;

// Class dasar command Artisan
use Illuminate\Console\Command;
// Facade database (koneksi sumber MySQL dan tujuan PostgreSQL)
use Illuminate\Support\Facades\DB;
// Facade skema, untuk membaca daftar kolom tabel
use Illuminate\Support\Facades\Schema;

// Langkah 8.0: salin SEMUA data aplikasi dari database MySQL lama (koneksi "sumber", mis. simrs_new)
// ke database PostgreSQL (koneksi utama, mis. worklog). Struktur tujuan dibuat dulu dengan `php artisan migrate`.
// ID lama dipakai lagi, jadi relasi tetap nyambung. Data yang sudah dihapus (soft delete) ikut disalin.
class SalinMysql extends Command
{
    // Nama perintah + pilihan
    protected $signature = 'salin:mysql
        {--force : Jalankan tanpa pertanyaan konfirmasi}';

    // Keterangan di daftar php artisan
    protected $description = 'Salin data dari database MySQL lama (DB_SUMBER_*) ke database PostgreSQL aplikasi (langkah 8.0)';

    // Urutan tabel: tabel induk lebih dulu supaya foreign key tidak gagal.
    // Tabel bawaan Laravel (sessions, cache, jobs, migrations, password_reset_tokens) tidak disalin
    private const TABEL = [
        // Hak akses
        'grup', 'grup_privilege',
        // Akun & master data
        'users', 'petugas', 'units', 'perangkat', 'kategori_perbaikan', 'checklist_item', 'titik_lokasi',
        // Aset
        'assets',
        // Maintenance
        'tiket_maintenance', 'tiket_foto',
        // Pekerjaan rutin
        'morning_check', 'morning_check_temuan',
        // Mutasi & perawatan aset, persetujuan
        'asset_mutasi', 'asset_care', 'persetujuan',
        // Service agreement
        'kontrak',
        // Program kerja
        'program_kerja', 'program_kegiatan', 'kegiatan_progres_log',
        // Agenda rapat
        'agenda', 'agenda_peserta', 'agenda_tindak_lanjut',
    ];

    // Jumlah baris per sekali kirim
    private const UKURAN_POTONGAN = 500;

    // Isi perintah
    public function handle(): int
    {
        // Koneksi tujuan = koneksi utama aplikasi
        $tujuan = DB::connection();
        // Koneksi sumber MySQL (config/database.php → 'sumber')
        $sumber = DB::connection('sumber');

        // Pengaman: tujuan wajib PostgreSQL
        if ($tujuan->getDriverName() !== 'pgsql') {
            // Tampilkan pesan lalu berhenti
            $this->error('Database tujuan bukan PostgreSQL (DB_CONNECTION='.$tujuan->getDriverName().'). Dibatalkan.');

            // Kode gagal
            return self::FAILURE;
        }

        // Pengaman: struktur tujuan harus sudah dibuat dengan php artisan migrate
        if (! Schema::hasTable('tiket_maintenance') || ! Schema::hasTable('grup')) {
            // Tampilkan pesan lalu berhenti
            $this->error('Tabel di PostgreSQL belum ada. Jalankan dulu: php artisan migrate');

            // Kode gagal
            return self::FAILURE;
        }

        // Tampilkan sumber dan tujuan supaya tidak salah database
        $this->info('Sumber (MySQL)     : '.$sumber->getDatabaseName());
        $this->info('Tujuan (PostgreSQL): '.$tujuan->getDatabaseName());
        // Peringatan: isi tujuan akan diganti
        $this->warn('Semua data di tabel tujuan akan DIKOSONGKAN lalu diisi ulang dari sumber.');

        // Minta konfirmasi, kecuali --force
        if (! $this->option('force') && ! $this->confirm('Lanjutkan?')) {
            // Dibatalkan pengguna
            $this->line('Dibatalkan.');

            // Bukan gagal
            return self::SUCCESS;
        }

        // Hasil per tabel untuk tabel ringkasan di akhir: [tabel, jumlah sumber, jumlah tujuan]
        $ringkasan = [];

        // Semua dikerjakan dalam satu transaksi: kalau ada yang gagal, tujuan kembali seperti semula
        $tujuan->transaction(function () use ($tujuan, $sumber, &$ringkasan) {
            // Kosongkan semua tabel tujuan sekaligus, nomor id diulang dari awal.
            // CASCADE: ikut mengosongkan tabel yang merujuk (mis. sessions tidak, karena tidak punya foreign key)
            $daftar = implode(', ', array_map(fn ($t) => $tujuan->getQueryGrammar()->wrapTable($t), self::TABEL));
            $tujuan->statement("TRUNCATE {$daftar} RESTART IDENTITY CASCADE");

            // Salin tabel satu per satu sesuai urutan
            foreach (self::TABEL as $tabel) {
                // Tabel tidak ada di sumber (mis. migration lama belum dijalankan di MySQL): lewati dengan peringatan
                if (! $sumber->getSchemaBuilder()->hasTable($tabel)) {
                    // Catat peringatan
                    $this->warn("  {$tabel}: tidak ada di sumber, dilewati");
                    // Catat di ringkasan
                    $ringkasan[] = [$tabel, '-', 0];

                    // Lanjut ke tabel berikutnya
                    continue;
                }

                // Kolom yang ada di kedua database (kolom lama yang sudah dihapus di tujuan, mis. users.role, diabaikan)
                $kolom = array_values(array_intersect(
                    // Kolom sumber
                    $sumber->getSchemaBuilder()->getColumnListing($tabel),
                    // Kolom tujuan
                    Schema::getColumnListing($tabel)
                ));

                // Ambil sumber per potongan 500 baris urut id (hemat memori), lalu masukkan ke tujuan
                $sumber->table($tabel)->select($kolom)->orderBy('id')
                    ->chunk(self::UKURAN_POTONGAN, function ($baris) use ($tujuan, $tabel) {
                        // Ubah setiap baris (objek) menjadi array kolom => nilai
                        $tujuan->table($tabel)->insert($baris->map(fn ($b) => (array) $b)->all());
                    });

                // Jumlah baris di sumber dan tujuan untuk dicocokkan
                $jumlahSumber = $sumber->table($tabel)->count();
                $jumlahTujuan = $tujuan->table($tabel)->count();
                // Catat di ringkasan
                $ringkasan[] = [$tabel, $jumlahSumber, $jumlahTujuan];

                // Setel ulang penghitung id PostgreSQL ke id terbesar, supaya data baru tidak bentrok dengan id lama
                $tujuan->statement(
                    "SELECT setval(pg_get_serial_sequence(?, 'id'), COALESCE((SELECT MAX(id) FROM {$tujuan->getQueryGrammar()->wrapTable($tabel)}), 1), (SELECT MAX(id) IS NOT NULL FROM {$tujuan->getQueryGrammar()->wrapTable($tabel)}))",
                    [$tabel]
                );
            }
        });

        // Tampilkan tabel ringkasan
        $this->table(['Tabel', 'Sumber', 'Tujuan'], $ringkasan);

        // Ada jumlah yang tidak sama?
        $beda = array_filter($ringkasan, fn ($r) => $r[1] !== '-' && $r[1] !== $r[2]);
        // Laporkan hasil akhir
        if ($beda) {
            // Ada selisih
            $this->error('Ada jumlah baris yang tidak sama. Periksa tabel di atas.');

            // Kode gagal
            return self::FAILURE;
        }

        // Semua cocok
        $this->info('Selesai. Semua jumlah baris sama.');

        // Kode berhasil
        return self::SUCCESS;
    }
}
