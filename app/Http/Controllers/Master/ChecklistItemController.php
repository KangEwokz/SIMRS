<?php

// Lokasi controller master data
namespace App\Http\Controllers\Master;

// Class dasar controller
use App\Http\Controllers\Controller;
// Validasi form item checklist
use App\Http\Requests\Master\ChecklistItemRequest;
// Model item checklist
use App\Models\ChecklistItem;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response halaman view
use Illuminate\View\View;

// Controller master item checklist: daftar, tambah, ubah, nonaktifkan / aktifkan
class ChecklistItemController extends Controller
{
    // Halaman daftar item checklist (pencarian, filter status, 25 per halaman)
    public function index(Request $request): View
    {
        // Ambil data item sesuai filter
        $daftar = ChecklistItem::query()
            // Cari di kolom nama
            ->cari($request->query('cari'), ['nama'])
            // Saring status aktif / nonaktif
            ->filterStatus($request->query('status'))
            // Urutkan sesuai urutan tampil, lalu nama
            ->orderBy('urutan')->orderBy('nama')
            // 25 data per halaman
            ->paginate(25)
            // Pertahankan filter saat pindah halaman
            ->withQueryString();

        // Tampilkan view daftar item checklist
        return view('master.checklist-item.index', ['daftar' => $daftar]);
    }

    // Halaman form tambah item
    public function create(): View
    {
        // Item baru otomatis diberi urutan paling akhir (urutan terbesar + 1)
        $item = new ChecklistItem(['urutan' => (ChecklistItem::max('urutan') ?? 0) + 1]);

        // Tampilkan form
        return view('master.checklist-item.form', ['item' => $item]);
    }

    // Simpan item baru
    public function store(ChecklistItemRequest $request): RedirectResponse
    {
        // Buat item dari data yang lolos validasi
        ChecklistItem::create($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.checklist-item.index')->with('sukses', 'Item checklist berhasil ditambahkan.');
    }

    // Halaman form ubah item
    public function edit(ChecklistItem $checklistItem): View
    {
        // Form diisi data item
        return view('master.checklist-item.form', ['item' => $checklistItem]);
    }

    // Simpan perubahan item
    public function update(ChecklistItemRequest $request, ChecklistItem $checklistItem): RedirectResponse
    {
        // Perbarui item dengan data yang lolos validasi
        $checklistItem->update($request->validated());

        // Kembali ke daftar dengan pesan sukses
        return redirect()->route('master.checklist-item.index')->with('sukses', 'Item checklist berhasil diperbarui.');
    }

    // Nonaktifkan / aktifkan kembali item
    public function status(ChecklistItem $checklistItem): RedirectResponse
    {
        // Balik status aktif / nonaktif
        $checklistItem->update(['is_active' => ! $checklistItem->is_active]);

        // Teks hasil untuk pesan
        $hasil = $checklistItem->is_active ? 'diaktifkan kembali' : 'dinonaktifkan (tidak muncul di checklist Pekerjaan Rutin)';

        // Kembali ke halaman sebelumnya dengan pesan sukses
        return back()->with('sukses', "Item checklist {$hasil}.");
    }
}
