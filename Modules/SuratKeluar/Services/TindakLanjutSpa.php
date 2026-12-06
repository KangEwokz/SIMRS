<?php

// Lokasi service modul Surat Keluar
namespace Modules\SuratKeluar\Services;

// Format tanggal tampilan
use App\Support\Format;
// Objek request dari browser
use Illuminate\Http\Request;
// Tanggal
use Illuminate\Support\Carbon;
// Transaksi database
use Illuminate\Support\Facades\DB;
// Pesan galat validasi
use Illuminate\Validation\ValidationException;
// Model surat keluar
use Modules\SuratKeluar\Models\SuratKeluar;
// Model tindak lanjut
use Modules\SuratKeluar\Models\SuratKeluarTindakLanjut;

// Penyimpan Tindak Lanjut SPA (7 Des 2026): hanya tahap aktif yang boleh diisi, tahap yang sudah disimpan terkunci,
// status Menggantung masih boleh diperbarui sampai Realisasi, kembalian 0 = serah terima dilewati, semua lengkap = SELESAI.
class TindakLanjutSpa
{
    // Simpan satu tahap; kembalikan pesan sukses
    public function simpan(SuratKeluar $surat, string $tahap, Request $request): string
    {
        // Jenis surat harus memakai alur tindak lanjut
        if (! $surat->jenis->pakai_tindak_lanjut) {
            // Tolak
            throw ValidationException::withMessages(['tahap' => 'Jenis surat ini tidak memakai Tindak Lanjut SPA.']);
        }

        // Satu transaksi + kunci baris supaya dua orang tidak mengisi tahap yang sama bersamaan
        return DB::transaction(function () use ($surat, $tahap, $request) {
            // Baris tindak lanjut (dibuat saat tahap pertama diisi), dikunci
            $tl = SuratKeluarTindakLanjut::query()->where('surat_keluar_id', $surat->id)->lockForUpdate()->first()
                ?? SuratKeluarTindakLanjut::create(['surat_keluar_id' => $surat->id]);
            // Surat induk sudah ada di tangan (hindari query ulang)
            $tl->setRelation('surat', $surat);

            // Hanya tahap aktif yang boleh diisi
            if ($tl->tahapAktif() !== $tahap) {
                // Tolak dengan penjelasan
                throw ValidationException::withMessages(['tahap' => $tl->selesaiTahap($tahap)
                    ? 'Tahap ini sudah disimpan dan terkunci.'
                    : 'Selesaikan tahap sebelumnya lebih dulu.']);
            }

            // Isi kolom & ringkasan sesuai tahap
            [$data, $keterangan] = $this->dataTahap($tl, $tahap, $request);
            // Simpan
            $tl->fill($data)->save();

            // Semua tahap selesai → SELESAI / CLOSED
            if ($tl->tahapAktif() === null && $tl->status !== 'selesai') {
                // Tandai selesai
                $tl->update(['status' => 'selesai', 'selesai_at' => now()]);
            }
            // Catat riwayat
            $tl->log()->create(['tahap' => $tahap, 'keterangan' => $keterangan, 'created_by' => $request->user()->id]);

            // Pesan
            return SuratKeluarTindakLanjut::TAHAP[$tahap][1].' tersimpan.'.($tl->status === 'selesai' ? ' Tindak lanjut SPA SELESAI.' : '');
        });
    }

    // Kolom yang diisi + ringkasan untuk riwayat
    private function dataTahap(SuratKeluarTindakLanjut $tl, string $tahap, Request $request): array
    {
        // Sesuai tahap
        return match ($tahap) {
            // Tahap 1: tanggal + jam kirim
            'kirim_logistik', 'kirim_keuangan', 'kirim_pt' => $this->dataKirim($tl, $tahap, $request),
            // Tahap 2: estimasi + status
            'estimasi' => $this->dataEstimasi($tl, $request),
            // Tahap 3: pencairan
            'pencairan' => [
                ['nominal_cair' => $request->input('nominal_cair'), 'cair_sesuai' => $request->input('cair_sesuai'), 'cair_catatan' => trim((string) $request->input('cair_catatan')) ?: null],
                SuratKeluarTindakLanjut::rupiah($request->input('nominal_cair')).' · '.($request->input('cair_sesuai') === 'sesuai' ? 'Sesuai' : 'Tidak sesuai'),
            ],
            // Tahap 4: belanja + invoice
            'belanja' => [
                ['nominal_netto' => $request->input('nominal_netto'), 'barang_dibelanjakan' => trim($request->input('barang_dibelanjakan')), 'bukti_invoice' => $this->simpanBukti($request, 'bukti_invoice')],
                'Netto '.SuratKeluarTindakLanjut::rupiah($request->input('nominal_netto')),
            ],
            // Tahap 5: kembalian
            'kembalian' => [
                ['nominal_kembalian' => $request->input('nominal_kembalian')],
                (float) $request->input('nominal_kembalian') == 0.0 ? 'Tidak ada kembalian' : 'Kembalian '.SuratKeluarTindakLanjut::rupiah($request->input('nominal_kembalian')),
            ],
            // Tahap 6: serah terima
            'serah_terima' => [
                ['penerima_kembalian' => trim($request->input('penerima_kembalian')), 'bukti_serah_terima' => $this->simpanBukti($request, 'bukti_serah_terima')],
                'Diterima '.trim($request->input('penerima_kembalian')),
            ],
        };
    }

    // Tahap 1: gabung tanggal + jam, tidak boleh di masa depan / sebelum pengiriman sebelumnya
    private function dataKirim(SuratKeluarTindakLanjut $tl, string $tahap, Request $request): array
    {
        // Waktu kirim
        $waktu = Carbon::createFromFormat('Y-m-d H:i', $request->input('tanggal').' '.$request->input('jam'));
        // Tidak boleh lewat dari sekarang
        if ($waktu->greaterThan(now())) {
            // Tolak
            throw ValidationException::withMessages(['tanggal' => 'Waktu pengiriman tidak boleh melewati waktu sekarang.']);
        }
        // Waktu pengiriman sebelumnya (tahap 1 sebelumnya) atau tanggal surat
        $sebelumnya = match ($tahap) {
            // Kirim pertama: tidak sebelum tanggal surat
            'kirim_logistik' => $tl->surat->tanggal->copy()->startOfDay(),
            // Berikutnya: tidak sebelum pengiriman sebelumnya
            'kirim_keuangan' => $tl->kirim_logistik_at,
            'kirim_pt' => $tl->kirim_keuangan_at,
        };
        // Lebih awal dari sebelumnya → tolak
        if ($waktu->lessThan($sebelumnya)) {
            // Tolak
            throw ValidationException::withMessages(['tanggal' => 'Waktu pengiriman tidak boleh sebelum '.Format::tanggalJam($sebelumnya).'.']);
        }

        // Kolom + ringkasan
        return [[$tahap.'_at' => $waktu], 'Dikirim '.Format::tanggalJam($waktu)];
    }

    // Tahap 2: estimasi tidak sebelum surat sampai di PT
    private function dataEstimasi(SuratKeluarTindakLanjut $tl, Request $request): array
    {
        // Tanggal estimasi
        $estimasi = Carbon::createFromFormat('Y-m-d', $request->input('estimasi_realisasi'))->startOfDay();
        // Tidak boleh sebelum tanggal kirim ke PT
        if ($estimasi->lessThan($tl->kirim_pt_at->copy()->startOfDay())) {
            // Tolak
            throw ValidationException::withMessages(['estimasi_realisasi' => 'Tanggal estimasi tidak boleh sebelum surat dikirim ke PT ('.Format::tanggal($tl->kirim_pt_at).').']);
        }
        // Status
        $status = $request->input('status_pt');

        // Kolom + ringkasan
        return [
            ['estimasi_realisasi' => $estimasi->toDateString(), 'status_pt' => $status],
            ($status === 'realisasi' ? 'Realisasi' : 'Menggantung').', estimasi '.Format::tanggal($estimasi),
        ];
    }

    // Simpan berkas bukti ke disk public surat-keluar/tindak-lanjut/<YYYY-MM>/
    private function simpanBukti(Request $request, string $kolom): string
    {
        // Simpan & kembalikan path
        return $request->file($kolom)->store('surat-keluar/tindak-lanjut/'.now()->format('Y-m'), 'public');
    }
}
