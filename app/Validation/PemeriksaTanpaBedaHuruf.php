<?php

// Lokasi class di dalam aplikasi
namespace App\Validation;

// Class bawaan Laravel yang dipakai aturan validasi unique & exists untuk bertanya ke database
use Illuminate\Validation\DatabasePresenceVerifier;

// Pemeriksa unique / exists yang TIDAK membedakan huruf besar/kecil.
// Di MySQL dulu hal ini otomatis (collation *_ci), di PostgreSQL perbandingan teks membedakan huruf besar/kecil,
// sehingga "Printer" dan "printer" dianggap berbeda. Class ini mengembalikan perilaku lama untuk SEMUA aturan
// Rule::unique / Rule::exists tanpa mengubah setiap Form Request. Didaftarkan di AppServiceProvider.
class PemeriksaTanpaBedaHuruf extends DatabasePresenceVerifier
{
    // Hitung baris yang nilainya sama (dipanggil aturan unique dan exists)
    public function getCount($collection, $column, $value, $excludeId = null, $idColumn = null, array $extra = [])
    {
        // Query ke tabel yang diperiksa
        $query = $this->table($collection);

        // Nilai berupa teks (bukan angka): bandingkan dalam huruf kecil semua
        if (is_string($value) && ! is_numeric($value)) {
            // Nama kolom yang sudah diberi tanda kutip aman, mis. "name"
            $kolom = $query->getGrammar()->wrap($column);
            // LOWER(kolom) = LOWER(nilai). CAST ke text supaya aman walau kolomnya bukan teks
            $query->whereRaw("LOWER(CAST({$kolom} AS TEXT)) = LOWER(?)", [$value]);
        } else {
            // Angka / id: perbandingan biasa (tetap memakai index)
            $query->where($column, '=', $value);
        }

        // Abaikan baris yang sedang diubah (Rule::unique(...)->ignore($id))
        if (! is_null($excludeId) && $excludeId !== 'NULL') {
            // Kolom id (bawaan "id") tidak sama dengan baris itu
            $query->where($idColumn ?: 'id', '<>', $excludeId);
        }

        // Tambahkan syarat lain (mis. whereNull('deleted_at')) lalu hitung
        return $this->addConditions($query, $extra)->count();
    }
}
