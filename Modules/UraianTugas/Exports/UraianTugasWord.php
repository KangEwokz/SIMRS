<?php

// Lokasi export modul Uraian Tugas / JOBDESK
namespace Modules\UraianTugas\Exports;

// Perapian HTML editor untuk PhpWord
use App\Support\HtmlWord;
// Pembaca Setting Parameter
use App\Support\Parameter;
// Model Uraian Tugas
use Modules\UraianTugas\Models\UraianTugas;
// Model SDM Pemegang Uraian Tugas
use Modules\UraianTugas\Models\UraianTugasPemegang;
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

// Ekspor Uraian Tugas / JOBDESK ke Word (.docx), tata letak selaras dengan PDF (kop berlogo RS seperti SPO + 4 kolom TTD).
class UraianTugasWord
{
    // Font dokumen
    private const FONT = 'Times New Roman';

    // Lebar kolom (cm): area tulis A4 21 cm − margin kiri 2 cm − kanan 1,8 cm = 17,2 cm → 28% / 32% / 22% / 18%
    private const KOLOM = [4.82, 5.50, 3.78, 3.10];

    // Dokumen yang diekspor (+ SDM pemegang opsional untuk mengisi kolom TTD ke-4)
    public function __construct(
        private UraianTugas $dokumen,
        private ?UraianTugasPemegang $pemegang = null,
    ) {}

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
        $word->getDocInfo()->setTitle($this->dokumen->judul.' — '.$this->dokumen->nomor)->setCompany($this->dokumen->lokasi_perusahaan);

        // Halaman A4, margin sama dengan PDF
        $bagian = $word->addSection([
            'paperSize' => 'A4',
            // Margin atas = jarak header (1,6 cm) + tinggi kepala ±3,8 cm supaya tabel isi menempel di bawah kepala
            'marginTop' => Converter::cmToTwip(5.4),
            'headerHeight' => Converter::cmToTwip(1.6),
            'marginBottom' => Converter::cmToTwip(1.6),
            'marginLeft' => Converter::cmToTwip(2),
            'marginRight' => Converter::cmToTwip(1.8),
        ]);

        // Lebar kolom dalam twip
        $k = array_map(fn ($cm) => Converter::cmToTwip($cm), self::KOLOM);
        // Paragraf rata tengah
        $tengah = ['alignment' => 'center'];
        // Gaya tabel bergaris (kepala & isi sama supaya garis menyambung)
        $gayaTabel = [
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginLeft' => 100,
            'cellMarginRight' => 100,
            'cellMarginTop' => 60,
            'cellMarginBottom' => 60,
        ];

        // ===== Kepala (logo, judul + lokasi perusahaan, No. Dokumen / Tanggal / Halaman) di HEADER Word =====
        $kepala = $bagian->addHeader()->addTable($gayaTabel);
        // Baris 1: logo + judul & lokasi perusahaan
        $kepala->addRow(Converter::cmToTwip(2.05), ['cantSplit' => true]);
        // Logo + nama & alamat RS (gabung 2 baris ke bawah)
        $selLogo = $kepala->addCell($k[0], ['vMerge' => 'restart', 'valign' => 'center']);
        $selLogo->addImage(public_path('Theme/assets/img/rsbh_logo.png'), ['width' => 46, 'alignment' => 'center']);
        $selLogo->addText(preg_replace('/^Rumah Sakit\s+/i', 'RS. ', Parameter::namaRs()), ['size' => 7.5], $tengah);
        $selLogo->addText(Parameter::ambil('kop_alamat'), ['size' => 7.5], $tengah);
        // Judul & lokasi perusahaan (gabung 3 kolom)
        $selJudul = $kepala->addCell($k[1] + $k[2] + $k[3], ['gridSpan' => 3, 'valign' => 'center']);
        $selJudul->addText(mb_strtoupper($this->dokumen->judul), ['bold' => true, 'size' => 12], $tengah + ['spaceAfter' => 60]);
        $selJudul->addText(mb_strtoupper($this->dokumen->lokasi_perusahaan), ['bold' => true, 'size' => 10], $tengah);

        // Baris 2: No. Dokumen / Tanggal / Halaman
        $kepala->addRow(Converter::cmToTwip(1.75), ['cantSplit' => true]);
        // Lanjutan sel logo
        $kepala->addCell($k[0], ['vMerge' => 'continue']);
        // No. Dokumen
        $this->duaBaris($kepala->addCell($k[1], ['valign' => 'center']), 'No. Dokumen', $this->dokumen->nomor, 8.5);
        // Tanggal
        $this->duaBaris($kepala->addCell($k[2], ['valign' => 'center']), 'Tanggal', $this->dokumen->tanggalDokumenPanjang(), 9.5);
        // Halaman (field PAGE/NUMPAGES otomatis Word)
        $selHal = $kepala->addCell($k[3], ['valign' => 'center']);
        $selHal->addText('Halaman', [], $tengah + ['spaceAfter' => 200]);
        $run = $selHal->addTextRun($tengah);
        $run->addField('PAGE');
        $run->addText('/');
        $run->addField('NUMPAGES');

        // ===== Tabel isi tepat di bawah header =====
        $tabel = $bagian->addTable($gayaTabel);

        // Baris identitas: Nama Uraian Tugas / JOBDESK
        $tabel->addRow(null, ['cantSplit' => true]);
        $tabel->addCell($k[0], ['valign' => 'center'])->addText('Nama Uraian Tugas / Jobdesk', ['bold' => true]);
        $tabel->addCell($k[1] + $k[2] + $k[3], ['gridSpan' => 3, 'valign' => 'center'])->addText($this->dokumen->nama_jabatan, ['bold' => true, 'size' => 11.5]);

        // Tiga bagian isi: Uraian Tugas, Tanggung Jawab, Wewenang (penataan sama seperti SPO)
        foreach (UraianTugas::BAGIAN as $kolom => $judul) {
            // Satu baris per bagian (boleh terpotong antarhalaman)
            $tabel->addRow();
            // Judul bagian
            $tabel->addCell($k[0], ['valign' => 'center'])->addText($judul, ['bold' => true]);
            // Isi HTML (gabung 3 kolom)
            $this->isi($tabel->addCell($k[1] + $k[2] + $k[3], ['gridSpan' => 3, 'valign' => 'top']), (string) $this->dokumen->{$kolom});
        }

        // ===== Blok 4 Tanda Tangan (urut KIRI → KANAN: Direktur | HRD | Kepala Unit | Pemegang Jabatan) =====
        $bagian->addText('', [], ['spaceBefore' => 120, 'spaceAfter' => 0]);
        $lebarTtd = Converter::cmToTwip(4.30);
        $tabelTtd = $bagian->addTable([
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginLeft' => 60,
            'cellMarginRight' => 60,
            'cellMarginTop' => 80,
            'cellMarginBottom' => 80,
        ]);
        $tabelTtd->addRow(null, ['cantSplit' => true]);
        foreach ($this->dokumen->daftarTtd($this->pemegang) as $ttd) {
            $sel = $tabelTtd->addCell($lebarTtd, ['valign' => 'top']);
            $sel->addText($ttd['peran'].',', ['size' => 9.5], $tengah);
            $sel->addText($ttd['jabatan'], ['size' => 9.5], $tengah + ['spaceAfter' => 900]);
            $adaNama = $ttd['nama'] !== '';
            $sel->addText(
                $adaNama ? $ttd['nama'] : '(...........................)',
                ['bold' => $adaNama, 'underline' => $adaNama ? 'single' : 'none', 'size' => 9.5],
                $tengah
            );
        }

        // Tulis ke file sementara
        $path = tempnam(sys_get_temp_dir(), 'jobdesk').'.docx';
        IOFactory::createWriter($word, 'Word2007')->save($path);

        // Path file
        return $path;
    }

    // Sel berisi label di atas + nilai di bawah, rata tengah
    private function duaBaris(Cell $sel, string $label, string $nilai, float $ukuranNilai = 11): void
    {
        // Label
        $sel->addText($label, ['size' => 10], ['alignment' => 'center', 'spaceAfter' => 200]);
        // Nilai
        $sel->addText($nilai, ['size' => $ukuranNilai], ['alignment' => 'center']);
    }

    // Isi satu bagian dari HTML editor; kalau HTML tidak terbaca PhpWord, ditulis sebagai teks biasa
    private function isi(Cell $sel, string $html): void
    {
        // Kosong → satu paragraf kosong (sel Word wajib punya paragraf)
        if (trim(strip_tags($html)) === '') {
            $sel->addText('');

            return;
        }
        // Lebar sel isi ≈ 12,38 cm ≈ 468 px (96 dpi) untuk lebar tabel di dalam isi
        try {
            Html::addHtml($sel, HtmlWord::siapkan($html, 468, self::FONT), false, false);
        } catch (\Throwable) {
            foreach (preg_split('/\n{2,}/', trim(html_entity_decode(strip_tags(preg_replace('/<\/(p|div|li|tr|h\d)>/i', "\n\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) as $paragraf) {
                $sel->addText(trim($paragraf), [], ['alignment' => 'both']);
            }
        }
    }
}
