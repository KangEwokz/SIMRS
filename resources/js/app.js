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

// Komponen dropdown yang dapat dicari tanpa mengubah nilai select yang dikirim ke server.
Alpine.data('pilihanCari', () => ({
    // Status buka/tutup daftar pilihan.
    terbuka: false,
    // Kata yang dipakai untuk menyaring pilihan.
    pencarian: '',
    // Pilihan dari elemen select asli, termasuk opsi yang dibuat secara dinamis.
    daftarPilihan: [],
    // Label dan indeks pilihan yang sedang aktif.
    labelTerpilih: '',
    indeksTerpilih: -1,
    // Status nonaktif yang mengikuti select asli.
    nonaktif: false,
    // Pemantau perubahan opsi dari Alpine, misalnya daftar aset per unit.
    pemantauOpsi: null,
    // Pemantau atribut select, misalnya status disabled dari x-bind.
    pemantauAtribut: null,

    // Persiapkan daftar pilihan dan pemantau setelah komponen dimuat.
    init() {
        this.muatPilihan();
        this.sinkronkanStatus();

        this.pemantauOpsi = new MutationObserver(() => {
            this.muatPilihan();
            this.sinkronkanStatus();
        });
        this.pemantauOpsi.observe(this.$refs.asli, {
            childList: true,
            subtree: true,
            characterData: true,
            attributes: true,
            attributeFilter: ['value', 'disabled', 'label', 'selected'],
        });

        this.pemantauAtribut = new MutationObserver(() => this.sinkronkanStatus());
        this.pemantauAtribut.observe(this.$refs.asli, {
            attributes: true,
            attributeFilter: ['disabled'],
        });

        this.$refs.asli.addEventListener('change', () => this.sinkronkanStatus());
        this.$refs.asli.addEventListener('invalid', () => {
            const form = this.$refs.asli.form;
            const fieldInvalidPertama = Array.from(form.elements).find((field) => (
                !field.disabled && field.willValidate && !field.validity.valid
            ));

            if (fieldInvalidPertama !== this.$refs.asli) return;

            this.$refs.tombol.focus();
            this.bukaDaftar();
        });

        this.$nextTick(() => this.sinkronkanStatus());
    },

    // Lepas pemantau saat komponen dilepas dari halaman.
    destroy() {
        this.pemantauOpsi?.disconnect();
        this.pemantauAtribut?.disconnect();
    },

    // Salin label, nilai, dan status opsi dari select asli.
    muatPilihan() {
        this.daftarPilihan = Array.from(this.$refs.asli.options).map((opsi) => ({
            nilai: opsi.value,
            label: opsi.label || opsi.textContent.trim(),
            nonaktif: opsi.disabled,
            indeks: opsi.index,
        }));
    },

    // Ambil teks opsi terpilih dan status aktif untuk tampilan.
    sinkronkanStatus() {
        const opsiTerpilih = this.$refs.asli.selectedOptions[0];
        this.labelTerpilih = opsiTerpilih?.label || opsiTerpilih?.textContent.trim() || '';
        this.indeksTerpilih = this.$refs.asli.selectedIndex;
        this.nonaktif = this.$refs.asli.disabled;
    },

    // Hasil penyaringan label opsi, tanpa membedakan huruf besar-kecil.
    get pilihanTersaring() {
        const kata = this.pencarian.trim().toLocaleLowerCase();

        return this.daftarPilihan.filter((opsi) => opsi.label.toLocaleLowerCase().includes(kata));
    },

    // Buka daftar lalu fokuskan kotak pencarian.
    bukaDaftar() {
        if (this.nonaktif) return;

        this.terbuka = true;
        this.pencarian = '';
        this.$nextTick(() => this.$refs.cari.focus());
    },

    // Tutup daftar dan kembalikan fokus ke tombol pemilih.
    tutupDaftar() {
        this.terbuka = false;
        this.pencarian = '';
        this.$refs.tombol.focus();
    },

    // Pilih opsi asli agar validasi, x-model, dan pengiriman form tetap berfungsi.
    pilih(indeks) {
        const select = this.$refs.asli;
        select.selectedIndex = indeks;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
        this.sinkronkanStatus();
        this.terbuka = false;
        this.pencarian = '';
        this.$refs.tombol.focus();
    },

    // Pilih hasil pertama dari pencarian melalui tombol Enter.
    pilihPertama() {
        const opsiPertama = this.pilihanTersaring[0];

        if (opsiPertama) this.pilih(opsiPertama.indeks);
    },

    // Pindahkan fokus dari pencarian ke hasil pertama melalui tombol panah bawah.
    fokusPertama() {
        this.$refs.daftar.querySelector('[data-pilihan]:not(:disabled)')?.focus();
    },
}));

// Simpan Alpine di window supaya bisa diakses dari script lain atau console browser
window.Alpine = Alpine;

// Jalankan Alpine: memproses atribut x-data, x-show, @click di halaman
Alpine.start();
