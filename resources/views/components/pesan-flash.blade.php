{{-- Kotak pesan sementara setelah aksi (simpan, ubah, nonaktifkan). Isinya dari session('sukses') / session('gagal') --}}

{{-- Pesan sukses (hijau) --}}
@if (session('sukses'))
    {{-- role="status": dibacakan pembaca layar tanpa memotong --}}
    <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-selesai/20 bg-selesai-latar px-4 py-3 text-sm text-selesai">
        {{-- Ikon centang --}}
        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            {{-- Bentuk centang --}}
            <path d="M5 12.5l4.5 4.5L19 7.5" />
        </svg>
        {{-- Isi pesan --}}
        <p>{{ session('sukses') }}</p>
    </div>
@endif

{{-- Pesan gagal (merah) --}}
@if (session('gagal'))
    {{-- role="alert": langsung dibacakan pembaca layar --}}
    <div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border border-rusak/20 bg-rusak-latar px-4 py-3 text-sm text-rusak">
        {{-- Ikon tanda seru --}}
        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            {{-- Lingkaran dan tanda seru --}}
            <path d="M12 8v5M12 16.5v.5M12 3a9 9 0 100 18 9 9 0 000-18z" />
        </svg>
        {{-- Isi pesan --}}
        <p>{{ session('gagal') }}</p>
    </div>
@endif
