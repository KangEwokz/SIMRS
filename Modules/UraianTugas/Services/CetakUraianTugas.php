<?php

// Lokasi service modul Uraian Tugas / JOBDESK
namespace Modules\UraianTugas\Services;

// Pembuat PDF (wrapper dompdf)
use Barryvdh\DomPDF\Facade\Pdf;
// Helper slug nama file
use Illuminate\Support\Str;
// Model Uraian Tugas
use Modules\UraianTugas\Models\UraianTugas;
// Model SDM Pemegang Uraian Tugas
use Modules\UraianTugas\Models\UraianTugasPemegang;

// Cetak Uraian Tugas / JOBDESK ke PDF (A4 tegak) + hitung jumlah halaman.
// Format kop berlogo RS diulang di setiap halaman (sama seperti CetakSpo), nomor "n/N" ditulis ke kanvas dompdf.
class CetakUraianTugas
{
    // Ukuran dalam pt (1 mm = 2,8346 pt), harus sama dengan @page & kolom di view uraian-tugas::pdf.uraian-tugas
    private const LEBAR_KERTAS = 595.28;

    // Margin kiri 20 mm, kanan 18 mm, atas 16 mm
    private const MARGIN_KIRI = 56.69;

    private const MARGIN_KANAN = 51.02;

    private const MARGIN_ATAS = 45.35;

    // Jarak baris nilai di sel Halaman dari tepi atas area cetak (baris judul 58 pt + padding 8 pt + 2 baris teks)
    private const JARAK_NOMOR = 103.8;

    // Ukuran huruf nomor halaman
    private const UKURAN = 11;

    // Buat PDF (bila $pemegang diberikan, slot TTD ke-4 diisi nama & jabatan SDM tsb). Hasil: [isi file PDF, jumlah halaman]
    public static function buat(UraianTugas $dokumen, ?UraianTugasPemegang $pemegang = null): array
    {
        // Susun dompdf dari view, A4 tegak
        $dompdf = Pdf::loadView('uraian-tugas::pdf.uraian-tugas', [
            'dokumen' => $dokumen,
            'pemegang' => $pemegang,
        ])->setPaper('a4', 'portrait')->getDomPDF();
        // Hitung tata letak
        $dompdf->render();

        // Kanvas & jumlah halaman (disimpan ke kolom jumlah_halaman)
        $kanvas = $dompdf->getCanvas();
        $jumlah = $kanvas->get_page_count();

        // Nomor "n/N" di setiap halaman (ditulis langsung ke kanvas di tengah sel Halaman: mulai 82%, lebar 18%)
        $font = $dompdf->getFontMetrics()->getFont('times', 'normal');
        // Lebar teks terpanjang, mis. "12/12", untuk menengahkan
        $lebarTeks = $dompdf->getFontMetrics()->getTextWidth("{$jumlah}/{$jumlah}", $font, self::UKURAN);
        // Area cetak: lebar kertas dikurangi margin kiri-kanan
        $lebarArea = self::LEBAR_KERTAS - self::MARGIN_KIRI - self::MARGIN_KANAN;
        // Titik tengah sel Halaman (kolom terakhir: mulai 82%, lebar 18%)
        $tengah = self::MARGIN_KIRI + $lebarArea * (0.82 + 0.18 / 2);
        // Tulis ({PAGE_NUM}/{PAGE_COUNT} diganti dompdf per halaman)
        $kanvas->page_text($tengah - $lebarTeks / 2, self::MARGIN_ATAS + self::JARAK_NOMOR, '{PAGE_NUM}/{PAGE_COUNT}', $font, self::UKURAN);

        // Isi file + jumlah halaman
        return [$dompdf->output(), $jumlah];
    }

    // Nama file PDF / Word dari nomor dokumen (+ nama SDM jika dicetak untuk SDM tertentu)
    public static function namaFile(UraianTugas $dokumen, string $ekstensi = 'pdf', ?UraianTugasPemegang $pemegang = null): string
    {
        // Garis miring diganti strip
        $dasar = 'jobdesk-'.preg_replace('/[^A-Za-z0-9\-]+/', '-', $dokumen->nomor);
        $slugSdm = $pemegang !== null ? Str::limit(Str::slug($pemegang->nama), 40, '') : '';

        return $dasar.($slugSdm !== '' ? '-'.$slugSdm : '').'.'.$ekstensi;
    }
}
