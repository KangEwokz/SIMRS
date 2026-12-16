<?php

// Skrip sekali jalan (CLI) untuk menyalin tabel ARP MikroTik segmen 10.11.12.3 – 10.11.12.254
// langsung ke tabel ip_unit (Nama perangkat = Comment, IP = IP, MAC = MAC, Unit = kosong).
// IP yang belum ada di ARP diisi "IP Kosong" (MAC null, tampil "MAC Kosong").
// Cara pakai: php salin_arp_ip_unit.php  (setelah selesai, file ini boleh langsung dihapus).

// Hanya boleh dijalankan dari terminal (CLI), bukan dari browser
if (PHP_SAPI !== 'cli') {
    // Tolak akses web
    exit("Skrip ini hanya boleh dijalankan lewat terminal.\n");
}

// Muat autoload Composer
require __DIR__.'/vendor/autoload.php';
// Boot aplikasi Laravel (koneksi DB, enkripsi password SSH, service Monitoring)
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Model IP per unit
use App\Models\IpUnit;
// Facade database
use Illuminate\Support\Facades\DB;
// Model perangkat jaringan (MikroTik)
use Modules\Monitoring\Models\PerangkatJaringan;
// Service SSH MikroTik
use Modules\Monitoring\Services\MikrotikMonitoring;

// Rentang segmen tetap sesuai permintaan: 10.11.12.3 s/d 10.11.12.254
$ipDari = '10.11.12.3';
$ipSampai = '10.11.12.254';

// Pastikan migration nullable unit_id sudah dijalankan
$bolehNull = DB::selectOne("SELECT is_nullable FROM information_schema.columns WHERE table_name = 'ip_unit' AND column_name = 'unit_id'");
if (($bolehNull->is_nullable ?? 'NO') !== 'YES') {
    // Minta jalankan migrate dulu
    fwrite(STDERR, "Kolom ip_unit.unit_id masih wajib diisi. Jalankan dulu: php artisan migrate\n");
    exit(1);
}

// Ambil id router opsional dari argumen CLI, atau otomatis cari MikroTik aktif (utamakan segmen 10.11.12.x)
$idArg = isset($argv[1]) && ctype_digit((string) $argv[1]) ? (int) $argv[1] : null;
$daftarMikrotik = PerangkatJaringan::where('kategori', 'mikrotik')->where('is_active', true)->orderBy('id')->get();
// Pilih router target
$router = $idArg
    // Sesuai argumen CLI
    ? $daftarMikrotik->firstWhere('id', $idArg)
    // Utamakan MikroTik di segmen 10.11.12.x, cadangan MikroTik aktif pertama
    : ($daftarMikrotik->first(fn ($m) => str_starts_with((string) $m->alamat_ip, '10.11.12.')) ?? $daftarMikrotik->first());

// Tidak ada MikroTik aktif
if (! $router) {
    // Keluar dengan pesan
    fwrite(STDERR, "Router MikroTik aktif tidak ditemukan di tabel perangkat_jaringan.\n");
    exit(1);
}

// Info target
echo "Database : ".config('database.connections.pgsql.database')."\n";
echo "Router   : {$router->nama} ({$router->alamat_ip}:{$router->ssh_port})\n";
echo "Rentang  : {$ipDari} - {$ipSampai}\n";
echo "Mengambil tabel ARP dari MikroTik...\n";

// Ambil data resource + ARP lewat 1 koneksi SSH
$hasil = $app->make(MikrotikMonitoring::class)->ambilResource($router);
if (! ($hasil['online'] ?? false)) {
    // Gagal SSH
    fwrite(STDERR, 'Gagal mengambil ARP: '.($hasil['galat'] ?? 'Router tidak dapat dihubungi.')."\n");
    exit(1);
}

// Petakan baris ARP berdasarkan IP (hanya entri pertama per IP)
$petaArp = [];
foreach ($hasil['data']['arp'] ?? [] as $baris) {
    // IP bersih
    $ip = trim((string) ($baris['ip'] ?? ''));
    // Simpan jika belum ada di peta
    if ($ip !== '' && ! isset($petaArp[$ip])) {
        // Simpan baris ARP
        $petaArp[$ip] = $baris;
    }
}

// Baca data aktif ip_unit yang sudah ada supaya tidak dobel IP/MAC
$barisAktif = IpUnit::aktif()->get(['ip_awal', 'ip_akhir', 'mac_address']);
$ipTerdaftar = [];
$rentangAktif = [];
$macTerpakai = [];
foreach ($barisAktif as $row) {
    // Buang akhiran /32 bila ada
    $awal = explode('/', (string) $row->ip_awal)[0];
    $akhir = explode('/', (string) $row->ip_akhir)[0];
    // Catat MAC aktif
    if (filled($row->mac_address)) {
        // Simpan MAC huruf besar
        $macTerpakai[strtoupper((string) $row->mac_address)] = $awal;
    }
    // Tunggal vs rentang
    if ($awal === $akhir) {
        // Tandai IP sudah terdaftar
        $ipTerdaftar[$awal] = true;
    } else {
        // Simpan batas rentang
        $rentangAktif[] = [(int) sprintf('%u', ip2long($awal)), (int) sprintf('%u', ip2long($akhir))];
    }
}

// Batas angka IP awal & akhir
$awalLong = (int) sprintf('%u', ip2long($ipDari));
$akhirLong = (int) sprintf('%u', ip2long($ipSampai));
// Waktu sekarang untuk timestamps
$sekarang = now();
// Penampung baris baru & ringkasan hitungan
$barisBaru = [];
$dariArp = 0;
$stokKosong = 0;
$dilewati = 0;

// Telusuri setiap IP dari 10.11.12.3 sampai 10.11.12.254 (segmen lain otomatis diabaikan)
for ($angka = $awalLong; $angka <= $akhirLong; $angka++) {
    // Ubah angka ke alamat IPv4
    $ip = long2ip($angka);
    // Lewati jika sudah ada di ip_unit aktif
    if (isset($ipTerdaftar[$ip])) {
        // Hitung dilewati
        $dilewati++;
        continue;
    }
    // Lewati jika termasuk rentang lama aktif
    $masukRentang = false;
    foreach ($rentangAktif as [$rAwal, $rAkhir]) {
        // Cek batas rentang
        if ($angka >= $rAwal && $angka <= $rAkhir) {
            // Masuk rentang
            $masukRentang = true;
            break;
        }
    }
    if ($masukRentang) {
        // Hitung dilewati
        $dilewati++;
        continue;
    }

    // Cek apakah IP ada di tabel ARP MikroTik
    $arp = $petaArp[$ip] ?? null;
    if ($arp) {
        // Nama perangkat = Comment dari ARP MikroTik (jika kosong, isi "-")
        $komentar = trim((string) ($arp['komentar'] ?? ''));
        $nama = ($komentar !== '' && $komentar !== '-') ? mb_substr($komentar, 0, 100) : '-';
        // MAC address dari ARP (format AA:BB:CC:DD:EE:FF)
        $macMentah = strtoupper(trim((string) ($arp['mac'] ?? '')));
        $mac = preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $macMentah) ? $macMentah : null;
        // Keterangan dibiarkan kosong kecuali MAC kembar dengan IP lain
        $keterangan = null;
        if ($mac !== null && isset($macTerpakai[$mac]) && $macTerpakai[$mac] !== $ip) {
            // Hindari bentrok unik MAC saat nanti diubah lewat form
            $keterangan = 'MAC sama dengan '.$macTerpakai[$mac];
            $mac = null;
        } elseif ($mac !== null) {
            // Catat MAC dipakai IP ini
            $macTerpakai[$mac] = $ip;
        }
        // Tambah baris dari ARP (unit_id dikosongkan)
        $barisBaru[] = [
            // Unit kosong dulu
            'unit_id' => null,
            // Nama perangkat dari Comment ARP
            'nama_perangkat' => $nama,
            // Alamat IP
            'ip_awal' => $ip,
            'ip_akhir' => $ip,
            // MAC address
            'mac_address' => $mac,
            // Keterangan
            'keterangan' => $keterangan,
            // Status aktif
            'is_active' => true,
            // Timestamps
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ];
        // Hitung dari ARP
        $dariArp++;
    } else {
        // IP belum ada di ARP → stok "IP Kosong" (MAC null → tampil "MAC Kosong", unit kosong)
        $barisBaru[] = [
            // Unit kosong dulu
            'unit_id' => null,
            // Penanda stok kosong
            'nama_perangkat' => 'IP Kosong',
            // Alamat IP
            'ip_awal' => $ip,
            'ip_akhir' => $ip,
            // MAC null (tampil "MAC Kosong")
            'mac_address' => null,
            // Keterangan kosong
            'keterangan' => null,
            // Status aktif
            'is_active' => true,
            // Timestamps
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ];
        // Hitung stok kosong
        $stokKosong++;
    }
}

// Simpan semua baris baru dalam satu transaksi database
DB::transaction(function () use ($barisBaru) {
    // Insert massal per 200 baris supaya cepat
    foreach (array_chunk($barisBaru, 200) as $potongan) {
        // Simpan ke tabel ip_unit
        IpUnit::insert($potongan);
    }
});

// Cetak ringkasan hasil
echo "Selesai!\n";
echo "  Dari ARP        : {$dariArp}\n";
echo "  IP Kosong (stok): {$stokKosong}\n";
echo "  Dilewati        : {$dilewati}\n";
echo "  Total di DB     : ".IpUnit::count()."\n";
