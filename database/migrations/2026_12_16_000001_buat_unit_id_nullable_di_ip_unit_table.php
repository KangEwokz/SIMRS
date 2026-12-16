<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Facade database untuk mengubah constraint kolom PostgreSQL secara langsung
use Illuminate\Support\Facades\DB;

// Mengizinkan kolom unit_id pada tabel ip_unit bernilai kosong (nullable),
// supaya perangkat hasil salin ARP atau stok IP Kosong bisa disimpan dulu tanpa unit lalu dilengkapi belakangan.
return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Lepas aturan NOT NULL pada kolom unit_id (foreign key ke units tetap terjaga)
        DB::statement('ALTER TABLE ip_unit ALTER COLUMN unit_id DROP NOT NULL');
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hanya pasang kembali NOT NULL jika sudah tidak ada baris yang unit_id-nya kosong
        if (DB::table('ip_unit')->whereNull('unit_id')->doesntExist()) {
            // Pasang kembali aturan NOT NULL
            DB::statement('ALTER TABLE ip_unit ALTER COLUMN unit_id SET NOT NULL');
        }
    }
};
