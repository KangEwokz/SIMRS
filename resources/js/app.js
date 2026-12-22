// Muat library Alpine.js (untuk interaksi kecil: dropdown pengguna, buka/tutup menu di HP)
import Alpine from 'alpinejs';

// Chart.js (±200 KB) TIDAK dimuat di semua halaman. File-nya dipisah oleh Vite dan baru diunduh
// saat halaman benar-benar punya grafik (saat ini hanya Laporan), supaya halaman lain lebih ringan.
// Janji (promise) disimpan supaya Chart.js hanya diunduh & disiapkan sekali walau ada beberapa grafik.
let siapkanChart = null;

// Ambil Chart.js: unduh file terpisahnya (sekali saja), lalu atur font, warna, dan plugin
function ambilChart() {
    // Belum pernah diunduh: mulai unduh sekarang
    if (!siapkanChart) {
        // import() dinamis = dimuat belakangan, hanya kalau dipanggil
        siapkanChart = import('chart.js/auto').then(({ default: Chart }) => {
            // Font grafik sama dengan font aplikasi
            Chart.defaults.font.family = "'Plus Jakarta Sans Variable', 'Plus Jakarta Sans', system-ui, sans-serif";
            // Warna teks sumbu dan keterangan grafik: abu (teks sekunder)
            Chart.defaults.color = '#5B6B76';
            // Daftarkan plugin angka di atas batang dan plugin batang 3D (lihat di bawah)
            Chart.register(labelNilai, batang3d);
            // Kembalikan Chart supaya bisa dipakai pemanggil
            return Chart;
        });
    }
    // Kembalikan janji yang sama untuk semua grafik
    return siapkanChart;
}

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
        // Batang mendatar (indexAxis 'y'): angka di kanan ujung batang
        const mendatar = chart.options.indexAxis === 'y';
        // Rata tengah (tegak) / rata kiri (mendatar)
        ctx.textAlign = mendatar ? 'left' : 'center';
        // Grafik 3D: angka digeser ke atas setinggi sisi atas balok
        const pakai3d = chart.options.plugins.batang3d?.tampil;
        // Akhiran angka, mis. "%" (opsi.akhiran)
        const akhiran = opsi.akhiran || '';
        // Dataset yang diberi angka: semua dataset yang tampil (opsi.semua, huruf lebih kecil) atau dataset pertama saja
        const daftar = opsi.semua ? chart.data.datasets.map((_, j) => j).filter((j) => chart.isDatasetVisible(j)) : [0];
        // Banyak dataset: huruf 10px supaya muat di batang tipis
        if (opsi.semua) ctx.font = "600 10px 'Plus Jakarta Sans', sans-serif";
        // Ulangi setiap dataset terpilih
        daftar.forEach((j) => {
            // Ulangi setiap batang di dataset itu
            chart.getDatasetMeta(j).data.forEach((batang, i) => {
                // Nilai batang ini (desimal "." ditulis "," seperti tabel)
                const nilai = chart.data.datasets[j].data[i];
                // Jarak tambahan = kedalaman balok (geser ke kanan setengahnya supaya di tengah sisi atas)
                const d = pakai3d ? kedalamanBalok(batang.width) : 0;
                // Lewati nilai 0 / kosong
                if (!nilai) return;
                // Teks angka
                const teks = String(nilai).replace('.', ',') + akhiran;
                // Mendatar: 6px di kanan ujung batang, tengah tinggi batang
                if (mendatar) ctx.fillText(teks, batang.x + 6, batang.y + 4);
                // Tegak: 6px di atas batang
                else ctx.fillText(teks, batang.x + d / 2, batang.y - 6 - d);
            });
        });
        // Kembalikan pengaturan kanvas
        ctx.restore();
    },
};
// ===== Plugin batang 3D =====
// Membuat batang Chart.js terlihat seperti balok 3D: muka depan diberi bayangan (terang di kiri, gelap di kanan),
// lalu digambar sisi atas (lebih terang) dan sisi kanan (lebih gelap) yang miring ke belakang.
// Ringan: hanya beberapa bidang datar per batang (tanpa library 3D / WebGL), dan hanya aktif di grafik
// yang menyalakan options.plugins.batang3d.tampil.

// Ubah warna hex (#RRGGBB) menjadi lebih terang (faktor > 0) atau lebih gelap (faktor < 0)
function ubahWarna(hex, faktor) {
    // Bukan hex 6 digit (mis. warna rgba): kembalikan apa adanya
    if (typeof hex !== 'string' || !/^#[0-9a-f]{6}$/i.test(hex)) return hex;
    // Pecah menjadi merah, hijau, biru (0–255)
    const rgb = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
    // Terangkan (menuju 255) atau gelapkan (menuju 0)
    const hasil = rgb.map((c) => Math.round(faktor > 0 ? c + (255 - c) * faktor : c * (1 + faktor)));
    // Susun kembali menjadi rgb()
    return `rgb(${hasil.join(',')})`;
}

// Kedalaman balok (px) dari lebar/tinggi batang: 25% dari ketebalannya, paling besar 10px
function kedalamanBalok(tebal) {
    return Math.max(3, Math.min(10, tebal * 0.25));
}

// Gambar satu bidang datar (segi empat miring) dari daftar titik [x, y]
function gambarBidang(ctx, titik, warna) {
    // Mulai garis bentuk
    ctx.beginPath();
    // Pindah ke titik pertama
    ctx.moveTo(titik[0][0], titik[0][1]);
    // Tarik garis ke titik lainnya
    titik.slice(1).forEach(([x, y]) => ctx.lineTo(x, y));
    // Tutup bentuk
    ctx.closePath();
    // Warnai
    ctx.fillStyle = warna;
    ctx.fill();
}

const batang3d = {
    // Nama plugin
    id: 'batang3d',
    // Bawaan: mati, kecuali diaktifkan di options.plugins.batang3d.tampil
    defaults: { tampil: false },
    // Dijalankan setelah semua batang digambar
    afterDatasetsDraw(chart, args, opsi) {
        // Lewati kalau tidak diaktifkan
        if (!opsi.tampil) return;
        // Kanvas gambar
        const { ctx } = chart;
        // Batang mendatar (indexAxis 'y') atau tegak
        const mendatar = chart.options.indexAxis === 'y';
        // Nomor dataset yang sedang terlihat
        const terlihat = chart.data.datasets.map((d, i) => i).filter((i) => chart.isDatasetVisible(i));
        // Batang mendatar bertumpuk: posisi ujung paling kanan, supaya sisi ujung hanya digambar di potongan terakhir
        const ujungTerjauh = mendatar
            ? Math.max(...terlihat.flatMap((i) => chart.getDatasetMeta(i).data.map((b) => Math.max(b.x, b.base))))
            : 0;
        // Simpan pengaturan kanvas
        ctx.save();
        // Ulangi setiap dataset yang terlihat
        terlihat.forEach((iData) => {
            // Ulangi setiap batang di dataset ini
            chart.getDatasetMeta(iData).data.forEach((b) => {
                // Nilai 0 / batang tidak tampil: lewati
                if (!b || b.skip) return;
                // Posisi batang yang sedang digambar (ikut animasi)
                const { x, y, base, width, height } = b.getProps(['x', 'y', 'base', 'width', 'height']);
                // Warna muka depan batang ini
                const warna = b.options.backgroundColor;
                // Kedalaman balok dari ketebalan batang
                const d = kedalamanBalok(mendatar ? height : width);

                if (!mendatar) {
                    // ----- Batang tegak -----
                    // Tepi kiri, kanan, dan atas muka depan
                    const kiri = x - width / 2;
                    const kanan = x + width / 2;
                    const atas = Math.min(y, base);
                    // Batang terlalu pendek (nilai 0): lewati
                    if (Math.abs(base - y) < 1) return;
                    // Bayangan tabung di muka depan: terang di kiri, gelap di kanan
                    const kilau = ctx.createLinearGradient(kiri, 0, kanan, 0);
                    kilau.addColorStop(0, 'rgba(255,255,255,0.22)');
                    kilau.addColorStop(0.45, 'rgba(255,255,255,0)');
                    kilau.addColorStop(1, 'rgba(0,0,0,0.12)');
                    gambarBidang(ctx, [[kiri, atas], [kanan, atas], [kanan, base], [kiri, base]], kilau);
                    // Sisi kanan (lebih gelap), miring ke kanan-atas
                    gambarBidang(ctx, [[kanan, atas], [kanan + d, atas - d], [kanan + d, base - d], [kanan, base]], ubahWarna(warna, -0.28));
                    // Sisi atas (lebih terang)
                    gambarBidang(ctx, [[kiri, atas], [kiri + d, atas - d], [kanan + d, atas - d], [kanan, atas]], ubahWarna(warna, 0.3));
                } else {
                    // ----- Batang mendatar (bertumpuk) -----
                    // Tepi atas, bawah, awal, dan ujung muka depan
                    const atas = y - height / 2;
                    const bawah = y + height / 2;
                    const awal = Math.min(x, base);
                    const ujung = Math.max(x, base);
                    // Potongan kosong: lewati
                    if (ujung - awal < 1) return;
                    // Bayangan tabung di muka depan: terang di atas, gelap di bawah
                    const kilau = ctx.createLinearGradient(0, atas, 0, bawah);
                    kilau.addColorStop(0, 'rgba(255,255,255,0.25)');
                    kilau.addColorStop(0.45, 'rgba(255,255,255,0)');
                    kilau.addColorStop(1, 'rgba(0,0,0,0.14)');
                    gambarBidang(ctx, [[awal, atas], [ujung, atas], [ujung, bawah], [awal, bawah]], kilau);
                    // Sisi atas (lebih terang) untuk setiap potongan
                    gambarBidang(ctx, [[awal, atas], [awal + d, atas - d], [ujung + d, atas - d], [ujung, atas]], ubahWarna(warna, 0.3));
                    // Sisi ujung kanan (lebih gelap) hanya di potongan paling akhir
                    if (ujung >= ujungTerjauh - 0.5) {
                        gambarBidang(ctx, [[ujung, atas], [ujung + d, atas - d], [ujung + d, bawah - d], [ujung, bawah]], ubahWarna(warna, -0.28));
                    }
                }
            });
        });
        // Kembalikan pengaturan kanvas
        ctx.restore();
    },
};

// Komponen Alpine "grafik": membuat grafik Chart.js dari konfigurasi JSON.
// Pemakaian di Blade: <div x-data="grafik(@js($konfig))"><canvas x-ref="kanvas"></canvas></div>
Alpine.data('grafik', (konfig) => ({
    // Dijalankan otomatis saat komponen muncul di halaman
    async init() {
        // Tunggu Chart.js selesai diunduh (hanya pertama kali, berikutnya langsung)
        const Chart = await ambilChart();
        // Buat grafik di <canvas x-ref="kanvas">
        new Chart(this.$refs.kanvas, konfig);
    },
}));

// Komponen Alpine "kerangka": status menu samping (laci) di HP & tablet.
// Dipasang di <body> layout aplikasi supaya tombol menu di header dan laci di sidebar berbagi status.
Alpine.data('kerangka', () => ({
    // Laci menu terbuka atau tidak (hanya berlaku di layar < 1024px)
    laciTerbuka: false,

    // Buka laci menu
    bukaLaci() {
        // Tandai terbuka
        this.laciTerbuka = true;
        // Kunci gulir halaman di belakang laci supaya yang tergulir hanya menu
        document.documentElement.classList.add('overflow-hidden');
        // Pindahkan fokus ke tombol tutup supaya pengguna keyboard / pembaca layar langsung di menu
        this.$nextTick(() => this.$refs.tutupLaci?.focus());
    },

    // Tutup laci menu
    tutupLaci() {
        // Tandai tertutup
        this.laciTerbuka = false;
        // Buka lagi kunci gulir halaman
        document.documentElement.classList.remove('overflow-hidden');
    },
}));

// Komponen Alpine "pesanSementara": pesan sukses yang hilang sendiri setelah beberapa detik.
// Pemakaian: <div x-data="pesanSementara(5000)" x-show="tampil"> ... </div>
Alpine.data('pesanSementara', (lama = 5000) => ({
    // Pesan sedang terlihat
    tampil: true,
    // Dijalankan otomatis saat pesan muncul
    init() {
        // Sembunyikan otomatis setelah "lama" milidetik
        setTimeout(() => (this.tampil = false), lama);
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

// ===== Penyeragaman tampilan input tanggal menjadi DD/MM/YYYY (contoh: 20/12/2026) di semua modul =====
// Browser berbahasa Inggris menampilkan mm/dd/yyyy pada <input type="date">.
// Fungsi ini menambahkan lapisan teks berformat Indonesia (DD/MM/YYYY atau DD/MM/YYYY HH:MM)
// di atas input asli, sementara nilai asli YYYY-MM-DD untuk server & Alpine x-model tetap utuh.
const deskriptorNilaiInput = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');

// Ubah "YYYY-MM-DD" → "DD/MM/YYYY" dan "YYYY-MM-DDTHH:MM" → "DD/MM/YYYY HH:MM"
function formatTanggalTampil(nilai, tipe) {
    if (!nilai) return '';
    if (tipe === 'datetime-local') {
        const cocok = /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}:\d{2})/.exec(nilai);
        return cocok ? `${cocok[3]}/${cocok[2]}/${cocok[1]} ${cocok[4]}` : nilai;
    }
    const cocok = /^(\d{4})-(\d{2})-(\d{2})$/.exec(nilai);
    return cocok ? `${cocok[3]}/${cocok[2]}/${cocok[1]}` : nilai;
}

// Pasang lapisan tampilan DD/MM/YYYY pada satu elemen input tanggal
function pasangFormatTanggal(input) {
    if (!(input instanceof HTMLInputElement)) return;
    const tipe = input.type;
    if (tipe !== 'date' && tipe !== 'datetime-local') return;
    if (input.dataset.tglSiap === '1' || !input.parentNode) return;

    input.dataset.tglSiap = '1';

    // Buat wadah relatif tepat di posisi input asli
    const wadah = document.createElement('span');
    wadah.className = 'tgl-wadah';

    // Pindahkan kelas posisi/lebar dari input ke wadah agar lapisan teks sejajar persis dengan kotak input
    const kelasPindah = [];
    for (const kelas of Array.from(input.classList)) {
        if (/^(mt-|mb-|my-|w-full$|flex-1$|min-w-|block$|inline-block$)/.test(kelas)) {
            kelasPindah.push(kelas);
        }
    }
    if (kelasPindah.includes('w-full') || kelasPindah.includes('flex-1')) {
        wadah.classList.add('tgl-wadah-penuh');
    }
    kelasPindah.forEach((k) => {
        if (k !== 'w-full') wadah.classList.add(k);
        input.classList.remove(k);
    });

    // Sisipkan wadah menggantikan posisi input, lalu masukkan input + lapisan teks ke dalamnya
    input.parentNode?.insertBefore(wadah, input);
    wadah.appendChild(input);
    input.classList.add('tgl-asli');

    const teks = document.createElement('span');
    teks.className = 'tgl-teks';
    teks.setAttribute('aria-hidden', 'true');
    wadah.appendChild(teks);

    // Perbarui teks tampilan mengikuti nilai & status readonly/disabled input
    const segarkan = () => {
        const nilaiAsli = deskriptorNilaiInput ? deskriptorNilaiInput.get.call(input) : input.value;
        const tampil = formatTanggalTampil(nilaiAsli, tipe);
        teks.textContent = tampil || (tipe === 'datetime-local' ? 'dd/mm/yyyy --:--' : 'dd/mm/yyyy');
        teks.classList.toggle('tgl-teks-kosong', !tampil);
        teks.classList.toggle('tgl-teks-kunci', input.readOnly || input.disabled);
    };

    // Tangkap perubahan nilai lewat JS / Alpine x-model secara langsung (tanpa delay)
    if (deskriptorNilaiInput && deskriptorNilaiInput.configurable) {
        Object.defineProperty(input, 'value', {
            configurable: true,
            get() {
                return deskriptorNilaiInput.get.call(this);
            },
            set(nilaiBaru) {
                deskriptorNilaiInput.set.call(this, nilaiBaru);
                segarkan();
            },
        });
    }

    // Sinkronkan saat user memilih / mengubah tanggal atau mereset form
    input.addEventListener('input', segarkan);
    input.addEventListener('change', segarkan);
    input.form?.addEventListener('reset', () => setTimeout(segarkan, 0));

    // Buka kalender bawaan browser saat kotak diklik atau ditekan Enter/Spasi (kecuali readonly/disabled)
    const bukaKalender = () => {
        if (input.readOnly || input.disabled) return;
        if (typeof input.showPicker === 'function') {
            try {
                input.showPicker();
            } catch {
                // Abaikan jika browser menolak panggilan showPicker tanpa gestur langsung
            }
        }
    };
    input.addEventListener('click', bukaKalender);
    input.addEventListener('keydown', (e) => {
        if (input.readOnly || input.disabled) return;
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            bukaKalender();
        } else if ((e.key === 'Backspace' || e.key === 'Delete') && !input.required) {
            e.preventDefault();
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });

    // Pantau perubahan atribut readonly / disabled dinamis
    const pemantauAtribut = new MutationObserver(segarkan);
    pemantauAtribut.observe(input, { attributes: true, attributeFilter: ['readonly', 'disabled'] });

    // Tampilan awal
    segarkan();
}

// Pindai seluruh halaman dan pantau input tanggal baru yang muncul dinamis (modal / x-if Alpine)
function siapkanSemuaInputTanggal() {
    document.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(pasangFormatTanggal);

    const pemantauDom = new MutationObserver((mutasi) => {
        for (const m of mutasi) {
            for (const simpul of m.addedNodes) {
                if (!(simpul instanceof HTMLElement)) continue;
                if (simpul.matches('input[type="date"], input[type="datetime-local"]')) {
                    pasangFormatTanggal(simpul);
                } else if (simpul.querySelectorAll) {
                    simpul.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(pasangFormatTanggal);
                }
            }
        }
    });
    pemantauDom.observe(document.body, { childList: true, subtree: true });
}

// Simpan Alpine di window supaya bisa diakses dari script lain atau console browser
window.Alpine = Alpine;

// Pasang format DD/MM/YYYY SEBELUM Alpine.start() agar binding x-model/x-bind tidak terpicu ulang saat pembungkusan DOM
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        siapkanSemuaInputTanggal();
        Alpine.start();
    });
} else {
    siapkanSemuaInputTanggal();
    Alpine.start();
}
