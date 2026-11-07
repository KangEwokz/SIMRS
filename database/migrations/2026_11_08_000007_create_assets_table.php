<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Blueprint: alat untuk mendefinisikan kolom tabel
use Illuminate\Database\Schema\Blueprint;
// Facade Schema: membuat dan menghapus tabel
use Illuminate\Support\Facades\Schema;

// Migration tabel assets (daftar aset IT: PC, monitor, printer, dll.)
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel assets
        Schema::create('assets', function (Blueprint $table) {
            // Primary key auto increment
            $table->id();
            // Kode aset (tertera di label), tidak boleh kembar
            $table->string('kode_asset', 30)->unique();
            // Merk aset, mis. "HP", "Epson"
            $table->string('merk', 100);
            // Kategori aset, mis. "Komputer", "Printer"
            $table->string('kategori', 50)->index();
            // Jenis aset, mis. "CPU", "Monitor", "Printer Label"
            $table->string('jenis', 50);
            // Spesifikasi lengkap (boleh kosong)
            $table->text('spesifikasi')->nullable();
            // Tanggal pembelian (boleh kosong)
            $table->date('tgl_beli')->nullable();
            // Tanggal didistribusikan ke unit (boleh kosong)
            $table->date('tgl_distribusi')->nullable();
            // Tanggal mulai rusak (boleh kosong)
            $table->date('tgl_rusak')->nullable();
            // Status aset. Diberi index karena sering difilter (mis. daftar aset rusak)
            $table->enum('status', ['aktif', 'rusak', 'tidak_aktif', 'cadangan'])->default('aktif')->index();
            // Unit pemilik aset. Unit tidak bisa dihapus selama masih punya aset (restrict)
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            // Titik lokasi aset di dalam unit (boleh kosong kalau belum ditempatkan)
            $table->foreignId('titik_lokasi_id')->nullable()->constrained('titik_lokasi')->restrictOnDelete();
            // Peran aset di titiknya, mis. "Main Unit", "Display" (boleh kosong)
            $table->string('peran', 50)->nullable();
            // Catatan tambahan (boleh kosong)
            $table->text('keterangan')->nullable();
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at untuk soft delete
            $table->softDeletes();
        });
    }

    // Dijalankan saat migration dibatalkan (rollback)
    public function down(): void
    {
        // Hapus tabel assets
        Schema::dropIfExists('assets');
    }
};
