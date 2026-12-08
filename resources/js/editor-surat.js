// Rich text editor Surat Keluar (R10 6 Des 2026) memakai Jodit (lisensi MIT, dipasang lewat npm, tanpa CDN).
// Dimuat hanya di halaman form Surat Keluar, Master Jenis Surat & form SPO (entry Vite terpisah, tidak membebani halaman lain).
// Pemakaian di Blade: <textarea data-editor-surat data-template="1"> ... </textarea>
//   data-template="1" → tombol "Template" mengambil isi bawaan jenis surat dari <script id="template-surat"> + <select id="jenis_surat_id">

// Class utama editor
import { Jodit } from 'jodit/esm/index.js';
// Semua plugin Jodit (source, cari/ganti, tabel, gambar, tempel dari Word, cetak, dll.)
import 'jodit/esm/plugins/all.js';
// Bahasa Indonesia untuk tombol & dialog
import bahasaIndonesia from 'jodit/esm/langs/id.js';
// Gaya tampilan editor
import 'jodit/es2021/jodit.min.css';
// Gaya tambahan: tombol Template & Hari/Tanggal dibuat menonjol (kontras)
import '../css/editor-surat.css';

// Daftarkan bahasa Indonesia
Jodit.lang.id = bahasaIndonesia;

// Penanda di isi Berita Acara yang diganti kalimat "Pada hari … Tanggal … Bulan … Tahun … Di …" saat dicetak (sama dengan SuratKeluar::PENANDA_HARI_TANGGAL)
const PENANDA_HARI_TANGGAL = '[HARI_TANGGAL]';

// Nama hari & bulan bahasa Indonesia
const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Angka → huruf bahasa Indonesia, mis. 26 → "Dua Puluh Enam", 2026 → "Dua Ribu Dua Puluh Enam" (0–999.999)
function terbilang(n) {
    // Satuan 0–11
    const satuan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    // Bilangan bulat
    n = Math.floor(n);
    // 0–11
    if (n < 12) return satuan[n];
    // 12–19: "... Belas"
    if (n < 20) return satuan[n - 10] + ' Belas';
    // 20–99: "... Puluh ..."
    if (n < 100) return (satuan[Math.floor(n / 10)] + ' Puluh ' + terbilang(n % 10)).trim();
    // 100–199: "Seratus ..."
    if (n < 200) return ('Seratus ' + terbilang(n - 100)).trim();
    // 200–999: "... Ratus ..."
    if (n < 1000) return (satuan[Math.floor(n / 100)] + ' Ratus ' + terbilang(n % 100)).trim();
    // 1000–1999: "Seribu ..."
    if (n < 2000) return ('Seribu ' + terbilang(n - 1000)).trim();
    // 2000–999999: "... Ribu ..."
    return (terbilang(Math.floor(n / 1000)) + ' Ribu ' + terbilang(n % 1000)).trim();
}

// Komponen Alpine form surat: jenis/format, isian hari-tanggal-tempat BA, daftar penanda tangan BA
document.addEventListener('alpine:init', () => {
    // Didaftarkan sebelum Alpine memindai halaman
    window.Alpine.data('formSurat', (awal) => ({
        // Kode jenis (contoh nomor)
        kode: awal.kode,
        // Format cetak: surat / berita_acara
        format: awal.format,
        // Hari, tanggal, bulan, tahun, tempat (teks bebas)
        ba: awal.ba,
        // Daftar penanda tangan [{peran, kode, nama, jabatan}]
        ttd: awal.ttd,
        // Pejabat Setting Parameter {kode: {nama, jabatan}}
        pejabat: awal.pejabat,

        // Kalender bantuan: tanggal "YYYY-MM-DD" → hari, tanggal, bulan, tahun dalam huruf (tetap bisa diubah)
        isiDariKalender(nilai) {
            // Kosong → abaikan
            if (!nilai) return;
            // Pecah tanggal (tanpa zona waktu supaya hari tidak bergeser)
            const [t, b, h] = nilai.split('-').map(Number);
            // Objek tanggal lokal
            const tgl = new Date(t, b - 1, h);
            // Isi kolom
            this.ba.hari = NAMA_HARI[tgl.getDay()];
            this.ba.tanggal = terbilang(h);
            this.ba.bulan = NAMA_BULAN[b - 1];
            this.ba.tahun = terbilang(t);
        },

        // Pratinjau kalimat seperti saat dicetak
        kalimat() {
            // Bagian yang terisi saja
            return [
                this.ba.hari ? 'Pada hari ' + this.ba.hari + ',' : '',
                this.ba.tanggal ? 'Tanggal ' + this.ba.tanggal : '',
                this.ba.bulan ? 'Bulan ' + this.ba.bulan : '',
                this.ba.tahun ? 'Tahun ' + this.ba.tahun : '',
                this.ba.tempat ? 'Di ' + this.ba.tempat : '',
            ].filter(Boolean).join(' ').replace(/,$/, '') || '(isi kolom di atas)';
        },

        // Pindahkan penanda tangan ke atas (-1) / bawah (+1)
        geser(i, arah) {
            // Posisi tujuan
            const j = i + arah;
            // Di luar daftar
            if (j < 0 || j >= this.ttd.length) return;
            // Tukar
            [this.ttd[i], this.ttd[j]] = [this.ttd[j], this.ttd[i]];
        },
    }));
});

// Ambil daftar template {id jenis: html} dari tag <script type="application/json" id="template-surat">
function daftarTemplate() {
    // Tag data
    const tag = document.getElementById('template-surat');
    // Tidak ada → kosong
    return tag ? JSON.parse(tag.textContent || '{}') : {};
}

// Template jenis yang sedang dipilih di form ('' kalau tidak ada)
function templateTerpilih() {
    // Dropdown jenis (saat ubah: input tersembunyi)
    const jenis = document.getElementById('jenis_surat_id');
    // Template jenis itu
    return jenis ? (daftarTemplate()[jenis.value] || '') : '';
}

// Isi editor kosong (hanya tag tanpa teks / gambar)?
function editorKosong(editor) {
    // Teks tanpa tag & spasi
    const teks = editor.value.replace(/<[^>]*>/g, '').replace(/&nbsp;|\s/g, '');
    // Kosong kalau tidak ada teks dan tidak ada gambar / tabel
    return teks === '' && !/<(img|table)/i.test(editor.value);
}

// Pasang editor ke setiap textarea bertanda data-editor-surat
document.querySelectorAll('textarea[data-editor-surat]').forEach((area) => {
    // Pakai tombol template?
    const pakaiTemplate = area.dataset.template === '1';

    // Buat editor
    const editor = Jodit.make(area, {
        // Bahasa Indonesia
        language: 'id',
        // Tinggi awal editor (data-tinggi="260" untuk editor kecil, mis. 5 bagian isi SPO)
        height: Number(area.dataset.tinggi) || 520,
        // Lebar mengikuti kolom
        width: '100%',
        // Semua tombol selalu tampil (tidak diringkas walau layar sempit)
        toolbarAdaptive: false,
        // Toolbar tetap terlihat saat halaman digulir
        toolbarSticky: true,
        // Tombol (urutan sesuai daftar permintaan Mas Rahman; tombol AI & unggah file ke server tidak dipasang karena butuh layanan luar)
        buttons: [
            // Sumber HTML
            'source', '|',
            // Potong / salin / tempel / pilih semua
            'cut', 'copy', 'paste', 'selectall', '|',
            // Cetak, pratinjau, cek ejaan
            'print', 'preview', 'spellcheck', '|',
            // Batal / ulang, cari & ganti, hapus format, layar penuh
            'undo', 'redo', 'find', 'eraser', 'copyformat', 'fullsize', '|',
            // Format huruf
            'bold', 'italic', 'underline', 'strikethrough', 'subscript', 'superscript', '|',
            // Gaya, format paragraf, font, ukuran, jarak baris, warna teks & latar
            'classSpan', 'paragraph', 'font', 'fontsize', 'lineHeight', 'brush', '|',
            // Daftar bernomor / berpoin, kurangi / tambah indent
            'ol', 'ul', 'outdent', 'indent', '|',
            // Perataan kiri, tengah, kanan, rata kiri-kanan
            'left', 'center', 'right', 'justify', '|',
            // Tautan, gambar, video, tabel, garis, karakter khusus, dikte suara
            'link', 'image', 'video', 'table', 'hr', 'symbols', 'speechRecognize',
            // Tombol Template + Hari/Tanggal (khusus form surat)
            ...(pakaiTemplate ? ['|', 'templateSurat', 'hariTanggal'] : []),
        ],
        // Tombol tambahan buatan sendiri
        controls: {
            // Tombol "Template": ganti isi editor dengan template jenis surat terpilih
            templateSurat: {
                // Tulisan tombol
                text: '📄 Template',
                // Kelas gaya: tombol sekunder menonjol (garis tosca), lihat editor-surat.css
                mods: { simrs: 'template' },
                // Keterangan saat kursor di atas tombol
                tooltip: 'Isi dengan template jenis surat yang dipilih',
                // Saat diklik
                exec: (ed) => {
                    // Template jenis terpilih
                    const html = templateTerpilih();
                    // Belum ada template
                    if (!html) {
                        // Beri tahu
                        alert('Jenis surat ini belum punya template (atur di Master Data › Jenis surat).');
                        // Selesai
                        return;
                    }
                    // Isi sudah ada → minta konfirmasi sebelum diganti
                    if (!editorKosong(ed) && !confirm('Isi surat sekarang akan diganti dengan template. Lanjutkan?')) {
                        // Batal
                        return;
                    }
                    // Ganti isi
                    ed.value = html;
                },
            },
            // Tombol "Hari/Tanggal": sisipkan penanda [HARI_TANGGAL] di posisi kursor (Berita Acara)
            hariTanggal: {
                // Tulisan tombol
                text: '📅 Hari/Tanggal',
                // Kelas gaya: tombol utama tosca, lihat editor-surat.css
                mods: { simrs: 'hari-tanggal' },
                // Keterangan
                tooltip: 'Sisipkan "Pada hari … Tanggal … Bulan … Tahun … Di …" (Berita Acara)',
                // Saat diklik
                exec: (ed) => {
                    // Sisipkan penanda sebagai teks
                    ed.s.insertHTML(PENANDA_HARI_TANGGAL);
                },
            },
        },
        // Gambar dari tombol Image disisipkan langsung ke isi (base64), tanpa unggah ke server
        uploader: { insertImageAsBase64URI: true },
        // Tempel dari Word: tanya mau dirapikan atau tidak
        askBeforePasteFromWord: true,
        // Tempel HTML dari web: tanya mau dirapikan atau tidak
        askBeforePasteHTML: true,
        // Jalur elemen (body > p > ...) di bawah editor tidak ditampilkan
        showXPathInStatusbar: false,
        // Jumlah huruf & kata tampil di bawah
        showCharsCounter: true,
        showWordsCounter: true,
    });

    // Form surat: jenis diganti saat editor masih kosong → isi template otomatis
    const jenis = document.getElementById('jenis_surat_id');
    // Hanya untuk editor dengan template & dropdown jenis
    if (pakaiTemplate && jenis && jenis.tagName === 'SELECT') {
        // Saat pilihan berubah
        jenis.addEventListener('change', () => {
            // Template jenis baru
            const html = templateTerpilih();
            // Isi hanya kalau editor kosong (tidak menimpa ketikan)
            if (html && editorKosong(editor)) {
                // Isi template
                editor.value = html;
            }
        });
        // Halaman tambah dibuka dengan jenis sudah terpilih & editor kosong → isi template
        if (editorKosong(editor) && templateTerpilih()) {
            // Isi template
            editor.value = templateTerpilih();
        }
    }
});
