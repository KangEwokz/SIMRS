<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Enum hasil test restore
use App\Enums\HasilRestore;
// Model akun
use App\Models\User;
// Model catatan backup
use Modules\Backup\Models\CatatanBackup;
// Kosongkan database test sebelum setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Helper tanggal
use Illuminate\Support\Carbon;
// Class dasar test Laravel
use Tests\TestCase;

// Test Catatan Backup (langkah 10.1)
class CatatanBackupTest extends TestCase
{
    // Database test dikosongkan dan dimigrasi ulang setiap test
    use RefreshDatabase;

    // Disiapkan sebelum setiap test
    protected function setUp(): void
    {
        // Persiapan bawaan Laravel
        parent::setUp();
        // Kunci waktu: 5 Des 2026 08.00
        Carbon::setTestNow('2026-12-05 08:00:00');
        // Data master + akun
        $this->seed(\Database\Seeders\MasterDataSeeder::class);
    }

    // Akun staf IT dari seeder
    private function staf(): User
    {
        // Akun pertama di grup Staf IT
        return User::whereRelation('grup', 'nama', 'Staf IT')->with('petugas')->firstOrFail();
    }

    // Id jenis backup "Database" (dibuat migration)
    private function jenis(string $nama = 'Database'): int
    {
        // Cari id
        return \App\Models\JenisBackup::where('nama', $nama)->value('id');
    }

    // Akun administrator dari seeder
    private function admin(): User
    {
        // Akun pertama di grup Administrator
        return User::whereRelation('grup', 'nama', 'Administrator')->firstOrFail();
    }

    // Staf IT mencatat backup: form terisi petugas sendiri, kapasitas koma desimal tersimpan, tampil di daftar dengan no. urut
    public function test_staf_mencatat_backup(): void
    {
        // Akun staf
        $staf = $this->staf();

        // Form tambah terbuka, petugas bawaan = petugas akun ini (option terpilih)
        $this->actingAs($staf)->get('/catatan-backup/create')->assertOk()
            ->assertSee('value="'.$staf->petugas->id.'" selected', false);

        // Simpan dengan kapasitas berkoma desimal (pemisah ribuan tidak dipakai)
        $this->actingAs($staf)->post('/catatan-backup', [
            // Nama file
            'nama_file' => ' worklog_2026-12-04.dump ',
            // Jenis backup
            'jenis_backup_id' => $this->jenis(),
            // Tanggal kemarin
            'tanggal' => '2026-12-04',
            // Waktu
            'jam' => '22:15',
            // Kapasitas dengan koma desimal
            'ukuran_mb' => '1536,5',
            // Belum diuji
            'hasil_restore' => 'belum_diuji',
            // Petugas sendiri
            'petugas_id' => $staf->petugas->id,
        ])->assertRedirect('/catatan-backup')->assertSessionHasNoErrors();

        // Tersimpan rapi: nama di-trim, koma jadi titik, pencatat = staf
        $c = CatatanBackup::firstOrFail();
        // Nama file tanpa spasi
        $this->assertSame('worklog_2026-12-04.dump', $c->nama_file);
        // Kapasitas
        $this->assertSame('1536.50', $c->ukuran_mb);
        // Pencatat
        $this->assertSame($staf->id, $c->created_by);
        // Kapasitas tampil dalam GB (1536,5 MB = 1,50 GB)
        $this->assertSame('1,50 GB', $c->ukuran_tampil);

        // Daftar: no. urut 1, nama file, waktu, kapasitas, label hasil, tanpa tombol Hapus di daftar
        $this->actingAs($staf)->get('/catatan-backup')->assertOk()
            ->assertSee('worklog_2026-12-04.dump')->assertSee('Database')->assertSee('22:15')->assertSee('1,50 GB')->assertSee('Belum diuji')->assertSee('4 Des 2026');
    }

    // Validasi: wajib diisi, tanggal tidak boleh besok, hasil di luar enum ditolak, kapasitas harus angka
    public function test_validasi(): void
    {
        // Kirim isian salah
        $this->actingAs($this->staf())->post('/catatan-backup', [
            // Nama kosong
            'nama_file' => '',
            // Besok
            'tanggal' => '2026-12-06',
            // Format jam salah
            'jam' => '25:99',
            // Bukan angka
            'ukuran_mb' => 'besar',
            // Nilai tidak dikenal
            'hasil_restore' => 'mungkin',
            // Petugas tidak ada
            'petugas_id' => 99999,
            // Jenis "Belum diisi" nonaktif, tidak boleh dipilih
            'jenis_backup_id' => $this->jenis('Belum diisi'),
        ])->assertSessionHasErrors(['nama_file', 'tanggal', 'jam', 'ukuran_mb', 'hasil_restore', 'petugas_id', 'jenis_backup_id']);

        // Tidak ada yang tersimpan
        $this->assertSame(0, CatatanBackup::count());
    }

    // Ubah hasil test restore; filter hasil & tanggal; staf tidak bisa hapus, admin bisa (soft delete)
    public function test_ubah_filter_dan_hapus(): void
    {
        // Akun staf
        $staf = $this->staf();
        // Dua catatan: 1 Des belum diuji, 3 Des berhasil
        $lama = CatatanBackup::create(['nama_file' => 'a_lama.dump', 'jenis_backup_id' => $this->jenis(), 'tanggal' => '2026-12-01', 'jam' => '22:00', 'ukuran_mb' => 800, 'hasil_restore' => 'belum_diuji', 'petugas_id' => $staf->petugas->id, 'created_by' => $staf->id]);
        // Catatan kedua
        CatatanBackup::create(['nama_file' => 'b_baru.dump', 'jenis_backup_id' => $this->jenis('Aplikasi'), 'tanggal' => '2026-12-03', 'jam' => '22:00', 'ukuran_mb' => 810, 'hasil_restore' => 'berhasil', 'petugas_id' => $staf->petugas->id, 'created_by' => $staf->id]);

        // Filter hasil = berhasil: hanya b_baru
        $this->actingAs($staf)->get('/catatan-backup?hasil=berhasil')->assertOk()->assertSee('b_baru.dump')->assertDontSee('a_lama.dump');
        // Filter sampai 2 Des: hanya a_lama
        $this->actingAs($staf)->get('/catatan-backup?sampai=2026-12-02')->assertOk()->assertSee('a_lama.dump')->assertDontSee('b_baru.dump');
        // Isian filter tidak valid diabaikan (tidak error)
        $this->actingAs($staf)->get('/catatan-backup?dari=bukan-tanggal&hasil=xx')->assertOk()->assertSee('a_lama.dump')->assertSee('b_baru.dump');

        // Staf mengisi hasil test restore setelah diuji
        $this->actingAs($staf)->put('/catatan-backup/'.$lama->id, ['nama_file' => 'a_lama.dump', 'jenis_backup_id' => $this->jenis(), 'tanggal' => '2026-12-01', 'jam' => '22:00', 'ukuran_mb' => '800', 'hasil_restore' => 'tidak', 'petugas_id' => $staf->petugas->id])
            // Kembali ke daftar
            ->assertRedirect('/catatan-backup');
        // Hasil berubah
        $this->assertSame(HasilRestore::Tidak, $lama->fresh()->hasil_restore);

        // Staf tidak punya izin hapus: form ubah tanpa tombol Hapus, DELETE ditolak
        $this->actingAs($staf)->get('/catatan-backup/'.$lama->id.'/edit')->assertOk()->assertDontSee('Hapus catatan backup ini?');
        // DELETE 403
        $this->actingAs($staf)->delete('/catatan-backup/'.$lama->id)->assertForbidden();

        // Admin menghapus (soft delete)
        $this->actingAs($this->admin())->delete('/catatan-backup/'.$lama->id)->assertRedirect('/catatan-backup');
        // Hilang dari query biasa
        $this->assertNull(CatatanBackup::find($lama->id));
        // Masih ada sebagai soft delete
        $this->assertNotNull(CatatanBackup::withTrashed()->find($lama->id));
    }

    // Menu tampil sesuai izin: grup tanpa izin backup tidak melihat menu dan mendapat 403
    public function test_menu_dan_hak_akses(): void
    {
        // Staf IT melihat menu Catatan Backup
        $this->actingAs($this->staf())->get('/dashboard')->assertSee('Catatan Backup');

        // Cabut izin backup Staf IT
        \Illuminate\Support\Facades\DB::table('grup_privilege')->where('modul', 'backup')->delete();
        // Akun baru dimuat ulang supaya izin lama tidak tersimpan di memori
        $staf = $this->staf();
        // Menu hilang
        $this->actingAs($staf)->get('/dashboard')->assertDontSee('Catatan Backup');
        // Daftar 403
        $this->actingAs($staf)->get('/catatan-backup')->assertForbidden();
    }
}
