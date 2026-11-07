// Muat library Alpine.js (untuk interaksi kecil: dropdown pengguna, buka/tutup menu di HP)
import Alpine from 'alpinejs';

// Simpan Alpine di window supaya bisa diakses dari script lain atau console browser
window.Alpine = Alpine;

// Jalankan Alpine: memproses atribut x-data, x-show, @click di halaman
Alpine.start();
