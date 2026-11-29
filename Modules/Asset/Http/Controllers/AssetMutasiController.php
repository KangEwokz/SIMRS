<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Asset\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Model aset
use Modules\Asset\Models\Asset;
// Model petugas (pilihan form)
use App\Models\Petugas;
// Model titik lokasi (pilihan form)
use App\Models\TitikLokasi;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Facade database (transaksi)
use Illuminate\Support\Facades\DB;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;
// Tipe response halaman view
use Illuminate\View\View;

// Controller mutasi (pindahkan) aset ke titik lokasi lain
class AssetMutasiController extends Controller
{
    // Halaman form pindahkan aset
    public function create(Request $request, Asset $asset): View
    {
        // Ambil lokasi aset sekarang
        $asset->load(['unit', 'titikLokasi']);

        // Tampilkan form
        return view('asset::asset.pindahkan', [
            // Aset yang dipindahkan
            'asset' => $asset,
            // Titik aktif, dikelompokkan per nama unit, kecuali titik aset sekarang
            'daftarTitik' => TitikLokasi::aktif()->with('unit:id,nama')->where('id', '!=', $asset->titik_lokasi_id ?? 0)->orderBy('kode')->get()->groupBy('unit.nama')->sortKeys(),
            // Petugas aktif
            'daftarPetugas' => Petugas::aktif()->orderBy('nama')->get(['id', 'nama']),
            // Petugas bawaan: milik akun yang login
            'petugasBawaan' => $request->user()->petugas?->id,
        ]);
    }

    // Simpan perpindahan: catat riwayat + ubah lokasi aset
    public function store(Request $request, Asset $asset): RedirectResponse
    {
        // Validasi isian
        $data = $request->validate([
            // Titik tujuan boleh kosong (= dilepas dari titik), harus titik aktif, tidak sama dengan titik sekarang
            'ke_titik_id' => ['nullable', 'integer', Rule::exists('titik_lokasi', 'id')->where('is_active', true)->whereNull('deleted_at'), Rule::notIn([$asset->titik_lokasi_id])],
            // Tanggal pindah wajib, tidak di masa depan
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            // Petugas wajib dan aktif
            'petugas_id' => ['required', 'integer', Rule::exists('petugas', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Alasan boleh kosong
            'alasan' => ['nullable', 'string', 'max:1000'],
        ], ['ke_titik_id.not_in' => 'Titik tujuan sama dengan lokasi sekarang.'], ['ke_titik_id' => 'titik tujuan', 'petugas_id' => 'petugas', 'alasan' => 'alasan']);

        // Aset belum di titik dan tujuan juga kosong: tidak ada yang dipindahkan
        if (! $asset->titik_lokasi_id && empty($data['ke_titik_id'])) {
            // Kembali dengan error
            return back()->withErrors(['ke_titik_id' => 'Pilih titik tujuan.'])->withInput();
        }

        // Titik tujuan (null kalau dilepas)
        $tujuan = ! empty($data['ke_titik_id']) ? TitikLokasi::find($data['ke_titik_id']) : null;

        // Simpan dalam satu transaksi: kalau salah satu gagal, semua dibatalkan
        DB::transaction(function () use ($asset, $data, $tujuan) {
            // Catat riwayat mutasi
            $asset->mutasi()->create([
                // Titik asal = titik sekarang
                'dari_titik_id' => $asset->titik_lokasi_id,
                // Titik tujuan
                'ke_titik_id' => $tujuan?->id,
                // Tanggal pindah
                'tanggal' => $data['tanggal'],
                // Petugas
                'petugas_id' => $data['petugas_id'],
                // Alasan
                'alasan' => $data['alasan'] ?? null,
            ]);

            // Ubah lokasi aset; kalau titik tujuan di unit lain, unit aset ikut berubah
            $asset->update([
                // Titik baru (null kalau dilepas)
                'titik_lokasi_id' => $tujuan?->id,
                // Unit mengikuti titik tujuan, atau tetap kalau dilepas
                'unit_id' => $tujuan?->unit_id ?? $asset->unit_id,
            ]);
        });

        // Ke detail aset dengan pesan sukses
        return redirect()->route('asset.show', $asset)->with('sukses', $tujuan ? "Aset dipindahkan ke {$tujuan->kode}." : 'Aset dilepas dari titik lokasi.');
    }
}
