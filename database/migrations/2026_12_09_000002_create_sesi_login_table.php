<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembentuk kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Query langsung ke database
use Illuminate\Support\Facades\DB;
// Pengubah struktur tabel
use Illuminate\Support\Facades\Schema;

// Login satu perangkat (permintaan Mas Rahman 9 Des 2026):
//   - tabel sesi_login   : satu baris per akun = perangkat yang sedang sah memakai akun itu
//   - kolom grup.satu_perangkat : aturan per grup, diatur di Pengaturan › Privilege (Administrator bawaan bebas)
//   - Setting Parameter sistem login_satu_perangkat (saklar utama Y/T) dan sesi_menit (lama sesi login, menit)
return new class extends Migration
{
    // Buat tabel & kolom
    public function up(): void
    {
        // Perangkat yang sedang login per akun (tabel teknis: tanpa soft delete, seperti log_audit)
        Schema::create('sesi_login', function (Blueprint $table) {
            // Primary key
            $table->id();
            // Akun pemilik; satu akun hanya satu baris. Akun dihapus = barisnya ikut hilang
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            // Token acak yang juga disimpan di sesi browser; beda token = perangkat lain
            $table->string('token', 64);
            // Alamat IP perangkat saat login
            $table->string('ip', 45)->nullable();
            // Nama perangkat + unit dari Master IP per Unit saat login (kosong kalau IP tidak terdaftar)
            $table->string('nama_perangkat', 150)->nullable();
            // Identitas browser (user agent) saat login
            $table->string('user_agent', 255)->nullable();
            // Waktu login di perangkat ini
            $table->timestamp('login_at');
            // Waktu terakhir perangkat ini membuka halaman (diperbarui paling sering 1 menit sekali)
            $table->timestamp('terakhir_at')->index();
            // created_at, updated_at
            $table->timestamps();
        });

        // Aturan per grup: true = akun grup ini hanya boleh login di satu perangkat pada saat yang sama
        Schema::table('grup', function (Blueprint $table) {
            // Bawaan ya (Staf IT & grup lain)
            $table->boolean('satu_perangkat')->default(true)->after('is_sistem');
        });

        // Grup Administrator bawaan bebas login di beberapa perangkat (bisa diubah di Privilege)
        DB::table('grup')->where('is_sistem', true)->update(['satu_perangkat' => false]);

        // Setting Parameter sistem baru
        DB::table('setting_parameter')->insertOrIgnore([
            [
                // Saklar utama fitur
                'kode' => 'login_satu_perangkat',
                // Bawaan aktif
                'value' => 'Y',
                // Ya / Tidak
                'tipe' => 'ya_tidak',
                // Penjelasan
                'keterangan' => 'Y = akun hanya boleh login di satu perangkat (perangkat lama otomatis keluar). Berlaku untuk grup yang dicentang "Login satu perangkat" di Privilege. T = fitur mati untuk semua grup',
                // Parameter sistem: kode terkunci
                'is_sistem' => true,
                // Waktu dibuat
                'created_at' => now(),
                // Waktu diubah
                'updated_at' => now(),
            ],
            [
                // Lama sesi login
                'kode' => 'sesi_menit',
                // Bawaan 120 menit (sama dengan SESSION_LIFETIME lama)
                'value' => (string) config('session.lifetime', 120),
                // Bilangan
                'tipe' => 'angka',
                // Penjelasan
                'keterangan' => 'Lama sesi login dalam menit (5–1440). Tidak membuka halaman selama itu = otomatis keluar',
                // Parameter sistem: kode terkunci
                'is_sistem' => true,
                // Waktu dibuat
                'created_at' => now(),
                // Waktu diubah
                'updated_at' => now(),
            ],
        ]);

        // Cache Setting Parameter dibuang supaya parameter baru langsung terbaca
        \App\Models\SettingParameter::lupakanCache();
    }

    // Batalkan migration
    public function down(): void
    {
        // Hapus parameter sistem
        DB::table('setting_parameter')->whereIn('kode', ['login_satu_perangkat', 'sesi_menit'])->delete();
        // Buang cache parameter
        \App\Models\SettingParameter::lupakanCache();
        // Hapus kolom grup
        Schema::table('grup', fn (Blueprint $table) => $table->dropColumn('satu_perangkat'));
        // Hapus tabel
        Schema::dropIfExists('sesi_login');
    }
};
