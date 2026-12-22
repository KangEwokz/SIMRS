<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pendefinisi kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query builder database
use Illuminate\Support\Facades\DB;
// Facade pembuat tabel
use Illuminate\Support\Facades\Schema;

// Modul Server Visitor (buku tamu ruang server) + Laporan Server Visitor:
// Menyimpan 11 data wajib kunjungan ruang server: Nama Pengunjung, Kategori (Internal/Eksternal),
// Instansi/Unit, Keperluan, Tanggal In, Pukul In (WIB), Tanggal Out, Pukul Out (WIB),
// No HP, No KTP/NIP, dan Pendamping (Petugas IT).
return new class extends Migration
{
    // Buat tabel server_visitor + privilege awal
    public function up(): void
    {
        Schema::create('server_visitor', function (Blueprint $table) {
            $table->id();
            // 1. Nama Pengunjung
            $table->string('nama_pengunjung', 150);
            // 2. Kategori: internal / eksternal (enum Modules\ServerVisitor\Enums\KategoriVisitor)
            $table->string('kategori', 20);
            // 3. Instansi atau Unit
            $table->string('instansi_unit', 150);
            // 4. Keperluan kunjungan
            $table->text('keperluan');
            // 5. Tanggal In
            $table->date('tanggal_in');
            // 6. Pukul In (WIB)
            $table->time('pukul_in');
            // 7. Tanggal Out (opsional saat pengunjung masih di ruang server)
            $table->date('tanggal_out')->nullable();
            // 8. Pukul Out (WIB) (opsional saat pengunjung masih di ruang server)
            $table->time('pukul_out')->nullable();
            // 9. No. HP pengunjung
            $table->string('no_hp', 30);
            // 10. No. KTP / NIP pengunjung
            $table->string('no_identitas', 50);
            // 11. Pendamping (Nama Petugas IT dari Master Petugas)
            $table->foreignId('petugas_id')->constrained('petugas')->restrictOnDelete();
            // Akun pencatat
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tanggal_in');
            $table->index('kategori');
            $table->index('petugas_id');
            $table->index(['tanggal_in', 'kategori']);
        });

        // Salin privilege awal grup non-sistem:
        // - server_visitor dari modul backup (lihat, tambah, ubah, hapus)
        // - laporan_server_visitor dari modul laporan_backup (lihat, cetak, ekspor)
        $sekarang = now();

        $privBackup = DB::table('grup_privilege')->where('modul', 'backup')->get();
        foreach ($privBackup as $p) {
            if (DB::table('grup_privilege')->where('grup_id', $p->grup_id)->where('modul', 'server_visitor')->exists()) {
                continue;
            }
            DB::table('grup_privilege')->insert([
                'grup_id' => $p->grup_id,
                'modul' => 'server_visitor',
                'lihat' => (bool) $p->lihat,
                'tambah' => (bool) $p->tambah,
                'ubah' => (bool) $p->ubah,
                'hapus' => (bool) $p->hapus,
                'cetak' => false,
                'ekspor' => false,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }

        $privLapBackup = DB::table('grup_privilege')->where('modul', 'laporan_backup')->get();
        foreach ($privLapBackup as $p) {
            if (DB::table('grup_privilege')->where('grup_id', $p->grup_id)->where('modul', 'laporan_server_visitor')->exists()) {
                continue;
            }
            DB::table('grup_privilege')->insert([
                'grup_id' => $p->grup_id,
                'modul' => 'laporan_server_visitor',
                'lihat' => (bool) $p->lihat,
                'tambah' => false,
                'ubah' => false,
                'hapus' => false,
                'cetak' => (bool) $p->cetak,
                'ekspor' => (bool) $p->ekspor,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }
    }

    // Batalkan migration
    public function down(): void
    {
        DB::table('grup_privilege')->whereIn('modul', ['server_visitor', 'laporan_server_visitor'])->delete();
        Schema::dropIfExists('server_visitor');
    }
};
