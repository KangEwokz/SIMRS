<?php

// Lokasi class di dalam modul Laporan
namespace Modules\Laporan\Exports;

// Format tanggal Indonesia
use App\Support\Format;
// Layanan Laporan Rekap IT (sumber semua angka)
use Modules\Laporan\Services\LaporanRekapIt;
// Dokumen presentasi
use PhpOffice\PhpPresentation\PhpPresentation;
// Ukuran slide (16:9)
use PhpOffice\PhpPresentation\DocumentLayout;
// Penulis file .pptx
use PhpOffice\PhpPresentation\IOFactory;
// Bentuk grafik
use PhpOffice\PhpPresentation\Shape\Chart\Gridlines;
// Legenda grafik
use PhpOffice\PhpPresentation\Shape\Chart\Legend;
// Satu deret data grafik
use PhpOffice\PhpPresentation\Shape\Chart\Series;
// Grafik batang
use PhpOffice\PhpPresentation\Shape\Chart\Type\Bar;
// Kotak teks
use PhpOffice\PhpPresentation\Shape\RichText;
// Satu slide
use PhpOffice\PhpPresentation\Slide;
// Perataan teks
use PhpOffice\PhpPresentation\Style\Alignment;
// Garis tepi
use PhpOffice\PhpPresentation\Style\Border;
// Warna (ARGB)
use PhpOffice\PhpPresentation\Style\Color;
// Isi warna latar
use PhpOffice\PhpPresentation\Style\Fill;

// Ekspor PowerPoint Laporan Rekap IT (langkah 10.14). Isi sama dengan halaman / PDF / Excel (diambil dari LaporanRekapIt):
// slide sampul, slide ringkasan pembanding, lalu satu slide per bagian (kotak angka + grafik batang ASLI PowerPoint
// yang datanya tertanam sehingga bisa diedit lewat "Edit Data" + tabel ringkas + catatan). Tabel yang terlalu panjang
// dilanjutkan di slide "(lanjutan)". Ukuran slide 16:9 = 960 × 540 piksel.
class LaporanRekapItPpt
{
    // Warna aksen tosca
    private const TOSCA = 'FF0F6E66';
    // Warna tint tosca (latar judul tabel)
    private const TINT = 'FFE3F1EF';
    // Teks utama
    private const TEKS = 'FF16222B';
    // Teks sekunder
    private const SEKUNDER = 'FF5B6B76';
    // Garis
    private const GARIS = 'FFE3E8EC';
    // Latar kotak angka
    private const LATAR = 'FFF5F7F8';
    // Merah (memburuk / berisiko)
    private const MERAH = 'FFB42318';
    // Oranye (peringatan)
    private const ORANYE = 'FF9A4508';
    // Hijau (membaik)
    private const HIJAU = 'FF1A6B35';
    // Biru (data kedua yang bukan "berisiko")
    private const BIRU = 'FF5B8FD9';
    // Font dokumen (tersedia di semua PC Windows/Office)
    private const FONT = 'Calibri';
    // Baris tabel di slide bagian (di samping grafik)
    private const BARIS_UTAMA = 10;
    // Baris tabel di slide lanjutan
    private const BARIS_LANJUTAN = 15;

    // Dokumen yang sedang disusun
    private PhpPresentation $ppt;

    // Simpan objek laporan + nama pembuat (akun yang mengekspor)
    public function __construct(private readonly LaporanRekapIt $laporan, private readonly string $pembuat)
    {
    }

    // Susun presentasi lalu tulis ke file .pptx; mengembalikan path file sementara
    public function simpan(string $path): string
    {
        // Dokumen baru
        $this->ppt = new PhpPresentation();
        // Ukuran slide layar lebar 16:9
        $this->ppt->getLayout()->setDocumentLayout(DocumentLayout::LAYOUT_SCREEN_16X9);
        // Properti dokumen (File › Info di PowerPoint)
        $this->ppt->getDocumentProperties()->setCreator($this->pembuat)->setTitle('Laporan Rekap IT '.$this->laporan->namaPeriode())->setCompany(config('worklog.rs.nama'));

        // Semua bagian (dihitung sekali, disimpan di objek laporan)
        $bagian = $this->laporan->bagian();
        // Slide 1: sampul (memakai slide kosong bawaan dokumen)
        $this->slideSampul($this->ppt->getActiveSlide());
        // Slide 2: ringkasan pembanding
        $this->slideRingkasan($bagian);
        // Satu slide (atau lebih) per bagian
        foreach ($bagian as $i => $b) {
            // Nomor bagian mulai 1
            $this->slideBagian($i + 1, $b);
        }

        // Tulis file PowerPoint 2007+ (.pptx)
        IOFactory::createWriter($this->ppt, 'PowerPoint2007')->save($path);

        // Path file
        return $path;
    }

    // Slide sampul: logo, judul, periode, pembanding, RS, pembuat
    private function slideSampul(Slide $slide): void
    {
        // Pita tosca di kiri
        $this->kotak($slide, 0, 0, 16, 540, self::TOSCA);
        // Logo SIMRS
        $slide->createDrawingShape()->setName('Logo')->setPath(public_path('Theme/assets/img/logosimrsaja.png'))->setHeight(70)->setOffsetX(70)->setOffsetY(110);
        // Nama RS + unit IT
        $this->teks($slide, 160, 112, 720, 70, [[config('worklog.rs.nama'), 20, true, self::TEKS], [config('worklog.rs.unit'), 13, false, self::SEKUNDER]]);
        // Judul besar
        $this->teks($slide, 70, 230, 820, 60, [['LAPORAN REKAP IT', 36, true, self::TOSCA]]);
        // Periode + pembanding
        $this->teks($slide, 70, 295, 820, 70, [['Periode '.$this->laporan->namaPeriode(), 20, true, self::TEKS], ['Pembanding: '.$this->laporan->namaSebelumnya(), 13, false, self::SEKUNDER]]);
        // Pembuat + waktu
        $this->teks($slide, 70, 450, 820, 40, [['Disusun oleh '.$this->pembuat.' · '.Format::tanggalJam(now()).' · aplikasi '.config('app.name'), 11, false, self::SEKUNDER]]);
    }

    // Slide ringkasan: satu baris per bagian yang punya angka utama (sama dengan halaman & PDF)
    private function slideRingkasan(array $bagian): void
    {
        // Slide baru dengan judul
        $slide = $this->slideBaru('Ringkasan', 'Periode '.$this->laporan->namaPeriode().' dibanding '.$this->laporan->namaSebelumnya());

        // Baris tabel: bagian, angka, periode ini, sebelumnya, perubahan (+ warna perubahan)
        $baris = [];
        // Warna kolom perubahan per baris
        $warna = [];
        // Kumpulkan
        foreach ($bagian as $b) {
            // Lewati yang tanpa angka utama
            if (! $b['utama']) {
                // Lanjut
                continue;
            }
            // Teks + penilaian perubahan
            $banding = LaporanRekapIt::pembanding($b['utama']);
            // Baris
            $baris[] = [$b['judul'], $b['utama']['label'], $this->angka($b['utama']['nilai']).$b['utama']['satuan'], $this->angka($b['utama']['sebelumnya']).$b['utama']['satuan'], $banding['teks']];
            // Hijau membaik, merah memburuk, abu netral
            $warna[] = $banding['baik'] === true ? self::HIJAU : ($banding['baik'] === false ? self::MERAH : self::SEKUNDER);
        }

        // Tabel lebar penuh; kolom 3 & 4 rata kanan
        $this->tabel($slide, 40, 90, 880, ['Bagian', 'Angka', $this->laporan->namaPeriode(), $this->laporan->namaSebelumnya(), 'Perubahan'], $baris, [230, 250, 140, 140, 120], [2, 3], 26, fn ($r, $k) => $k === 4 ? $warna[$r] : null);
    }

    // Slide satu bagian: kotak angka, grafik, tabel pertama, catatan; sisa tabel di slide lanjutan
    private function slideBagian(int $nomor, array $b): void
    {
        // Slide + judul bagian
        $slide = $this->slideBaru($nomor.'. '.$b['judul'], $this->laporan->namaPeriode());

        // Kotak angka (maks. 4 sebaris)
        $this->kotakAngka($slide, $b['angka']);

        // Antrean tabel yang belum ditampilkan: [judul, kolom, baris]
        $antre = $b['tabel'];
        // Area isi: y 190–470
        if ($b['tren']) {
            // Tabel pertama muat di samping grafik kalau kolomnya ≤4; lebih banyak → tampil di slide lanjutan
            $samping = $antre && count($antre[0]['kolom']) <= 4;
            // Lebar tabel di kanan: 340 untuk ≤2 kolom, 440 untuk 3–4 kolom; tidak di samping = 0
            $lebarTabel = $samping ? (count($antre[0]['kolom']) > 2 ? 440 : 340) : 0;
            // Grafik kiri mengisi sisa (jarak 20 ke tabel); tanpa tabel di samping: lebar penuh
            $lebarGrafik = $samping ? 880 - $lebarTabel - 20 : 880;
            // Grafik
            $this->grafik($slide, 40, 190, $lebarGrafik, 280, $b['tren']);
            // Tabel pertama di kanan grafik
            if ($samping) {
                // Tampilkan sebagian, sisa barisnya kembali ke antrean
                $antre[0] = $this->tabelDiSlide($slide, 40 + $lebarGrafik + 20, 190, $lebarTabel, $antre[0], self::BARIS_UTAMA);
            }
        } elseif ($antre) {
            // Tanpa grafik: tabel pertama lebar penuh
            $antre[0] = $this->tabelDiSlide($slide, 40, 190, 880, $antre[0], self::BARIS_UTAMA);
        } else {
            // Tanpa grafik & tabel: keterangan
            $this->teks($slide, 40, 200, 880, 30, [['Tidak ada grafik / tabel untuk periode ini (semua nilai 0 atau di luar periode).', 12, false, self::SEKUNDER]]);
        }

        // Catatan kecil di bawah
        if ($b['catatan']) {
            // Teks kecil
            $this->teks($slide, 40, 474, 880, 36, [[$b['catatan'], 10, false, self::SEKUNDER]]);
        }

        // Tabel yang belum tampil penuh → slide lanjutan
        foreach ($antre as $t) {
            // Tabel sudah habis ditampilkan
            while ($t && $t['baris'] !== []) {
                // Slide lanjutan
                $lanjut = $this->slideBaru($nomor.'. '.$b['judul'].' (lanjutan)', $this->laporan->namaPeriode());
                // Tampilkan sebanyak muat, sisanya diulang
                $t = $this->tabelDiSlide($lanjut, 40, 80, 880, $t, self::BARIS_LANJUTAN);
            }
        }
    }

    // Slide baru: latar putih, judul + subjudul, garis tosca, kaki halaman
    private function slideBaru(string $judul, string $subjudul): Slide
    {
        // Slide kosong
        $slide = $this->ppt->createSlide();
        // Pita tosca tipis di atas
        $this->kotak($slide, 0, 0, 960, 6, self::TOSCA);
        // Judul
        $this->teks($slide, 40, 18, 560, 40, [[$judul, 22, true, self::TEKS]]);
        // Subjudul (periode) di kanan
        $this->teks($slide, 600, 26, 320, 30, [[$subjudul, 11, false, self::SEKUNDER]], Alignment::HORIZONTAL_RIGHT);
        // Kaki: nama RS + nomor slide
        $this->teks($slide, 40, 512, 880, 22, [[config('worklog.rs.nama').' · Laporan Rekap IT · '.$this->ppt->getSlideCount(), 9, false, self::SEKUNDER]], Alignment::HORIZONTAL_RIGHT);

        // Slide siap diisi
        return $slide;
    }

    // Kotak angka sebaris (lebar dibagi rata, maks. 4)
    private function kotakAngka(Slide $slide, array $angka): void
    {
        // Jumlah kotak (minimal 1 supaya tidak bagi nol)
        $n = max(1, min(4, count($angka)));
        // Lebar satu kotak: 880 dikurangi jarak 16 antar-kotak
        $lebar = (int) ((880 - 16 * ($n - 1)) / $n);
        // Gambar tiap kotak
        foreach (array_slice($angka, 0, 4) as $i => $a) {
            // Warna nilai: merah / oranye kalau perlu perhatian
            $warna = ['rusak' => self::MERAH, 'antri' => self::ORANYE][$a['warna'] ?? ''] ?? self::TEKS;
            // Kotak berlatar abu muda: label, nilai besar, keterangan
            $kotak = $this->teks($slide, 40 + $i * ($lebar + 16), 76, $lebar, 96, [[$a['label'], 11, false, self::SEKUNDER], [(string) $a['nilai'], 22, true, $warna], [(string) $a['keterangan'], 9, false, self::SEKUNDER]]);
            // Latar
            $kotak->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::LATAR));
            // Garis tepi
            $kotak->getBorder()->setLineStyle(Border::LINE_SINGLE)->setColor(new Color(self::GARIS));
        }
    }

    // Grafik batang asli PowerPoint (data tertanam → bisa diedit). Judul di atas grafik sebagai teks biasa
    private function grafik(Slide $slide, int $x, int $y, int $lebar, int $tinggi, array $tren): void
    {
        // Judul grafik
        $this->teks($slide, $x, $y, $lebar, 22, [[$tren['judul'], 12, true, self::TEKS]]);

        // Data pertama (tosca)
        $deret = [$this->deret($tren['nama1'], $tren['baris'], 'nilai', self::TOSCA)];
        // Data kedua opsional: merah kalau "berisiko", selain itu biru
        if ($tren['nama2']) {
            // Tambahkan
            $deret[] = $this->deret($tren['nama2'], $tren['baris'], 'nilai2', $tren['merah'] ? self::MERAH : self::BIRU);
        }
        // Angka di atas batang hanya kalau satu data dan kelompok sedikit (sama dengan halaman)
        $tampilNilai = count($deret) === 1 && count($tren['baris']) <= 31;
        // Atur label nilai
        foreach ($deret as $s) {
            // Tampil / sembunyi
            $s->setShowValue($tampilNilai);
        }

        // Batang tegak berkelompok
        $bar = new Bar();
        // Jarak antar-kelompok
        $bar->setGapWidthPercent(60);
        // Masukkan deret
        foreach ($deret as $s) {
            // Tambah
            $bar->addSeries($s);
        }

        // Bentuk grafik
        $chart = $slide->createChartShape();
        // Posisi & ukuran (di bawah judul)
        $chart->setName($tren['judul'])->setResizeProportional(false)->setOffsetX($x)->setOffsetY($y + 24)->setWidth($lebar)->setHeight($tinggi - 24);
        // Sertakan data Excel di dalam grafik supaya bisa "Edit Data" di PowerPoint
        $chart->setIncludeSpreadsheet(true);
        // Judul bawaan grafik disembunyikan (sudah ada teks di atas)
        $chart->getTitle()->setVisible(false);
        // Tanpa garis tepi bentuk grafik
        $chart->getBorder()->setLineStyle(Border::LINE_NONE);
        // Jenis grafik
        $chart->getPlotArea()->setType($bar);
        // Sumbu X: tanpa judul, huruf kecil
        $chart->getPlotArea()->getAxisX()->setTitle('')->getTickLabelFont()?->setSize(9)->setColor(new Color(self::SEKUNDER));
        // Sumbu Y: tanpa judul, huruf kecil
        $sumbuY = $chart->getPlotArea()->getAxisY()->setTitle('');
        // Huruf angka sumbu Y
        $sumbuY->getTickLabelFont()?->setSize(9)->setColor(new Color(self::SEKUNDER));
        // Nilai terbesar semua deret (untuk jarak garis sumbu)
        $maks = max(1, ...array_map(fn ($s) => max([0, ...array_values($s->getValues())]), $deret));
        // Jarak garis sumbu: bilangan "bulat enak" (1, 2, 5 × 10^n) untuk ±5 garis, supaya tidak muncul 0,5 atau 3.908
        $sumbuY->setMajorUnit($this->jarakSumbu($maks));
        // Garis bantu horizontal abu muda
        $grid = new Gridlines();
        // Warna garis bantu
        $grid->getOutline()->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color(self::GARIS));
        // Pasang
        $sumbuY->setMajorGridlines($grid);
        // Legenda hanya kalau ada 2 data, di bawah
        $chart->getLegend()->setVisible(count($deret) > 1)->setPosition(Legend::POSITION_BOTTOM);
        // Huruf legenda
        $chart->getLegend()->getFont()?->setSize(9);
        // Legenda tanpa garis tepi
        $chart->getLegend()->getBorder()->setLineStyle(Border::LINE_NONE);
    }

    // Jarak garis sumbu Y: 1, 2, 5, 10, 20, 50, ... yang menghasilkan paling banyak ±5 garis
    private function jarakSumbu(int $maks): float
    {
        // Jarak kasar
        $kasar = max(1, $maks / 5);
        // Pangkat sepuluh terdekat di bawahnya
        $pangkat = 10 ** floor(log10($kasar));
        // Pilih kelipatan 1, 2, 5, atau 10 pertama yang tidak lebih kecil dari jarak kasar
        foreach ([1, 2, 5, 10] as $k) {
            // Cukup besar
            if ($k * $pangkat >= $kasar) {
                // Pakai ini
                return (float) ($k * $pangkat);
            }
        }

        // Tidak tercapai (10 × pangkat selalu ≥ kasar), tetap dikembalikan
        return (float) (10 * $pangkat);
    }

    // Satu deret grafik dari baris tren
    private function deret(string $nama, array $baris, string $kolom, string $warna): Series
    {
        // Pasangan kelompok → nilai (kunci teks; label sama tidak terjadi karena kelompok tren unik)
        $nilai = [];
        // Isi
        foreach ($baris as $k) {
            // Nilai bilangan bulat
            $nilai[(string) $k['nama']] = (int) $k[$kolom];
        }
        // Deret
        $s = new Series($nama, $nilai);
        // Warna batang
        $s->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($warna));
        // Label nilai di ujung luar batang
        $s->setLabelPosition(Series::LABEL_OUTSIDEEND);
        // Format label: ribuan, nilai 0 tidak ditulis (bagian ketiga format kosong)
        $s->setDlblNumFormat('#,##0;-#,##0;;');
        // Huruf label nilai
        $s->getFont()?->setSize(9)->setColor(new Color(self::TEKS));

        // Deret siap
        return $s;
    }

    // Tampilkan tabel ringkas (judul + maks. $maks baris). Mengembalikan sisa tabel (null kalau habis)
    private function tabelDiSlide(Slide $slide, int $x, int $y, int $lebar, array $t, int $maks): ?array
    {
        // Judul tabel
        $this->teks($slide, $x, $y, $lebar, 22, [[$t['judul'], 12, true, self::TEKS]]);
        // Baris yang muat
        $tampil = array_slice($t['baris'], 0, $maks);
        // Kolom angka (dilihat dari baris pertama) rata kanan
        $kanan = array_keys(array_filter($t['baris'][0] ?? [], [LaporanRekapIt::class, 'angkaKanan']));
        // Jumlah kolom
        $kolom = count($t['kolom']);
        // Lebar kolom selain pertama: maks. 110 px dan bersama-sama maks. 60% lebar tabel
        $lain = $kolom > 1 ? (int) min(110, $lebar * 0.6 / ($kolom - 1)) : 0;
        // Kolom pertama (nama) mendapat sisanya, supaya nama unit tidak terlipat
        $pertama = $lebar - $lain * ($kolom - 1);
        // Daftar lebar
        $lebarKolom = array_merge([$pertama], array_fill(0, max(0, $kolom - 1), $lain));
        // Gambar tabel (angka diformat ribuan)
        $this->tabel($slide, $x, $y + 26, $lebar, $t['kolom'], array_map(fn ($r) => array_map(fn ($sel) => is_int($sel) ? $this->angka($sel) : (string) $sel, $r), $tampil), $lebarKolom, $kanan, 22);

        // Sisa baris
        $sisa = array_slice($t['baris'], $maks);

        // Masih ada: kembalikan tabel berisi sisa (judul sama); habis: null
        return $sisa ? ['judul' => $t['judul'], 'kolom' => $t['kolom'], 'baris' => $sisa] : null;
    }

    // Gambar tabel asli PowerPoint: baris judul tint tosca tebal, garis bawah abu tipis
    private function tabel(Slide $slide, int $x, int $y, int $lebar, array $kolom, array $baris, array $lebarKolom, array $kanan, int $tinggiBaris, ?callable $warnaSel = null): void
    {
        // Bentuk tabel
        $tabel = $slide->createTableShape(count($kolom));
        // Posisi & ukuran
        $tabel->setOffsetX($x)->setOffsetY($y)->setWidth($lebar)->setHeight($tinggiBaris * (count($baris) + 1));

        // Baris judul kolom
        $this->barisTabel($tabel->createRow(), $kolom, $lebarKolom, $kanan, $tinggiBaris, true, fn () => null);
        // Baris isi
        foreach ($baris as $r => $isi) {
            // Warna sel opsional per baris
            $this->barisTabel($tabel->createRow(), array_values($isi), $lebarKolom, $kanan, $tinggiBaris, false, fn ($k) => $warnaSel ? $warnaSel($r, $k) : null);
        }
    }

    // Isi satu baris tabel
    private function barisTabel($row, array $isi, array $lebarKolom, array $kanan, int $tinggi, bool $judul, callable $warna): void
    {
        // Tinggi baris
        $row->setHeight($tinggi);
        // Tiap sel
        foreach ($isi as $k => $teks) {
            // Sel ke-k
            $sel = $row->getCell($k);
            // Lebar kolom (dipakai baris pertama untuk lebar grid)
            $sel->setWidth($lebarKolom[$k] ?? 0);
            // Latar: tint tosca untuk judul, putih untuk isi
            $sel->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($judul ? self::TINT : 'FFFFFFFF'));
            // Semua garis tipis abu
            foreach (['getTop', 'getBottom', 'getLeft', 'getRight'] as $sisi) {
                // Warna + tebal 1 px
                $sel->getBorders()->{$sisi}()->setColor(new Color(self::GARIS))->setLineWidth(1);
            }
            // Paragraf: rata kanan untuk kolom angka
            $sel->getActiveParagraph()->getAlignment()->setHorizontal(in_array($k, $kanan, true) ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT)->setMarginLeft(4)->setMarginRight(4);
            // Teks sel
            $run = $sel->createTextRun((string) $teks);
            // Huruf: tebal untuk judul, warna khusus kalau diminta
            $run->getFont()->setName(self::FONT)->setSize(10)->setBold($judul)->setColor(new Color($warna($k) ?? self::TEKS));
        }
    }

    // Kotak teks beberapa paragraf. $paragraf = [[teks, ukuran, tebal, warna], ...]
    private function teks(Slide $slide, int $x, int $y, int $lebar, int $tinggi, array $paragraf, string $rata = Alignment::HORIZONTAL_LEFT): RichText
    {
        // Kotak teks
        $shape = $slide->createRichTextShape();
        // Posisi & ukuran
        $shape->setOffsetX($x)->setOffsetY($y)->setWidth($lebar)->setHeight($tinggi);
        // Jarak tepi dalam kecil
        $shape->setInsetLeft(8)->setInsetRight(8)->setInsetTop(4)->setInsetBottom(4);
        // Tiap paragraf
        foreach ($paragraf as $i => [$isi, $ukuran, $tebal, $warna]) {
            // Paragraf pertama sudah ada, berikutnya dibuat
            $p = $i === 0 ? $shape->getActiveParagraph() : $shape->createParagraph();
            // Perataan
            $p->getAlignment()->setHorizontal($rata);
            // Teks
            $run = $p->createTextRun((string) $isi);
            // Huruf
            $run->getFont()->setName(self::FONT)->setSize($ukuran)->setBold($tebal)->setColor(new Color($warna));
        }

        // Kotak teks (untuk diberi latar / garis oleh pemanggil)
        return $shape;
    }

    // Kotak warna polos (pita hiasan)
    private function kotak(Slide $slide, int $x, int $y, int $lebar, int $tinggi, string $warna): void
    {
        // Kotak teks kosong berlatar warna
        $shape = $slide->createRichTextShape()->setOffsetX($x)->setOffsetY($y)->setWidth($lebar)->setHeight($tinggi);
        // Warna latar
        $shape->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($warna));
    }

    // Format angka Indonesia (1.234); selain angka dikembalikan apa adanya
    private function angka(mixed $x): string
    {
        // Angka → pemisah ribuan titik
        return is_numeric($x) ? number_format((float) $x, 0, ',', '.') : (string) $x;
    }
}
