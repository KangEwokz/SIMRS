<?php

// Class dasar migration
use Illuminate\Database\Migrations\Migration;
// Pembuat struktur kolom
use Illuminate\Database\Schema\Blueprint;
// Facade cache (buang cache kamus setelah tabel berubah)
use Illuminate\Support\Facades\Cache;
// Facade query builder
use Illuminate\Support\Facades\DB;
// Facade pengubah struktur tabel
use Illuminate\Support\Facades\Schema;

// Langkah 13.8: Kamus Platform Monitoring pindah dari Modules/Monitoring/Config/monitoring.php ke database.
// - Tabel baru platform_monitoring (Master Data › Kamus platform): nama, kategori, warna, kata kunci domain, urutan, aktif.
// - Tiga daftar satu-kolom (domain diabaikan, domain DoH, IP DoH) menjadi Setting Parameter kelompok Monitoring
//   (sama dengan monitoring_ip_dilindungi di 13.5, karena isinya cukup satu kotak teks, satu baris per butir).
// Isi awal = salinan persis config lama (ditulis di sini supaya migration tetap jalan walau config sudah dihapus).
return new class extends Migration
{
    // Isi awal kamus: [nama, kategori, warna badge, kata kunci (satu per baris)], urutan = urutan di daftar (yang spesifik di atas)
    private function platform(): array
    {
        // Daftar platform lama
        return [
            // Gemini AI (AI / Web)
            ['Gemini AI', 'AI / Web', 'dikerjakan', "geminiweb\ngemini.google.com\nbard.google.com"],
            // ChatGPT (AI / Web)
            ['ChatGPT', 'AI / Web', 'dikerjakan', "chatgpt.com\nopenai.com"],
            // Gmail (Email)
            ['Gmail', 'Email', 'dikerjakan', "mail.google.com\ngmail.com"],
            // Google Drive / Docs (Kerja)
            ['Google Drive / Docs', 'Kerja', 'dikerjakan', "drive.google.com\ndocs.google.com"],
            // BPJS Kesehatan (Prioritas RS)
            ['BPJS Kesehatan', 'Prioritas RS', 'selesai', "bpjs-kesehatan.go.id"],
            // Kemenkes / SatuSehat (Prioritas RS)
            ['Kemenkes / SatuSehat', 'Prioritas RS', 'selesai', "kemkes.go.id\nsatusehat"],
            // YouTube (Streaming video)
            ['YouTube', 'Streaming video', 'antri', "youtube.com\ngooglevideo.com\nytimg.com\nyoutu.be"],
            // LK21 / Film ilegal (Risiko tinggi)
            ['LK21 / Film ilegal', 'Risiko tinggi', 'rusak', "lk21\nlayarkaca\nd21.team\nindoxxi\nidlix\nrebahin\nnonton"],
            // Netflix (Streaming film)
            ['Netflix', 'Streaming film', 'antri', "netflix.com\nnflxvideo.net"],
            // Vidio / WeTV / Viu (Streaming film)
            ['Vidio / WeTV / Viu', 'Streaming film', 'antri', "vidio.com\nwetv\nviu.com\niq.com\ndisneyplus"],
            // WhatsApp (Komunikasi)
            ['WhatsApp', 'Komunikasi', 'selesai', "whatsapp.net\nwhatsapp.com\nwa.me"],
            // TikTok (Medsos / video)
            ['TikTok', 'Medsos / video', 'antri', "tiktok.com\ntiktokcdn\ntiktokv.com\nbyteoversea\nmusical.ly"],
            // Instagram (Medsos)
            ['Instagram', 'Medsos', 'antri', "instagram.com\ncdninstagram.com"],
            // Facebook (Medsos)
            ['Facebook', 'Medsos', 'antri', "facebook.com\nfbcdn.net\nfbsbx.com"],
            // X (Twitter) (Medsos)
            ['X (Twitter)', 'Medsos', 'netral', "twitter.com\nx.com\ntwimg.com"],
            // Telegram (Komunikasi)
            ['Telegram', 'Komunikasi', 'dikerjakan', "telegram.org\nt.me"],
            // Game online (Hiburan / game)
            ['Game online', 'Hiburan / game', 'rusak', "moonton\nmobilelegends\ngarena\npubg\nroblox\nsteampowered\nsteamstatic\npoki.com\ncrazygames\nriotgames\nhoyoverse"],
            // Shopee / Tokopedia (Belanja online)
            ['Shopee / Tokopedia', 'Belanja online', 'netral', "shopee\ntokopedia\nlazada\nblibli"],
            // Zoom / Google Meet (Meeting)
            ['Zoom / Google Meet', 'Meeting', 'dikerjakan', "zoom.us\nmeet.google.com\nteams.microsoft.com"],
            // Spotify (Musik)
            ['Spotify', 'Musik', 'netral', "spotify.com\nscdn.co"],
        ];
    }

    // Parameter daftar baru: kode => [value awal, keterangan]
    private function parameter(): array
    {
        // Tiga daftar dari config lama
        return [
            // Domain latar belakang / teknis yang disembunyikan dari Aktivitas web
            'monitoring_abaikan_domain' => ["challenges.cloudflare.com\nstun\ngoogleapis.com\ngstatic.com\nclients6.google.com\nclients4.google.com\ndns.google\ndoubleclick.net\ngooglesyndication.com\ngoogleadservices.com\ngoogletagmanager.com\ngoogle-analytics.com\nocsp.\ncrl.\ndigicert\nsectigo\nletsencrypt\nwindowsupdate\nmsftconnecttest\ntelemetry\nmetrics.\nanalytics.\nsentry.io\ncrashlytics\nakadns.net\nedgekey.net\ncloudfront.net\ntrafficmanager.net\nfastly.net\nfastly-edge\nakamaiedge\nakamaihd\nazureedge\nmsedge.net\nwns.notify\nnotify.windows\nmozilla.map\nservices.mozilla.com\nmozilla.net\ngvt1.com\ngvt2.com\ngvt3.com\nconnectivitycheck\ndetectportal\nsafebrowsing\nupdate.googleapis\nedge.microsoft.com\nevents.data.microsoft.com\nsmartscreen\ncloudapp.azure.com\ncloudapp.net\ncore.windows.net\noneds\nonedscol\nblob.core.windows\nfirefox-portal\nportal-detection\nmozaws.net\ngetpocket\nspocs\ncontile\ndsp.mp.microsoft\ndo.dsp\naus5.mozilla\ncontent-signature\nfirefox.settings\npush.services.mozilla\nlocation.services.mozilla\ntile-service\nampproject\nfirefox.com", 'Potongan nama domain latar belakang / teknis (CDN, telemetri, update) yang disembunyikan dari Aktivitas web supaya hasil tidak membingungkan. Satu per baris, huruf kecil, mis. googleapis.com atau ocsp. (cocok kalau domain MEMUAT teks ini).'],
            // Domain layanan DNS terenkripsi (DoH)
            'monitoring_doh_domain' => ["cloudflare-dns.com\ndns.google\ndns.quad9.net\nadguard-dns.com\ndns.adguard.com\nnextdns.io\ndoh.opendns.com", 'Domain layanan DNS terenkripsi (DNS over HTTPS). Kalau terlihat di PC, Aktivitas web memberi peringatan karena sebagian situs tidak tercatat di DNS router. Satu per baris.'],
            // IP layanan DNS publik (koneksi HTTPS langsung = DoH)
            'monitoring_doh_ip' => ["1.1.1.1\n1.0.0.1\n8.8.8.8\n8.8.4.4\n9.9.9.9\n149.112.112.112\n94.140.14.14\n94.140.15.15", 'IP layanan DNS publik. Koneksi HTTPS (port 443) langsung ke IP ini dianggap DNS terenkripsi (DoH). Satu IP per baris.'],
        ];
    }

    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        // Buat tabel platform_monitoring
        Schema::create('platform_monitoring', function (Blueprint $table) {
            // Kunci utama
            $table->id();
            // Nama platform, mis. YouTube (unik)
            $table->string('nama', 60)->unique();
            // Kategori, mis. Streaming video
            $table->string('kategori', 40);
            // Warna badge: selesai (hijau), dikerjakan (biru), antri (oranye), rusak (merah), netral (abu). Oranye & merah = berisiko
            $table->string('warna', 20)->default('netral');
            // Kata kunci domain, satu per baris (mis. youtube.com, googlevideo.com)
            $table->text('kata_kunci');
            // Urutan cocok: angka kecil dicek lebih dulu (yang lebih spesifik di atas)
            $table->unsignedSmallInteger('urutan')->default(0);
            // Aktif = dipakai mengenali domain
            $table->boolean('is_active')->default(true);
            // Kolom created_at dan updated_at
            $table->timestamps();
            // Kolom deleted_at (soft delete)
            $table->softDeletes();
        });

        // Waktu sekarang
        $sekarang = now();
        // Isi kamus awal, urutan 10, 20, 30, ... (ada sela untuk menyisipkan platform baru di tengah)
        foreach ($this->platform() as $i => [$nama, $kategori, $warna, $kata]) {
            // Simpan satu platform
            DB::table('platform_monitoring')->insert(['nama' => $nama, 'kategori' => $kategori, 'warna' => $warna, 'kata_kunci' => $kata, 'urutan' => ($i + 1) * 10, 'is_active' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }

        // Tambah parameter daftar (tidak menimpa kalau sudah ada)
        foreach ($this->parameter() as $kode => [$value, $keterangan]) {
            // Simpan parameter sistem kelompok Monitoring
            DB::table('setting_parameter')->insertOrIgnore(['kode' => $kode, 'value' => $value, 'tipe' => 'string', 'kelompok' => 'monitoring', 'keterangan' => $keterangan, 'is_sistem' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }

        // Buang cache parameter & kamus supaya langsung membaca isi baru
        \App\Models\SettingParameter::lupakanCache();
        // Cache kamus (kunci sama dengan PlatformMonitoring)
        Cache::store('file')->forget('platform_monitoring:aktif');
    }

    // Dijalankan saat "php artisan migrate:rollback"
    public function down(): void
    {
        // Hapus parameter daftar
        DB::table('setting_parameter')->whereIn('kode', array_keys($this->parameter()))->delete();
        // Hapus privilege master ini
        DB::table('grup_privilege')->where('modul', 'master_platform_monitoring')->delete();
        // Hapus tabel
        Schema::dropIfExists('platform_monitoring');
        // Buang cache parameter
        \App\Models\SettingParameter::lupakanCache();
        // Buang cache kamus
        Cache::store('file')->forget('platform_monitoring:aktif');
    }
};
