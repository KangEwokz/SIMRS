<?php

// Lokasi model di dalam aplikasi
namespace Modules\Agenda\Models;

// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;

// Model peserta agenda (tabel agenda_peserta)
class AgendaPeserta extends Model
{
    // Nama tabel di database
    protected $table = 'agenda_peserta';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['agenda_id', 'nama', 'jabatan', 'hadir'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Hadir sebagai true / false
        return ['hadir' => 'boolean'];
    }
}
