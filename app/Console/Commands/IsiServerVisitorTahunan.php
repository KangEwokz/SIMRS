<?php

// Lokasi perintah artisan di dalam aplikasi
namespace App\Console\Commands;

// Model Master Petugas (pendamping IT)
use App\Models\Petugas;
// Model akun pengguna (fallback created_by)
use App\Models\User;
// Class dasar perintah artisan
use Illuminate\Console\Command;
// Helper tanggal
use Illuminate\Support\Carbon;
// Enum kategori pengunjung
use Modules\ServerVisitor\Enums\KategoriVisitor;
// Model Server Visitor
use Modules\ServerVisitor\Models\ServerVisitor;

// Pengisi data Server Visitor 1 tahun (5 kunjungan realistis: 4x Maintenance AC per triwulan dengan SDM diacak
// pada pukul 09:00–11:00 WIB + 1x Monitoring Ruangan Server oleh Direktur di bulan Juni).
// Anti-duplikat berdasarkan (tanggal_in, no_identitas), tidak mengubah logika aplikasi.
class IsiServerVisitorTahunan extends Command
{
    protected $signature = 'server-visitor:isi-tahunan
        {--tahun=2026 : Tahun periode kunjungan (bawaan: 2026)}
        {--perbarui-pendamping : Perbarui pendamping pada data yang sudah ada ke Agung Cipta Jaya / Bayu Kuswara}
        {--dry-run : Simulasi saja tanpa menulis ke database}';

    protected $description = 'Mengisi data Server Visitor 1 tahun (Maintenance AC per triwulan + 1x Monitoring Direktur di bulan Juni, pendamping Agung Cipta Jaya & Bayu Kuswara)';

    public function handle(): int
    {
        $tahun = (int) $this->option('tahun');
        $perbaruiPendamping = (bool) $this->option('perbarui-pendamping');
        $dryRun = (bool) $this->option('dry-run');

        if ($tahun < 2000 || $tahun > 2100) {
            $this->error('Tahun tidak valid (gunakan 2000–2100).');

            return self::FAILURE;
        }

        // Arahkan pendamping dummy khusus ke Agung Cipta Jaya dan Bayu Kuswara
        $daftarPetugas = Petugas::query()
            ->where(function ($q) {
                foreach (['Agung Cipta Jaya', 'Bayu Kuswara'] as $nama) {
                    $q->orWhereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)]);
                }
            })
            ->orderBy('nama')
            ->get(['id', 'nama', 'user_id']);

        if ($daftarPetugas->isEmpty()) {
            $this->error('Master Petugas "Agung Cipta Jaya" atau "Bayu Kuswara" tidak ditemukan di tabel petugas.');

            return self::FAILURE;
        }

        $fallbackUserId = User::whereRelation('grup', 'is_sistem', true)->value('id')
            ?? User::query()->value('id');

        if (! $fallbackUserId) {
            $this->error('Tidak ada akun pengguna di tabel users untuk kolom created_by.');

            return self::FAILURE;
        }

        // Daftar 3 petugas AC (diacak per triwulan, semua 3 orang kebagian dalam setahun)
        $petugasAc = [
            ['nama' => 'Asep Rahmat', 'no_identitas' => '3214121308770002', 'no_hp' => '081322410877'],
            ['nama' => 'Ari Agustian', 'no_identitas' => '3214011608040006', 'no_hp' => '085220180804'],
            ['nama' => 'Khaerul Maulana Yusup', 'no_identitas' => '3214012001990002', 'no_hp' => '085795120199'],
        ];
        shuffle($petugasAc);
        // Triwulan ke-4 pilih acak salah satu dari 3 petugas AC
        $urutanAc = [
            $petugasAc[0],
            $petugasAc[1],
            $petugasAc[2],
            $petugasAc[mt_rand(0, 2)],
        ];

        $keperluanAc = [
            'Maintenance AC ruang server (cuci unit indoor/outdoor & pengecekan freon)',
            'Maintenance AC rutin triwulan II ruang server (pembersihan filter & cek suhu)',
            'Maintenance AC rutin triwulan III ruang server (pengecekan kompresor & perawatan berkala)',
            'Maintenance AC rutin triwulan IV ruang server (pembersihan evaporator & pengecekan drainase)',
        ];

        // Jadwal 4 triwulan (hari kerja di bulan Mar, Jun, Sep, Des)
        $bulanTriwulan = [3, 6, 9, 12];
        $rencana = [];

        foreach ($bulanTriwulan as $idx => $bulan) {
            $tanggal = $this->hariKerja($tahun, $bulan, mt_rand(8, 14));
            // Pukul In: 09:00 – 09:45, Pukul Out: 50–75 menit setelahnya (tetap <= 11:00 WIB)
            $menitIn = mt_rand(0, 45);
            $durasi = mt_rand(50, min(75, 120 - $menitIn));
            $jamIn = Carbon::create($tahun, $bulan, 1, 9, 0)->addMinutes($menitIn);
            $jamOut = $jamIn->copy()->addMinutes($durasi);

            $orang = $urutanAc[$idx];
            $rencana[] = [
                'nama_pengunjung' => $orang['nama'],
                'kategori' => KategoriVisitor::Eksternal,
                'instansi_unit' => 'Teknisi AC',
                'keperluan' => $keperluanAc[$idx],
                'tanggal_in' => $tanggal->toDateString(),
                'pukul_in' => $jamIn->format('H:i'),
                'tanggal_out' => $tanggal->toDateString(),
                'pukul_out' => $jamOut->format('H:i'),
                'no_hp' => $orang['no_hp'],
                'no_identitas' => $orang['no_identitas'],
            ];
        }

        // 1x Kunjungan Direktur Monitoring Ruangan Server di bulan Juni (tanggal berbeda dari jadwal AC Juni)
        $tglDirektur = $this->hariKerja($tahun, 6, mt_rand(17, 23));
        $menitDirIn = mt_rand(5, 35);
        $jamDirIn = Carbon::create($tahun, 6, 1, 10, 0)->addMinutes($menitDirIn);
        $jamDirOut = $jamDirIn->copy()->addMinutes(mt_rand(25, 40));

        $rencana[] = [
            'nama_pengunjung' => 'dr. Jimmy Tanmadibrata',
            'kategori' => KategoriVisitor::Internal,
            'instansi_unit' => 'Direktur RS',
            'keperluan' => 'Monitoring dan peninjauan kondisi ruangan server',
            'tanggal_in' => $tglDirektur->toDateString(),
            'pukul_in' => $jamDirIn->format('H:i'),
            'tanggal_out' => $tglDirektur->toDateString(),
            'pukul_out' => $jamDirOut->format('H:i'),
            'no_hp' => '081122040783',
            'no_identitas' => '3273161107830006',
        ];

        // Urutkan kronologis berdasarkan tanggal_in
        usort($rencana, fn ($a, $b) => strcmp($a['tanggal_in'], $b['tanggal_in']));

        $this->info("=== Pengisian Data Server Visitor Tahun {$tahun} ===".($dryRun ? ' [SIMULASI / DRY-RUN]' : ''));
        $this->newLine();

        $barisTabel = [];
        $tersimpan = 0;
        $diperbarui = 0;
        $dilewati = 0;

        // Siapkan urutan pendamping bergantian/acak antara Agung Cipta Jaya & Bayu Kuswara agar keduanya terwakili
        $daftarPendamping = $daftarPetugas->shuffle()->values();

        foreach ($rencana as $idx => $item) {
            $pendamping = $daftarPendamping[$idx % $daftarPendamping->count()];

            // Anti-duplikat: untuk AC cek bulan & instansi "Teknisi AC"; untuk Direktur cek no_identitas dalam tahun tersebut
            $bulanItem = (int) substr($item['tanggal_in'], 5, 2);
            $sudahAda = $item['instansi_unit'] === 'Teknisi AC'
                ? ServerVisitor::query()
                    ->where('instansi_unit', 'Teknisi AC')
                    ->whereYear('tanggal_in', $tahun)
                    ->whereMonth('tanggal_in', $bulanItem)
                    ->first()
                : ServerVisitor::query()
                    ->where('no_identitas', $item['no_identitas'])
                    ->whereYear('tanggal_in', $tahun)
                    ->first();

            if ($sudahAda) {
                if ($perbaruiPendamping) {
                    if (! $dryRun) {
                        $sudahAda->update(['petugas_id' => $pendamping->id]);
                    }
                    $diperbarui++;
                    $barisTabel[] = [
                        $sudahAda->tanggal_in->toDateString(),
                        $sudahAda->pukul_in_tampil.'–'.$sudahAda->pukul_out_tampil,
                        $sudahAda->nama_pengunjung,
                        $sudahAda->kategori->label(),
                        $sudahAda->instansi_unit,
                        $pendamping->nama,
                        $dryRun ? 'Pendamping akan diperbarui' : 'Pendamping diperbarui',
                    ];

                    continue;
                }

                $dilewati++;
                $barisTabel[] = [
                    $item['tanggal_in'],
                    $item['pukul_in'].'–'.$item['pukul_out'].' WIB',
                    $item['nama_pengunjung'],
                    $item['kategori']->label(),
                    $item['instansi_unit'],
                    $pendamping->nama,
                    'Dilewati (sudah ada)',
                ];

                continue;
            }

            if (! $dryRun) {
                ServerVisitor::create($item + [
                    'petugas_id' => $pendamping->id,
                    'created_by' => $pendamping->user_id ?? $fallbackUserId,
                ]);
            }

            $tersimpan++;
            $barisTabel[] = [
                $item['tanggal_in'],
                $item['pukul_in'].'–'.$item['pukul_out'].' WIB',
                $item['nama_pengunjung'],
                $item['kategori']->label(),
                $item['instansi_unit'],
                $pendamping->nama,
                $dryRun ? 'Akan disimpan' : 'Tersimpan',
            ];
        }

        $this->table(['Tanggal', 'Pukul (WIB)', 'Nama Pengunjung', 'Kategori', 'Instansi / Unit', 'Pendamping IT', 'Status'], $barisTabel);
        $this->info($dryRun
            ? "Simulasi selesai: {$tersimpan} akan disimpan, {$diperbarui} akan diperbarui, {$dilewati} dilewati. Jalankan tanpa --dry-run untuk menyimpan."
            : "Selesai: {$tersimpan} data Server Visitor disimpan, {$diperbarui} pendamping diperbarui, {$dilewati} dilewati.");

        return self::SUCCESS;
    }

    // Pastikan tanggal jatuh pada hari kerja (Senin–Jumat)
    private function hariKerja(int $tahun, int $bulan, int $hari): Carbon
    {
        $tgl = Carbon::create($tahun, $bulan, $hari)->startOfDay();
        if ($tgl->isSaturday()) {
            return $tgl->addDays(2);
        }
        if ($tgl->isSunday()) {
            return $tgl->addDay();
        }

        return $tgl;
    }
}
