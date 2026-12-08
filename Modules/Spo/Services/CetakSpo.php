<?php

// Lokasi service modul SPO
namespace Modules\Spo\Services;

// Pembuat PDF (wrapper dompdf)
use Barryvdh\DomPDF\Facade\Pdf;
// Model SPO
use Modules\Spo\Models\Spo;

// Cetak SPO ke PDF (langkah 12.1) + hitung jumlah halaman. Nomor "Halaman n/N" diatur di view (elemen fixed #halaman).
class CetakSpo
{
    // Ukuran dalam pt (1 mm = 2,8346 pt), harus sama dengan @page & kolom di view spo::pdf.spo
    private const LEBAR_KERTAS = 595.28;
    // Margin kiri 20 mm, kanan 18 mm, atas 16 mm
    private const MARGIN_KIRI = 56.69;
    private const MARGIN_KANAN = 51.02;
    private const MARGIN_ATAS = 45.35;
    // Jarak baris nilai di sel Halaman dari tepi atas area cetak (baris judul 58 pt + padding 8 pt + 2 baris teks)
    private const JARAK_NOMOR = 103.8;
    // Ukuran huruf nomor halaman
    private const UKURAN = 11;

    // Buat PDF. Hasil: [isi file PDF, jumlah halaman]
    public static function buat(Spo $spo): array
    {
        // Susun dompdf dari view, A4 tegak
        $dompdf = Pdf::loadView('spo::pdf.spo', ['spo' => $spo])->setPaper('a4', 'portrait')->getDomPDF();
        // Hitung tata letak
        $dompdf->render();

        // Kanvas & jumlah halaman (disimpan ke kolom jumlah_halaman untuk register)
        $kanvas = $dompdf->getCanvas();
        $jumlah = $kanvas->get_page_count();

        // Nomor "Halaman n/N" di setiap halaman. CSS counter(pages) dompdf selalu 0 dan counter(page) salah di kepala
        // tabel yang diulang, jadi ditulis langsung ke kanvas di posisi tetap sel Halaman (sama dengan ukuran di view pdf/spo)
        $font = $dompdf->getFontMetrics()->getFont('times', 'normal');
        // Lebar teks terpanjang, mis. "12/12", untuk menengahkan
        $lebarTeks = $dompdf->getFontMetrics()->getTextWidth("{$jumlah}/{$jumlah}", $font, self::UKURAN);
        // Area cetak: lebar kertas dikurangi margin kiri-kanan
        $lebarArea = self::LEBAR_KERTAS - self::MARGIN_KIRI - self::MARGIN_KANAN;
        // Titik tengah sel Halaman (kolom terakhir: mulai 77%, lebar 23%)
        $tengah = self::MARGIN_KIRI + $lebarArea * (0.77 + 0.23 / 2);
        // Tulis ({PAGE_NUM}/{PAGE_COUNT} diganti dompdf per halaman)
        $kanvas->page_text($tengah - $lebarTeks / 2, self::MARGIN_ATAS + self::JARAK_NOMOR, '{PAGE_NUM}/{PAGE_COUNT}', $font, self::UKURAN);

        // Isi file + jumlah halaman
        return [$dompdf->output(), $jumlah];
    }

    // Nama file PDF dari nomor SPO, mis. spo-001-SPO-SIMRS-RSBH-II-IX-2026.pdf
    public static function namaFile(Spo $spo, string $ekstensi = 'pdf'): string
    {
        // Garis miring diganti strip
        return 'spo-'.preg_replace('/[^A-Za-z0-9\-]+/', '-', $spo->nomor).($spo->revisi ? '-rev'.$spo->labelRevisi() : '').'.'.$ekstensi;
    }
}
