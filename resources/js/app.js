// Muat library Alpine.js (untuk interaksi kecil: dropdown pengguna, buka/tutup menu di HP)
import Alpine from 'alpinejs';
// Muat Chart.js lengkap (semua jenis grafik sudah terdaftar otomatis)
import Chart from 'chart.js/auto';

// Font grafik sama dengan font aplikasi
Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
// Warna teks sumbu dan keterangan grafik: abu (teks sekunder)
Chart.defaults.color = '#5B6B76';

// Plugin kecil buatan sendiri: tulis angka di atas setiap batang (seperti mockup Laporan)
const labelNilai = {
    // Nama plugin
    id: 'labelNilai',
    // Bawaan: tidak tampil, kecuali diaktifkan di options.plugins.labelNilai.tampil
    defaults: { tampil: false },
    // Dijalankan setelah batang selesai digambar
    afterDatasetsDraw(chart, args, opsi) {
        // Lewati kalau tidak diaktifkan
        if (!opsi.tampil) return;
        // Ambil kanvas gambar
        const { ctx } = chart;
        // Simpan pengaturan kanvas
        ctx.save();
        // Huruf tebal 12px
        ctx.font = "600 12px 'Plus Jakarta Sans', sans-serif";
        // Warna teks abu tua
        ctx.fillStyle = '#3D4C56';
        // Rata tengah
        ctx.textAlign = 'center';
        // Ulangi setiap batang di dataset pertama
        chart.getDatasetMeta(0).data.forEach((batang, i) => {
            // Nilai batang ini
            const nilai = chart.data.datasets[0].data[i];
            // Tulis angka 6px di atas batang (lewati nilai 0)
            if (nilai) ctx.fillText(nilai, batang.x, batang.y - 6);
        });
        // Kembalikan pengaturan kanvas
        ctx.restore();
    },
};
// Daftarkan plugin ke Chart.js
Chart.register(labelNilai);

// Komponen Alpine "grafik": membuat grafik Chart.js dari konfigurasi JSON.
// Pemakaian di Blade: <div x-data="grafik(@js($konfig))"><canvas x-ref="kanvas"></canvas></div>
Alpine.data('grafik', (konfig) => ({
    // Dijalankan otomatis saat komponen muncul di halaman
    init() {
        // Buat grafik di <canvas x-ref="kanvas">
        new Chart(this.$refs.kanvas, konfig);
    },
}));

// Simpan Alpine di window supaya bisa diakses dari script lain atau console browser
window.Alpine = Alpine;

// Jalankan Alpine: memproses atribut x-data, x-show, @click di halaman
Alpine.start();
