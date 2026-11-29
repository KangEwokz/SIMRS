<?php

// Lokasi controller modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Http\Controllers;

// Controller dasar dari inti aplikasi
use App\Http\Controllers\Controller;
// Validasi blokir
use Modules\Penyalahgunaan\Http\Requests\BlokirRequest;
// Validasi kunci layar
use Modules\Penyalahgunaan\Http\Requests\KunciLayarRequest;
// Model kasus
use Modules\Penyalahgunaan\Models\PenyalahgunaanInternet;
// Service alur kasus
use Modules\Penyalahgunaan\Services\Penindakan;
// Tipe response JSON
use Illuminate\Http\JsonResponse;

// Tindakan dari halaman Monitoring (dipanggil lewat AJAX): kunci layar & blokir. Izin penyalahgunaan,tambah.
// Setiap tindakan langsung tercatat sebagai kasus Penyalahgunaan Internet
class TindakanController extends Controller
{
    // Service disuntik otomatis
    public function __construct(protected Penindakan $penindakan) {}

    // Kunci layar PC user
    public function kunci(KunciLayarRequest $request): JsonResponse
    {
        // Jalankan
        $hasil = $this->penindakan->kunci($request->validated(), $request->user());

        // Jawaban JSON + peta IP terbaru untuk penanda di Monitoring
        return $this->jawab($hasil);
    }

    // Blokir IP / MAC di MikroTik
    public function blokir(BlokirRequest $request): JsonResponse
    {
        // Jalankan
        $hasil = $this->penindakan->blokir($request->validated(), $request->user());

        // Jawaban JSON
        return $this->jawab($hasil);
    }

    // Bentuk jawaban: berhasil 200 / gagal 422, tanpa membawa objek model utuh
    protected function jawab(array $hasil): JsonResponse
    {
        // Kasus (kalau ada) diganti alamat detailnya
        $kasus = $hasil['kasus'] ?? null;
        // Buang objek model
        unset($hasil['kasus']);

        // JSON
        return response()->json([...$hasil, 'url_kasus' => $kasus ? route('penyalahgunaan.show', $kasus) : null, 'kasus_aktif' => PenyalahgunaanInternet::petaAktif()], $hasil['berhasil'] ? 200 : 422);
    }
}
