<?php

// Lokasi controller di dalam aplikasi
namespace App\Http\Controllers;

// Enum shift
use App\Enums\Shift;
// Model item checklist
use App\Models\ChecklistItem;
// Model hasil checklist
use App\Models\MorningCheck;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Helper tanggal
use Illuminate\Support\Carbon;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;
// Tipe response halaman view
use Illuminate\View\View;

// Controller Monitoring Pekerjaan Rutin: checklist per shift (5.1), temuan (5.2), rekap kepatuhan (5.3)
class RutinController extends Controller
{
    // Halaman checklist: ?tanggal=YYYY-MM-DD&shift=pagi (bawaan: shift yang sedang berjalan)
    public function index(Request $request): View
    {
        // Tanggal shift yang sedang berjalan (jam 03.00 = shift malam kemarin)
        $tanggalSekarang = Shift::tanggalUntuk();
        // Tanggal terpilih (tidak boleh di masa depan)
        $tanggal = $this->tanggalDari($request, $tanggalSekarang);
        // Shift terpilih: dari parameter, atau shift yang sedang berjalan
        $shift = Shift::tryFrom((string) $request->query('shift')) ?? Shift::padaWaktu();

        // Item checklist aktif, urut tampil
        $items = ChecklistItem::aktif()->orderBy('urutan')->orderBy('nama')->get();
        // Hasil checklist tanggal + shift ini, dikunci per id item
        $catatan = MorningCheck::with('petugas:id,nama')
            // Tanggal terpilih
            ->whereDate('tanggal', $tanggal)
            // Shift terpilih
            ->where('shift', $shift)
            // Ambil semua, kunci = id item
            ->get()->keyBy('checklist_item_id');

        // Tampilkan view
        return view('rutin.index', [
            // Tanggal terpilih
            'tanggal' => $tanggal,
            // Shift terpilih
            'shift' => $shift,
            // Apakah shift terpilih sudah dimulai (kalau belum, tombol centang dimatikan)
            'sudahMulai' => ! $shift->mulaiPada($tanggal)->isFuture(),
            // Item checklist
            'items' => $items,
            // Hasil checklist per item
            'catatan' => $catatan,
            // Jumlah item selesai di shift terpilih
            'jumlahSelesai' => $catatan->where('status', 'selesai')->count(),
        ]);
    }

    // Tandai satu item selesai (jam terisi otomatis, petugas = petugas milik akun yang login)
    public function centang(Request $request): RedirectResponse
    {
        // Validasi tanggal, shift, item
        $data = $this->validasiItem($request);

        // Akun harus terhubung ke data petugas
        $petugas = $request->user()->petugas;
        // Belum terhubung: tolak dengan pesan
        if (! $petugas) {
            // Kembali dengan pesan gagal
            return back()->with('gagal', 'Akun Anda belum terhubung ke data petugas. Minta admin menghubungkannya di Master Data › Petugas.');
        }

        // Shift yang belum dimulai tidak boleh dicentang
        if (Shift::from($data['shift'])->mulaiPada(Carbon::parse($data['tanggal']))->isFuture()) {
            // Kembali dengan pesan gagal
            return back()->with('gagal', 'Shift ini belum dimulai.');
        }

        // Simpan / perbarui baris checklist: status selesai, jam sekarang
        MorningCheck::updateOrCreate(
            // Kunci unik: tanggal + shift + item
            ['tanggal' => $data['tanggal'], 'shift' => $data['shift'], 'checklist_item_id' => $data['checklist_item_id']],
            // Nilai yang disimpan
            ['status' => 'selesai', 'jam' => now()->format('H:i:s'), 'petugas_id' => $petugas->id],
        );

        // Kembali ke halaman checklist dengan pesan sukses
        return back()->with('sukses', 'Item ditandai selesai pukul '.now()->format('H.i').'.');
    }

    // Batalkan centang: status kembali "belum", jam dikosongkan (baris tidak dihapus)
    public function batal(Request $request): RedirectResponse
    {
        // Validasi tanggal, shift, item
        $data = $this->validasiItem($request);

        // Ubah baris yang ada menjadi belum
        MorningCheck::whereDate('tanggal', $data['tanggal'])->where('shift', $data['shift'])->where('checklist_item_id', $data['checklist_item_id'])
            // Status belum, jam kosong
            ->update(['status' => 'belum', 'jam' => null]);

        // Kembali dengan pesan sukses
        return back()->with('sukses', 'Centang dibatalkan.');
    }

    // Validasi isian tanggal + shift + item checklist (dipakai centang dan batal)
    private function validasiItem(Request $request): array
    {
        // Aturan validasi
        return $request->validate([
            // Tanggal wajib, tidak di masa depan
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            // Shift wajib salah satu enum
            'shift' => ['required', Rule::enum(Shift::class)],
            // Item wajib dan masih aktif
            'checklist_item_id' => ['required', 'integer', Rule::exists('checklist_item', 'id')->where('is_active', true)->whereNull('deleted_at')],
        ]);
    }

    // Baca ?tanggal=; tanggal di masa depan atau tidak valid diganti tanggal shift sekarang
    protected function tanggalDari(Request $request, Carbon $bawaan): Carbon
    {
        // Coba baca format YYYY-MM-DD
        try {
            // Tanggal dari parameter, atau bawaan
            $tanggal = $request->filled('tanggal') ? Carbon::createFromFormat('Y-m-d', $request->query('tanggal'))->startOfDay() : $bawaan;
        } catch (\Throwable) {
            // Format salah: pakai bawaan
            $tanggal = $bawaan;
        }

        // Tidak boleh melewati tanggal shift sekarang
        return $tanggal->greaterThan($bawaan) ? $bawaan : $tanggal;
    }
}
