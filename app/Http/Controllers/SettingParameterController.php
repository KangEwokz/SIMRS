<?php

// Lokasi controller inti
namespace App\Http\Controllers;

// Enum kelompok parameter (langkah 13.2)
use App\Enums\KelompokParameter;
// Validasi form setting parameter
use App\Http\Requests\SettingParameterRequest;
// Model setting parameter
use App\Models\SettingParameter;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Pengaturan › Setting Parameter (R10 6 Des 2026, menggantikan Preferences): daftar, cari, tambah, ubah, hapus parameter rujukan.
// Parameter sistem (is_sistem, dipakai kode program mis. direktur_rsbh2pwk) kodenya terkunci dan tidak bisa dihapus.
class SettingParameterController extends Controller
{
    // Daftar parameter: cari kode & value terpisah (seperti Setting Parameter SIMRS lama), 25 per halaman
    public function index(Request $request): View
    {
        // Kata kunci kode
        $kode = trim((string) $request->query('kode'));
        // Kata kunci value
        $value = trim((string) $request->query('value'));
        // Kelompok terpilih (langkah 13.2); kosong / tidak dikenal = semua kelompok
        $kelompok = KelompokParameter::tryFrom((string) $request->query('kelompok'));

        // Pencarian kode & value (dipakai daftar dan hitungan per kelompok)
        $cari = fn ($q) => $q
            // Cari di kode (tanpa beda huruf besar/kecil)
            ->when($kode !== '', fn ($q) => $q->where('kode', 'ilike', '%'.$kode.'%'))
            // Cari di value
            ->when($value !== '', fn ($q) => $q->where('value', 'ilike', '%'.$value.'%'));

        // Jumlah parameter per kelompok untuk tombol pilihan kelompok: dihitung di database (GROUP BY), 1 query
        $jumlah = SettingParameter::query()->tap($cari)
            // Kelompok + jumlah
            ->selectRaw('kelompok, COUNT(*) AS jumlah')
            // Per kelompok
            ->groupBy('kelompok')
            // [kelompok => jumlah]
            ->pluck('jumlah', 'kelompok')->map(fn ($n) => (int) $n)->all();

        // Ambil data sesuai pencarian
        $daftar = SettingParameter::query()->tap($cari)
            // Nama akun pengubah terakhir (hindari N+1)
            ->with('pengubah:id,name')
            // Hanya kelompok terpilih
            ->when($kelompok, fn ($q) => $q->where('kelompok', $kelompok->value))
            // Urut per kelompok (urutan enum), lalu kode abjad, supaya satu kelompok berkumpul
            ->orderByRaw(KelompokParameter::sqlUrutan())
            // Lalu kode
            ->orderBy('kode')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan pencarian saat pindah halaman
            ->withQueryString();

        // Tampilkan daftar
        return view('setting-parameter.index', ['daftar' => $daftar, 'jumlah' => $jumlah, 'kelompok' => $kelompok]);
    }

    // Form tambah
    public function create(): View
    {
        // Form kosong, tipe bawaan String, kelompok bawaan Umum
        return view('setting-parameter.form', ['parameter' => new SettingParameter(['tipe' => 'string', 'kelompok' => KelompokParameter::Umum])]);
    }

    // Simpan parameter baru
    public function store(SettingParameterRequest $request): RedirectResponse
    {
        // Buat dari data yang lolos validasi + akun pengubah (parameter tambahan selalu bukan sistem)
        $parameter = SettingParameter::create($request->validated() + ['diubah_oleh' => $request->user()->id, 'is_sistem' => false]);

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('setting-parameter.index')->with('sukses', "Parameter {$parameter->kode} berhasil ditambahkan.");
    }

    // Form ubah
    public function edit(SettingParameter $settingParameter): View
    {
        // Form diisi data lama
        return view('setting-parameter.form', ['parameter' => $settingParameter]);
    }

    // Simpan perubahan
    public function update(SettingParameterRequest $request, SettingParameter $settingParameter): RedirectResponse
    {
        // Data yang lolos validasi
        $data = $request->validated();
        // Parameter sistem: kode & kelompok tidak boleh berubah
        if ($settingParameter->is_sistem) {
            // Buang kode & kelompok dari data
            unset($data['kode'], $data['kelompok']);
        }
        // Simpan + akun pengubah (cache dibuang otomatis oleh model)
        $settingParameter->update($data + ['diubah_oleh' => $request->user()->id]);

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('setting-parameter.index')->with('sukses', "Parameter {$settingParameter->kode} berhasil disimpan. Dokumen yang dicetak setelah ini memakai value baru.");
    }

    // Hapus (soft delete). Parameter sistem ditolak karena dipakai kode program
    public function destroy(SettingParameter $settingParameter): RedirectResponse
    {
        // Parameter sistem tidak bisa dihapus
        if ($settingParameter->is_sistem) {
            // Kembali dengan pesan galat
            return back()->with('gagal', "Parameter {$settingParameter->kode} adalah parameter sistem dan tidak bisa dihapus.");
        }
        // Soft delete (cache dibuang otomatis oleh model)
        $settingParameter->delete();

        // Kembali dengan pesan sukses
        return back()->with('sukses', "Parameter {$settingParameter->kode} berhasil dihapus.");
    }
}
