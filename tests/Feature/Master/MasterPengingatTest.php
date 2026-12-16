<?php

// Lokasi test fitur master data
namespace Tests\Feature\Master;

// Model Master Pengingat
use App\Models\MasterPengingat;
// Model akun pengguna
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Class dasar test Laravel
use Tests\TestCase;

// Uji fitur Pengaturan › Master Data › Master Pengingat (Tahap 14.2)
class MasterPengingatTest extends TestCase
{
    // Jalankan migration bersih di database uji
    use RefreshDatabase;

    // Staf IT tidak boleh membuka Master Pengingat (hanya Administrator)
    public function test_staf_it_ditolak_membuka_master_pengingat(): void
    {
        // Buat akun Staf IT
        $staf = User::factory()->create();

        // Buka daftar Master Pengingat → 403
        $this->actingAs($staf)->get(route('master.pengingat.index'))->assertForbidden();
    }

    // Admin bisa melihat daftar, menambah templat baru sebagai Default, dan cache langsung diperbarui
    public function test_admin_bisa_tambah_dan_tetapkan_default_tunggal(): void
    {
        // Buat akun Administrator
        $admin = User::factory()->admin()->create();

        // Daftar tampil dan memuat templat Default awal dari migration
        $this->actingAs($admin)
            ->get(route('master.pengingat.index'))
            ->assertOk()
            ->assertSee('PERINGATAN PERTAMA')
            ->assertSee('Default');

        // Tambah templat baru dan tandai sebagai Default
        $this->actingAs($admin)
            ->post(route('master.pengingat.store'), [
                // Judul baru
                'judul' => 'PERINGATAN STREAMING',
                // Narasi baru
                'narasi' => 'Harap hentikan aktivitas streaming di jam kerja.',
                // Durasi 90 detik
                'durasi_detik' => 90,
                // Tandai sebagai Default
                'is_default' => '1',
            ])
            ->assertRedirect(route('master.pengingat.index'));

        // Pastikan hanya ada tepat 1 templat Default dan itu adalah templat yang baru dibuat
        $this->assertSame(1, MasterPengingat::where('is_default', true)->count());
        // Templat Default dari cache langsung menunjuk ke templat baru
        $bawaan = MasterPengingat::bawaan();
        // Judul sesuai
        $this->assertSame('PERINGATAN STREAMING', $bawaan['judul']);
        // Durasi sesuai
        $this->assertSame(90, $bawaan['durasi_detik']);
    }

    // Admin bisa mengubah templat, memindahkan Default lewat tombol cepat, dan tidak boleh menonaktifkan templat aktif terakhir
    public function test_ubah_pindah_default_dan_jaga_minimal_satu_aktif(): void
    {
        // Buat akun Administrator
        $admin = User::factory()->admin()->create();

        // Ambil 2 templat awal dari migration
        $pertama = MasterPengingat::where('is_default', true)->firstOrFail();
        // Templat kedua (bukan Default)
        $kedua = MasterPengingat::where('is_default', false)->firstOrFail();

        // Pindahkan Default ke templat kedua lewat route PATCH default
        $this->actingAs($admin)
            ->patch(route('master.pengingat.default', $kedua))
            ->assertRedirect();

        // Pastikan Default berpindah ke templat kedua
        $this->assertFalse($pertama->fresh()->is_default);
        $this->assertTrue($kedua->fresh()->is_default);

        // Nonaktifkan templat kedua (yang sedang Default): Default otomatis pindah kembali ke templat pertama
        $this->actingAs($admin)
            ->patch(route('master.pengingat.status', $kedua))
            ->assertRedirect();

        // Templat kedua nonaktif & bukan Default
        $this->assertFalse($kedua->fresh()->is_active);
        $this->assertFalse($kedua->fresh()->is_default);
        // Templat pertama otomatis menjadi Default
        $this->assertTrue($pertama->fresh()->is_default);

        // Coba nonaktifkan satu-satunya templat aktif tersisa → ditolak
        $this->actingAs($admin)
            ->patch(route('master.pengingat.status', $pertama))
            ->assertRedirect()
            ->assertSessionHas('gagal');

        // Templat pertama tetap aktif dan tetap Default
        $this->assertTrue($pertama->fresh()->is_active);
        $this->assertTrue($pertama->fresh()->is_default);
    }

    // Validasi menolak judul dobel (tanpa beda huruf) dan durasi di luar batas aman
    public function test_validasi_judul_unik_dan_batas_durasi(): void
    {
        // Buat akun Administrator
        $admin = User::factory()->admin()->create();

        // Kirim judul yang sama persis (beda huruf besar/kecil) + durasi < 5 detik
        $this->actingAs($admin)
            ->post(route('master.pengingat.store'), [
                // Dobel dengan data awal "PERINGATAN PERTAMA"
                'judul' => 'peringatan pertama',
                // Narasi terisi
                'narasi' => 'Uji validasi.',
                // Di bawah batas minimal 5 detik
                'durasi_detik' => 2,
            ])
            ->assertSessionHasErrors(['judul', 'durasi_detik']);
    }
}
