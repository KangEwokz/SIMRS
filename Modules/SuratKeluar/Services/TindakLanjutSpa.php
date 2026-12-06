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
// Model riwayat follow up
use Modules\SuratKeluar\Models\SuratKeluarTindakLanjutFollowUp;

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

    // Tahap 1: gabung tanggal + jam, hanya tidak boleh di masa depan
    private function dataKirim(SuratKeluarTindakLanjut $tl, string $tahap, Request $request): array
    {
        // Waktu kirim
        $waktu = Carbon::createFromFormat('Y-m-d H:i', $request->input('tanggal').' '.$request->input('jam'));
        // Tidak boleh lewat dari sekarang
        if ($waktu->greaterThan(now())) {
            // Tolak
            throw ValidationException::withMessages(['tanggal' => 'Waktu pengiriman tidak boleh melewati waktu sekarang.']);
        }
        // Tidak dibatasi urutan: boleh lebih awal dari tanggal surat / pengiriman sebelumnya (keputusan 7 Des 2026, supaya fleksibel)

        // Kolom + ringkasan
        return [[$tahap.'_at' => $waktu], 'Dikirim '.Format::tanggalJam($waktu)];
    }

    // Tahap 2: status di PT (4 pilihan). Tidak realisasi / Menggantung menutup tracking (tahapAktif() jadi null → SELESAI)
    private function dataEstimasi(SuratKeluarTindakLanjut $tl, Request $request): array
    {
        // Status terpilih
        $status = $request->input('status_pt');
        // Tanggal estimasi (boleh kosong untuk status penutup)
        $estimasi = $request->filled('estimasi_realisasi') ? Carbon::createFromFormat('Y-m-d', $request->input('estimasi_realisasi'))->startOfDay() : null;
        // Tanggal estimasi bebas (tidak dibandingkan dengan tanggal kirim ke PT, keputusan 7 Des 2026)
        // Sumber informasi hanya untuk Tidak realisasi
        $infoDari = $status === 'tidak_realisasi' ? $request->input('info_dari') : null;
        // Keterangan (kosong = null)
        $catatan = trim((string) $request->input('status_pt_catatan')) ?: null;

        // Ringkasan riwayat: label status + estimasi / sumber informasi
        $ringkasan = SuratKeluarTindakLanjut::STATUS_PT[$status][0]
            .($estimasi ? ', estimasi '.Format::tanggal($estimasi) : '')
            .($infoDari ? ', info dari '.SuratKeluarTindakLanjut::INFO_DARI[$infoDari] : '')
            .($catatan ? ' — '.$catatan : '');

        // Kolom + ringkasan
        return [
            ['status_pt' => $status, 'estimasi_realisasi' => $estimasi?->toDateString(), 'info_dari' => $infoDari, 'status_pt_catatan' => $catatan],
            mb_substr($ringkasan, 0, 1000),
        ];
    }

    // Follow Up (7 Des 2026): hanya saat status "Proses menunggu realisasi" dan tanggal estimasi sudah lewat.
    // Hasil perpanjang = estimasi diganti tanggal baru (lama tetap di riwayat); tidak realisasi = status di PT jadi Tidak realisasi
    // (sumber informasi = tujuan follow up) dan tracking SELESAI; belum ada kepastian = hanya dicatat.
    public function followUp(SuratKeluar $surat, Request $request): string
    {
        // Satu transaksi + kunci baris
        return DB::transaction(function () use ($surat, $request) {
            // Baris tindak lanjut dikunci
            $tl = SuratKeluarTindakLanjut::query()->where('surat_keluar_id', $surat->id)->lockForUpdate()->first();
            // Hanya saat estimasi lewat
            if (! $surat->jenis->pakai_tindak_lanjut || ! $tl || ! $tl->lewatEstimasi()) {
                // Tolak
                throw ValidationException::withMessages(['tahap' => 'Follow up hanya untuk status Proses menunggu realisasi yang tanggal estimasinya sudah lewat.']);
            }
            // Surat induk sudah ada di tangan
            $tl->setRelation('surat', $surat);

            // Waktu follow up: tanggal/jam kosong = saat ini
            $waktu = Carbon::createFromFormat('Y-m-d H:i|', ($request->input('tanggal') ?: now()->toDateString()).' '.($request->input('jam') ?: now()->format('H:i')));
            // Tidak boleh di masa depan
            if ($waktu->greaterThan(now())) {
                // Tolak
                throw ValidationException::withMessages(['tanggal' => 'Waktu follow up tidak boleh melewati waktu sekarang.'])->errorBag('followUp');
            }
            // Hasil & tujuan
            $hasil = $request->input('hasil');
            $ke = $request->input('ke');
            // Estimasi baru (hanya kalau diperpanjang)
            $estimasiBaru = $hasil === 'perpanjang' ? $request->input('estimasi_baru') : null;
            // Keterangan (kosong = null)
            $catatan = trim((string) $request->input('keterangan')) ?: null;

            // Simpan riwayat follow up
            $tl->followUp()->create([
                'ke' => $ke, 'follow_up_at' => $waktu, 'hasil' => $hasil,
                // Bukti opsional
                'bukti' => $request->hasFile('bukti') ? $this->simpanBukti($request, 'bukti') : null,
                // Estimasi lama → baru
                'estimasi_lama' => $tl->estimasi_realisasi?->toDateString(), 'estimasi_baru' => $estimasiBaru,
                'keterangan' => $catatan, 'created_by' => $request->user()->id,
            ]);

            // Terapkan hasil ke tindak lanjut
            match ($hasil) {
                // Estimasi diperpanjang
                'perpanjang' => $tl->update(['estimasi_realisasi' => $estimasiBaru]),
                // Tidak realisasi → tutup tracking (sumber informasi = tujuan follow up)
                'tidak_realisasi' => $tl->update(['status_pt' => 'tidak_realisasi', 'info_dari' => $ke, 'status_pt_catatan' => $catatan ?? $tl->status_pt_catatan, 'status' => 'selesai', 'selesai_at' => now()]),
                // Belum ada kepastian → hanya dicatat
                default => null,
            };

            // Ringkasan riwayat timeline
            $ringkasan = 'Follow up ke '.SuratKeluarTindakLanjut::INFO_DARI[$ke].' '.Format::tanggalJam($waktu).': '
                .SuratKeluarTindakLanjutFollowUp::HASIL[$hasil][0]
                .($estimasiBaru ? ' sampai '.Format::tanggal(Carbon::parse($estimasiBaru)) : '')
                .($catatan ? ' — '.$catatan : '');
            // Catat di log tahap estimasi
            $tl->log()->create(['tahap' => 'estimasi', 'keterangan' => mb_substr($ringkasan, 0, 1000), 'created_by' => $request->user()->id]);

            // Pesan
            return 'Follow up tersimpan: '.SuratKeluarTindakLanjutFollowUp::HASIL[$hasil][0].'.'.($tl->status === 'selesai' ? ' Tindak lanjut SPA SELESAI.' : '');
        });
    }

    // Simpan berkas bukti ke disk public surat-keluar/tindak-lanjut/<YYYY-MM>/
    private function simpanBukti(Request $request, string $kolom): string
    {
        // Simpan & kembalikan path
        return $request->file($kolom)->store('surat-keluar/tindak-lanjut/'.now()->format('Y-m'), 'public');
    }
}
