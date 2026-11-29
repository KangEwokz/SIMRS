<?php

// Lokasi controller di dalam aplikasi
namespace Modules\Agenda\Http\Controllers;

// Controller dari inti aplikasi (ditambahkan saat pindah ke struktur Modules)
use App\Http\Controllers\Controller;
// Validasi form agenda
use Modules\Agenda\Http\Requests\AgendaRequest;
// Model agenda
use Modules\Agenda\Models\Agenda;
// Model tindak lanjut
use Modules\Agenda\Models\AgendaTindakLanjut;
// Model petugas (PIC)
use App\Models\Petugas;
// Model kegiatan program kerja (tautan tindak lanjut)
use Modules\ProgramKerja\Models\ProgramKegiatan;
// Pembuat PDF (dompdf)
use Barryvdh\DomPDF\Facade\Pdf;
// Tipe response "pindah halaman"
use Illuminate\Http\RedirectResponse;
// Objek request dari browser
use Illuminate\Http\Request;
// Tipe response umum (PDF)
use Illuminate\Http\Response;
// Facade database (transaksi)
use Illuminate\Support\Facades\DB;
// Pembuat aturan validasi lanjutan
use Illuminate\Validation\Rule;
// Tipe response halaman view
use Illuminate\View\View;

// Controller agenda rapat: daftar, tambah/ubah (dengan peserta), detail, notulen, tindak lanjut, cetak notulen
class AgendaController extends Controller
{
    // Halaman daftar: agenda terdekat + semua agenda (filter jenis, status, cari; 25 per halaman)
    public function index(Request $request): View
    {
        // Tampilkan view
        return view('agenda::agenda.index', [
            // 4 agenda terjadwal terdekat mulai hari ini
            'terdekat' => Agenda::where('status', 'terjadwal')->whereDate('tanggal', '>=', today())->orderBy('tanggal')->orderBy('jam')->limit(4)->get(),
            // Semua agenda sesuai filter
            'daftar' => Agenda::query()
                // Jumlah peserta dan tindak lanjut (subquery di database)
                ->withCount(['peserta', 'tindakLanjut'])
                // Cari di judul dan tempat
                ->when($request->filled('cari'), fn ($q) => $q->where(fn ($q) => $q->where('judul', 'ilike', '%'.$request->query('cari').'%')->orWhere('tempat', 'ilike', '%'.$request->query('cari').'%')))
                // Saring jenis
                ->when(in_array($request->query('jenis'), ['rapat', 'kegiatan'], true), fn ($q) => $q->where('jenis', $request->query('jenis')))
                // Saring status
                ->when(in_array($request->query('status'), ['terjadwal', 'selesai', 'batal'], true), fn ($q) => $q->where('status', $request->query('status')))
                // Terbaru di atas
                ->orderByDesc('tanggal')->orderByDesc('jam')
                // 25 per halaman
                ->paginate(25)->withQueryString(),
        ]);
    }

    // Halaman form agenda baru
    public function create(): View
    {
        // Agenda baru: rapat, terjadwal, besok jam 09.00
        return view('agenda::agenda.form', ['agenda' => new Agenda(['jenis' => 'rapat', 'status' => 'terjadwal', 'tanggal' => today()->addDay(), 'jam' => '09:00'])]);
    }

    // Simpan agenda baru + peserta
    public function store(AgendaRequest $request): RedirectResponse
    {
        // Simpan dalam transaksi
        $agenda = DB::transaction(function () use ($request) {
            // Buat agenda
            $agenda = Agenda::create(collect($request->validated())->except('peserta')->all());
            // Simpan peserta
            $this->simpanPeserta($agenda, $request->validated('peserta', []));

            // Kembalikan agenda
            return $agenda;
        });

        // Ke detail
        return redirect()->route('agenda.show', $agenda)->with('sukses', 'Agenda berhasil dibuat.');
    }

    // Halaman detail: data, peserta, notulen, tindak lanjut
    public function show(Agenda $agenda): View
    {
        // Ambil relasi
        $agenda->load(['peserta', 'tindakLanjut.pic:id,nama', 'tindakLanjut.programKegiatan:id,nama']);

        // Tampilkan view detail
        return view('agenda::agenda.show', [
            // Agenda
            'agenda' => $agenda,
            // Petugas aktif (PIC tindak lanjut)
            'daftarPetugas' => Petugas::aktif()->orderBy('nama')->get(['id', 'nama']),
            // Kegiatan program kerja yang belum selesai (tautan tindak lanjut)
            'daftarKegiatan' => ProgramKegiatan::with('programKerja:id,nama,tahun')->where('status', '!=', 'selesai')->orderBy('nama')->get(['id', 'nama', 'program_kerja_id']),
        ]);
    }

    // Halaman form ubah agenda
    public function edit(Agenda $agenda): View
    {
        // Ambil peserta
        $agenda->load('peserta');

        // Form diisi data agenda
        return view('agenda::agenda.form', ['agenda' => $agenda]);
    }

    // Simpan perubahan agenda + peserta (peserta lama diganti daftar baru)
    public function update(AgendaRequest $request, Agenda $agenda): RedirectResponse
    {
        // Simpan dalam transaksi
        DB::transaction(function () use ($request, $agenda) {
            // Perbarui agenda
            $agenda->update(collect($request->validated())->except('peserta')->all());
            // Hapus peserta lama
            $agenda->peserta()->delete();
            // Simpan peserta baru
            $this->simpanPeserta($agenda, $request->validated('peserta', []));
        });

        // Kembali ke detail
        return redirect()->route('agenda.show', $agenda)->with('sukses', 'Agenda berhasil diperbarui.');
    }

    // Hapus agenda (khusus admin, soft delete)
    public function destroy(Request $request, Agenda $agenda): RedirectResponse
    {
        // Izin hapus sudah dijaga middleware akses:agenda,hapus di route

        // Soft delete
        $agenda->delete();

        // Kembali ke daftar
        return redirect()->route('agenda.index')->with('sukses', 'Agenda dihapus.');
    }

    // Simpan notulen (dari halaman detail)
    public function notulen(Request $request, Agenda $agenda): RedirectResponse
    {
        // Validasi notulen
        $data = $request->validate(['notulen' => ['nullable', 'string', 'max:60000']]);

        // Simpan notulen
        $agenda->update($data);

        // Kembali dengan pesan
        return back()->with('sukses', 'Notulen tersimpan.');
    }

    // Tambah tindak lanjut
    public function tambahTindakLanjut(Request $request, Agenda $agenda): RedirectResponse
    {
        // Validasi isian
        $data = $this->validasiTindakLanjut($request);

        // Simpan tindak lanjut
        $agenda->tindakLanjut()->create($data);

        // Kembali dengan pesan
        return back()->with('sukses', 'Tindak lanjut ditambahkan.');
    }

    // Ubah tindak lanjut (mis. status)
    public function ubahTindakLanjut(Request $request, AgendaTindakLanjut $tindakLanjut): RedirectResponse
    {
        // Validasi isian
        $data = $this->validasiTindakLanjut($request);

        // Simpan perubahan
        $tindakLanjut->update($data);

        // Kembali dengan pesan
        return back()->with('sukses', 'Tindak lanjut diperbarui.');
    }

    // Hapus tindak lanjut
    public function hapusTindakLanjut(AgendaTindakLanjut $tindakLanjut): RedirectResponse
    {
        // Soft delete
        $tindakLanjut->delete();

        // Kembali dengan pesan
        return back()->with('sukses', 'Tindak lanjut dihapus.');
    }

    // Cetak notulen PDF
    public function cetak(Agenda $agenda): Response
    {
        // Ambil relasi
        $agenda->load(['peserta', 'tindakLanjut.pic:id,nama']);

        // Buat PDF A4
        return Pdf::loadView('agenda::pdf.notulen', ['agenda' => $agenda])->setPaper('a4')->stream('notulen-'.$agenda->tanggal->format('Y-m-d').'.pdf');
    }

    // Simpan daftar peserta: [{nama, jabatan, hadir}]
    private function simpanPeserta(Agenda $agenda, array $peserta): void
    {
        // Simpan satu per satu
        foreach ($peserta as $p) {
            // Buat baris peserta
            $agenda->peserta()->create([
                // Nama
                'nama' => $p['nama'],
                // Jabatan
                'jabatan' => $p['jabatan'] ?? null,
                // Hadir (checkbox)
                'hadir' => (bool) ($p['hadir'] ?? false),
            ]);
        }
    }

    // Validasi isian tindak lanjut
    private function validasiTindakLanjut(Request $request): array
    {
        // Aturan validasi
        return $request->validate([
            // Uraian wajib
            'uraian' => ['required', 'string', 'max:2000'],
            // PIC boleh kosong, harus petugas aktif
            'pic_id' => ['nullable', 'integer', Rule::exists('petugas', 'id')->where('is_active', true)->whereNull('deleted_at')],
            // Tenggat boleh kosong
            'tenggat' => ['nullable', 'date'],
            // Status wajib
            'status' => ['required', Rule::in(['belum', 'proses', 'selesai'])],
            // Kegiatan program kerja boleh kosong
            'program_kegiatan_id' => ['nullable', 'integer', Rule::exists('program_kegiatan', 'id')->whereNull('deleted_at')],
        ], [], ['uraian' => 'uraian', 'pic_id' => 'PIC', 'tenggat' => 'tenggat', 'program_kegiatan_id' => 'kegiatan program kerja']);
    }
}
