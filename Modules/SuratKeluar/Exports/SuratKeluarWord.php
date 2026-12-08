<?php

// Lokasi class ekspor modul Surat Keluar
namespace Modules\SuratKeluar\Exports;

// Pembaca Setting Parameter (kop)
use App\Support\Parameter;
// Perapian HTML editor untuk PhpWord (dipakai bersama modul SPO)
use App\Support\HtmlWord;
// Model surat keluar
use Modules\SuratKeluar\Models\SuratKeluar;
// Pengubah HTML ke elemen Word
use PhpOffice\PhpWord\Shared\Html;
// Penulis file
use PhpOffice\PhpWord\IOFactory;
// Dokumen Word
use PhpOffice\PhpWord\PhpWord;
// Bagian dokumen
use PhpOffice\PhpWord\Element\Section;
// Satuan ukuran
use PhpOffice\PhpWord\Shared\Converter;
// Pengaturan global PhpWord (escape karakter XML)
use PhpOffice\PhpWord\Settings;

// Surat Keluar sebagai file Word .docx (R10 6 Des 2026) yang masih bisa diedit: kop, nomor, tujuan, isi (dari HTML editor), TTD.
class SuratKeluarWord
{
    // Font surat
    private const FONT = 'Times New Roman';

    // Warna hijau kop
    private const HIJAU = '2E8B57';

    // Simpan surat yang akan dibuat
    public function __construct(private SuratKeluar $surat)
    {
    }

    // Buat file .docx di folder sementara, kembalikan path-nya
    public function simpanSementara(): string
    {
        // Karakter khusus XML (&, <, >) di teks wajib di-escape; bawaan PhpWord TIDAK, sehingga isi berisi "&"
        // (mis. "Medis & Penunjang") membuat file .docx rusak dan tidak bisa dibuka Word (perbaikan 7 Des 2026)
        Settings::setOutputEscapingEnabled(true);
        // Dokumen baru
        $word = new PhpWord();
        // Font bawaan 11 pt
        $word->setDefaultFontName(self::FONT);
        $word->setDefaultFontSize(11);
        // Spasi paragraf bawaan rapat
        $word->setDefaultParagraphStyle(['spaceAfter' => 0, 'spaceBefore' => 0, 'spacing' => 0]);
        // Properti dokumen
        $word->getDocInfo()->setTitle('Surat '.$this->surat->nomor)->setCompany(Parameter::namaRs());

        // Satu bagian A4 dengan margin surat (atas 1,4 cm, kiri-kanan 2 cm)
        $bagian = $word->addSection([
            'paperSize' => 'A4',
            'marginTop' => Converter::cmToTwip(1.4), 'marginBottom' => Converter::cmToTwip(1.6),
            'marginLeft' => Converter::cmToTwip(2), 'marginRight' => Converter::cmToTwip(2),
        ]);

        // Isi dokumen berurutan
        $this->kop($bagian);
        // Berita Acara (11.2): judul tengah, isi, daftar penanda tangan
        if ($this->surat->beritaAcara()) {
            // Judul
            $this->judulBa($bagian);
            // Isi (penanda hari-tanggal diganti kalimat)
            $this->isi($bagian);
            // Penanda tangan
            $this->ttdBa($bagian);
        } else {
            // Surat biasa
            $this->rincian($bagian);
            $this->tujuan($bagian);
            $this->isi($bagian);
            $this->ttd($bagian);
        }

        // Path file sementara
        $path = tempnam(sys_get_temp_dir(), 'surat').'.docx';
        // Tulis format Word 2007+
        IOFactory::createWriter($word, 'Word2007')->save($path);

        // Kembalikan path
        return $path;
    }

    // Kop: logo kiri + identitas RS tengah, garis hijau di bawah
    private function kop(Section $bagian): void
    {
        // Tabel tanpa garis 2 kolom
        $tabel = $bagian->addTable(['cellMargin' => 0]);
        // Satu baris
        $tabel->addRow();
        // Kolom logo
        $sel = $tabel->addCell(Converter::cmToTwip(2.4), ['valign' => 'center']);
        // Gambar logo
        $sel->addImage(public_path('Theme/assets/img/rsbh_logo.png'), ['width' => 58, 'alignment' => 'center']);
        // Kolom identitas
        $sel = $tabel->addCell(Converter::cmToTwip(14.6), ['valign' => 'center']);
        // Nama RS
        $sel->addText(mb_strtoupper(Parameter::ambil('kop_nama_rs')), ['name' => 'Arial', 'size' => 18, 'bold' => true, 'color' => self::HIJAU], ['alignment' => 'center']);
        // Kota
        $sel->addText(mb_strtoupper(Parameter::ambil('kop_kota')), ['name' => 'Arial', 'size' => 12, 'bold' => true, 'color' => self::HIJAU], ['alignment' => 'center']);
        // Alamat + kontak
        $sel->addText(trim(Parameter::ambil('kop_alamat').' '.str_replace(' · ', ' ', Parameter::kontak())), ['size' => 8.5, 'color' => self::HIJAU], ['alignment' => 'center']);
        // Garis ganda hijau (border bawah paragraf kosong)
        $bagian->addText('', ['size' => 2], ['borderBottomSize' => 18, 'borderBottomColor' => self::HIJAU, 'spaceAfter' => 240]);
    }

    // Nomor / Sifat / Perihal / Lamp
    private function rincian(Section $bagian): void
    {
        // Tabel tanpa garis
        $tabel = $bagian->addTable(['cellMargin' => 0]);
        // Setiap baris
        foreach ([
            'Nomor' => $this->surat->nomor,
            'Sifat' => $this->surat->labelSifat(),
            'Perihal' => $this->surat->perihal,
            'Lamp' => $this->surat->lampiran ?: '-',
        ] as $label => $nilai) {
            // Baris baru
            $tabel->addRow();
            // Label
            $tabel->addCell(Converter::cmToTwip(1.9))->addText($label);
            // Titik dua
            $tabel->addCell(Converter::cmToTwip(0.5))->addText(':');
            // Nilai
            $tabel->addCell(Converter::cmToTwip(14.6))->addText($nilai);
        }
    }

    // Yang terhormat. / tujuan / Di / Tempat / Dengan hormat,
    private function tujuan(Section $bagian): void
    {
        // Sapaan, jarak atas
        $bagian->addText('Yang terhormat.', [], ['spaceBefore' => 240]);
        // Setiap baris tujuan
        foreach (explode("\n", $this->surat->tujuan) as $baris) {
            // Satu baris
            $bagian->addText(trim($baris));
        }
        // Tetap
        $bagian->addText('Di');
        // Tetap
        $bagian->addText('Tempat');
        // Salam pembuka
        $bagian->addText('Dengan hormat,', [], ['spaceBefore' => 240, 'spaceAfter' => 120]);
    }

    // Isi surat: HTML editor diubah ke elemen Word (paragraf, tebal, daftar, tabel, gambar)
    private function isi(Section $bagian): void
    {
        // Isi yang dicetak (BA: penanda [HARI_TANGGAL] diganti kalimat hari-tanggal-tempat)
        $isi = $this->surat->beritaAcara() ? $this->surat->isiCetak() : (string) $this->surat->isi;
        // HTML aman (sudah disaring saat disimpan); entitas HTML diubah ke karakter supaya terbaca parser XML
        $html = HtmlWord::siapkan($isi, 642, self::FONT);

        // Ubah ke elemen Word
        try {
            // Tambahkan ke bagian
            Html::addHtml($bagian, $html, false, false);
        } catch (\Throwable) {
            // HTML tidak terbaca parser → isi ditulis sebagai teks biasa per paragraf
            foreach (preg_split('/\n{2,}/', trim(html_entity_decode(strip_tags(preg_replace('/<\/(p|div|li|tr|h\d)>/i', "\n\n", $isi)), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) as $paragraf) {
                // Satu paragraf
                $bagian->addText(trim($paragraf), [], ['spaceAfter' => 120, 'alignment' => 'both']);
            }
        }
    }

    // Judul Berita Acara: BERITA ACARA / judul / nomor, tebal di tengah
    private function judulBa(Section $bagian): void
    {
        // Gaya tebal tengah
        $tengah = ['alignment' => 'center', 'spaceAfter' => 120];
        // BERITA ACARA (nama jenis)
        $bagian->addText(mb_strtoupper($this->surat->jenis->nama), ['bold' => true], $tengah + ['spaceBefore' => 120]);
        // Judul BA
        $bagian->addText(mb_strtoupper($this->surat->perihal), ['bold' => true], $tengah);
        // Nomor
        $bagian->addText($this->surat->nomor, ['bold' => true], $tengah + ['spaceAfter' => 240]);
    }

    // Tanda tangan Berita Acara: 2 kolom per baris, yang ganjil terakhir di tengah
    private function ttdBa(Section $bagian): void
    {
        // Jarak sebelum TTD
        $bagian->addText('', [], ['spaceAfter' => 240]);
        // Lebar setengah area tulis
        $lebar = Converter::cmToTwip(8.5);
        // Gaya rata tengah
        $tengah = ['alignment' => 'center', 'keepNext' => true];
        // Setiap pasangan penanda tangan
        foreach ($this->surat->ttd->chunk(2) as $pasangan) {
            // Satu tabel per baris supaya baris 1 orang bisa di tengah
            $tabel = $bagian->addTable(['cellMargin' => 0, 'alignment' => 'center']);
            // Baris peran + jabatan + ruang + nama (tidak terpotong halaman)
            $tabel->addRow(null, ['cantSplit' => true]);
            // Setiap penanda tangan
            foreach ($pasangan as $t) {
                // Sel
                $sel = $tabel->addCell($lebar);
                // Peran
                $sel->addText($t->peran.',', [], $tengah);
                // Jabatan
                $sel->addText((string) $t->jabatan, [], $tengah);
                // Ruang tanda tangan
                $sel->addText('', [], ['spaceAfter' => 1100, 'keepNext' => true]);
                // Nama bergaris bawah atau garis titik-titik
                $ada = trim((string) $t->nama) !== '';
                $sel->addText($ada ? $t->nama : '(.................................)', ['bold' => true, 'underline' => $ada ? 'single' : 'none'], ['alignment' => 'center']);
            }
            // Jarak antar baris TTD
            $bagian->addText('', [], ['spaceAfter' => 200]);
        }
    }

    // Tanda tangan: kanan tempat-tanggal + Dibuat oleh, kiri Mengetahui
    private function ttd(Section $bagian): void
    {
        // Kota + tanggal surat
        $tempatTanggal = trim(Parameter::ambil('kop_kota').', '.$this->surat->tanggal->locale('id')->translatedFormat('j F Y'), ', ');
        // Jarak sebelum TTD
        $bagian->addText('', [], ['spaceAfter' => 240]);
        // Tabel 2 kolom tanpa garis, tidak terpotong halaman
        $tabel = $bagian->addTable(['cellMargin' => 0]);
        // Lebar kolom
        $lebar = Converter::cmToTwip(8.5);
        // Gaya rata tengah
        $tengah = ['alignment' => 'center', 'keepNext' => true];

        // Baris tempat & tanggal
        $tabel->addRow(null, ['cantSplit' => true]);
        $tabel->addCell($lebar)->addText('', [], $tengah);
        $tabel->addCell($lebar)->addText($tempatTanggal, [], $tengah);

        // Baris judul + jabatan
        $tabel->addRow(null, ['cantSplit' => true]);
        // Kiri
        $sel = $tabel->addCell($lebar);
        $sel->addText('Mengetahui,', [], $tengah);
        $sel->addText((string) $this->surat->mengetahui_jabatan, [], $tengah);
        // Kanan
        $sel = $tabel->addCell($lebar);
        $sel->addText('Dibuat oleh,', [], $tengah);
        $sel->addText($this->surat->pembuat_jabatan ?: 'Kepala Unit IT', [], $tengah);

        // Ruang tanda tangan
        $tabel->addRow(Converter::cmToTwip(2), ['cantSplit' => true]);
        $tabel->addCell($lebar);
        $tabel->addCell($lebar);

        // Nama (bergaris bawah) atau garis titik-titik
        $tabel->addRow(null, ['cantSplit' => true]);
        foreach ([$this->surat->mengetahui_nama, $this->surat->pembuat_nama] as $nama) {
            // Nama terisi?
            $ada = trim((string) $nama) !== '';
            // Tulis
            $tabel->addCell($lebar)->addText($ada ? $nama : '(.................................)', ['bold' => true, 'underline' => $ada ? 'single' : 'none'], ['alignment' => 'center']);
        }
    }
}
