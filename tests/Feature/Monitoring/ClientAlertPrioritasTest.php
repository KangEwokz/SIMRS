<?php

// Lokasi test fitur modul Monitoring
namespace Tests\Feature\Monitoring;

// Model akun pengguna
use App\Models\User;
// Reset database setiap test
use Illuminate\Foundation\Testing\RefreshDatabase;
// Facade waktu Carbon untuk simulasi jeda & restart PC
use Illuminate\Support\Carbon;
// Model antrean & riwayat Peringatan Pertama
use Modules\Monitoring\Models\PengingatKlien;
// Model peringatan Kunci Layar
use Modules\Monitoring\Models\PeringatanKlien;
// Class dasar test Laravel
use Tests\TestCase;

// Uji API Agent Prioritas Ketat & Endpoint Progres Peringatan Pertama (Tahap 14.4)
class ClientAlertPrioritasTest extends TestCase
{
    // Jalankan migration bersih di database uji
    use RefreshDatabase;

    // Prioritas ketat: saat Kunci Layar & Peringatan Pertama sama-sama aktif, Kunci Layar wajib menang
    public function test_kunci_layar_selalu_menang_atas_peringatan_pertama(): void
    {
        // Buat akun admin sebagai pengirim
        $admin = User::factory()->admin()->create();
        // Buat Peringatan Pertama aktif untuk IP 10.10.10.30
        PengingatKlien::create([
            'alamat_ip' => '10.10.10.30',
            'nama_perangkat' => 'PC Poli 1',
            'judul' => 'PERINGATAN PERTAMA',
            'pesan' => 'Hentikan akses di luar dinas.',
            'durasi_detik' => 60,
            'sisa_detik' => 45,
            'status' => PengingatKlien::STATUS_AKTIF,
            'dibuat_oleh' => $admin->id,
            'diperingati_at' => now(),
        ]);

        // Saat belum dikunci: alert = null (aman untuk agent lama), peringatan_pertama terisi dengan sisa_detik 45
        $this->getJson('/api/client-alert/check?ip=10.10.10.30')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('alert', null)
            ->assertJsonPath('peringatan_pertama.tipe', 'peringatan_pertama')
            ->assertJsonPath('peringatan_pertama.sisa_detik', 45);

        // Sekarang IT klik Kunci Layar pada IP yang sama
        $kunci = PeringatanKlien::create([
            'alamat_ip' => '10.10.10.30',
            'nama_perangkat' => 'PC Poli 1',
            'judul' => 'PERINGATAN IT RSBH',
            'pesan' => 'Layar dikunci.',
            'mode' => 'terus',
            'status' => 'aktif',
            'created_by' => $admin->id,
        ]);

        // Prioritas ketat: Kunci Layar langsung menang di "alert" (format lama utuh) dan "peringatan_pertama" jadi null
        $this->getJson('/api/client-alert/check?ip=10.10.10.30')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('alert.id', $kunci->id)
            ->assertJsonPath('alert.mode', 'persistent')
            ->assertJsonPath('alert.status', 'active')
            ->assertJsonPath('peringatan_pertama', null);
    }

    // Cara alternatif: durasi hanya berkurang saat tampil di PC; walau PC dimatikan 5 menit, sisa detik tetap dilanjutkan sampai habis
    public function test_progres_peringatan_pertama_tahan_pc_dimatikan_dan_selesai_saat_habis(): void
    {
        // Tetapkan jam awal test
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 10, 0, 0, 'Asia/Jakarta'));

        try {
            // Buat akun admin
            $admin = User::factory()->admin()->create();
            // Buat Peringatan Pertama berdurasi 10 detik
            $pengingat = PengingatKlien::create([
                'alamat_ip' => '10.10.10.40',
                'nama_perangkat' => 'PC IGD 2',
                'judul' => 'PERINGATAN PERTAMA',
                'pesan' => 'Uji cara alternatif.',
                'durasi_detik' => 10,
                'sisa_detik' => 10,
                'status' => PengingatKlien::STATUS_AKTIF,
                'dibuat_oleh' => $admin->id,
                'diperingati_at' => now(),
            ]);

            // T+0 dtk: agent mulai menampilkan layar (lapor 0 dtk → catat mulai_tampil_at, sisa tetap 10)
            $this->postJson('/api/client-alert/peringatan-pertama/progres', [
                'id' => $pengingat->id,
                'ip' => '10.10.10.40',
                'detik_tampil' => 0,
            ])->assertOk()->assertJsonPath('sisa_detik', 10)->assertJsonPath('status', 'aktif');

            // T+3 dtk: agent lapor 3 detik tampil → sisa jadi 7
            Carbon::setTestNow(now()->addSeconds(3));
            $this->postJson('/api/client-alert/peringatan-pertama/progres', [
                'id' => $pengingat->id,
                'ip' => '10.10.10.40',
                'detik_tampil' => 3,
            ])->assertOk()->assertJsonPath('sisa_detik', 7)->assertJsonPath('status', 'aktif');

            // Simulasi user mematikan PC selama 5 menit (300 detik) tanpa ada laporan
            Carbon::setTestNow(now()->addMinutes(5));

            // Saat PC menyala lagi: polling masih mengembalikan sisa_detik = 7 (tidak berkurang selama PC mati!)
            $this->getJson('/api/client-alert/check?ip=10.10.10.40')
                ->assertOk()
                ->assertJsonPath('peringatan_pertama.sisa_detik', 7);

            // Lanjut tampil 4 detik → sisa jadi 3
            Carbon::setTestNow(now()->addSeconds(4));
            $this->postJson('/api/client-alert/peringatan-pertama/progres', [
                'id' => $pengingat->id,
                'ip' => '10.10.10.40',
                'detik_tampil' => 4,
            ])->assertOk()->assertJsonPath('sisa_detik', 3)->assertJsonPath('status', 'aktif');

            // Lanjut tampil 3 detik terakhir → sisa jadi 0 dan status otomatis "selesai"
            Carbon::setTestNow(now()->addSeconds(3));
            $this->postJson('/api/client-alert/peringatan-pertama/progres', [
                'id' => $pengingat->id,
                'ip' => '10.10.10.40',
                'detik_tampil' => 3,
            ])->assertOk()->assertJsonPath('sisa_detik', 0)->assertJsonPath('status', 'selesai');

            // Polling berikutnya: peringatan_pertama sudah null (otomatis tertutup)
            $this->getJson('/api/client-alert/check?ip=10.10.10.40')
                ->assertOk()
                ->assertJsonPath('alert', null)
                ->assertJsonPath('peringatan_pertama', null);

            // Pastikan selesai_at tercatat di database
            $this->assertNotNull($pengingat->fresh()->selesai_at);
        } finally {
            // Kembalikan jam sistem test
            Carbon::setTestNow();
        }
    }

    // Pengaman: spam request di detik yang sama tidak bisa mempercepat habis, dan endpoint tidak bisa menyentuh Kunci Layar
    public function test_pengaman_anti_spam_ip_izin_dan_isolasi_kunci_layar(): void
    {
        // Tetapkan jam test
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 11, 0, 0, 'Asia/Jakarta'));

        try {
            // Buat akun admin
            $admin = User::factory()->admin()->create();
            // Buat Kunci Layar aktif (tidak boleh tersentuh endpoint progres!)
            $kunci = PeringatanKlien::create([
                'alamat_ip' => '10.10.10.50',
                'nama_perangkat' => 'PC Lab',
                'judul' => 'PERINGATAN IT RSBH',
                'pesan' => 'Layar dikunci.',
                'mode' => 'terus',
                'status' => 'aktif',
                'created_by' => $admin->id,
            ]);
            // Buat Peringatan Pertama berdurasi 60 detik
            $pengingat = PengingatKlien::create([
                'alamat_ip' => '10.10.10.50',
                'nama_perangkat' => 'PC Lab',
                'judul' => 'PERINGATAN PERTAMA',
                'pesan' => 'Uji anti spam.',
                'durasi_detik' => 60,
                'sisa_detik' => 60,
                'status' => PengingatKlien::STATUS_AKTIF,
                'dibuat_oleh' => $admin->id,
                'diperingati_at' => now(),
            ]);

            // Coba bypass dengan mengirim detik_tampil = 60 sekali tembak → dibatasi maks 5 detik di laporan pertama
            $this->postJson('/api/client-alert/peringatan-pertama/progres', [
                'id' => $pengingat->id,
                'ip' => '10.10.10.50',
                'detik_tampil' => 60,
            ])->assertOk()->assertJsonPath('sisa_detik', 55);

            // Spam lagi di detik yang sama → pengurangan 0 (tetap 55)
            $this->postJson('/api/client-alert/peringatan-pertama/progres', [
                'id' => $pengingat->id,
                'ip' => '10.10.10.50',
                'detik_tampil' => 60,
            ])->assertOk()->assertJsonPath('sisa_detik', 55);

            // PC lain (IP beda) tidak bisa mengurangi milik 10.10.10.50 → 404
            $this->postJson('/api/client-alert/peringatan-pertama/progres', [
                'id' => $pengingat->id,
                'ip' => '10.10.10.99',
                'detik_tampil' => 3,
            ])->assertNotFound();

            // IP di luar daftar monitoring.agent_ip_izin ditolak 403
            $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
                ->postJson('/api/client-alert/peringatan-pertama/progres', [
                    'id' => $pengingat->id,
                    'ip' => '10.10.10.50',
                    'detik_tampil' => 3,
                ])->assertForbidden();

            // Kunci Layar tetap 100% aktif & tidak tersentuh
            $this->assertSame('aktif', $kunci->fresh()->status);
        } finally {
            // Kembalikan jam sistem test
            Carbon::setTestNow();
        }
    }
}
