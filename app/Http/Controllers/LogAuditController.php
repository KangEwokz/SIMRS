<?php

// Lokasi controller inti
namespace App\Http\Controllers;

// Enum jenis aktivitas
use App\Enums\AktivitasAudit;
// Form Request filter
use App\Http\Requests\LogAuditFilterRequest;
// Model log
use App\Models\LogAudit;
// Model pengguna (pilihan filter akun)
use App\Models\User;
// Query builder Eloquent
use Illuminate\Database\Eloquent\Builder;
// Tanggal
use Illuminate\Support\Carbon;
// Tipe view
use Illuminate\View\View;
// Ekspor Excel
use Maatwebsite\Excel\Facades\Excel;
// Sheet tabel sederhana
use Modules\Laporan\Exports\Sheets\TabelSheet;
// Tipe response berkas
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Menu Pengaturan › Log Audit (keamanan 9 Des 2026): hanya membaca, tidak ada ubah / hapus.
// Log lebih dari 1 bulan dihapus otomatis oleh PencatatAudit.
class LogAuditController extends Controller
{
    // Batas baris Excel (sebulan bisa puluhan ribu baris)
    private const MAKS_EXCEL = 10000;

    // Daftar + ringkasan hari ini
    public function index(LogAuditFilterRequest $request): View
    {
        // Awal & akhir hari ini
        [$awalHari, $akhirHari] = [today(), today()->endOfDay()];
        // Jumlah per aktivitas hari ini (satu GROUP BY ber-index)
        $hariIni = LogAudit::whereBetween('created_at', [$awalHari, $akhirHari])
            ->selectRaw('aktivitas, COUNT(*) AS jumlah')->groupBy('aktivitas')->pluck('jumlah', 'aktivitas');
        // Akun aktif & IP login hari ini (satu query)
        $login = LogAudit::whereBetween('created_at', [$awalHari, $akhirHari])->where('aktivitas', AktivitasAudit::Login)
            ->selectRaw('COUNT(DISTINCT user_id) AS akun, COUNT(DISTINCT ip) AS ip')->first();
        // Serangan terakhir hari ini (untuk alert)
        $seranganTerakhir = LogAudit::whereBetween('created_at', [$awalHari, $akhirHari])->where('aktivitas', AktivitasAudit::Serangan)->latest('id')->first();
        // Jenis serangan hari ini: hitung per jenis dari kolom JSON
        $jenisSerangan = LogAudit::whereBetween('created_at', [$awalHari, $akhirHari])->where('aktivitas', AktivitasAudit::Serangan)
            ->selectRaw("perubahan->>'jenis' AS jenis, COUNT(*) AS jumlah")->groupByRaw("perubahan->>'jenis'")->pluck('jumlah', 'jenis');

        // Tampilkan
        return view('log-audit.index', [
            // Daftar sesuai filter, 25 per halaman, terbaru dulu
            'daftar' => $this->query($request)->latest('id')->paginate(25)->withQueryString(),
            // Ringkasan
            'hariIni' => $hariIni,
            'login' => $login,
            'seranganTerakhir' => $seranganTerakhir,
            'jenisSerangan' => $jenisSerangan,
            // Pilihan filter
            'akun' => User::orderBy('name')->pluck('name', 'id'),
            'modul' => collect(config('akses.modul'))->map(fn ($m) => $m['label']),
            'aktivitas' => AktivitasAudit::cases(),
            // Rentang terpilih
            'awal' => $request->awal(),
            'akhir' => $request->akhir(),
        ]);
    }

    // Detail satu aktivitas
    public function show(LogAudit $logAudit): View
    {
        // Tampilkan
        return view('log-audit.show', ['log' => $logAudit]);
    }

    // Ekspor Excel sesuai filter (maks. 10.000 baris terbaru)
    public function excel(LogAuditFilterRequest $request): BinaryFileResponse
    {
        // Baris Excel
        $baris = $this->query($request)->latest('id')->limit(self::MAKS_EXCEL)->get()
            ->map(fn (LogAudit $l) => [
                $l->created_at->format('d/m/Y H:i:s'), $l->nama_akun ?? '–', $l->aktivitas->label(), $l->modul_label, $l->keterangan,
                $l->ip, $l->mac_address, $l->nama_perangkat, $l->unit, $l->metode.' '.$l->alamat,
            ])->all();

        // Unduh
        return Excel::download(new TabelSheet('Log Audit', ['Waktu', 'Akun', 'Aktivitas', 'Modul', 'Keterangan', 'IP', 'MAC', 'Perangkat', 'Unit', 'Alamat'], $baris), 'log-audit-'.now()->format('Ymd-His').'.xlsx');
    }

    // Query sesuai filter
    private function query(LogAuditFilterRequest $request): Builder
    {
        // Rentang tanggal (bawaan hari ini)
        $query = LogAudit::query()->whereBetween('created_at', [Carbon::parse($request->awal())->startOfDay(), Carbon::parse($request->akhir())->endOfDay()]);
        // Filter akun
        $query->when($request->validated('akun'), fn ($q, $id) => $q->where('user_id', $id));
        // Filter aktivitas
        $query->when($request->validated('aktivitas'), fn ($q, $a) => $q->where('aktivitas', $a));
        // Filter modul (modul route atau nama tabel)
        $query->when($request->validated('modul'), fn ($q, $m) => $q->where('modul', $m));
        // Cari IP / MAC / perangkat / unit / keterangan / nama akun
        $query->when($request->validated('cari'), function ($q, $cari) {
            // Pola ILIKE
            $pola = '%'.addcslashes($cari, '%_\\').'%';
            // Salah satu kolom cocok
            $q->where(fn ($w) => $w->whereRaw('CAST(ip AS text) ILIKE ?', [$pola])
                ->orWhere('mac_address', 'ilike', $pola)
                ->orWhere('nama_perangkat', 'ilike', $pola)
                ->orWhere('unit', 'ilike', $pola)
                ->orWhere('keterangan', 'ilike', $pola)
                ->orWhere('nama_akun', 'ilike', $pola));
        });

        // Query siap
        return $query;
    }
}
