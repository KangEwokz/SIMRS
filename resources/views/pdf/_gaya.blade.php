{{-- Gaya CSS bersama untuk semua dokumen PDF (dompdf hanya mendukung CSS sederhana) --}}
<style>
    /* Ukuran kertas A4 dengan margin 18 mm atas-bawah, 16 mm kiri-kanan */
    @page { margin: 18mm 16mm; }
    /* Font DejaVu Sans (bawaan dompdf, mendukung huruf dan simbol lengkap), ukuran 10 pt */
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #16222B; }
    /* Kop surat: garis tosca di bawah */
    .kop { border-bottom: 2px solid #0F6E66; padding-bottom: 8px; margin-bottom: 14px; }
    /* Kotak logo tosca dengan tanda plus */
    .logo { width: 34px; height: 34px; background: #0F6E66; color: #FFFFFF; font-size: 24pt; font-weight: bold; text-align: center; line-height: 30px; border-radius: 7px; }
    /* Nama rumah sakit */
    .kop-nama { font-size: 14pt; font-weight: bold; }
    /* Baris kecil di kop (unit, alamat) */
    .kop-kecil { font-size: 8.5pt; color: #5B6B76; }
    /* Judul dokumen */
    h1 { font-size: 13pt; margin: 0 0 2px; text-align: center; letter-spacing: 0.5px; }
    /* Sub judul dokumen */
    .subjudul { text-align: center; color: #5B6B76; margin-bottom: 14px; }
    /* Judul bagian */
    h2 { font-size: 10.5pt; margin: 14px 0 6px; color: #0F6E66; }
    /* Tabel umum: lebar penuh, garis tipis */
    table { width: 100%; border-collapse: collapse; }
    /* Sel tabel data */
    .data td, .data th { border: 1px solid #D5DDE2; padding: 5px 7px; vertical-align: top; }
    /* Judul kolom tabel data */
    .data th { background: #E3F1EF; text-align: left; font-size: 9pt; }
    /* Kolom label di tabel keterangan */
    .label { width: 32%; color: #5B6B76; background: #F5F7F8; }
    /* Angka rata kanan */
    .kanan { text-align: right; }
    /* Teks kecil abu */
    .kecil { font-size: 8.5pt; color: #5B6B76; }
    /* Kolom tanda tangan */
    .ttd td { text-align: center; padding-top: 6px; vertical-align: top; }
    /* Ruang kosong untuk tanda tangan */
    .ttd .ruang { height: 60px; }
    /* Pemisah halaman */
    .halaman-baru { page-break-before: always; }
</style>
