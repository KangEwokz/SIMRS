<?php

// Lokasi service modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Services;

// Model akun
use App\Models\User;
// Model perangkat jaringan
use Modules\Monitoring\Models\PerangkatJaringan;
// Model peringatan layar
use Modules\Monitoring\Models\PeringatanKlien;
// Service MikroTik (blokir / hapus blokir)
use Modules\Monitoring\Services\MikrotikMonitoring;
// Model kasus
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;
// Facade cache (segarkan data monitoring setelah aksi)
use Illuminate\Support\Facades\Cache;
// Facade database (transaksi)
use Illuminate\Support\Facades\DB;

// Alur kasus Penyalahgunaan Internet:
//   1. Petugas menindak dari Monitoring: KUNCI LAYAR (peringatan ke agent PC) dan/atau BLOKIR (MikroTik).
//      Tindakan untuk IP yang sama digabung ke satu kasus yang belum dibuka.
//   2. Form Penyalahgunaan Internet diisi (lihat PenyalahgunaanController) → status terverifikasi.
//   3. BUKA: layar dibuka (peringatan dihentikan) + rule blokir dihapus dari MikroTik → status dibuka.
class Penindakan
{
    // Service MikroTik disuntik otomatis
    public function __construct(protected MikrotikMonitoring $mikrotik) {}

    // Kasus belum dibuka untuk IP ini yang masih bisa menampung tindakan jenis tertentu ('kunci' / 'blokir')
    protected function kasusTerbuka(string $ip, string $slot): ?PenyalahgunaanInternet
    {
        // Kasus terbaru IP ini yang belum dibuka dan slot tindakannya masih kosong
        return PenyalahgunaanInternet::where('alamat_ip', $ip)->belumDibuka()
            // Slot kunci = belum ada peringatan, slot blokir = belum diblokir
            ->whereNull($slot === 'kunci' ? 'peringatan_klien_id' : 'blokir_jenis')
            // Terbaru
            ->latest('id')->lockForUpdate()->first();
    }

    // Kunci layar PC: buat peringatan aktif (agent menampilkan pop-up tanpa tombol tutup) + catat kasus
    public function kunci(array $data, User $petugas): array
    {
        // IP sudah terkunci (peringatan aktif masih ada)
        if (PeringatanKlien::where('alamat_ip', $data['alamat_ip'])->where('status', 'aktif')->exists()) {
            // Tolak, supaya tidak dobel
            return ['berhasil' => false, 'galat' => "Layar {$data['alamat_ip']} sudah terkunci. Buka lewat menu Penyalahgunaan Internet."];
        }

        // Simpan peringatan + kasus sekaligus
        $kasus = DB::transaction(function () use ($data, $petugas) {
            // Peringatan aktif mode terus (layar terkunci sampai dibuka dari modul ini)
            $peringatan = PeringatanKlien::create([
                // IP
                'alamat_ip' => $data['alamat_ip'],
                // Nama perangkat
                'nama_perangkat' => $data['nama_perangkat'] ?? null,
                // Judul (bawaan)
                'judul' => ($data['judul'] ?? '') ?: 'PERINGATAN IT RSBH',
                // Pesan
                'pesan' => $data['pesan'],
                // Terus = terkunci
                'mode' => 'terus',
                // Aktif
                'status' => 'aktif',
                // Pengirim
                'created_by' => $petugas->id,
            ]);
            // Kasus belum dibuka yang belum punya kunci layar, atau kasus baru
            $kasus = $this->kasusTerbuka($data['alamat_ip'], 'kunci') ?? new PenyalahgunaanInternet(['alamat_ip' => $data['alamat_ip'], 'status' => 'aktif', 'ditindak_oleh' => $petugas->id, 'ditindak_at' => now()]);
            // Lengkapi data
            $kasus->fill([
                // Peringatan yang mengunci
                'peringatan_klien_id' => $peringatan->id,
                // MikroTik (kalau belum ada)
                'perangkat_jaringan_id' => $kasus->perangkat_jaringan_id ?? ($data['perangkat_jaringan_id'] ?? null),
                // MAC (kalau belum ada)
                'mac' => $kasus->mac ?? (isset($data['mac']) ? strtoupper($data['mac']) : null),
                // Nama perangkat
                'nama_perangkat' => $kasus->nama_perangkat ?? ($data['nama_perangkat'] ?? null),
                // Temuan (digabung kalau sudah ada)
                'temuan' => $this->gabungTemuan($kasus->temuan, $data['temuan'] ?? null),
            ])->save();

            // Kasus
            return $kasus;
        });

        // Simpan bukti log DNS asli PC ini dari MikroTik (gagal tidak membatalkan kunci layar)
        $this->simpanLogDns($kasus);

        // Berhasil
        return ['berhasil' => true, 'kasus' => $kasus, 'pesan' => "Layar {$data['alamat_ip']} dikunci. Pop-up muncul di PC itu dalam ±3 detik dan hanya bisa dibuka lewat menu Penyalahgunaan Internet."];
    }

    // Blokir IP / MAC di MikroTik + catat kasus. MikroTik dijalankan dulu: kalau gagal, tidak ada yang dicatat
    public function blokir(array $data, User $petugas): array
    {
        // MikroTik tujuan
        $perangkat = PerangkatJaringan::findOrFail($data['perangkat_jaringan_id']);
        // Jenis blokir
        $jenis = ($data['jenis'] ?? 'ip') === 'mac' ? 'mac' : 'ip';
        // Jalankan di MikroTik
        $hasil = $jenis === 'mac'
            // MAC lewat firewall raw
            ? $this->mikrotik->blokirMac($perangkat, $data['mac'], (string) ($data['label'] ?? ''))
            // IP lewat address-list
            : $this->mikrotik->blokirIp($perangkat, $data['ip'], ($data['daftar'] ?? '') ?: 'PENYUSUP', (string) ($data['batas_waktu'] ?? ''));
        // Gagal di MikroTik
        if (! $hasil['berhasil']) {
            // Kembalikan error
            return $hasil;
        }

        // Catat kasus
        $kasus = DB::transaction(function () use ($data, $petugas, $perangkat, $jenis, $hasil) {
            // Kasus belum dibuka yang belum diblokir, atau kasus baru
            $kasus = $this->kasusTerbuka($data['ip'], 'blokir') ?? new PenyalahgunaanInternet(['alamat_ip' => $data['ip'], 'status' => 'aktif', 'ditindak_oleh' => $petugas->id, 'ditindak_at' => now()]);
            // Lengkapi data
            $kasus->fill([
                // MikroTik
                'perangkat_jaringan_id' => $perangkat->id,
                // Jenis
                'blokir_jenis' => $jenis,
                // Address-list (blokir IP)
                'blokir_daftar' => $jenis === 'ip' ? (($data['daftar'] ?? '') ?: 'PENYUSUP') : null,
                // Comment rule (untuk dihapus saat dibuka)
                'blokir_komentar' => $hasil['komentar'],
                // Batas waktu
                'blokir_batas_waktu' => $jenis === 'ip' ? (($data['batas_waktu'] ?? '') ?: null) : null,
                // MAC
                'mac' => isset($data['mac']) && $data['mac'] ? strtoupper($data['mac']) : $kasus->mac,
                // Nama perangkat
                'nama_perangkat' => $kasus->nama_perangkat ?? ($data['nama_perangkat'] ?? null),
                // Temuan
                'temuan' => $this->gabungTemuan($kasus->temuan, $data['temuan'] ?? null),
            ])->save();

            // Kasus
            return $kasus;
        });
        // Data monitoring berubah
        Cache::forget("monitoring:perangkat:{$perangkat->id}:resource");
        // Simpan bukti log DNS asli PC ini dari MikroTik (gagal tidak membatalkan blokir)
        $this->simpanLogDns($kasus);

        // Berhasil
        return ['berhasil' => true, 'kasus' => $kasus, 'pesan' => $hasil['pesan'].' Tercatat di menu Penyalahgunaan Internet.'];
    }

    // Buka kasus: hapus rule blokir di MikroTik + hentikan kunci layar. Hanya untuk kasus yang form-nya sudah diisi
    public function buka(PenyalahgunaanInternet $kasus, User $petugas): array
    {
        // Form belum diisi / sudah dibuka
        if ($kasus->status !== 'terverifikasi') {
            // Tolak
            return ['berhasil' => false, 'galat' => $kasus->status === 'dibuka' ? 'Kasus ini sudah dibuka.' : 'Isi Form Penyalahgunaan Internet dulu sebelum membuka.'];
        }

        // Ada blokir: hapus rule di MikroTik dulu (kalau gagal, kasus tetap terkunci supaya bisa dicoba lagi)
        if ($kasus->blokir_jenis && $kasus->blokir_komentar) {
            // MikroTik (termasuk yang sudah dihapus dari daftar)
            $perangkat = $kasus->perangkat;
            // MikroTik tidak ditemukan
            if (! $perangkat) {
                // Tolak
                return ['berhasil' => false, 'galat' => 'MikroTik tempat blokir tidak ditemukan.'];
            }
            // Hapus rule
            $hasil = $this->mikrotik->hapusBlokir($perangkat, $kasus->blokir_jenis, $kasus->blokir_komentar);
            // Gagal
            if (! $hasil['berhasil']) {
                // Kembalikan error
                return ['berhasil' => false, 'galat' => 'Blokir di MikroTik belum terhapus: '.$hasil['galat']];
            }
            // Data monitoring berubah
            Cache::forget("monitoring:perangkat:{$perangkat->id}:resource");
        }

        // Hentikan kunci layar + tandai dibuka (satu transaksi)
        DB::transaction(function () use ($kasus, $petugas) {
            // Layar dikunci: hentikan peringatan aktif (agent menutup pop-up saat cek berikutnya, ±3 detik)
            if ($kasus->peringatan_klien_id) {
                // Hentikan
                PeringatanKlien::whereKey($kasus->peringatan_klien_id)->where('status', '!=', 'dihentikan')->update(['status' => 'dihentikan', 'dihentikan_at' => now(), 'updated_at' => now()]);
            }
            // Tandai dibuka
            $kasus->update(['status' => 'dibuka', 'dibuka_oleh' => $petugas->id, 'dibuka_at' => now()]);
        });

        // Berhasil
        return ['berhasil' => true, 'pesan' => "Kasus {$kasus->alamat_ip} dibuka.".($kasus->peringatan_klien_id ? ' Layar PC terbuka dalam ±3 detik.' : '').($kasus->blokir_jenis ? ' Blokir di MikroTik sudah dihapus.' : '')];
    }

    // Ambil log DNS asli PC ini (30 menit terakhir) dari buffer "simrsdns" MikroTik kasus, lalu tambahkan ke kolom log_dns.
    // Setiap pengambilan diawali baris keterangan "# Diambil ..."; baris yang sudah tersimpan tidak ditulis dua kali.
    // Dijalankan SETELAH tindakan tersimpan dan di luar transaksi, jadi SSH lambat / gagal tidak membatalkan tindakan.
    public function simpanLogDns(PenyalahgunaanInternet $kasus, int $menit = 30): void
    {
        // Tangkap semua error: bukti log hanya pelengkap
        try {
            // MikroTik kasus (log DNS hanya ada di MikroTik)
            $perangkat = $kasus->perangkat_jaringan_id ? PerangkatJaringan::find($kasus->perangkat_jaringan_id) : null;
            // Tidak ada / bukan MikroTik
            if (! $perangkat || ! $perangkat->isMikrotik()) {
                // Selesai tanpa log
                return;
            }
            // Ambil baris log
            $hasil = $this->mikrotik->logDns($perangkat, $kasus->alamat_ip, $menit);
            // Baris yang sudah pernah disimpan (supaya tidak dobel saat kunci + blokir berurutan)
            $lama = (string) $kasus->log_dns;
            // Hanya baris baru
            $baru = array_values(array_filter($hasil['baris'], fn ($b) => ! str_contains($lama, $b)));
            // Tidak ada baris baru (logging mati / PC tidak meminta DNS / SSH gagal)
            if ($baru === []) {
                // Selesai
                return;
            }
            // Asal bukti
            $asal = ($hasil['sumber'] ?? 'router') === 'berkas'
                // File harian server (syslog remote MikroTik): baris "tanggal jam IP domain"
                ? 'file log DNS server (syslog MikroTik)'
                // Buffer memori router: baris asli RouterOS
                : "buffer log {$perangkat->nama} ({$perangkat->alamat_ip})";
            // Baris keterangan pengambilan
            $judul = '# Diambil '.now()->translatedFormat('j M Y H:i:s')." dari {$asal}, IP {$kasus->alamat_ip}, {$menit} menit terakhir, ".count($baru).' baris';
            // Tambahkan di bawah isi lama
            $kasus->forceFill(['log_dns' => trim($lama."\n\n".$judul."\n".implode("\n", $baru))])->saveQuietly();
        } catch (\Throwable $e) {
            // Catat di log aplikasi saja
            report($e);
        }
    }

    // Gabungkan temuan lama + baru tanpa dobel
    protected function gabungTemuan(?string $lama, ?string $baru): ?string
    {
        // Rapikan
        $baru = trim((string) $baru);
        // Tidak ada yang baru
        if ($baru === '' || str_contains((string) $lama, $baru)) {
            // Pakai yang lama
            return $lama;
        }

        // Gabung dengan pemisah
        return $lama ? $lama.'; '.$baru : $baru;
    }
}
