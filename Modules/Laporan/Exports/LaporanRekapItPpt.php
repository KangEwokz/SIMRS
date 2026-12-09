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
        $this->ppt->getDocumentProperties()->setCreator($this->pembuat)->setTitle('Laporan Rekap IT '.$this->laporan->namaPeriode())->setCompany(\App\Support\Parameter::namaRs());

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
        $this->teks($slide, 160, 112, 720, 70, [[\App\Support\Parameter::namaRs(), 20, true, self::TEKS], [\App\Support\Parameter::ambil('kop_unit'), 13, false, self::SEKUNDER]]);
        // Judul besar
        $this->teks($slide, 70, 230, 820, 60, [['LAPORAN REKAP IT', 36, true, self::TOSCA]]);
        // Periode + pembanding
        $this->teks($slide, 70, 295, 820, 70, [['Periode '.$this->laporan->namaPeriode(), 20, true, self::TEKS], ['Pembanding: '.$this->laporan->namaSebelumnya(), 13, false, self::SEKUNDER]]);
        // Pembuat + waktu
        $this->teks($slide, 70, 450, 820, 40, [['Disusun oleh '.$this->pembuat.' · '.Format::tanggalJam(now()).' · aplikasi '.\App\Support\Identitas::nama(), 11, false, self::SEKUNDER]]);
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
            $baris[] = [$b['judul'], $b['utama']['label'], $this->angka($b['utama']['nilai']).$b['utama']['satuan'], $b['utama']['sebelumnya'] === null ? '–' : $this->angka($b['utama']['sebelumnya']).$b['utama']['satuan'], $banding['teks']];
            // Hijau membaik, merah memburuk, abu netral
            $warna[] = $banding['baik'] === true ? self::HIJAU : ($banding['baik'] === false ? self::MERAH : self::SEKUNDER);
        }

        // Tabel lebar penuh; kolom 3 & 4 rata kanan
        $this->tabel($slide, 40, 90, 880, ['Bagian', 'Angka', $this->laporan->namaPeriode(), $this->laporan->namaSebelumnya(), 'Perubahan'], $baris, [230, 250, 140, 140, 120], [2, 3], 26, fn ($r, $k) => $k === 4 ? $warna[$r] : null);
    }

    // Slide satu bagian: kotak angka, grafik, tabel pertama, catatan; sisa tabel di slide lanjutan
    private function slideBagian(int|string $nomor, array $b): void
    {
        // Slide + judul bagian
        $slide = $this->slideBaru($nomor.'. '.$b['judul'], $this->laporan->namaPeriode());

        // Kotak angka (maks. 4 sebaris)
        $this->kotakAngka($slide, $b['angka']);

        // Antrean tabel yang belum ditampilkan: [judul, kolom, baris]
        $antre = $b['tabel'];
        // Area isi: y 190–470 di bawah kotak angka; tanpa kotak angka (slide kelompok A, B, ...) mulai y 80
        $atas = $b['angka'] ? 190 : 80;
        // Tinggi area isi
        $tinggiIsi = 470 - $atas;
        // Area isi
        if ($b['tren']) {
            // Tabel pertama muat di samping grafik kalau kolomnya ≤4; lebih banyak → tampil di slide lanjutan
            $samping = $antre && count($antre[0]['kolom']) <= 4;
            // Lebar tabel di kanan: 340 untuk ≤2 kolom, 440 untuk 3–4 kolom; tidak di samping = 0
            $lebarTabel = $samping ? (count($antre[0]['kolom']) > 2 ? 440 : 340) : 0;
            // Grafik kiri mengisi sisa (jarak 20 ke tabel); tanpa tabel di samping: lebar penuh
            $lebarGrafik = $samping ? 880 - $lebarTabel - 20 : 880;
            // Grafik
            $this->grafik($slide, 40, $atas, $lebarGrafik, $tinggiIsi, $b['tren']);
            // Tabel pertama di kanan grafik
            if ($samping) {
                // Tampilkan sebagian, sisa barisnya kembali ke antrean
                $antre[0] = $this->tabelDiSlide($slide, 40 + $lebarGrafik + 20, $atas, $lebarTabel, $antre[0], $this->barisMuat($antre[0], $lebarTabel, $tinggiIsi, self::BARIS_UTAMA));
            }
        } elseif ($antre) {
            // Baris tabel pertama yang muat
            $n = $this->barisMuat($antre[0], 880, $tinggiIsi, self::BARIS_UTAMA);
            // Tanpa catatan (slide kelompok A, B, ...): tabel berikutnya boleh menyusul di slide ini; posisi bawah tabel pertama
            $isiY = $b['catatan'] ? null : $atas + 26 + array_sum(array_slice($this->rencanaTabel($antre[0], 880)['tinggi'], 0, $n + 1)) + 16;
            // Tanpa grafik: tabel pertama lebar penuh
            $antre[0] = $this->tabelDiSlide($slide, 40, $atas, 880, $antre[0], $n);
        } elseif (! empty($b['sub'])) {
            // Isi ada di slide kelompok A, B, ... berikutnya: keterangan singkat
            $this->teks($slide, 40, 200, 880, 30, [['Rincian per kelompok: '.implode(' · ', array_map(fn ($k, $i) => chr(65 + $i).'. '.$k['judul'], $b['sub'], array_keys($b['sub']))).'.', 12, false, self::SEKUNDER]]);
        } else {
            // Tanpa grafik & tabel: keterangan
            $this->teks($slide, 40, 200, 880, 30, [['Tidak ada grafik / tabel untuk periode ini (semua nilai 0 atau di luar periode).', 12, false, self::SEKUNDER]]);
        }

        // Catatan kecil di bawah
        if ($b['catatan']) {
            // Teks kecil
            $this->teks($slide, 40, 474, 880, 36, [[$b['catatan'], 10, false, self::SEKUNDER]]);
        }

        // Grafik tambahan tegak (tren, mis. kasus per hari): satu slide lebar penuh per grafik
        foreach (array_filter($b['grafik'], fn ($g) => $g['arah'] !== 'mendatar') as $g) {
            // Slide grafik
            $slideGrafik = $this->slideBaru($nomor.'. '.$b['judul'].' (grafik)', $this->laporan->namaPeriode());
            // Grafik lebar penuh, area y 80–490
            $this->grafik($slideGrafik, 40, 80, 880, 410, $g);
        }

        // Grafik kategori (batang mendatar, 10 teratas + "Lainnya" supaya muat): maks. 3 berjajar per slide
        $mendatar = array_values(array_map(fn ($g) => $this->ringkasKategori($g, 10), array_filter($b['grafik'], fn ($g) => $g['arah'] === 'mendatar')));
        // Per kelompok 3
        foreach (array_chunk($mendatar, 3) as $kelompok) {
            // Slide grafik
            $slideGrafik = $this->slideBaru($nomor.'. '.$b['judul'].' (grafik)', $this->laporan->namaPeriode());
            // Lebar satu grafik: 880 dibagi rata, jarak 20
            $lebar = (int) ((880 - 20 * (count($kelompok) - 1)) / count($kelompok));
            // Gambar tiap grafik
            foreach ($kelompok as $i => $g) {
                // Grafik tanpa data: judul + keterangan saja
                if ($g['baris'] === []) {
                    // Teks
                    $this->teks($slideGrafik, 40 + $i * ($lebar + 20), 80, $lebar, 60, [[$g['judul'], 12, true, self::TEKS], [$g['kosong'] ?? 'Tidak ada data', 11, false, self::SEKUNDER]]);

                    // Grafik berikutnya
                    continue;
                }
                // Area y 80–490
                $this->grafik($slideGrafik, 40 + $i * ($lebar + 20), 80, $lebar, 410, $g);
            }
        }

        // Tabel yang belum tampil penuh → slide lanjutan; beberapa tabel pendek berbagi satu slide (area y 80–490).
        // Slide kelompok tanpa grafik utama: mulai menyusul di bawah tabel pertama slide itu sendiri
        $lanjut = isset($isiY) ? $slide : null;
        // Posisi atas tabel berikutnya
        $y = $isiY ?? 0;
        // Setiap tabel dalam antrean
        foreach ($antre as $t) {
            // Tabel sudah habis ditampilkan
            while ($t && $t['baris'] !== []) {
                // Baris yang masih muat di slide sekarang (maks. 15)
                $n = $lanjut ? $this->barisMuat($t, 880, 490 - $y, self::BARIS_LANJUTAN) : 0;
                // Belum ada slide, atau sisa ruang kurang dari 3 baris (atau kurang dari isi tabel yang lebih pendek): slide baru
                // (atau judul + baris judul kolom + satu baris pun tidak muat, karena barisMuat() minimal 1)
                if (! $lanjut || $n < min(3, count($t['baris'])) || 490 - $y < 26 + array_sum(array_slice($this->rencanaTabel($t, 880)['tinggi'], 0, 2))) {
                    // Slide lanjutan
                    $lanjut = $this->slideBaru($nomor.'. '.$b['judul'].' (lanjutan)', $this->laporan->namaPeriode());
                    // Mulai dari atas
                    $y = 80;
                    // Kapasitas slide kosong
                    $n = $this->barisMuat($t, 880, 490 - $y, self::BARIS_LANJUTAN);
                }
                // Perkiraan tinggi yang dipakai: judul 26 + baris judul kolom + baris isi + jarak 16
                $tinggi = 26 + array_sum(array_slice($this->rencanaTabel($t, 880)['tinggi'], 0, $n + 1)) + 16;
                // Tampilkan, sisanya diulang
                $t = $this->tabelDiSlide($lanjut, 40, $y, 880, $t, $n);
                // Geser ke bawah
                $y += $tinggi;
            }
        }

        // Kelompok isi bertajuk (mis. Jaringan: A. Monitoring, B. Penyalahgunaan, ...): masing-masing slide sendiri, mis. "7A. Monitoring"
        foreach ($b['sub'] ?? [] as $k => $kelompok) {
            // Grafik pertama yang berisi menjadi grafik utama kalau tegak (tren) atau satu-satunya grafik; sisanya grafik tambahan
            $pertama = $kelompok['grafik'][0] ?? null;
            // Syarat grafik utama
            $utama = $pertama && $pertama['baris'] !== [] && ($pertama['arah'] !== 'mendatar' || count($kelompok['grafik']) === 1) ? $pertama : null;
            // Bentuk seperti bagian tanpa kotak angka, lalu gambar dengan aturan yang sama
            $this->slideBagian($nomor.chr(65 + $k), ['judul' => $kelompok['judul'], 'angka' => [], 'tren' => $utama, 'grafik' => $utama ? array_slice($kelompok['grafik'], 1) : $kelompok['grafik'], 'tabel' => $kelompok['tabel'], 'catatan' => null, 'sub' => []]);
        }
    }

    // Slide baru: latar putih, judul + subjudul, garis tosca, kaki halaman
    private function slideBaru(string $judul, string $subjudul): Slide
    {
        // Slide kosong
        $slide = $this->ppt->createSlide();
        // Pita tosca tipis di atas
        $this->kotak($slide, 0, 0, 960, 6, self::TOSCA);
        // Judul (judul panjang, mis. "Jaringan ... (lanjutan)", diperkecil supaya tetap satu baris)
        $this->teks($slide, 40, 18, 640, 40, [[$judul, mb_strlen($judul) > 36 ? 16 : 22, true, self::TEKS]]);
        // Subjudul (periode) di kanan
        $this->teks($slide, 680, 26, 240, 30, [[$subjudul, 11, false, self::SEKUNDER]], Alignment::HORIZONTAL_RIGHT);
        // Kaki: nama RS + nomor slide
        $this->teks($slide, 40, 512, 880, 22, [[\App\Support\Parameter::namaRs().' · Laporan Rekap IT · '.$this->ppt->getSlideCount(), 9, false, self::SEKUNDER]], Alignment::HORIZONTAL_RIGHT);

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
        // Batang mendatar (grafik kategori)
        $mendatar = ($tren['arah'] ?? 'tegak') === 'mendatar';
        // PowerPoint menggambar kategori pertama di bawah: dibalik supaya yang terbanyak di atas
        if ($mendatar) {
            // Balik urutan baris
            $tren['baris'] = array_reverse($tren['baris']);
        }

        // Akhiran angka (mis. "%" untuk performa)
        $akhiran = $tren['akhiran'] ?? '';
        // Satu deret per data (1 data, 1 + berisiko, atau banyak deret mis. performa MikroTik), warna dari LaporanRekapIt::seri()
        $deret = array_map(fn ($d) => $this->deret($d['nama'], $tren['baris'], $d['kunci'], 'FF'.ltrim($d['warna'], '#'), $akhiran), LaporanRekapIt::seri($tren));
        // Angka di ujung batang: satu data dengan kelompok sedikit, atau banyak deret mendatar (sama dengan halaman)
        $tampilNilai = (count($deret) === 1 && count($tren['baris']) <= 31) || (count($deret) > 1 && $mendatar);
        // Atur label nilai
        foreach ($deret as $s) {
            // Tampil / sembunyi
            $s->setShowValue($tampilNilai);
        }

        // Batang tegak berkelompok
        $bar = new Bar();
        // Jarak antar-kelompok
        $bar->setGapWidthPercent(60);
        // Arah batang: mendatar untuk grafik kategori
        $bar->setBarDirection($mendatar ? Bar::DIRECTION_HORIZONTAL : Bar::DIRECTION_VERTICAL);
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
        $sumbuY->setMajorUnit($akhiran === '%' ? 20 : $this->jarakSumbu((int) ceil($maks)));
        // Grafik persen: sumbu 0–100
        if ($akhiran === '%') {
            // Batas atas
            $sumbuY->setMinBounds(0)->setMaxBounds(100);
        }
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

    // Ringkas grafik kategori untuk slide: $maks batang teratas + satu batang "Lainnya (n)" berisi jumlah sisanya
    private function ringkasKategori(array $g, int $maks): array
    {
        // Sudah cukup sedikit
        if (count($g['baris']) <= $maks + 1) {
            // Apa adanya
            return $g;
        }
        // Sisa di luar teratas
        $sisa = array_slice($g['baris'], $maks);
        // Teratas + Lainnya
        $g['baris'] = [...array_slice($g['baris'], 0, $maks), ['nama' => 'Lainnya ('.count($sisa).')', 'nilai' => array_sum(array_column($sisa, 'nilai')), 'nilai2' => null]];

        // Grafik ringkas
        return $g;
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
    private function deret(string $nama, array $baris, string $kolom, string $warna, string $akhiran = ''): Series
    {
        // Pasangan kelompok → nilai (kunci teks; label sama tidak terjadi karena kelompok tren unik)
        $nilai = [];
        // Isi
        foreach ($baris as $k) {
            // Nilai bilangan bulat
            // (persen boleh desimal, selain itu bilangan bulat)
            $nilai[(string) $k['nama']] = $akhiran === '%' ? round((float) ($k[$kolom] ?? 0), 1) : (int) ($k[$kolom] ?? 0);
        }
        // Deret
        $s = new Series($nama, $nilai);
        // Warna batang
        $s->getFill()->setFillType(Fill::FILL_SOLID)->setStartColor(new Color($warna));
        // Label nilai di ujung luar batang
        $s->setLabelPosition(Series::LABEL_OUTSIDEEND);
        // Format label: ribuan, nilai 0 tidak ditulis (bagian ketiga format kosong)
        $s->setDlblNumFormat($akhiran === '%' ? '0.0"%";-0.0"%";;' : '#,##0;-#,##0;;');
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
        // Lebar kolom mengikuti panjang isi
        $lebarKolom = $this->rencanaTabel($t, $lebar)['lebar'];
        // Gambar tabel (angka diformat ribuan)
        $this->tabel($slide, $x, $y + 26, $lebar, $t['kolom'], array_map(fn ($r) => array_map(fn ($sel) => is_int($sel) ? $this->angka($sel) : (string) $sel, $r), $tampil), $lebarKolom, $kanan, 22);

        // Sisa baris
        $sisa = array_slice($t['baris'], $maks);

        // Masih ada: kembalikan tabel berisi sisa (judul sama); habis: null
        return $sisa ? ['judul' => $t['judul'], 'kolom' => $t['kolom'], 'baris' => $sisa] : null;
    }

    // Rencana tabel: lebar tiap kolom (sebanding panjang teks terpanjang, maks. 40 huruf, min. 60 px; kolom angka pendek
    // maks. 110 px dan kolom pertama mendapat sisanya) + perkiraan tinggi tiap baris (judul kolom di indeks 0)
    private function rencanaTabel(array $t, int $lebar): array
    {
        // Lebar rata-rata satu huruf Calibri 10 pt ±6,5 px (dibulatkan 7 supaya aman untuk judul tebal), jarak tepi sel 8 px
        $huruf = 7;
        // Semua baris teks (judul kolom + isi)
        $semua = [$t['kolom'], ...array_map('array_values', $t['baris'])];
        // Panjang terpanjang per kolom (maks. 40 huruf supaya teks sangat panjang tidak memakan semua lebar) + kata terpanjang
        $panjang = [];
        // Kata terpanjang per kolom (kolom tidak boleh lebih sempit dari ini supaya kata tidak terpotong)
        $kata = [];
        // Tiap kolom
        foreach (array_keys($t['kolom']) as $k) {
            // Teks semua sel di kolom ini
            $sel = array_map(fn ($r) => (string) ($r[$k] ?? ''), $semua);
            // Huruf terpanjang di kolom ini (minimal 4)
            $panjang[$k] = max(4, min(40, max(array_map('mb_strlen', $sel))));
            // Kata terpanjang (maks. 20 huruf; kata lebih panjang, mis. nama domain, boleh terlipat)
            $kata[$k] = min(20, max(array_map(fn ($x) => max(array_map('mb_strlen', preg_split('/\s+/u', $x) ?: [''])), $sel)));
        }
        // Lebar yang diinginkan tiap kolom sesuai isi (min. 60, maks. 110 untuk isi pendek, teks panjang dibatasi 40 huruf)
        $lebarKolom = [];
        // Lebar supaya isi terpanjang muat satu baris (tanpa batas 40 huruf)
        $penuh = [];
        // Lebar minimal (muat kata terpanjang)
        $minimal = [];
        // Tiap kolom
        foreach ($panjang as $k => $p) {
            // Diinginkan
            $lebarKolom[$k] = (int) max(60, $kata[$k] * $huruf + 12, $p <= 16 ? min(110, $p * $huruf + 16) : $p * $huruf + 16);
            // Satu baris penuh
            $penuh[$k] = max($lebarKolom[$k], max(array_map(fn ($r) => mb_strlen((string) ($r[$k] ?? '')), $semua)) * $huruf + 16);
            // Minimal
            $minimal[$k] = (int) min($lebarKolom[$k], max(60, $kata[$k] * $huruf + 12));
        }
        // Sisa ruang setelah semua kolom mendapat lebar yang diinginkan
        $sisa = $lebar - array_sum($lebarKolom);
        // Ada sisa: diberikan ke kolom yang isinya masih terlipat (mis. URL panjang), sebanding kekurangannya; lebihnya ke kolom pertama
        if ($sisa >= 0) {
            // Kekurangan tiap kolom sampai muat satu baris
            $kurang = array_map(fn ($k) => $penuh[$k] - $lebarKolom[$k], array_keys($lebarKolom));
            // Jumlah kekurangan
            $total = array_sum($kurang);
            // Bagi sisa
            foreach ($kurang as $k => $x) {
                // Bagian kolom ini (tidak lebih dari kekurangannya)
                $lebarKolom[$k] += $total > 0 ? (int) min($x, floor($sisa * $x / $total)) : 0;
            }
            // Sisa terakhir ke kolom pertama
            $lebarKolom[0] += $lebar - array_sum($lebarKolom);
        } else {
            // Terlalu lebar: perkecil hanya bagian di atas batas minimal (kata terpanjang tetap muat), sebanding kelebihannya
            $lebih = array_sum($lebarKolom) - array_sum($minimal);
            // Yang harus dibuang
            $buang = min($lebih, -$sisa);
            // Perkecil
            foreach ($lebarKolom as $k => $l) {
                // Kolom tanpa kelebihan tetap
                $lebarKolom[$k] = $lebih > 0 ? (int) floor($l - ($l - $minimal[$k]) / $lebih * $buang) : $l;
            }
            // Pembulatan ke kolom pertama
            $lebarKolom[0] += $lebar - array_sum($lebarKolom);
        }
        // Urut indeks kolom
        ksort($lebarKolom);

        // Perkiraan tinggi tiap baris: 22 px untuk 1 baris teks, +14 px tiap baris lipatan (lipatan per kata, seperti PowerPoint)
        $tinggi = array_map(function ($r) use ($lebarKolom, $huruf) {
            // Lipatan terbanyak di baris ini
            $baris = 1;
            // Tiap sel
            foreach ($lebarKolom as $k => $l) {
                // Huruf per baris di sel ini
                $muat = max(1, intdiv(max(1, $l - 8), $huruf));
                // Jumlah baris teks sel
                $baris = max($baris, $this->lipatan((string) ($r[$k] ?? ''), $muat));
            }

            // Tinggi
            return 22 + 14 * ($baris - 1);
        }, $semua);

        // Rencana
        return ['lebar' => array_values($lebarKolom), 'tinggi' => $tinggi];
    }

    // Banyak baris teks hasil lipatan per kata (kata lebih panjang dari satu baris dipotong), $muat = huruf per baris
    private function lipatan(string $teks, int $muat): int
    {
        // Baris pertama
        $baris = 1;
        // Huruf terpakai di baris sekarang
        $isi = 0;
        // Tiap kata
        foreach (preg_split('/\s+/u', trim($teks)) ?: [] as $kata) {
            // Panjang kata
            $n = mb_strlen($kata);
            // Kata kosong
            if ($n === 0) {
                // Lewati
                continue;
            }
            // Muat di baris sekarang (+1 spasi kalau bukan kata pertama)
            if ($isi + ($isi ? 1 : 0) + $n <= $muat) {
                // Tambah ke baris
                $isi += ($isi ? 1 : 0) + $n;

                // Kata berikutnya
                continue;
            }
            // Pindah baris (kalau baris sekarang sudah berisi)
            $baris += $isi ? 1 : 0;
            // Kata lebih panjang dari satu baris: dipotong ke beberapa baris
            $baris += intdiv(max(0, $n - 1), $muat);
            // Sisa kata di baris terakhir
            $isi = $n - intdiv(max(0, $n - 1), $muat) * $muat;
        }

        // Banyak baris
        return $baris;
    }

    // Banyak baris isi tabel yang muat di tinggi $ruang (termasuk judul tabel 26 px & baris judul kolom), maks. $maks, min. 1
    private function barisMuat(array $t, int $lebar, int $ruang, int $maks): int
    {
        // Perkiraan tinggi tiap baris
        $tinggi = $this->rencanaTabel($t, $lebar)['tinggi'];
        // Ruang untuk isi: dikurangi judul tabel & baris judul kolom
        $sisa = $ruang - 26 - $tinggi[0];
        // Hitung baris yang muat
        $n = 0;
        // Tambah selama muat
        while ($n < $maks && $n + 1 < count($tinggi) && $sisa - $tinggi[$n + 1] >= 0) {
            // Pakai ruang
            $sisa -= $tinggi[$n + 1];
            // Satu baris lagi
            $n++;
        }

        // Minimal 1 baris supaya tidak berulang tanpa akhir
        return max(1, $n);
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
