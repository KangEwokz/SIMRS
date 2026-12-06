// Fungsi pembuat konfigurasi Vite
import { defineConfig } from 'vite';
// Plugin Laravel: menghubungkan hasil build Vite dengan @vite() di Blade
import laravel from 'laravel-vite-plugin';
// Plugin Tailwind CSS 4 untuk Vite (tanpa postcss/tailwind.config.js)
import tailwindcss from '@tailwindcss/vite';

// Ekspor konfigurasi Vite
export default defineConfig({
    // Daftar plugin yang dipakai saat dev dan build
    plugins: [
        // Plugin Laravel
        laravel({
            // File utama CSS dan JS yang di-build ke public/build.
            // monitoring.js hanya dimuat di halaman Monitoring, editor-surat.js (Jodit) hanya di form Surat Keluar & Jenis Surat
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/monitoring.js', 'resources/js/editor-surat.js'],
            // Muat ulang browser otomatis saat file Blade atau route berubah
            refresh: true,
        }),
        // Proses class Tailwind di file Blade menjadi CSS
        tailwindcss(),
    ],
    // Pengaturan server pengembangan (npm run dev)
    server: {
        // Pengaturan pemantauan perubahan file
        watch: {
            // Abaikan view hasil kompilasi supaya browser tidak reload berulang-ulang
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
