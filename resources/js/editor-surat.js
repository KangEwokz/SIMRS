// Rich text editor Surat Keluar (R10 6 Des 2026) memakai Jodit (lisensi MIT, dipasang lewat npm, tanpa CDN).
// Dimuat hanya di halaman form Surat Keluar & Master Jenis Surat (entry Vite terpisah, tidak membebani halaman lain).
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

// Daftarkan bahasa Indonesia
Jodit.lang.id = bahasaIndonesia;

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
        // Tinggi awal editor
        height: 520,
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
            // Tombol Template (khusus form surat)
            ...(pakaiTemplate ? ['|', 'templateSurat'] : []),
        ],
        // Tombol tambahan buatan sendiri
        controls: {
            // Tombol "Template": ganti isi editor dengan template jenis surat terpilih
            templateSurat: {
                // Tulisan tombol
                text: 'Template',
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
