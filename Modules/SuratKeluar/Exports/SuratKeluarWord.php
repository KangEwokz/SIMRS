<?php

// Lokasi class ekspor modul Surat Keluar
namespace Modules\SuratKeluar\Exports;

// Pembaca Setting Parameter (kop)
use App\Support\Parameter;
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
        $html = $this->siapkanHtml($isi);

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

    // Lebar area tulis A4 dikurangi margin kiri-kanan 2 cm = 17 cm ≈ 642 px (96 dpi)
    private const LEBAR_PX = 642;

    // Rapikan HTML untuk PhpWord: entitas bernama (&nbsp; dll.) jadi karakter, lebar kolom persen jadi px,
    // judul kolom (th) tebal & rata tengah (PhpWord tidak menerapkan lebar persen ke kolom Word dan tidak menebalkan th)
    private function siapkanHtml(string $html): string
    {
        // Entitas selain &amp; &lt; &gt; &quot; diubah jadi karakter UTF-8 (parser XML tidak mengenal &nbsp; dll.)
        $html = preg_replace_callback('/&(?!amp;|lt;|gt;|quot;|#)[a-zA-Z0-9]+;/', fn ($m) => html_entity_decode($m[0], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $html);

        // Baca sebagai DOM (UTF-8) untuk merapikan tabel
        $dom = new \DOMDocument('1.0', 'UTF-8');
        // Galat HTML kecil tidak ditampilkan
        $lama = libxml_use_internal_errors(true);
        // Bungkus supaya punya satu akar & encoding jelas
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="akar">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        // Kembalikan pengaturan galat
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        // Setiap tabel
        foreach ($dom->getElementsByTagName('table') as $tabel) {
            // Lebar tabel (persen dari area tulis, bawaan 100%)
            $lebarTabel = self::LEBAR_PX * (self::persen($tabel->getAttribute('style')) ?? 100) / 100;
            // Baris pertama sebagai patokan kolom
            $baris = $tabel->getElementsByTagName('tr')->item(0);
            // Tabel tanpa baris dilewati
            if (! $baris) {
                // Lanjut tabel berikutnya
                continue;
            }
            // Sel baris pertama
            $sel = [];
            foreach ($baris->childNodes as $anak) {
                // Hanya td / th
                if (in_array($anak->nodeName, ['td', 'th'], true)) {
                    // Simpan
                    $sel[] = $anak;
                }
            }
            // Lebar persen tiap sel (null = belum ditentukan)
            $persen = array_map(fn ($s) => self::persen($s->getAttribute('style')) ?? (str_ends_with($s->getAttribute('width'), '%') ? (float) $s->getAttribute('width') : null), $sel);
            // Sisa persen dibagi rata ke sel tanpa lebar
            $tanpa = count(array_filter($persen, fn ($p) => $p === null));
            $sisa = max(0, 100 - array_sum(array_filter($persen)));
            // Tulis lebar px ke setiap sel baris pertama
            foreach ($sel as $i => $s) {
                // Persen akhir
                $p = $persen[$i] ?? ($tanpa ? $sisa / $tanpa : 0);
                // Ganti / tambah width di style
                $gaya = preg_replace('/(^|;)\s*width\s*:[^;]*/i', '$1', $s->getAttribute('style'));
                $s->setAttribute('style', trim($gaya.';width:'.max(20, (int) round($lebarTabel * $p / 100)).'px', '; '));
                // Atribut width lama dibuang
                $s->removeAttribute('width');
            }
        }

        // Nama font hasil tempel (mis. Google Docs: font-family:'Google Sans Text', sans-serif) dirapikan jadi satu nama tanpa
        // tanda kutip; font web yang tidak umum di Word diganti Times New Roman supaya tampilan surat tetap seragam
        foreach ((new \DOMXPath($dom))->query('//*[@style]') as $el) {
            // Ganti font-family di style
            $el->setAttribute('style', preg_replace_callback('/font-family\s*:\s*([^;]+)/i', function ($m) {
                // Nama pertama tanpa kutip
                $nama = trim(explode(',', $m[1])[0], " '\"");
                // Font yang tersedia di Word kantor dipertahankan, selain itu Times New Roman
                $nama = in_array(mb_strtolower($nama), ['arial', 'calibri', 'cambria', 'times new roman', 'tahoma', 'verdana', 'georgia', 'courier new', 'segoe ui', 'bookman old style', 'century gothic'], true) ? $nama : self::FONT;

                // Style baru
                return 'font-family:'.$nama;
            }, $el->getAttribute('style')));
        }

        // Judul kolom: tebal & rata tengah kalau belum diatur
        foreach ($dom->getElementsByTagName('th') as $th) {
            // Gaya lama
            $gaya = $th->getAttribute('style');
            // Tambah tebal
            $gaya .= str_contains($gaya, 'font-weight') ? '' : ';font-weight:bold';
            // Tambah rata tengah
            $gaya .= str_contains($gaya, 'text-align') ? '' : ';text-align:center';
            // Simpan
            $th->setAttribute('style', trim($gaya, '; '));
        }

        // Paragraf isi diberi jarak bawah 6 pt kalau belum diatur (gaya bawaan dokumen rapat tanpa jarak)
        foreach ($dom->getElementsByTagName('p') as $paragraf) {
            // Gaya lama
            $gaya = $paragraf->getAttribute('style');
            // Tambah jarak bawah
            if (! str_contains($gaya, 'margin-bottom') && ! str_contains($gaya, 'margin:')) {
                // Simpan
                $paragraf->setAttribute('style', trim($gaya.';margin-bottom:6pt', '; '));
            }
        }

        // Ambil isi akar sebagai XHTML (dibaca parser XML PhpWord)
        $akar = $dom->getElementById('akar') ?? $dom->documentElement;
        // Gabung semua anak
        $hasil = '';
        foreach ($akar->childNodes as $anak) {
            // Tulis sebagai XML (tag tunggal tertutup, mis. <br/>)
            $hasil .= $dom->saveXML($anak);
        }

        // Hasil
        return $hasil;
    }

    // Ambil angka persen dari style "width: 20%" (null kalau tidak ada / bukan persen)
    private static function persen(string $gaya): ?float
    {
        // Cari width xx%
        return preg_match('/(?:^|;)\s*width\s*:\s*([0-9.]+)%/i', $gaya, $m) ? (float) $m[1] : null;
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
