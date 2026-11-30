// Pintu HTTPS lokal untuk SIMRS: https://<IP-PC>:8443 → http://127.0.0.1:8000 (php artisan serve).
// Gunanya: browser hanya mengizinkan kamera di halaman HTTPS (foto selfie Form Penyalahgunaan Internet).
// Jalankan: node scripts/https-lokal.mjs   (server SIMRS tetap: php artisan serve --host=0.0.0.0 --port=8000)
// Di server RS (go-live) TIDAK dipakai: HTTPS dipasang di web server (nginx/apache) dengan sertifikat resmi.

// Server HTTPS bawaan Node
import https from 'node:https';
// Klien HTTP untuk meneruskan ke php artisan serve
import http from 'node:http';
// Baca/tulis berkas sertifikat
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
// Daftar alamat IP PC ini
import { networkInterfaces } from 'node:os';
// Menyusun path berkas
import { dirname, join } from 'node:path';
// Path skrip ini
import { fileURLToPath } from 'node:url';
// Menjalankan openssl untuk membuat sertifikat
import { spawnSync } from 'node:child_process';

// Folder root aplikasi (satu tingkat di atas folder scripts)
const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
// Folder sertifikat (di storage/app → tidak ikut Git)
const FOLDER = join(ROOT, 'storage', 'app', 'https');

// Baca satu nilai dari .env (sederhana: KUNCI=nilai)
function bacaEnv(kunci) {
    // Isi .env (kosong kalau tidak ada)
    const isi = existsSync(join(ROOT, '.env')) ? readFileSync(join(ROOT, '.env'), 'utf8') : '';
    // Cari baris KUNCI=...
    const cocok = isi.match(new RegExp('^' + kunci + '=(.*)$', 'm'));
    // Nilai tanpa tanda kutip
    return cocok ? cocok[1].trim().replace(/^["']|["']$/g, '') : '';
}

// Port HTTPS (dari HTTPS_PORT di .env, bawaan 8443)
const PORT_HTTPS = Number(bacaEnv('HTTPS_PORT')) || 8443;
// Port php artisan serve tujuan (argumen pertama, bawaan 8000)
const PORT_TUJUAN = Number(process.argv[2]) || 8000;

// Semua IPv4 PC ini + localhost (dimasukkan ke sertifikat supaya cocok dengan alamat yang dibuka)
function daftarAlamat() {
    // Mulai dari localhost
    const ip = ['127.0.0.1'];
    // Setiap kartu jaringan (Wi-Fi, LAN, VPN)
    for (const daftar of Object.values(networkInterfaces())) {
        // Setiap alamat di kartu itu
        for (const a of daftar || []) {
            // Hanya IPv4 yang bukan loopback
            if (a.family === 'IPv4' && ! a.internal) ip.push(a.address);
        }
    }
    // Tanpa duplikat
    return [...new Set(ip)];
}

// Cari openssl (PATH, atau bawaan Git for Windows)
function cariOpenssl() {
    // Calon lokasi
    const calon = ['openssl', 'C:/Program Files/Git/mingw64/bin/openssl.exe', 'C:/Program Files/Git/usr/bin/openssl.exe'];
    // Coba satu per satu
    for (const c of calon) {
        // Jalankan "openssl version"
        if (spawnSync(c, ['version']).status === 0) return c;
    }
    // Tidak ketemu
    return null;
}

// Buat sertifikat kalau belum ada, atau kalau IP PC berubah (mis. pindah Wi-Fi / VPN)
function siapkanSertifikat() {
    // Path kunci, sertifikat, dan catatan IP
    const kunci = join(FOLDER, 'kunci.pem'), sertifikat = join(FOLDER, 'sertifikat.pem'), catatan = join(FOLDER, 'alamat.txt');
    // IP saat ini
    const alamat = daftarAlamat();
    // IP yang tercatat di sertifikat lama
    const lama = existsSync(catatan) ? readFileSync(catatan, 'utf8').split(',') : [];
    // Masih cocok: pakai sertifikat lama (browser tidak perlu konfirmasi ulang)
    if (existsSync(kunci) && existsSync(sertifikat) && alamat.every((a) => lama.includes(a))) return { key: readFileSync(kunci), cert: readFileSync(sertifikat) };
    // openssl dibutuhkan
    const openssl = cariOpenssl();
    // Tidak ada openssl
    if (! openssl) throw new Error('openssl tidak ditemukan. Pasang Git for Windows atau tambahkan openssl ke PATH.');
    // Buat folder
    mkdirSync(FOLDER, { recursive: true });
    // Nama alternatif sertifikat: localhost + semua IP
    const san = ['DNS:localhost', ...alamat.map((a) => 'IP:' + a)].join(',');
    // Buat kunci + sertifikat 10 tahun (self-signed)
    const hasil = spawnSync(openssl, ['req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-sha256', '-days', '3650', '-keyout', kunci, '-out', sertifikat, '-subj', '/CN=SIMRS IT Worklog (lokal)', '-addext', 'subjectAltName=' + san], { encoding: 'utf8' });
    // Gagal
    if (hasil.status !== 0) throw new Error('Gagal membuat sertifikat: ' + hasil.stderr);
    // Catat IP yang dimasukkan
    writeFileSync(catatan, alamat.join(','));
    // Kembalikan isi berkas
    return { key: readFileSync(kunci), cert: readFileSync(sertifikat) };
}

// Server HTTPS yang meneruskan setiap permintaan ke php artisan serve
const server = https.createServer(siapkanSertifikat(), (req, res) => {
    // Permintaan ke server tujuan
    const tujuan = http.request({
        // Alamat server SIMRS di PC ini
        host: '127.0.0.1',
        // Port php artisan serve
        port: PORT_TUJUAN,
        // Method asli (GET/POST/PUT/...)
        method: req.method,
        // Path + query asli
        path: req.url,
        // Header asli + penanda proxy (Laravel membuat link https:// dan membaca IP asli pengguna)
        headers: { ...req.headers, 'x-forwarded-proto': 'https', 'x-forwarded-host': req.headers.host || '', 'x-forwarded-port': String(PORT_HTTPS), 'x-forwarded-for': req.socket.remoteAddress?.replace('::ffff:', '') || '' },
    }, (jawab) => {
        // Kirim status + header jawaban apa adanya
        res.writeHead(jawab.statusCode || 502, jawab.headers);
        // Alirkan isi jawaban
        jawab.pipe(res);
    });
    // Server SIMRS mati / belum jalan
    tujuan.on('error', () => {
        // Sudah sempat mengirim header: cukup tutup
        if (res.headersSent) return res.end();
        // Pesan jelas
        res.writeHead(502, { 'content-type': 'text/plain; charset=utf-8' });
        // Isi pesan
        res.end(`Server SIMRS di port ${PORT_TUJUAN} belum jalan. Jalankan: php artisan serve --host=0.0.0.0 --port=${PORT_TUJUAN}`);
    });
    // Alirkan isi permintaan (form, upload foto) ke tujuan
    req.pipe(tujuan);
});

// Port HTTPS sudah dipakai program lain
server.on('error', (e) => { console.error(e.code === 'EADDRINUSE' ? `Port ${PORT_HTTPS} sudah dipakai.` : e.message); process.exit(1); });

// Mulai mendengarkan di semua kartu jaringan
server.listen(PORT_HTTPS, '0.0.0.0', () => {
    // Info alamat
    console.log(`HTTPS SIMRS aktif → http://127.0.0.1:${PORT_TUJUAN}`);
    // Alamat yang bisa dibuka dari PC / HP lain
    for (const a of daftarAlamat()) console.log(`  https://${a}:${PORT_HTTPS}`);
    // Petunjuk pertama kali
    console.log('Pertama kali dibuka, browser memperingatkan sertifikat: klik "Lanjutan" lalu "Lanjutkan ke ..." (sekali per browser).');
});
