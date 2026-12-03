<?php

// Lokasi service modul Penyalahgunaan
namespace Modules\Penyalahgunaan\Services;

// Service file log DNS (kamus platform & penanda berisiko)
use Modules\Monitoring\Services\LogDnsBerkas;
// Waktu
use Illuminate\Support\Carbon;

// Penyaring Bukti log DNS sebuah kasus (keputusan Mas Rahman 4 Des 2026). Filter SAMA dengan halaman Log DNS:
// tanggal awal + jam awal s/d tanggal akhir + jam akhir, cari domain, hanya platform berisiko.
// Hasilnya dipakai di Detail kasus DAN lampiran Surat Pernyataan, jadi yang tercetak = yang tersaring.
// Isi kolom log_dns bisa berisi 2 format baris:
//   - file server : "2026-12-04 02:48:54 10.11.12.192 social.d21.team"
//   - buffer router: "02:48:54 dns query from 10.11.12.192: #123 social.d21.team. A" (tanggal dari baris "# Diambil 4 Des 2026 ...",
//                    atau awalan "dec/03" untuk catatan hari sebelumnya)
// Baris "# Diambil ..." (keterangan pengambilan) ikut ditampilkan kalau bloknya punya baris yang lolos.
class SaringBuktiLog
{
    // Singkatan bulan Indonesia (dari translatedFormat 'M') → nomor bulan
    private const BULAN_ID = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'jun' => 6, 'jul' => 7, 'agu' => 8, 'agt' => 8, 'sep' => 9, 'okt' => 10, 'nov' => 11, 'des' => 12];

    // Singkatan bulan Inggris RouterOS → nomor bulan
    private const BULAN_EN = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6, 'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12];

    // Kamus platform disuntik otomatis
    public function __construct(protected LogDnsBerkas $berkas) {}

    // Siapkan semua yang dibutuhkan tampilan & PDF dari teks bukti + isian filter (sudah divalidasi).
    // Isian kosong memakai bawaan = seluruh rentang bukti (artinya tanpa saringan).
    // Hasil: filter (nilai terpakai), pilihanTanggal, teks (hasil saring), jumlah, total, tersaring (bool), keterangan (teks filter)
    public function siapkan(?string $teks, array $data): array
    {
        // Urai semua baris
        $entri = $this->urai((string) $teks);
        // Waktu semua baris data
        $waktu = array_values(array_filter(array_column($entri, 'waktu')));
        // Paling awal & paling akhir (bawaan filter); kalau tidak ada data pakai sekarang
        $min = $waktu ? min($waktu) : now();
        // Paling akhir
        $max = $waktu ? max($waktu) : now();
        // Pilihan tanggal = setiap tanggal dari paling awal s/d paling akhir
        $pilihan = [];
        // Mulai tanggal paling awal
        for ($t = $min->copy()->startOfDay(); $t->lte($max->copy()->startOfDay()); $t->addDay()) {
            // Label "4 Des 2026"
            $pilihan[$t->toDateString()] = $t->translatedFormat('j M Y');
        }
        // Nilai filter terpakai (bawaan = seluruh rentang)
        $filter = [
            // Tanggal awal
            'tanggal_awal' => $data['tanggal_awal'] ?? $min->toDateString(),
            // Jam awal
            'jam_awal' => $data['jam_awal'] ?? $min->format('H:i'),
            // Tanggal akhir
            'tanggal_akhir' => $data['tanggal_akhir'] ?? $max->toDateString(),
            // Jam akhir
            'jam_akhir' => $data['jam_akhir'] ?? $max->format('H:i'),
            // Cari domain
            'cari' => $data['cari'] ?? '',
            // Hanya berisiko
            'berisiko' => (bool) ($data['berisiko'] ?? false),
        ];
        // Tanggal yang diisi di luar pilihan tetap bisa dipilih ulang
        foreach ([$filter['tanggal_awal'], $filter['tanggal_akhir']] as $t) {
            // Tambah ke pilihan kalau belum ada
            $pilihan[$t] ??= Carbon::parse($t)->translatedFormat('j M Y');
        }
        // Urutkan pilihan
        ksort($pilihan);

        // Batas bawah & atas dalam teks yang bisa dibandingkan
        $awal = $filter['tanggal_awal'].' '.$filter['jam_awal'].':00';
        // Detik terakhir menit jam akhir
        $akhir = $filter['tanggal_akhir'].' '.$filter['jam_akhir'].':59';
        // Kata dicari huruf kecil
        $kata = strtolower($filter['cari']);
        // Cache platform per domain
        $cache = [];
        // Baris hasil
        $keluar = [];
        // Baris "# Diambil" yang menunggu (ditulis hanya kalau bloknya punya baris lolos)
        $judulTunggu = null;
        // Jumlah baris data seluruhnya & yang lolos
        $total = 0;
        // Yang lolos
        $jumlah = 0;
        // Per baris
        foreach ($entri as $e) {
            // Baris keterangan pengambilan
            if ($e['judul']) {
                // Tunggu sampai ada baris lolos
                $judulTunggu = $e['teks'];

                // Lanjut
                continue;
            }
            // Baris data
            $total++;
            // Waktu tidak terbaca: selalu ditampilkan (jarang terjadi)
            $lolos = $e['waktu'] === null;
            // Waktu terbaca: cek filter
            if (! $lolos) {
                // Teks waktu
                $w = $e['waktu']->format('Y-m-d H:i:s');
                // Dalam rentang
                $lolos = $w >= $awal && $w <= $akhir
                    // Cari domain
                    && ($kata === '' || str_contains((string) $e['domain'], $kata))
                    // Hanya berisiko
                    && (! $filter['berisiko'] || $this->berkas->berisiko($cache[$e['domain']] ??= $this->berkas->platform((string) $e['domain'])));
            }
            // Tidak lolos
            if (! $lolos) {
                // Lewati
                continue;
            }
            // Tulis keterangan blok dulu (sekali)
            if ($judulTunggu !== null) {
                // Baris kosong pemisah antar-blok
                if ($keluar !== []) {
                    // Pemisah
                    $keluar[] = '';
                }
                // Keterangan
                $keluar[] = $judulTunggu;
                // Sudah ditulis
                $judulTunggu = null;
            }
            // Baris asli apa adanya
            $keluar[] = $e['teks'];
            // Hitung
            $jumlah++;
        }

        // Apakah filter mempersempit isi (berbeda dari seluruh rentang)
        $tersaring = $jumlah < $total;
        // Kalimat filter untuk lampiran
        $keterangan = Carbon::parse($filter['tanggal_awal'])->translatedFormat('j M Y').' '.$filter['jam_awal'].' – '.Carbon::parse($filter['tanggal_akhir'])->translatedFormat('j M Y').' '.$filter['jam_akhir']
            // Cari domain
            .($filter['cari'] !== '' ? ', domain mengandung "'.$filter['cari'].'"' : '')
            // Hanya berisiko
            .($filter['berisiko'] ? ', hanya platform berisiko' : '');

        // Hasil
        return ['filter' => $filter, 'pilihanTanggal' => $pilihan, 'teks' => implode("\n", $keluar), 'jumlah' => $jumlah, 'total' => $total, 'tersaring' => $tersaring, 'keterangan' => $keterangan];
    }

    // Urai teks bukti jadi daftar baris: ['teks', 'judul' (bool), 'waktu' (Carbon|null), 'domain' (string|null)]
    private function urai(string $teks): array
    {
        // Penampung
        $hasil = [];
        // Tanggal dari baris "# Diambil ..." terakhir (untuk baris router tanpa tanggal)
        $tanggalBlok = null;
        // Per baris
        foreach (preg_split('/\r\n|\r|\n/', trim($teks)) as $baris) {
            // Lewati baris kosong
            if (trim($baris) === '') {
                // Lanjut
                continue;
            }
            // Baris keterangan "# Diambil 4 Des 2026 03:03:06 dari ..."
            if (str_starts_with($baris, '#')) {
                // Ambil tanggal pengambilan
                if (preg_match('/#\s*Diambil\s+(\d{1,2})\s+([A-Za-z]{3})\w*\s+(\d{4})/u', $baris, $m) && isset(self::BULAN_ID[strtolower($m[2])])) {
                    // Simpan tanggal blok
                    $tanggalBlok = Carbon::create((int) $m[3], self::BULAN_ID[strtolower($m[2])], (int) $m[1])->startOfDay();
                }
                // Simpan sebagai judul
                $hasil[] = ['teks' => $baris, 'judul' => true, 'waktu' => null, 'domain' => null];

                // Lanjut
                continue;
            }
            // Format file server: "YYYY-MM-DD HH:MM:SS IP domain"
            if (preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}) \S+ (\S+)$/', trim($baris), $m)) {
                // Simpan
                $hasil[] = ['teks' => $baris, 'judul' => false, 'waktu' => Carbon::parse($m[1]), 'domain' => strtolower($m[2])];

                // Lanjut
                continue;
            }
            // Format buffer router: "[mmm/dd[/yyyy] ]HH:MM:SS dns query from IP: #no domain. JENIS"
            if (preg_match('/^\s*(?:([a-z]{3})\/(\d{2})(?:\/(\d{4}))?\s+)?(\d{2}:\d{2}:\d{2})\s+dns query from [\d\.]+: #\d+ (\S+?)\.?(?:\s|$)/i', $baris, $m)) {
                // Tanggal: dari awalan RouterOS kalau ada, kalau tidak dari blok "# Diambil"
                $tanggal = ($m[1] !== '' && isset(self::BULAN_EN[strtolower($m[1])]))
                    // Awalan "dec/03[/2026]"
                    ? Carbon::create((int) ($m[3] !== '' ? $m[3] : ($tanggalBlok?->year ?? now()->year)), self::BULAN_EN[strtolower($m[1])], (int) $m[2])
                    // Tanggal blok (atau hari ini kalau tidak ada)
                    : ($tanggalBlok?->copy() ?? now()->startOfDay());
                // Simpan
                $hasil[] = ['teks' => $baris, 'judul' => false, 'waktu' => $tanggal->setTimeFromTimeString($m[4]), 'domain' => strtolower($m[5])];

                // Lanjut
                continue;
            }
            // Format lain: tampilkan apa adanya, waktu tidak terbaca
            $hasil[] = ['teks' => $baris, 'judul' => false, 'waktu' => null, 'domain' => null];
        }

        // Daftar baris
        return $hasil;
    }
}
