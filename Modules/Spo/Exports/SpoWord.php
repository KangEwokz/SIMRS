<?php

// Lokasi export modul SPO
namespace Modules\Spo\Exports;

// Perapian HTML editor untuk PhpWord
use App\Support\HtmlWord;
// Pembaca Setting Parameter
use App\Support\Parameter;
// Model SPO
use Modules\Spo\Models\Spo;
// Sel tabel Word
use PhpOffice\PhpWord\Element\Cell;
// Penulis file Word
use PhpOffice\PhpWord\IOFactory;
// Dokumen Word
use PhpOffice\PhpWord\PhpWord;
// Konversi cm → twip
use PhpOffice\PhpWord\Shared\Converter;
// Pengubah HTML → elemen Word
use PhpOffice\PhpWord\Shared\Html;
// Pengaturan global PhpWord
use PhpOffice\PhpWord\Settings;

// Ekspor SPO ke Word .docx (langkah 12.1), tata letak sama dengan PDF / contoh SPO Unit SIMRS 2026:
// kepala (logo, judul, No. Dokumen / No. Revisi / Halaman) di header halaman Word sehingga ada di setiap halaman, Halaman = field PAGE/NUMPAGES.
class SpoWord
{
    // Font dokumen
    private const FONT = 'Times New Roman';

    // Lebar kolom (cm): area tulis A4 21 cm − margin kiri 2 cm − kanan 1,8 cm = 17,2 cm → 28% / 27% / 22% / 23%
    private const KOLOM = [4.82, 4.64, 3.78, 3.96];

    // SPO yang diekspor
    public function __construct(private Spo $spo)
    {
    }

    // Simpan ke file sementara, kembalikan path-nya
    public function simpanSementara(): string
    {
        // Karakter & < > di isi di-escape (tanpa ini Word menolak membuka file)
        Settings::setOutputEscapingEnabled(true);
        // Dokumen baru
        $word = new PhpWord();
        // Font bawaan Times New Roman 11 pt, tanpa jarak paragraf
        $word->setDefaultFontName(self::FONT);
        $word->setDefaultFontSize(11);
        $word->setDefaultParagraphStyle(['spaceAfter' => 0, 'spaceBefore' => 0]);
        // Info dokumen
        $word->getDocInfo()->setTitle('SPO '.$this->spo->nomor)->setCompany(Parameter::namaRs());

        // Halaman A4, margin seperti PDF
        $bagian = $word->addSection([
            'paperSize' => 'A4',
            // Margin atas = jarak header (1,6 cm) + tinggi kepala ±3,8 cm, supaya tabel isi menempel di bawah kepala
            'marginTop' => Converter::cmToTwip(5.4), 'headerHeight' => Converter::cmToTwip(1.6), 'marginBottom' => Converter::cmToTwip(1.6),
            'marginLeft' => Converter::cmToTwip(2), 'marginRight' => Converter::cmToTwip(1.8),
        ]);

        // Lebar kolom dalam twip
        $k = array_map(fn ($cm) => Converter::cmToTwip($cm), self::KOLOM);
        // Paragraf rata tengah
        $tengah = ['alignment' => 'center'];
        // Gaya tabel bergaris (kepala & isi sama supaya garis menyambung)
        $gayaTabel = ['borderSize' => 6, 'borderColor' => '000000', 'cellMarginLeft' => 100, 'cellMarginRight' => 100, 'cellMarginTop' => 60, 'cellMarginBottom' => 60];

        // ===== Kepala (logo, judul, No. Dokumen / No. Revisi / Halaman) di HEADER halaman Word =====
        // Di header, field PAGE dihitung per halaman (di baris kepala tabel yang diulang Word selalu menulis halaman 1)
        $kepala = $bagian->addHeader()->addTable($gayaTabel);
        // Baris 1: logo + judul
        $kepala->addRow(Converter::cmToTwip(2.05), ['cantSplit' => true]);
        // Logo + nama & alamat RS (gabung 2 baris ke bawah)
        $sel = $kepala->addCell($k[0], ['vMerge' => 'restart', 'valign' => 'center']);
        $sel->addImage(public_path('Theme/assets/img/rsbh_logo.png'), ['width' => 46, 'alignment' => 'center']);
        $sel->addText(preg_replace('/^Rumah Sakit\s+/i', 'RS. ', Parameter::namaRs()), ['size' => 7.5], $tengah);
        $sel->addText(Parameter::ambil('kop_alamat'), ['size' => 7.5], $tengah);
        // Judul huruf besar tebal (gabung 3 kolom)
        $kepala->addCell($k[1] + $k[2] + $k[3], ['gridSpan' => 3, 'valign' => 'center'])->addText(mb_strtoupper($this->spo->judul), ['bold' => true, 'size' => 11.5], $tengah);
        // Baris 2: No. Dokumen / No. Revisi / Halaman
        $kepala->addRow(Converter::cmToTwip(1.75), ['cantSplit' => true]);
        // Lanjutan sel logo
        $kepala->addCell($k[0], ['vMerge' => 'continue']);
        // No. Dokumen (huruf kecil supaya nomor muat satu baris)
        $this->duaBaris($kepala->addCell($k[1], ['valign' => 'center']), 'No. Dokumen', $this->spo->nomor, 8);
        // No. Revisi
        $this->duaBaris($kepala->addCell($k[2], ['valign' => 'center']), 'No. Revisi', $this->spo->labelRevisi());
        // Halaman: field nomor halaman / jumlah halaman Word (otomatis)
        $sel = $kepala->addCell($k[3], ['valign' => 'center']);
        $sel->addText('Halaman', [], $tengah + ['spaceAfter' => 200]);
        $run = $sel->addTextRun($tengah);
        $run->addField('PAGE');
        $run->addText('/');
        $run->addField('NUMPAGES');

        // Tabel isi bergaris tepat di bawah header
        $tabel = $bagian->addTable($gayaTabel);

        // ===== Baris SPO: label + tanggal terbit + Ditetapkan =====
        $tabel->addRow(null, ['cantSplit' => true]);
        // Label tebal
        $tabel->addCell($k[0], ['valign' => 'center'])->addText('Standar Prosedur Operasional', ['bold' => true, 'size' => 12], $tengah);
        // Tanggal terbit
        $this->duaBaris($tabel->addCell($k[1], ['valign' => 'center']), 'Tanggal Terbit', $this->spo->tanggalTerbitPanjang());
        // Ditetapkan: Direktur (gabung 2 kolom)
        $sel = $tabel->addCell($k[2] + $k[3], ['gridSpan' => 2, 'valign' => 'top']);
        $sel->addText('Ditetapkan', [], $tengah);
        $sel->addText((string) $this->spo->ditetapkan_jabatan, [], $tengah + ['spaceAfter' => 1000]);
        // Nama tebal bergaris bawah (kosong = garis titik-titik)
        $ada = trim((string) $this->spo->ditetapkan_nama) !== '';
        $sel->addText($ada ? $this->spo->ditetapkan_nama : '(.................................................)', ['bold' => $ada, 'underline' => $ada ? 'single' : 'none'], $tengah);

        // ===== Lima bagian isi =====
        foreach (Spo::BAGIAN as $kolom => $judul) {
            // Satu baris per bagian (boleh terpotong antarhalaman)
            $tabel->addRow();
            // Judul bagian
            $tabel->addCell($k[0], ['valign' => 'center'])->addText($judul);
            // Isi (gabung 3 kolom)
            $this->isi($tabel->addCell($k[1] + $k[2] + $k[3], ['gridSpan' => 3, 'valign' => 'top']), (string) $this->spo->{$kolom});
        }

        // Tulis ke file sementara
        $path = tempnam(sys_get_temp_dir(), 'spo').'.docx';
        IOFactory::createWriter($word, 'Word2007')->save($path);

        // Path file
        return $path;
    }

    // Sel berisi label di atas + nilai di bawah, rata tengah
    private function duaBaris(Cell $sel, string $label, string $nilai, float $ukuranLabel = 11): void
    {
        // Label
        $sel->addText($label, ['size' => $ukuranLabel], ['alignment' => 'center', 'spaceAfter' => 200]);
        // Nilai
        $sel->addText($nilai, ['size' => $ukuranLabel], ['alignment' => 'center']);
    }

    // Isi satu bagian dari HTML editor; kalau HTML tidak terbaca PhpWord, ditulis sebagai teks biasa
    private function isi(Cell $sel, string $html): void
    {
        // Kosong → satu paragraf kosong (sel Word wajib punya paragraf)
        if (trim(strip_tags($html)) === '') {
            // Paragraf kosong
            $sel->addText('');

            // Selesai
            return;
        }
        // Lebar sel isi ≈ 12,38 cm ≈ 468 px (96 dpi) untuk lebar tabel di dalam isi
        try {
            // Ubah HTML → elemen Word
            Html::addHtml($sel, HtmlWord::siapkan($html, 468, self::FONT), false, false);
        } catch (\Throwable) {
            // Cadangan: teks per paragraf
            foreach (preg_split('/\n{2,}/', trim(html_entity_decode(strip_tags(preg_replace('/<\/(p|div|li|tr|h\d)>/i', "\n\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) as $paragraf) {
                // Paragraf rata kiri-kanan
                $sel->addText(trim($paragraf), [], ['alignment' => 'both']);
            }
        }
    }
}
